<?php
/**
 * controllers/ReponseController.php
 * MODULE 5 — Réponses aux réclamations (côté « N » de la jointure Reclamation 1 — N Reponse)
 * et MESSAGERIE INTERNE : le fil d'une réclamation est une conversation entre l'administrateur et l'utilisateur.
 *  - l'administrateur répond à n'importe quelle réclamation ;
 *  - l'utilisateur écrit seulement dans SES réclamations ;
 *  - chaque nouveau message déclenche une notification interne (point vert) ; une réponse de l'admin
 *    déclenche en plus un e-mail automatique à l'utilisateur ;
 *  - modifier ou supprimer un message reste réservé à l'administrateur.
 * Chaque action est protégée dans index.php (requireRole) ET revérifiée ici.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ReclamationController.php';
require_once __DIR__ . '/NotificationController.php';
require_once __DIR__ . '/../models/ReponseModel.php';

class ReponseController
{
    public const MSG_MIN = 5;
    public const MSG_MAX = 2000;

    private const SELECT = "SELECT p.*, CONCAT(u.prenom, ' ', u.nom) AS auteur_nom, ro.libelle AS auteur_role
                            FROM reponse p
                            JOIN utilisateur u ON u.id_utilisateur = p.id_auteur
                            JOIN role ro ON ro.id_role = u.id_role";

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

    /** Validation du message (miroir du JavaScript). */
    private static function validateMessage(array $post): array
    {
        $message = trim((string) ($post['message'] ?? ''));
        if ($e = Validator::required($message, 'Message')) {
            return ['message' => $e];
        }
        if (mb_strlen($message) < self::MSG_MIN || mb_strlen($message) > self::MSG_MAX) {
            return ['message' => 'Le message doit contenir entre ' . self::MSG_MIN . ' et ' . self::MSG_MAX . ' caractères.'];
        }
        return [];
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    /** Le fil de discussion d'une réclamation, du plus ancien au plus récent. */
    public function listByReclamation(int $idReclamation): array
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE p.id_reclamation = :id ORDER BY p.date_reponse ASC, p.id_reponse ASC'
        );
        $stmt->execute([':id' => $idReclamation]);
        return array_map([ReponseModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function find(int $id): ?ReponseModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE p.id_reponse = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? ReponseModel::fromArray($row) : null;
    }

    /**
     * MESSAGERIE : les conversations (réclamations ayant au moins un message), la plus récente d'abord.
     * Admin : toutes. Utilisateur : seulement les siennes.
     */
    public function conversations(int $userId, bool $asAdmin): array
    {
        $where = $asAdmin ? '' : ' AND r.id_utilisateur = :u';
        $stmt = $this->db->prepare(
            "SELECT r.id_reclamation, r.sujet, r.statut, CONCAT(u.prenom, ' ', u.nom) AS auteur_nom,
                    (SELECT x.message FROM reponse x WHERE x.id_reclamation = r.id_reclamation
                      ORDER BY x.date_reponse DESC, x.id_reponse DESC LIMIT 1) AS dernier_message,
                    (SELECT CONCAT(xu.prenom, ' ', xu.nom) FROM reponse x JOIN utilisateur xu ON xu.id_utilisateur = x.id_auteur
                      WHERE x.id_reclamation = r.id_reclamation ORDER BY x.date_reponse DESC, x.id_reponse DESC LIMIT 1) AS dernier_auteur,
                    (SELECT MAX(x.date_reponse) FROM reponse x WHERE x.id_reclamation = r.id_reclamation) AS derniere_date,
                    (SELECT COUNT(*) FROM reponse x WHERE x.id_reclamation = r.id_reclamation) AS nb
             FROM reclamation r
             JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
             WHERE EXISTS (SELECT 1 FROM reponse e WHERE e.id_reclamation = r.id_reclamation)$where
             ORDER BY derniere_date DESC
             LIMIT 100"
        );
        $stmt->execute($asAdmin ? [] : [':u' => $userId]);
        return $stmt->fetchAll();
    }

    // ==============================================================
    // CRÉATION / MODIFICATION / SUPPRESSION
    // ==============================================================

    /**
     * Poste un message dans le fil. L'admin répond à n'importe quelle réclamation ; l'utilisateur seulement à la sienne.
     * Une réclamation résolue est terminée : plus de nouveau message.
     */
    public function create(int $idReclamation, int $authorId, array $post): array
    {
        if ($msg = self::csrfMessage($post)) {
            return ['global' => $msg];
        }
        $isAdmin = AuthController::hasRole('admin');
        $rec = $isAdmin
            ? $this->reclamations->find($idReclamation)
            : $this->reclamations->findForUser($idReclamation, $authorId); // un client ne peut écrire que dans SA réclamation
        if ($rec === null) {
            return ['global' => 'Réclamation introuvable.'];
        }
        if ($rec->isResolue()) {
            return ['global' => 'Cette réclamation est résolue : la conversation est terminée.'];
        }
        $errors = self::validateMessage($post);
        if ($errors) {
            return $errors;
        }
        $message = trim((string) $post['message']);

        try {
            $stmt = $this->db->prepare(
                'INSERT INTO reponse (id_reclamation, id_auteur, message) VALUES (:rec, :auteur, :message)'
            );
            $stmt->execute([':rec' => $idReclamation, ':auteur' => $authorId, ':message' => $message]);
        } catch (Throwable $e) {
            error_log('Erreur ajout réponse : ' . $e->getMessage());
            return ['global' => 'Une erreur technique est survenue. Réessayez.'];
        }

        if ($isAdmin) {
            // 1. Notification interne (point vert) pour l'utilisateur
            $this->notifications->notify(
                $rec->getIdUtilisateur(),
                'reponse',
                'Nouvelle réponse à votre réclamation « ' . $rec->getSujet() . ' »',
                'index.php?action=reclamation_detail&id=' . $idReclamation,
                $idReclamation
            );
            // 2. Mailing automatique (sans effet en mode démo ; un échec d'envoi n'empêche jamais la réponse)
            Mailer::sendReponseNotification($rec->getAuteurEmail(), $rec->getAuteurNom(), $idReclamation, $rec->getSujet(), $message);
        } else {
            // L'utilisateur écrit : alerte pour l'administrateur
            $this->notifications->notifyAdmins(
                'message',
                'Nouveau message de ' . $rec->getAuteurNom() . ' sur la réclamation #' . $idReclamation,
                'index.php?action=admin_reclamation_detail&id=' . $idReclamation,
                $idReclamation
            );
        }
        return [];
    }

    public function update(int $id, array $post): array
    {
        if ($msg = self::csrfMessage($post)) {
            return ['global' => $msg];
        }
        if (!AuthController::hasRole('admin')) {
            return ['global' => 'Action réservée à l’administrateur.'];
        }
        if ($this->find($id) === null) {
            return ['global' => 'Réponse introuvable.'];
        }
        $errors = self::validateMessage($post);
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare('UPDATE reponse SET message = :message WHERE id_reponse = :id');
        $stmt->execute([':message' => trim((string) $post['message']), ':id' => $id]);
        return [];
    }

    public function delete(int $id, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if (!AuthController::hasRole('admin')) {
            return 'Action réservée à l’administrateur.';
        }
        $stmt = $this->db->prepare('DELETE FROM reponse WHERE id_reponse = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() === 0 ? 'Réponse introuvable.' : null;
    }
}
