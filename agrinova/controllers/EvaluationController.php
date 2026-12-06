<?php
/**
 * controllers/EvaluationController.php
 * MODULE 5 — Système de satisfaction et d'évaluation.
 * Après la réponse de l'administrateur, l'utilisateur note le traitement de SA réclamation
 * (1 à 5 étoiles + commentaire facultatif). L'administrateur consulte les évaluations et la moyenne.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ReclamationController.php';
require_once __DIR__ . '/NotificationController.php';
require_once __DIR__ . '/../models/EvaluationModel.php';

class EvaluationController
{
    public const COMMENT_MIN = 3;
    public const COMMENT_MAX = 500;
    public const PER_PAGE = 10;

    private PDO $db;
    private ReclamationController $reclamations;
    private NotificationController $notifications;

    public function __construct(ReclamationController $reclamations)
    {
        $this->db = Database::getConnexion();
        $this->reclamations = $reclamations;
        $this->notifications = new NotificationController();
    }

    private static function csrfMessage(array $post): ?string
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null)
            ? null
            : 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    }

    /** Validation (miroir du JavaScript) : note entière de 1 à 5, commentaire facultatif de 3 à 500 caractères. */
    private static function validate(array $post): array
    {
        $errors = [];
        $note = (string) ($post['note'] ?? '');
        if ($note === '') {
            $errors['note'] = 'Veuillez choisir une note de 1 à 5 étoiles.';
        } elseif (!preg_match('/^[1-5]$/', $note)) {
            $errors['note'] = 'La note doit être comprise entre 1 et 5.';
        }
        $commentaire = trim((string) ($post['commentaire'] ?? ''));
        if ($commentaire !== '' && (mb_strlen($commentaire) < self::COMMENT_MIN || mb_strlen($commentaire) > self::COMMENT_MAX)) {
            $errors['commentaire'] = 'Le commentaire doit contenir entre ' . self::COMMENT_MIN . ' et ' . self::COMMENT_MAX . ' caractères.';
        }
        return $errors;
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    public function findByReclamation(int $idReclamation): ?EvaluationModel
    {
        $stmt = $this->db->prepare(
            "SELECT ev.*, r.sujet, CONCAT(u.prenom, ' ', u.nom) AS auteur_nom
             FROM evaluation ev
             JOIN reclamation r ON r.id_reclamation = ev.id_reclamation
             JOIN utilisateur u ON u.id_utilisateur = ev.id_utilisateur
             WHERE ev.id_reclamation = :id"
        );
        $stmt->execute([':id' => $idReclamation]);
        $row = $stmt->fetch();
        return $row ? EvaluationModel::fromArray($row) : null;
    }

    /** Back Office : liste paginée des évaluations (jointure avec la réclamation et l'utilisateur). */
    public function listAll(int $page = 1): array
    {
        $total = (int) $this->db->query('SELECT COUNT(*) FROM evaluation')->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min(max(1, $page), $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $stmt = $this->db->query(
            "SELECT ev.*, r.sujet, CONCAT(u.prenom, ' ', u.nom) AS auteur_nom
             FROM evaluation ev
             JOIN reclamation r ON r.id_reclamation = ev.id_reclamation
             JOIN utilisateur u ON u.id_utilisateur = ev.id_utilisateur
             ORDER BY ev.date_evaluation DESC, ev.id_evaluation DESC
             LIMIT " . self::PER_PAGE . ' OFFSET ' . (int) $offset
        );
        return [
            'items' => array_map([EvaluationModel::class, 'fromArray'], $stmt->fetchAll()),
            'total' => $total,
            'page'  => $page,
            'pages' => $pages,
        ];
    }

    /** Moyenne des notes, nombre d'évaluations et répartition par nombre d'étoiles. */
    public function summary(): array
    {
        $row = $this->db->query('SELECT COUNT(*) AS nb, AVG(note) AS moyenne FROM evaluation')->fetch();
        $distribution = array_fill_keys([5, 4, 3, 2, 1], 0);
        foreach ($this->db->query('SELECT note, COUNT(*) AS nb FROM evaluation GROUP BY note')->fetchAll() as $d) {
            $distribution[(int) $d['note']] = (int) $d['nb'];
        }
        return [
            'count'        => (int) ($row['nb'] ?? 0),
            'average'      => ($row['moyenne'] ?? null) === null ? null : (float) $row['moyenne'],
            'distribution' => $distribution,
        ];
    }

    // ==============================================================
    // ÉCRITURE (CREATE / UPDATE / DELETE) — réservée au propriétaire de la réclamation
    // ==============================================================

    /** Crée l'évaluation, ou la modifie si elle existe déjà. Renvoie un tableau d'erreurs (vide si tout est bon). */
    public function save(int $idReclamation, int $userId, array $post): array
    {
        if ($msg = self::csrfMessage($post)) {
            return ['global' => $msg];
        }
        $rec = $this->reclamations->findForUser($idReclamation, $userId);
        if ($rec === null) {
            return ['global' => 'Réclamation introuvable.'];
        }
        if ($rec->getNbReponsesAdmin() < 1) {
            return ['global' => 'Vous pourrez évaluer le traitement dès que l’administrateur aura répondu.'];
        }
        $errors = self::validate($post);
        if ($errors) {
            return $errors;
        }

        $isNew = $this->findByReclamation($idReclamation) === null;
        $stmt = $this->db->prepare(
            'INSERT INTO evaluation (id_reclamation, id_utilisateur, note, commentaire)
             VALUES (:rec, :u, :note, :commentaire)
             ON DUPLICATE KEY UPDATE note = VALUES(note), commentaire = VALUES(commentaire), date_evaluation = NOW()'
        );
        $stmt->execute([
            ':rec'         => $idReclamation,
            ':u'           => $userId,
            ':note'        => (int) $post['note'],
            ':commentaire' => trim((string) ($post['commentaire'] ?? '')),
        ]);

        if ($isNew) {
            $this->notifications->notifyAdmins(
                'evaluation',
                $rec->getAuteurNom() . ' a évalué la réclamation #' . $idReclamation . ' : ' . (int) $post['note'] . '/5',
                'index.php?action=admin_reclamation_detail&id=' . $idReclamation,
                $idReclamation
            );
        }
        return [];
    }

    public function delete(int $idReclamation, int $userId, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        $stmt = $this->db->prepare('DELETE FROM evaluation WHERE id_reclamation = :rec AND id_utilisateur = :u');
        $stmt->execute([':rec' => $idReclamation, ':u' => $userId]);
        return $stmt->rowCount() === 0 ? 'Évaluation introuvable.' : null;
    }
}
