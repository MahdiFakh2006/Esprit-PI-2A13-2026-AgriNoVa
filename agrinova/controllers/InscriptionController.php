<?php
/**
 * controllers/InscriptionController.php
 * Module 6 – Formations agricoles : inscription, annulation, avis (agriculteur),
 * liste des inscrits et présences (administrateur, formateur).
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/InscriptionModel.php';

class InscriptionController
{
    public const STATUTS = ['inscrit' => 'Inscrit', 'present' => 'Présent', 'absent' => 'Absent', 'annule' => 'Annulé'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    /** Verrou de ligne pendant la transaction (MySQL / MariaDB). */
    private function lock(): string
    {
        return $this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql' ? ' FOR UPDATE' : '';
    }

    private const SELECT = "SELECT i.*, f.titre, f.theme, f.date_formation, f.support_cours, f.statut AS statut_formation,
            CONCAT(u.prenom, ' ', u.nom) AS nom_agriculteur, u.email
        FROM inscription i
        JOIN formation f ON i.id_formation = f.id_formation
        JOIN utilisateur u ON i.id_agriculteur = u.id_utilisateur";

    // ==============================================================
    // AGRICULTEUR : s'inscrire, annuler, donner un avis
    // ==============================================================

    /**
     * Inscription en un clic. Transaction + verrou sur la formation : deux agriculteurs
     * ne peuvent pas prendre la dernière place en même temps.
     */
    public function inscrire(int $formationId, int $agriculteurId, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('SELECT * FROM formation WHERE id_formation = :id' . $this->lock());
            $stmt->execute(['id' => $formationId]);
            $f = $stmt->fetch();
            $erreur = null;
            $existante = false;
            if (!$f || $f['statut'] !== 'validee') {
                $erreur = 'Cette formation n’est pas ouverte aux inscriptions.';
            } elseif (strtotime($f['date_formation']) <= time()) {
                $erreur = 'Cette formation a déjà eu lieu.';
            }
            if ($erreur === null) {
                $stmt = $this->db->prepare('SELECT * FROM inscription WHERE id_formation = :f AND id_agriculteur = :a');
                $stmt->execute(['f' => $formationId, 'a' => $agriculteurId]);
                $existante = $stmt->fetch();
                if ($existante && $existante['statut'] !== 'annule') {
                    $erreur = 'Vous êtes déjà inscrit à cette formation.';
                }
            }
            if ($erreur === null) {
                $stmt = $this->db->prepare("SELECT COUNT(*) FROM inscription WHERE id_formation = :f AND statut <> 'annule'");
                $stmt->execute(['f' => $formationId]);
                if ((int) $stmt->fetchColumn() >= (int) $f['places_max']) {
                    $erreur = 'Cette formation est complète.';
                }
            }
            if ($erreur !== null) {
                $this->db->rollBack();
                return $erreur;
            }
            if ($existante) {
                // Contrainte UNIQUE (formation, agriculteur) : on réactive l'inscription annulée
                $this->db->prepare("UPDATE inscription SET statut = 'inscrit', date_inscription = :d, note_avis = NULL
                                    WHERE id_inscription = :id")
                    ->execute(['d' => date('Y-m-d H:i:s'), 'id' => $existante['id_inscription']]);
            } else {
                $this->db->prepare('INSERT INTO inscription (id_formation, id_agriculteur) VALUES (:f, :a)')
                    ->execute(['f' => $formationId, 'a' => $agriculteurId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur inscription formation : ' . $e->getMessage());
            return 'Une erreur est survenue, l’inscription n’a pas été enregistrée.';
        }
        return null;
    }

    /** Annulation par l'agriculteur, seulement avant la date de la formation. */
    public function annuler(int $formationId, int $agriculteurId, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $inscription = $this->findPour($formationId, $agriculteurId);
        if ($inscription === null || $inscription->getStatut() === 'annule') {
            return 'Vous n’êtes pas inscrit à cette formation.';
        }
        if ($inscription->isFormationPassee() || $inscription->getStatut() !== 'inscrit') {
            return 'La formation a déjà eu lieu : l’inscription ne peut plus être annulée.';
        }
        $this->db->prepare("UPDATE inscription SET statut = 'annule' WHERE id_inscription = :id")
            ->execute(['id' => $inscription->getId()]);
        return null;
    }

    /** Avis de 1 à 5, une seule fois, après la formation. */
    public function donnerAvis(int $inscriptionId, int $agriculteurId, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $note = trim((string) ($post['note_avis'] ?? ''));
        if (!preg_match('/^[1-5]$/', $note)) {
            return 'La note doit être un entier entre 1 et 5.';
        }
        $inscription = $this->find($inscriptionId);
        if ($inscription === null || $inscription->getIdAgriculteur() !== $agriculteurId) {
            return 'Inscription introuvable.';
        }
        if (!$inscription->isFormationPassee()) {
            return 'Vous pourrez donner votre avis après la formation.';
        }
        if (!$inscription->peutDonnerAvis()) {
            return 'Vous ne pouvez pas (ou plus) noter cette formation.';
        }
        $this->db->prepare('UPDATE inscription SET note_avis = :n WHERE id_inscription = :id')
            ->execute(['n' => (int) $note, 'id' => $inscriptionId]);
        return null;
    }

    /** « Mes formations » : toutes les inscriptions de l'agriculteur connecté. */
    public function mesInscriptions(int $agriculteurId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE i.id_agriculteur = :id ORDER BY f.date_formation DESC');
        $stmt->execute(['id' => $agriculteurId]);
        return array_map([InscriptionModel::class, 'fromArray'], $stmt->fetchAll());
    }

    public function find(int $id): ?InscriptionModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE i.id_inscription = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? InscriptionModel::fromArray($row) : null;
    }

    private function findPour(int $formationId, int $agriculteurId): ?InscriptionModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE i.id_formation = :f AND i.id_agriculteur = :a');
        $stmt->execute(['f' => $formationId, 'a' => $agriculteurId]);
        $row = $stmt->fetch();
        return $row ? InscriptionModel::fromArray($row) : null;
    }

    // ==============================================================
    // ADMIN ET FORMATEUR : inscrits et présences
    // ==============================================================

    public function inscritsDe(int $formationId): array
    {
        $stmt = $this->db->prepare(self::SELECT . " WHERE i.id_formation = :id
            ORDER BY FIELD(i.statut, 'inscrit', 'present', 'absent', 'annule'), u.nom, u.prenom");
        $stmt->execute(['id' => $formationId]);
        return array_map([InscriptionModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Admin : marque présent ou absent, seulement le jour de la formation ou après. */
    public function marquerPresence(int $inscriptionId, string $statut, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        if (!in_array($statut, ['present', 'absent'], true)) {
            return 'Statut non autorisé.';
        }
        $inscription = $this->find($inscriptionId);
        if ($inscription === null) {
            return 'Inscription introuvable.';
        }
        if ($inscription->getStatut() === 'annule') {
            return 'Cet agriculteur s’est désinscrit.';
        }
        if (date('Y-m-d', strtotime($inscription->getDateFormation())) > date('Y-m-d')) {
            return 'La formation n’a pas encore eu lieu.';
        }
        $this->db->prepare('UPDATE inscription SET statut = :s WHERE id_inscription = :id')
            ->execute(['s' => $statut, 'id' => $inscriptionId]);
        return null;
    }
}
