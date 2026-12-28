<?php
/**
 * controllers/ReclamationController.php
 * MODULE 5 — Réclamations et support.
 * Toute la logique de l'entité Reclamation : requêtes SQL préparées, validation,
 * règles métier (états, priorités, SLA, points, propriété des réclamations), IA, PDF, statistiques du Back Office.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/NotificationController.php';
require_once __DIR__ . '/AiService.php';
require_once __DIR__ . '/../models/ReclamationModel.php';
require_once __DIR__ . '/../models/ReponseModel.php';
require_once __DIR__ . '/../models/EvaluationModel.php';

class ReclamationController
{
    public const PER_PAGE = 8;

    /** Catégories autorisées (liste blanche) : clé stockée en base => libellé affiché. */
    public const CATEGORIES = [
        'commande'   => 'Commande',
        'location'   => 'Location',
        'diagnostic' => 'Diagnostic IA',
        'formation'  => 'Formation',
        'parrainage' => 'Parrainage',
    ];

    /**
     * Deux états seulement : en cours → résolue.
     * (« ouverte » et « clôturée » ont été supprimées : elles faisaient doublon avec « en cours » et « résolue ».)
     */
    public const STATUTS = [
        'en_cours' => 'En cours',
        'resolue'  => 'Résolue',
    ];

    /** Gestion des urgences : niveaux de priorité (du plus important au moins important). */
    public const PRIORITES = [
        'urgente' => 'Urgente',
        'moyenne' => 'Moyenne',
        'faible'  => 'Faible',
    ];

    /** SLA : délai maximum de traitement (en heures) selon la priorité. */
    public const SLA_HEURES = [
        'urgente' => 24,
        'moyenne' => 72,
        'faible'  => 168,
    ];

    /** Récompenses : points gagnés par une réclamation pertinente et validée, selon sa priorité. */
    public const POINTS = [
        'urgente' => 20,
        'moyenne' => 10,
        'faible'  => 5,
    ];

    public const SUJET_MIN = 5;
    public const SUJET_MAX = 150;
    public const DESC_MIN  = 20;
    public const DESC_MAX  = 2000;

    /** Tris autorisés pour la liste du Back Office (liste blanche : jamais de colonne venant de l'URL). */
    private const SORTS = [
        'recent'   => 'r.date_creation DESC, r.id_reclamation DESC',
        'ancien'   => 'r.date_creation ASC, r.id_reclamation ASC',
        'priorite' => "FIELD(r.priorite, 'urgente', 'moyenne', 'faible'), r.date_creation ASC",
        'delai'    => 'r.date_limite ASC, r.id_reclamation ASC',
        'statut'   => "FIELD(r.statut, 'en_cours', 'resolue'), r.date_creation ASC",
    ];

    /**
     * Jointure Reclamation 1 — N Reponse (+ auteur) :
     *  - nb_rep       = tous les messages du fil ;
     *  - nb_rep_admin = les réponses de quelqu'un d'autre que l'auteur de la réclamation (donc l'administrateur) ;
     *  - note_eval    = la note de satisfaction (si l'utilisateur a évalué).
     */
    private const SELECT = "SELECT r.*, CONCAT(u.prenom, ' ', u.nom) AS auteur_nom, u.email AS auteur_email,
                                   COUNT(p.id_reponse) AS nb_rep,
                                   COALESCE(SUM(p.id_auteur <> r.id_utilisateur), 0) AS nb_rep_admin,
                                   (SELECT ev.note FROM evaluation ev WHERE ev.id_reclamation = r.id_reclamation) AS note_eval
                            FROM reclamation r
                            JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
                            LEFT JOIN reponse p ON p.id_reclamation = r.id_reclamation";
    private const GROUP = ' GROUP BY r.id_reclamation, u.id_utilisateur';

    private PDO $db;
    private NotificationController $notifications;

    public function __construct()
    {
        $this->db = Database::getConnexion();
        $this->notifications = new NotificationController();
    }

    // ==============================================================
    // OUTILS (libellés, droits de modification, SLA, formatage)
    // ==============================================================

    public static function categorieLabel(string $cle): string
    {
        return self::CATEGORIES[$cle] ?? ucfirst($cle);
    }

    public static function statutLabel(string $cle): string
    {
        return self::STATUTS[$cle] ?? ucfirst($cle);
    }

    public static function prioriteLabel(string $cle): string
    {
        return self::PRIORITES[$cle] ?? ucfirst($cle);
    }

    public static function sentimentLabel(?string $cle): string
    {
        return ['positif' => 'Positif', 'neutre' => 'Neutre', 'negatif' => 'Négatif'][(string) $cle] ?? '—';
    }

    /** Un client ne peut modifier / supprimer sa réclamation que tant qu'elle est en cours et que l'admin n'a pas répondu. */
    public static function isEditable(ReclamationModel $rec): bool
    {
        return $rec->getStatut() === 'en_cours' && $rec->getNbReponsesAdmin() === 0;
    }

    /** États vers lesquels l'admin peut faire avancer la réclamation (jamais en arrière). */
    public static function nextStatuts(string $current): array
    {
        $order = array_keys(self::STATUTS);
        $pos = array_search($current, $order, true);
        if ($pos === false) {
            return [];
        }
        return array_slice($order, $pos + 1);
    }

    /** Durée lisible à partir d'un nombre de minutes (ex : « 3,5 h »). */
    public static function formatDelay(?float $minutes): string
    {
        if ($minutes === null) {
            return '—';
        }
        if ($minutes < 60) {
            return (int) round($minutes) . ' min';
        }
        if ($minutes < 1440) {
            return number_format($minutes / 60, 1, ',', '') . ' h';
        }
        return number_format($minutes / 1440, 1, ',', '') . ' j';
    }

    /** SLA : état lisible d'une réclamation => ['class' => classe CSS, 'label' => texte]. */
    public static function slaInfo(ReclamationModel $r): array
    {
        $limite = $r->getDateLimite() !== null ? strtotime($r->getDateLimite()) : false;
        if ($limite === false) {
            return ['class' => 'sla-none', 'label' => '—'];
        }
        if ($r->isResolue()) {
            return $r->isResolueEnRetard()
                ? ['class' => 'sla-late', 'label' => 'Résolue en retard']
                : ['class' => 'sla-ok', 'label' => 'Résolue dans les délais'];
        }
        $diff = ($limite - time()) / 60; // minutes restantes (négatif = dépassé)
        return $diff >= 0
            ? ['class' => 'sla-ok', 'label' => 'Reste ' . self::formatDelay($diff)]
            : ['class' => 'sla-late', 'label' => 'Dépassé de ' . self::formatDelay(-$diff)];
    }

    public static function formatDate(?string $date, bool $withTime = true): string
    {
        $t = $date !== null && $date !== '' ? strtotime($date) : false;
        return $t === false ? '—' : date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $t);
    }

    private static function csrfMessage(array $post): ?string
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null)
            ? null
            : 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
    }

    // ==============================================================
    // VALIDATION CÔTÉ SERVEUR (miroir des règles data-rules du JavaScript)
    // ==============================================================

    private static function validate(array $post): array
    {
        $errors = [];
        $sujet       = trim((string) ($post['sujet'] ?? ''));
        $categorie   = (string) ($post['categorie'] ?? '');
        $description = trim((string) ($post['description'] ?? ''));
        $naissance   = trim((string) ($post['date_naissance'] ?? ''));

        if ($e = Validator::required($sujet, 'Sujet')) {
            $errors['sujet'] = $e;
        } elseif (mb_strlen($sujet) < self::SUJET_MIN || mb_strlen($sujet) > self::SUJET_MAX) {
            $errors['sujet'] = 'Le sujet doit contenir entre ' . self::SUJET_MIN . ' et ' . self::SUJET_MAX . ' caractères.';
        }

        if ($categorie === '') {
            $errors['categorie'] = 'Veuillez choisir une catégorie.';
        } elseif ($e = Validator::inList($categorie, array_keys(self::CATEGORIES), 'Catégorie')) {
            $errors['categorie'] = $e;
        }

        if ($e = Validator::required($description, 'Description')) {
            $errors['description'] = $e;
        } elseif (mb_strlen($description) < self::DESC_MIN) {
            $errors['description'] = 'La description doit contenir au moins ' . self::DESC_MIN . ' caractères.';
        } elseif (mb_strlen($description) > self::DESC_MAX) {
            $errors['description'] = 'La description ne doit pas dépasser ' . self::DESC_MAX . ' caractères.';
        }

        // Date de naissance : facultative (sert uniquement à la statistique par tranche d'âge)
        if ($naissance !== '') {
            $d = DateTime::createFromFormat('!Y-m-d', $naissance);
            if ($d === false || $d->format('Y-m-d') !== $naissance) {
                $errors['date_naissance'] = 'Date de naissance invalide.';
            } else {
                $age = (int) $d->diff(new DateTime('today'))->format('%r%y');
                if ($d > new DateTime('today') || $age < 10 || $age > 110) {
                    $errors['date_naissance'] = 'La date de naissance doit correspondre à un âge compris entre 10 et 110 ans.';
                }
            }
        }

        return $errors;
    }

    // ==============================================================
    // LECTURE (READ)
    // ==============================================================

    /** Une réclamation (n'importe laquelle) — réservé au Back Office. */
    public function find(int $id): ?ReclamationModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE r.id_reclamation = :id' . self::GROUP);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? ReclamationModel::fromArray($row) : null;
    }

    /** Une réclamation, SEULEMENT si elle appartient à l'utilisateur (sinon null). */
    public function findForUser(int $id, int $userId): ?ReclamationModel
    {
        $stmt = $this->db->prepare(
            self::SELECT . ' WHERE r.id_reclamation = :id AND r.id_utilisateur = :u' . self::GROUP
        );
        $stmt->execute([':id' => $id, ':u' => $userId]);
        $row = $stmt->fetch();
        return $row ? ReclamationModel::fromArray($row) : null;
    }

    /** Date de naissance enregistrée de l'utilisateur (« AAAA-MM-JJ » ou chaîne vide). */
    public function birthDate(int $userId): string
    {
        $stmt = $this->db->prepare('SELECT date_naissance FROM utilisateur WHERE id_utilisateur = :u');
        $stmt->execute([':u' => $userId]);
        return (string) ($stmt->fetchColumn() ?: '');
    }

    /** « Mes réclamations » : uniquement celles de l'utilisateur connecté, filtre par état + pagination. */
    public function listForUser(int $userId, array $query): array
    {
        $statut = (string) ($query['statut'] ?? '');
        if (!isset(self::STATUTS[$statut])) {
            $statut = '';
        }
        $page = max(1, (int) ($query['page'] ?? 1));

        $where = 'WHERE r.id_utilisateur = :u';
        $params = [':u' => $userId];
        if ($statut !== '') {
            $where .= ' AND r.statut = :statut';
            $params[':statut'] = $statut;
        }

        $count = $this->db->prepare("SELECT COUNT(*) FROM reclamation r $where");
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            self::SELECT . " $where" . self::GROUP
            . ' ORDER BY r.date_creation DESC, r.id_reclamation DESC'
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);

        return [
            'items'  => array_map([ReclamationModel::class, 'fromArray'], $stmt->fetchAll()),
            'total'  => $total,
            'page'   => $page,
            'pages'  => $pages,
            'statut' => $statut,
        ];
    }

    /** Back Office : liste filtrée par état, priorité, catégorie et SLA, avec recherche, tri et pagination. */
    public function search(array $query): array
    {
        $q         = trim((string) ($query['q'] ?? ''));
        $statut    = (string) ($query['statut'] ?? '');
        $categorie = (string) ($query['categorie'] ?? '');
        $priorite  = (string) ($query['priorite'] ?? '');
        $sla       = (string) ($query['sla'] ?? '');
        $sort      = (string) ($query['sort'] ?? 'recent');
        $page      = max(1, (int) ($query['page'] ?? 1));

        if (!isset(self::STATUTS[$statut])) {
            $statut = '';
        }
        if (!isset(self::CATEGORIES[$categorie])) {
            $categorie = '';
        }
        if (!isset(self::PRIORITES[$priorite])) {
            $priorite = '';
        }
        if ($sla !== 'depasse') {
            $sla = '';
        }
        if (!isset(self::SORTS[$sort])) {
            $sort = 'recent';
        }

        $where = [];
        $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            // Un nom de paramètre par occurrence (obligatoire avec les vraies requêtes préparées)
            $where[] = '(r.sujet LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3 OR u.email LIKE :q4)';
            $params += [':q1' => $like, ':q2' => $like, ':q3' => $like, ':q4' => $like];
        }
        if ($statut !== '') {
            $where[] = 'r.statut = :statut';
            $params[':statut'] = $statut;
        }
        if ($categorie !== '') {
            $where[] = 'r.categorie = :categorie';
            $params[':categorie'] = $categorie;
        }
        if ($priorite !== '') {
            $where[] = 'r.priorite = :priorite';
            $params[':priorite'] = $priorite;
        }
        if ($sla === 'depasse') {
            $where[] = "r.statut = 'en_cours' AND r.date_limite < NOW()";
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare(
            'SELECT COUNT(*) FROM reclamation r JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur' . $whereSql
        );
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $offset = ($page - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            self::SELECT . $whereSql . self::GROUP
            . ' ORDER BY ' . self::SORTS[$sort]
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (int) $offset
        );
        $stmt->execute($params);

        return [
            'items'     => array_map([ReclamationModel::class, 'fromArray'], $stmt->fetchAll()),
            'total'     => $total,
            'page'      => $page,
            'pages'     => $pages,
            'q'         => $q,
            'statut'    => $statut,
            'categorie' => $categorie,
            'priorite'  => $priorite,
            'sla'       => $sla,
            'sort'      => $sort,
        ];
    }

    // ==============================================================
    // CRÉATION / MODIFICATION / SUPPRESSION (CREATE, UPDATE, DELETE)
    // ==============================================================

    /** Dépose une réclamation. Renvoie un tableau d'erreurs (vide si tout est bon). L'admin reçoit une alerte. */
    public function create(int $userId, array $post): array
    {
        if ($msg = self::csrfMessage($post)) {
            return ['global' => $msg];
        }
        $errors = self::validate($post);
        if ($errors) {
            return $errors;
        }

        $sujet = trim((string) $post['sujet']);
        $description = trim((string) $post['description']);
        $naissance = trim((string) ($post['date_naissance'] ?? ''));
        $heures = (int) self::SLA_HEURES['moyenne']; // priorité par défaut : l'admin l'ajustera

        try {
            $this->db->beginTransaction();
            $stmt = $this->db->prepare(
                "INSERT INTO reclamation (id_utilisateur, sujet, categorie, description, statut, priorite, date_limite, langue_origine)
                 VALUES (:u, :sujet, :categorie, :description, 'en_cours', 'moyenne', DATE_ADD(NOW(), INTERVAL $heures HOUR), :langue)"
            );
            $stmt->execute([
                ':u'           => $userId,
                ':sujet'       => $sujet,
                ':categorie'   => (string) $post['categorie'],
                ':description' => $description,
                ':langue'      => AiService::detectLanguage($sujet . ' ' . $description),
            ]);
            $newId = (int) $this->db->lastInsertId();
            if ($naissance !== '') {
                $up = $this->db->prepare('UPDATE utilisateur SET date_naissance = :d WHERE id_utilisateur = :u');
                $up->execute([':d' => $naissance, ':u' => $userId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            error_log('Erreur dépôt réclamation : ' . $e->getMessage());
            return ['global' => 'Une erreur technique est survenue. Réessayez.'];
        }

        // ALERTE pour l'administrateur : nouvelle réclamation reçue
        $auteur = (string) ($_SESSION['user_name'] ?? 'Un utilisateur');
        $this->notifications->notifyAdmins(
            'nouvelle_reclamation',
            'Nouvelle réclamation de ' . $auteur . ' : « ' . $sujet . ' »',
            'index.php?action=admin_reclamation_detail&id=' . $newId,
            $newId
        );
        return [];
    }

    /** Modifie SA réclamation (seulement tant qu'elle est « en cours » et sans réponse de l'admin). */
    public function update(int $id, int $userId, array $post): array
    {
        if ($msg = self::csrfMessage($post)) {
            return ['global' => $msg];
        }
        $rec = $this->findForUser($id, $userId);
        if ($rec === null || !self::isEditable($rec)) {
            return ['global' => 'Cette réclamation ne peut plus être modifiée.'];
        }
        $errors = self::validate($post);
        if ($errors) {
            return $errors;
        }

        $sujet = trim((string) $post['sujet']);
        $description = trim((string) $post['description']);
        $naissance = trim((string) ($post['date_naissance'] ?? ''));

        $stmt = $this->db->prepare(
            "UPDATE reclamation
             SET sujet = :sujet, categorie = :categorie, description = :description, langue_origine = :langue
             WHERE id_reclamation = :id AND id_utilisateur = :u AND statut = 'en_cours'"
        );
        $stmt->execute([
            ':sujet'       => $sujet,
            ':categorie'   => (string) $post['categorie'],
            ':description' => $description,
            ':langue'      => AiService::detectLanguage($sujet . ' ' . $description),
            ':id'          => $id,
            ':u'           => $userId,
        ]);
        // Le texte a changé : les anciennes traductions et l'ancienne analyse IA ne sont plus valables
        $this->db->prepare('DELETE FROM reclamation_traduction WHERE id_reclamation = :id')->execute([':id' => $id]);
        $this->db->prepare(
            'UPDATE reclamation SET ia_resume = NULL, ia_sentiment = NULL, ia_priorite = NULL, ia_reponse = NULL, ia_mode = NULL, ia_date = NULL
             WHERE id_reclamation = :id'
        )->execute([':id' => $id]);

        if ($naissance !== '') {
            $up = $this->db->prepare('UPDATE utilisateur SET date_naissance = :d WHERE id_utilisateur = :u');
            $up->execute([':d' => $naissance, ':u' => $userId]);
        }
        return [];
    }

    /** Supprime une réclamation. Client : la sienne et seulement si éditable. Admin : n'importe laquelle. */
    public function delete(int $id, int $userId, array $post, bool $asAdmin = false): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if ($asAdmin) {
            if (!AuthController::hasRole('admin')) {
                return 'Action réservée à l’administrateur.';
            }
            $stmt = $this->db->prepare('DELETE FROM reclamation WHERE id_reclamation = :id'); // réponses, évaluation, traductions : cascade
            $stmt->execute([':id' => $id]);
            return $stmt->rowCount() === 0 ? 'Réclamation introuvable.' : null;
        }

        $rec = $this->findForUser($id, $userId);
        if ($rec === null) {
            return 'Réclamation introuvable.';
        }
        if (!self::isEditable($rec)) {
            return 'Une réclamation déjà traitée ne peut plus être supprimée.';
        }
        $stmt = $this->db->prepare('DELETE FROM reclamation WHERE id_reclamation = :id AND id_utilisateur = :u');
        $stmt->execute([':id' => $id, ':u' => $userId]);
        return null;
    }

    // ==============================================================
    // RÈGLES MÉTIER (Back Office) : état, priorité, points
    // ==============================================================

    /** Passe la réclamation de « en cours » à « résolue » (jamais en arrière) et prévient l'utilisateur. */
    public function changeStatus(int $id, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if (!AuthController::hasRole('admin')) {
            return 'Action réservée à l’administrateur.';
        }
        $new = (string) ($post['statut'] ?? '');
        if (!isset(self::STATUTS[$new])) {
            return 'Statut non autorisé.';
        }
        $rec = $this->find($id);
        if ($rec === null) {
            return 'Réclamation introuvable.';
        }
        if (!in_array($new, self::nextStatuts($rec->getStatut()), true)) {
            return 'Le statut ne peut avancer que dans l’ordre : en cours → résolue.';
        }
        // date_resolution alimente le calcul du taux de respect des délais (SLA)
        $stmt = $this->db->prepare(
            "UPDATE reclamation SET statut = :statut, date_resolution = NOW() WHERE id_reclamation = :id AND statut = 'en_cours'"
        );
        $stmt->execute([':statut' => $new, ':id' => $id]);

        $this->notifications->notify(
            $rec->getIdUtilisateur(),
            'resolue',
            'Votre réclamation « ' . $rec->getSujet() . ' » est résolue. Donnez votre avis !',
            'index.php?action=reclamation_detail&id=' . $id,
            $id
        );
        return null;
    }

    /** Gestion des urgences : l'admin attribue une priorité, la date limite (SLA) est recalculée depuis la création. */
    public function changePriority(int $id, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if (!AuthController::hasRole('admin')) {
            return 'Action réservée à l’administrateur.';
        }
        $priorite = (string) ($post['priorite'] ?? '');
        if (!isset(self::PRIORITES[$priorite])) {
            return 'Priorité non autorisée.';
        }
        $rec = $this->find($id);
        if ($rec === null) {
            return 'Réclamation introuvable.';
        }
        if ($rec->isResolue()) {
            return 'La priorité d’une réclamation résolue ne peut plus être modifiée.';
        }
        $heures = (int) self::SLA_HEURES[$priorite];
        $stmt = $this->db->prepare(
            "UPDATE reclamation SET priorite = :p, date_limite = DATE_ADD(date_creation, INTERVAL $heures HOUR)
             WHERE id_reclamation = :id AND statut = 'en_cours'"
        );
        $stmt->execute([':p' => $priorite, ':id' => $id]);
        return null;
    }

    /**
     * Récompenses : l'admin valide une réclamation comme « pertinente » (points selon la priorité) ou retire la validation.
     * $action : 'valider' | 'retirer'.
     */
    public function validatePoints(int $id, string $action, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if (!AuthController::hasRole('admin')) {
            return 'Action réservée à l’administrateur.';
        }
        $rec = $this->find($id);
        if ($rec === null) {
            return 'Réclamation introuvable.';
        }

        if ($action === 'retirer') {
            $stmt = $this->db->prepare('UPDATE reclamation SET points_attribues = 0 WHERE id_reclamation = :id');
            $stmt->execute([':id' => $id]);
            return null;
        }
        if ($action !== 'valider') {
            return 'Action non autorisée.';
        }
        if ($rec->getPointsAttribues() > 0) {
            return 'Cette réclamation a déjà été validée.';
        }
        $points = (int) (self::POINTS[$rec->getPriorite()] ?? self::POINTS['moyenne']);
        $stmt = $this->db->prepare('UPDATE reclamation SET points_attribues = :p WHERE id_reclamation = :id AND points_attribues = 0');
        $stmt->execute([':p' => $points, ':id' => $id]);

        $this->notifications->notify(
            $rec->getIdUtilisateur(),
            'points',
            'Votre réclamation « ' . $rec->getSujet() . ' » a été validée comme pertinente : +' . $points . ' points',
            'index.php?action=classement',
            $id
        );
        return null;
    }

    // ==============================================================
    // INTELLIGENCE ARTIFICIELLE (Back Office)
    // ==============================================================

    /** Bouton « Analyser avec l'IA » : résumé, sentiment, priorité suggérée, brouillon de réponse. */
    public function analyse(int $id, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if (!AuthController::hasRole('admin')) {
            return 'Action réservée à l’administrateur.';
        }
        $rec = $this->find($id);
        if ($rec === null) {
            return 'Réclamation introuvable.';
        }
        $result = AiService::analyse($rec->getSujet(), $rec->getDescription(), $rec->getAuteurNom(), $rec->getLangueOrigine());

        $stmt = $this->db->prepare(
            'UPDATE reclamation
             SET ia_resume = :resume, ia_sentiment = :sentiment, ia_priorite = :priorite, ia_reponse = :reponse,
                 ia_mode = :mode, ia_date = NOW()
             WHERE id_reclamation = :id'
        );
        $stmt->execute([
            ':resume'    => $result['resume'],
            ':sentiment' => $result['sentiment'],
            ':priorite'  => $result['priorite'],
            ':reponse'   => $result['reponse'],
            ':mode'      => $result['mode'],
            ':id'        => $id,
        ]);
        return null;
    }

    /** Traductions déjà faites d'une réclamation : ['fr' => ['sujet', 'description', 'mode'], 'ar' => …]. */
    public function translations(int $id): array
    {
        $stmt = $this->db->prepare('SELECT langue, sujet, description, mode FROM reclamation_traduction WHERE id_reclamation = :id');
        $stmt->execute([':id' => $id]);
        $out = [];
        foreach ($stmt->fetchAll() as $row) {
            $out[$row['langue']] = $row;
        }
        return $out;
    }

    /** Traduction automatique de la réclamation en français ou en arabe (résultat mis en cache). */
    public function translate(int $id, string $langue, array $post): ?string
    {
        if ($msg = self::csrfMessage($post)) {
            return $msg;
        }
        if (!AuthController::hasRole('admin')) {
            return 'Action réservée à l’administrateur.';
        }
        if (!isset(AiService::LANGUES[$langue])) {
            return 'Langue non autorisée.';
        }
        $rec = $this->find($id);
        if ($rec === null) {
            return 'Réclamation introuvable.';
        }
        if ($rec->getLangueOrigine() === $langue) {
            return 'Cette réclamation est déjà rédigée dans cette langue.';
        }
        $tr = AiService::translate($rec->getSujet(), $rec->getDescription(), $rec->getLangueOrigine(), $langue);
        if ($tr === null) {
            return 'La traduction a échoué. Vérifiez la connexion Internet ou la clé d’API (config/ai.php), puis réessayez.';
        }
        $stmt = $this->db->prepare(
            'INSERT INTO reclamation_traduction (id_reclamation, langue, sujet, description, mode)
             VALUES (:id, :langue, :sujet, :description, :mode)
             ON DUPLICATE KEY UPDATE sujet = VALUES(sujet), description = VALUES(description), mode = VALUES(mode), date_creation = NOW()'
        );
        $stmt->execute([
            ':id'          => $id,
            ':langue'      => $langue,
            ':sujet'       => mb_substr($tr['sujet'], 0, 400),
            ':description' => $tr['description'],
            ':mode'        => $tr['mode'],
        ]);
        return null;
    }

    // ==============================================================
    // TÉLÉCHARGEMENT PDF
    // ==============================================================

    /** Génère le PDF d'une réclamation (fil d'échanges et évaluation inclus). Renvoie le contenu binaire.
     *  Charte commune des PDF AgriNoVa (controllers/PdfCharte.php) : bandeau, pastilles, bulles d'échanges, pages numérotées. */
    public function buildPdf(ReclamationModel $rec, array $reponses, ?EvaluationModel $eval, bool $forAdmin = false): string
    {
        require_once __DIR__ . '/PdfCharte.php';
        $t = [PdfCharte::class, 't'];
        $pdf = PdfCharte::nouveauPdf();
        $pdf->SetTitle($t('Réclamation n° ' . $rec->getId()));
        $pdf->SetAuthor('AgriNoVa');
        $pdf->SetMargins(15, 26, 15);
        $pdf->SetAutoPageBreak(false);           // les sauts de page sont gérés bloc par bloc (bulles)
        PdfCharte::piedDePage($pdf, 'AgriNoVa · Réclamations et support · document généré le ' . date('d/m/Y à H:i'));
        $pdf->AddPage();
        $limite = 276.0;
        $suite = 'Réclamation n° ' . $rec->getId();
        $y = PdfCharte::bandeau($pdf, 'Réclamation', 'N° ' . $rec->getId(), 'Réclamations et support') + 10;
        $place = function (float $h) use ($pdf, &$y, $limite, $suite): void {
            if ($y + $h > $limite) {
                $pdf->AddPage();
                $y = PdfCharte::enTeteSuite($pdf, $suite);
            }
        };

        // ---------- Pastilles + sujet ----------
        $resolue = $rec->isResolue();
        $x = 15;
        $x += PdfCharte::pastille($pdf, $x, $y, self::statutLabel($rec->getStatut()),
            $resolue ? PdfCharte::MENTHE_PALE : [253, 239, 214], $resolue ? PdfCharte::VERT : PdfCharte::AMBRE) + 3;
        $x += PdfCharte::pastille($pdf, $x, $y, self::categorieLabel($rec->getCategorie()), PdfCharte::CREME, PdfCharte::TEXTE2) + 3;
        if ($forAdmin) {
            [$pf, $pe] = match ($rec->getPriorite()) {
                'urgente' => [[252, 228, 225], PdfCharte::ROUGE],
                'moyenne' => [[253, 239, 214], PdfCharte::AMBRE],
                default   => [PdfCharte::CREME, PdfCharte::TEXTE2],
            };
            PdfCharte::pastille($pdf, $x, $y, 'Priorité ' . strtolower(self::prioriteLabel($rec->getPriorite())), $pf, $pe);
        }
        $y += 9;
        $pdf->SetFont('Helvetica', 'B', 16);
        $pdf->SetTextColor(...PdfCharte::ENCRE);
        foreach ($pdf->WrapText(180, $t($rec->getSujet())) as $ligne) {
            $pdf->SetXY(15, $y);
            $pdf->Cell(180, 7.5, $ligne, 0, 0);
            $y += 7.5;
        }
        $y += 5;

        // ---------- Informations ----------
        $infos = [['Déposée le', self::formatDate($rec->getDateCreation())],
                  ['Auteur', $rec->getAuteurNom()]];
        if ($forAdmin) {
            $infos[] = ['E-mail', $rec->getAuteurEmail()];
            $infos[] = ['Date limite (SLA)', self::formatDate($rec->getDateLimite())];
            $infos[] = ['Délai', self::slaInfo($rec)['label']];
        }
        if ($resolue) {
            $infos[] = ['Résolue le', self::formatDate($rec->getDateResolution())];
        }
        $parLigne = 3;
        $largeur = (180 - ($parLigne - 1) * 4) / $parLigne;
        foreach (array_chunk($infos, $parLigne) as $groupe) {
            $place(19);
            foreach ($groupe as $k => [$label, $valeur]) {
                $cx = 15 + $k * ($largeur + 4);
                $pdf->SetFillColor(...PdfCharte::PAPIER);
                $pdf->SetDrawColor(...PdfCharte::LIGNE);
                $pdf->SetLineWidth(0.3);
                $pdf->RoundedRect($cx, $y, $largeur, 16, 3, 'FD');
                $pdf->SetFont('Helvetica', 'B', 6.8);
                $pdf->SetTextColor(...PdfCharte::GRIS);
                $pdf->SetXY($cx + 3, $y + 2.5);
                $pdf->Cell($largeur - 6, 4, $t(PdfCharte::maj($label)), 0, 0);
                $pdf->SetFont('Helvetica', 'B', 9);
                $pdf->SetTextColor(...PdfCharte::ENCRE);
                $v = $t($valeur);
                while ($pdf->GetStringWidth($v) > $largeur - 7 && strlen($v) > 4) {
                    $v = substr($v, 0, -4) . '...';
                }
                $pdf->SetXY($cx + 3, $y + 8);
                $pdf->Cell($largeur - 6, 5, $v, 0, 0);
            }
            $y += 20;
        }
        $y += 4;

        // Bloc de texte arrondi, coupé entre les pages si besoin. $fond, $bord, $x, $w, en-tête facultatif.
        $bloc = function (string $texte, array $fond, ?array $bord, float $bx, float $bw, ?string $entete = null, array $couleurEntete = PdfCharte::VERT)
                use ($pdf, $t, &$y, $place, $limite): void {
            $pdf->SetFont('Helvetica', '', 10);
            $lignes = $pdf->WrapText($bw - 10, $t($texte));
            $premier = true;
            while ($lignes) {
                $place(($entete !== null && $premier ? 6 : 0) + 6 + 5.2 * min(3, count($lignes)) + 4);
                $dispo = (int) floor(($limite - $y - 10 - ($entete !== null && $premier ? 6 : 0)) / 5.2);
                $morceau = array_splice($lignes, 0, max(1, $dispo));
                $h = 6 + 5.2 * count($morceau) + ($entete !== null && $premier ? 6 : 0);
                $pdf->SetFillColor(...$fond);
                if ($bord !== null) {
                    $pdf->SetDrawColor(...$bord);
                    $pdf->SetLineWidth(0.3);
                }
                $pdf->RoundedRect($bx, $y, $bw, $h, 4, $bord !== null ? 'FD' : 'F');
                $ty = $y + 3;
                if ($entete !== null && $premier) {
                    $pdf->SetFont('Helvetica', 'B', 8.3);
                    $pdf->SetTextColor(...$couleurEntete);
                    $pdf->SetXY($bx + 5, $ty);
                    $pdf->Cell($bw - 10, 5, $t($entete), 0, 0);
                    $ty += 6;
                }
                $pdf->SetFont('Helvetica', '', 10);
                $pdf->SetTextColor(...PdfCharte::ENCRE);
                foreach ($morceau as $ligne) {
                    $pdf->SetXY($bx + 5, $ty);
                    $pdf->Cell($bw - 10, 5.2, $ligne, 0, 0);
                    $ty += 5.2;
                }
                $y += $h + ($lignes ? 0 : 4);
                $premier = false;
            }
        };

        // ---------- Description ----------
        $place(20);
        PdfCharte::titreSection($pdf, $y, 'Description');
        $y += 9;
        $bloc($rec->getDescription() !== '' ? $rec->getDescription() : '—', PdfCharte::PAPIER, PdfCharte::LIGNE, 15, 180);
        $y += 4;

        // ---------- Échanges (bulles) ----------
        $place(20);
        PdfCharte::titreSection($pdf, $y, 'Échanges avec le support (' . count($reponses) . ')');
        $y += 9;
        if (!$reponses) {
            $pdf->SetFont('Helvetica', 'I', 9.5);
            $pdf->SetTextColor(...PdfCharte::GRIS);
            $pdf->SetXY(20, $y);
            $pdf->Cell(170, 5, $t('Aucun échange pour le moment.'), 0, 0);
            $y += 10;
        }
        foreach ($reponses as $p) {
            /** @var ReponseModel $p */
            $support = $p->getAuteurRole() === 'admin';
            $role = $support ? 'Support' : ($forAdmin ? 'Client' : 'Moi');
            $entete = $p->getAuteurNom() . ' · ' . $role . ' · ' . self::formatDate($p->getDateReponse());
            $support
                ? $bloc($p->getMessage(), PdfCharte::MENTHE_PALE, null, 15, 150, $entete, PdfCharte::VERT)
                : $bloc($p->getMessage(), PdfCharte::CREME, null, 45, 150, $entete, PdfCharte::TEXTE2);
        }

        // ---------- Évaluation ----------
        if ($eval !== null) {
            $commentaire = $eval->getCommentaire();
            $pdf->SetFont('Helvetica', 'I', 10);
            $lignes = $commentaire !== '' ? $pdf->WrapText(160, $t('« ' . $commentaire . ' »')) : [];
            $h = 22 + 5.2 * count($lignes);
            $place($h + 14);
            $y += 2;
            PdfCharte::titreSection($pdf, $y, 'Évaluation de la satisfaction');
            $y += 9;
            $pdf->SetFillColor(...PdfCharte::FORET);
            $pdf->RoundedRect(15, $y, 180, $h, 5, 'F');
            for ($k = 1; $k <= 5; $k++) {
                PdfCharte::etoile($pdf, 24 + ($k - 1) * 8, $y + 9, 3, $k <= $eval->getNote());
            }
            $pdf->SetFont('Helvetica', 'B', 13);
            $pdf->SetTextColor(255, 255, 255);
            $pdf->SetXY(66, $y + 5.5);
            $pdf->Cell(60, 7, $eval->getNote() . ' / 5', 0, 0);
            $pdf->SetFont('Helvetica', '', 8.5);
            $pdf->SetTextColor(...PdfCharte::MENTHE);
            $pdf->SetXY(120, $y + 6);
            $pdf->Cell(70, 6, $t('le ' . self::formatDate($eval->getDateEvaluation(), false)), 0, 0, 'R');
            $pdf->SetFont('Helvetica', 'I', 10);
            $pdf->SetTextColor(230, 240, 235);
            foreach ($lignes as $k => $ligne) {
                $pdf->SetXY(20, $y + 17 + $k * 5.2);
                $pdf->Cell(170, 5.2, $ligne, 0, 0);
            }
            $y += $h + 4;
        }

        return $pdf->Output('S', 'reclamation-' . $rec->getId() . '.pdf');
    }

    // ==============================================================
    // STATISTIQUES DU BACK OFFICE
    // ==============================================================

    public function stats(): array
    {
        $byStatut = array_fill_keys(array_keys(self::STATUTS), 0);
        foreach ($this->db->query('SELECT statut, COUNT(*) AS nb FROM reclamation GROUP BY statut')->fetchAll() as $row) {
            if (isset($byStatut[$row['statut']])) {
                $byStatut[$row['statut']] = (int) $row['nb'];
            }
        }

        $byCategorie = array_fill_keys(array_keys(self::CATEGORIES), 0);
        foreach ($this->db->query('SELECT categorie, COUNT(*) AS nb FROM reclamation GROUP BY categorie')->fetchAll() as $row) {
            if (isset($byCategorie[$row['categorie']])) {
                $byCategorie[$row['categorie']] = (int) $row['nb'];
            }
        }

        $byPriorite = array_fill_keys(array_keys(self::PRIORITES), 0);
        foreach ($this->db->query("SELECT priorite, COUNT(*) AS nb FROM reclamation WHERE statut = 'en_cours' GROUP BY priorite")->fetchAll() as $row) {
            if (isset($byPriorite[$row['priorite']])) {
                $byPriorite[$row['priorite']] = (int) $row['nb'];
            }
        }

        // Délai moyen de réponse = temps entre la création et la PREMIÈRE réponse de l'administrateur
        // (un message de l'utilisateur lui-même ne compte pas)
        $avg = $this->db->query(
            'SELECT AVG(TIMESTAMPDIFF(MINUTE, r.date_creation, f.premiere))
             FROM reclamation r
             JOIN (SELECT p.id_reclamation, MIN(p.date_reponse) AS premiere
                   FROM reponse p JOIN reclamation r2 ON r2.id_reclamation = p.id_reclamation
                   WHERE p.id_auteur <> r2.id_utilisateur
                   GROUP BY p.id_reclamation) f
                  ON f.id_reclamation = r.id_reclamation'
        )->fetchColumn();

        $horsDelai = (int) $this->db->query("SELECT COUNT(*) FROM reclamation WHERE statut = 'en_cours' AND date_limite < NOW()")->fetchColumn();

        $pending = array_map(
            [ReclamationModel::class, 'fromArray'],
            $this->db->query(
                self::SELECT . " WHERE r.statut = 'en_cours'" . self::GROUP
                . " ORDER BY FIELD(r.priorite, 'urgente', 'moyenne', 'faible'), r.date_limite ASC LIMIT 5"
            )->fetchAll()
        );

        return [
            'total'       => array_sum($byStatut),
            'byStatut'    => $byStatut,
            'byCategorie' => $byCategorie,
            'byPriorite'  => $byPriorite,
            'avgMinutes'  => ($avg === false || $avg === null) ? null : (float) $avg,
            'horsDelai'   => $horsDelai,
            'pending'     => $pending,
        ];
    }
}
