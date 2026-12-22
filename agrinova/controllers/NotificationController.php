<?php
/**
 * controllers/NotificationController.php
 * MODULE 5 — Notifications internes (point vert tant qu'une notification n'est pas lue).
 *  - l'utilisateur est prévenu quand l'admin répond à sa réclamation ;
 *  - l'administrateur reçoit une ALERTE à chaque nouvelle réclamation ou nouveau message.
 * Les méthodes statiques servent aux gabarits (layouts) : elles ne font jamais planter une page,
 * même si la migration de la base n'a pas encore été exécutée.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/NotificationModel.php';

class NotificationController
{
    /** Types de notification (liste blanche) => libellé. */
    public const TYPES = [
        'nouvelle_reclamation' => 'Nouvelle réclamation',
        'reponse'              => 'Réponse du support',
        'message'              => 'Nouveau message',
        'resolue'              => 'Réclamation résolue',
        'evaluation'           => 'Évaluation reçue',
        'points'               => 'Points gagnés',
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // CRÉATION
    // ==============================================================

    /** Enregistre une notification pour un utilisateur. Ne lève jamais d'exception (une notification ratée ne doit pas bloquer l'action). */
    public function notify(int $userId, string $type, string $message, string $lien = '', ?int $idReclamation = null): void
    {
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO notification (id_destinataire, id_reclamation, type, message, lien)
                 VALUES (:u, :rec, :type, :message, :lien)'
            );
            $stmt->execute([
                ':u'       => $userId,
                ':rec'     => $idReclamation,
                ':type'    => $type,
                ':message' => mb_substr($message, 0, 255),
                ':lien'    => mb_substr($lien, 0, 255),
            ]);
        } catch (Throwable $e) {
            error_log('Notification impossible : ' . $e->getMessage());
        }
    }

    /** ALERTE ADMIN : une notification pour chaque administrateur actif. */
    public function notifyAdmins(string $type, string $message, string $lien = '', ?int $idReclamation = null): void
    {
        try {
            $ids = $this->db->query(
                "SELECT u.id_utilisateur FROM utilisateur u
                 JOIN role r ON r.id_role = u.id_role
                 WHERE r.libelle = 'admin' AND u.statut = 'actif'"
            )->fetchAll(PDO::FETCH_COLUMN);
        } catch (Throwable $e) {
            error_log('Liste des admins impossible : ' . $e->getMessage());
            return;
        }
        foreach ($ids as $id) {
            $this->notify((int) $id, $type, $message, $lien, $idReclamation);
        }
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    /** Nombre de notifications non lues (utilisé par les gabarits : jamais d'exception). */
    public static function unreadCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            $stmt = Database::getConnexion()->prepare(
                'SELECT COUNT(*) FROM notification WHERE id_destinataire = :u AND lu = 0'
            );
            $stmt->execute([':u' => $userId]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /** Nombre de notifications non lues d'un type donné (ex : alertes « nouvelle réclamation » de l'administrateur). */
    public static function unreadCountByType(int $userId, string $type): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            $stmt = Database::getConnexion()->prepare(
                'SELECT COUNT(*) FROM notification WHERE id_destinataire = :u AND lu = 0 AND type = :t'
            );
            $stmt->execute([':u' => $userId, ':t' => $type]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    /** @return NotificationModel[] les plus récentes d'abord */
    public function listFor(int $userId, int $limit = 50): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notification WHERE id_destinataire = :u
             ORDER BY date_creation DESC, id_notification DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([':u' => $userId]);
        return array_map([NotificationModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** @return NotificationModel[] les non lues, pour l'alerte instantanée (toast) */
    public function latestUnread(int $userId, int $limit = 3): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM notification WHERE id_destinataire = :u AND lu = 0
             ORDER BY date_creation DESC, id_notification DESC LIMIT ' . (int) $limit
        );
        $stmt->execute([':u' => $userId]);
        return array_map([NotificationModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Identifiants des réclamations ayant au moins une notification non lue (point vert dans les listes). */
    /** Nombre de conversations avec le support (réclamations) qui ont une nouveauté non lue : badge « Messagerie ». */
    public static function unreadConversationCount(int $userId): int
    {
        if ($userId <= 0) {
            return 0;
        }
        try {
            $stmt = Database::getConnexion()->prepare(
                'SELECT COUNT(DISTINCT id_reclamation) FROM notification
                 WHERE id_destinataire = :u AND lu = 0 AND id_reclamation IS NOT NULL'
            );
            $stmt->execute([':u' => $userId]);
            return (int) $stmt->fetchColumn();
        } catch (Throwable $e) {
            return 0;
        }
    }

    public function unreadReclamationIds(int $userId): array
    {
        try {
            $stmt = $this->db->prepare(
                'SELECT DISTINCT id_reclamation FROM notification
                 WHERE id_destinataire = :u AND lu = 0 AND id_reclamation IS NOT NULL'
            );
            $stmt->execute([':u' => $userId]);
            return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {
            return [];
        }
    }

    public function find(int $id, int $userId): ?NotificationModel
    {
        $stmt = $this->db->prepare('SELECT * FROM notification WHERE id_notification = :id AND id_destinataire = :u');
        $stmt->execute([':id' => $id, ':u' => $userId]);
        $row = $stmt->fetch();
        return $row ? NotificationModel::fromArray($row) : null;
    }

    // ==============================================================
    // MARQUER COMME LU
    // ==============================================================

    public function markRead(int $id, int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE notification SET lu = 1 WHERE id_notification = :id AND id_destinataire = :u');
        $stmt->execute([':id' => $id, ':u' => $userId]);
    }

    /** Ouvrir une réclamation lit automatiquement ses notifications (le point vert disparaît). */
    public function markReadForReclamation(int $userId, int $idReclamation): void
    {
        try {
            $stmt = $this->db->prepare(
                'UPDATE notification SET lu = 1 WHERE id_destinataire = :u AND id_reclamation = :rec AND lu = 0'
            );
            $stmt->execute([':u' => $userId, ':rec' => $idReclamation]);
        } catch (Throwable $e) {
            error_log('Lecture des notifications impossible : ' . $e->getMessage());
        }
    }

    /** Tout marquer comme lu (POST + CSRF). Renvoie un message d'erreur ou null. */
    public function markAllRead(int $userId, array $post): ?string
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        }
        $stmt = $this->db->prepare('UPDATE notification SET lu = 1 WHERE id_destinataire = :u AND lu = 0');
        $stmt->execute([':u' => $userId]);
        return null;
    }

    /**
     * Le lien d'une notification est écrit par l'application, mais on le revalide avant toute redirection
     * (jamais de redirection vers un site extérieur).
     */
    public static function safeLink(string $lien): string
    {
        return str_starts_with($lien, 'index.php?action=') ? $lien : 'index.php?action=notifications';
    }
}
