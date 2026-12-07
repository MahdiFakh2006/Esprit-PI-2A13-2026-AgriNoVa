<?php
/**
 * controllers/EquipementController.php  —  MODULE 4 : Location d'équipements
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/EquipementModel.php';

class EquipementController
{
    public const PER_PAGE = 8;
    public const PHOTO_MAX = 2 * 1024 * 1024;                     // 2 Mo
    public const UPLOAD_DIR = __DIR__ . '/../uploads/equipements';

    /** STATES. */
    public const ETATS = [
        'disponible'   => 'Disponible',
        'maintenance'  => 'En maintenance',
        'hors_service' => 'Hors service',
    ];

    /** ALLOWED EQUIPMENTTTTT. */
    public const TYPES = [
        'Tracteur', 'Moissonneuse', 'Drone', 'Pulvérisateur', 'Motoculteur',
        'Charrue', 'Remorque', 'Irrigation', 'Autre',
    ];

    //==============================================================
    public const FENETRE_OCCUPATION = 30;

    private const SORTS = [
        'recent'     => 'e.id_equipement DESC',
        'nom'        => 'e.nom ASC',
        'tarif_asc'  => 'e.tarif_jour ASC',
        'tarif_desc' => 'e.tarif_jour DESC',
    ];

    private const SELECT = "SELECT e.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom,
                                   (SELECT COUNT(*) FROM reservation r
                                     WHERE r.id_equipement = e.id_equipement
                                       AND r.statut IN ('en_attente', 'acceptee')
                                       AND r.date_fin >= :today) AS nb_actives
                            FROM equipement e
                            JOIN utilisateur u ON u.id_utilisateur = e.id_vendeur";

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }
    // ==============================================================

    private static function csrfOk(array $post): bool
    {
        $token = $post['csrf_token'] ?? null;
        return is_string($token) && AuthController::verifyCsrfToken($token);
    }

    //text
    private static function str(array $post, string $key): string
    {
        $value = $post[$key] ?? '';
        return is_string($value) ? trim($value) : '';
    }

    // ==============================================================
    //READ
    // ==============================================================

    public function search(array $query, ?int $vendeurId = null): array
    {
        $q = self::str($query, 'q');
        $type = self::str($query, 'type');
        $etat = self::str($query, 'etat');
        $sort = self::str($query, 'sort');

        if ($type !== '' && !in_array($type, self::TYPES, true)) {
            $type = '';
        }
        if (!isset(self::ETATS[$etat])) {
            $etat = '';
        }
        if (!isset(self::SORTS[$sort])) {
            $sort = 'recent';
        }

        $where = [];
        $params = [];
        if ($vendeurId !== null) {
            $where[] = 'e.id_vendeur = :vendeur';
            $params['vendeur'] = $vendeurId;
        }
        if ($q !== '') {
            $where[] = '(e.nom LIKE :q1 OR e.type LIKE :q2)';
            $params['q1'] = '%' . $q . '%';
            $params['q2'] = '%' . $q . '%';
        }
        if ($type !== '') {
            $where[] = 'e.type = :type';
            $params['type'] = $type;
        }
        if ($etat !== '') {
            $where[] = 'e.etat = :etat';
            $params['etat'] = $etat;
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $count = $this->db->prepare('SELECT COUNT(*) FROM equipement e' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();

        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($pages, max(1, (int) ($query['page'] ?? 1)));

        $stmt = $this->db->prepare(
            self::SELECT . $whereSql
            . ' ORDER BY ' . self::SORTS[$sort]
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE)
        );
        $stmt->execute($params + ['today' => todayDate()]);

        $equipements = array_map([EquipementModel::class, 'fromArray'], $stmt->fetchAll());

        return compact('equipements', 'total', 'page', 'pages', 'q', 'type', 'etat', 'sort');
    }

    public function find(int $id): ?EquipementModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE e.id_equipement = :id');
        $stmt->execute(['id' => $id, 'today' => todayDate()]);
        $row = $stmt->fetch();
        return $row ? EquipementModel::fromArray($row) : null;
    }

    /**
     * LOOKFOREDIT
     */
    public function findForEdit(int $id, ?int $vendeurId): ?EquipementModel
    {
        $equipement = $this->find($id);
        if ($equipement === null || ($vendeurId !== null && $equipement->getIdVendeur() !== $vendeurId)) {
            return null;
        }
        return $equipement;
    }

    /** Vendeurs actiVES */
    public function getVendeurs(): array
    {
        $stmt = $this->db->prepare(
            "SELECT u.id_utilisateur, CONCAT(u.prenom, ' ', u.nom) AS nom
             FROM utilisateur u JOIN role r ON r.id_role = u.id_role
             WHERE r.libelle = 'vendeur' AND u.statut = 'actif'
             ORDER BY u.nom, u.prenom"
        );
        $stmt->execute();
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[(int) $row['id_utilisateur']] = (string) $row['nom'];
        }
        return $list;
    }
    // ==============================================================

    private function validate(array $post, bool $isAdmin): array
    {
        $errors = [];
        $nom = self::str($post, 'nom');
        $type = self::str($post, 'type');
        $etat = self::str($post, 'etat');
        $tarifRaw = str_replace(',', '.', self::str($post, 'tarif_jour'));
        $cautionRaw = str_replace(',', '.', self::str($post, 'caution'));
        $idVendeur = (int) self::str($post, 'id_vendeur');

        // Nom : obligatoire, 2 à 120 caractères
        if (($m = Validator::required($nom, 'Nom')) !== null) {
            $errors['nom'] = $m;
        } elseif (textLength($nom) < 2 || textLength($nom) > 120) {
            $errors['nom'] = 'Le nom doit contenir entre 2 et 120 caractères.';
        }

        // Type : obligatoire, dans la liste autorisée
        if ($type === '') {
            $errors['type'] = 'Le type d’équipement est obligatoire.';
        } elseif (($m = Validator::inList($type, self::TYPES, 'Type')) !== null) {
            $errors['type'] = $m;
        }

        // Tarif journalier : strictement positif, 2 décimales maximum
        $tarif = 0.0;
        if ($tarifRaw === '') {
            $errors['tarif_jour'] = 'Le tarif journalier est obligatoire.';
        } elseif (!is_numeric($tarifRaw) || !preg_match('/^-?\d{1,5}(\.\d{1,2})?$/', $tarifRaw)) {
            $errors['tarif_jour'] = 'Le tarif doit être un nombre (5 chiffres et 2 décimales au maximum).';
        } elseif ((float) $tarifRaw <= 0) {
            $errors['tarif_jour'] = 'Le tarif journalier doit être strictement supérieur à zéro.';
        } else {
            $tarif = (float) $tarifRaw;
        }

        // Caution : positive ou nulle
        $caution = 0.0;
        if ($cautionRaw === '') {
            $errors['caution'] = 'La caution est obligatoire (saisissez 0 s’il n’y en a pas).';
        } elseif (!is_numeric($cautionRaw) || !preg_match('/^-?\d{1,6}(\.\d{1,2})?$/', $cautionRaw)) {
            $errors['caution'] = 'La caution doit être un nombre (6 chiffres et 2 décimales au maximum).';
        } elseif ((float) $cautionRaw < 0) {
            $errors['caution'] = 'La caution ne peut pas être négative.';
        } else {
            $caution = (float) $cautionRaw;
        }

        // État : liste blanche
        if (($m = Validator::inList($etat, array_keys(self::ETATS), 'État')) !== null) {
            $errors['etat'] = $m;
        }

        // Back Office : le propriétaire doit être un vendeur existant
        if ($isAdmin && !isset($this->getVendeurs()[$idVendeur])) {
            $errors['id_vendeur'] = 'Choisissez un vendeur valide.';
        }

        return [$errors, [
            'nom' => $nom, 'type' => $type, 'tarif' => $tarif, 'caution' => $caution,
            'etat' => $etat, 'id_vendeur' => $idVendeur,
        ]];
    }

    /** Nombre de réservations non terminées d'un équipement (en attente ou acceptées, à venir ou en cours). */
    private function countOuvertes(int $idEquipement, bool $seulementAcceptees = false): int
    {
        $statuts = $seulementAcceptees ? "('acceptee')" : "('en_attente', 'acceptee')";
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM reservation
             WHERE id_equipement = :id AND statut IN $statuts AND date_fin >= :today"
        );
        $stmt->execute(['id' => $idEquipement, 'today' => todayDate()]);
        return (int) $stmt->fetchColumn();
    }

    // ==============================================================
    // CREATE
    // ==============================================================

    public function create(array $post, ?int $vendeurId, array $files = []): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        [$errors, $d] = $this->validate($post, $vendeurId === null);
        [$photoErreur, $ext] = self::verifierPhoto($files);
        if ($photoErreur !== null) {
            $errors['photo'] = $photoErreur;
        }
        if ($errors) {
            return $errors;
        }
        $photo = $ext !== null ? self::enregistrerPhoto($files, $ext) : null;

        $stmt = $this->db->prepare(
            'INSERT INTO equipement (nom, type, tarif_jour, caution, etat, photo, id_vendeur)
             VALUES (:nom, :type, :tarif, :caution, :etat, :photo, :vendeur)'
        );
        $stmt->execute([
            'nom' => $d['nom'], 'type' => $d['type'], 'tarif' => $d['tarif'],
            'caution' => $d['caution'], 'etat' => $d['etat'], 'photo' => $photo,
            'vendeur' => $vendeurId ?? $d['id_vendeur'],
        ]);
        return [];
    }

    // ==============================================================
    // PHOTO (JPG ou PNG, 2 Mo, nom aléatoire — mêmes règles que l'image d'un produit)
    // ==============================================================

    /** @return array [message d'erreur|null, extension|null] — photo facultative */
    private static function verifierPhoto(array $files): array
    {
        $file = $files['photo'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['L’envoi de la photo a échoué (fichier trop volumineux ou interrompu).', null];
        }
        if ($file['size'] > self::PHOTO_MAX) {
            return ['La photo ne doit pas dépasser 2 Mo.', null];
        }
        // Type réel lu dans le contenu du fichier (l'extension peut mentir)
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $ext = ['image/jpeg' => 'jpg', 'image/png' => 'png'][$mime] ?? null;
        if ($ext === null || @getimagesize($file['tmp_name']) === false) {
            return ['La photo doit être au format JPG ou PNG.', null];
        }
        return [null, $ext];
    }

    private static function enregistrerPhoto(array $files, string $ext): ?string
    {
        if (!is_dir(self::UPLOAD_DIR) && !mkdir(self::UPLOAD_DIR, 0755, true) && !is_dir(self::UPLOAD_DIR)) {
            return null;
        }
        $nom = 'eq_' . bin2hex(random_bytes(12)) . '.' . $ext;
        return move_uploaded_file($files['photo']['tmp_name'], self::UPLOAD_DIR . '/' . $nom) ? $nom : null;
    }

    /** Supprime une photo envoyée (jamais les photos de démonstration d'assets/). */
    private static function supprimerPhoto(?string $nom): void
    {
        $nom = basename((string) $nom);
        if ($nom !== '' && is_file(self::UPLOAD_DIR . '/' . $nom)) {
            @unlink(self::UPLOAD_DIR . '/' . $nom);
        }
    }

    // ==============================================================
    // MODIF
    // ==============================================================

    public function update(int $id, array $post, ?int $vendeurId, array $files = []): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        // ONLYMODIFYUREQUIPMENT
        $equipement = $this->findForEdit($id, $vendeurId);
        if ($equipement === null) {
            return ['global' => 'Équipement introuvable.'];
        }

        [$errors, $d] = $this->validate($post, $vendeurId === null);

        // NOCANCELONCONFIRM
        if (!isset($errors['etat']) && $d['etat'] !== 'disponible' && $this->countOuvertes($id, true) > 0) {
            $errors['etat'] = 'Des réservations acceptées sont à venir : annulez-les avant de passer l’équipement en maintenance ou hors service.';
        }
        [$photoErreur, $ext] = self::verifierPhoto($files);
        if ($photoErreur !== null) {
            $errors['photo'] = $photoErreur;
        }
        if ($errors) {
            return $errors;
        }
        // Nouvelle photo : elle remplace l'ancienne ; sinon l'ancienne est gardée
        $photo = $equipement->getPhoto();
        if ($ext !== null && ($nouvelle = self::enregistrerPhoto($files, $ext)) !== null) {
            self::supprimerPhoto($photo);
            $photo = $nouvelle;
        }

        $stmt = $this->db->prepare(
            'UPDATE equipement
             SET nom = :nom, type = :type, tarif_jour = :tarif, caution = :caution, etat = :etat, photo = :photo, id_vendeur = :vendeur
             WHERE id_equipement = :id'
        );
        $stmt->execute([
            'nom' => $d['nom'], 'type' => $d['type'], 'tarif' => $d['tarif'], 'caution' => $d['caution'],
            'etat' => $d['etat'], 'photo' => $photo, 'vendeur' => $vendeurId ?? $d['id_vendeur'], 'id' => $id,
        ]);
        return [];
    }

    // ==============================================================
    // FASSA5
    // ==============================================================

    public function delete(int $id, array $post, ?int $vendeurId): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        }
        $equipement = $this->findForEdit($id, $vendeurId);
        if ($equipement === null) {
            return 'Équipement introuvable.';
        }
        // Règle avancée : impossible de supprimer un équipement qui a des réservations en cours ou à venir
        $ouvertes = $this->countOuvertes($id);
        if ($ouvertes > 0) {
            return "Suppression impossible : $ouvertes réservation(s) en attente ou à venir. Traitez-les d’abord.";
        }
        $stmt = $this->db->prepare('DELETE FROM equipement WHERE id_equipement = :id');
        $stmt->execute(['id' => $id]);
        self::supprimerPhoto($equipement->getPhoto());
        return null;
    }

    // ==============================================================
    // STAT
    // ==============================================================

    public function stats(): array
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(etat = 'disponible'), 0)   AS disponibles,
                    COALESCE(SUM(etat = 'maintenance'), 0)  AS maintenance,
                    COALESCE(SUM(etat = 'hors_service'), 0) AS hors_service
             FROM equipement"
        );
        $stmt->execute();
        $parc = array_map('intval', $stmt->fetch());

        $fin = todayDate();
        $debut = (new DateTimeImmutable($fin))->modify('-' . (self::FENETRE_OCCUPATION - 1) . ' days')->format('Y-m-d');

        $stmt = $this->db->prepare(
            "SELECT e.id_equipement, e.nom,
                    COALESCE(SUM(GREATEST(0, DATEDIFF(LEAST(r.date_fin, CAST(:fin AS DATE)),
                                                      GREATEST(r.date_debut, CAST(:debut AS DATE))) + 1)), 0) AS jours,
                    COALESCE(SUM(r.montant), 0) AS ca
             FROM equipement e
             LEFT JOIN reservation r ON r.id_equipement = e.id_equipement AND r.statut IN ('acceptee', 'terminee')
             GROUP BY e.id_equipement, e.nom
             ORDER BY jours DESC, e.nom ASC"
        );
        $stmt->execute(['fin' => $fin, 'debut' => $debut]);

        $occupation = [];
        $caTotal = 0.0;
        foreach ($stmt->fetchAll() as $row) {
            $jours = min(self::FENETRE_OCCUPATION, (int) $row['jours']);
            $occupation[] = [
                'id' => (int) $row['id_equipement'],
                'nom' => (string) $row['nom'],
                'jours' => $jours,
                'taux' => (int) round($jours / self::FENETRE_OCCUPATION * 100),
                'ca' => (float) $row['ca'],
            ];
            $caTotal += (float) $row['ca'];
        }

        return ['parc' => $parc, 'occupation' => $occupation, 'caTotal' => $caTotal, 'fenetre' => self::FENETRE_OCCUPATION];
    }
}
