<?php
/**
 * controllers/FormationController.php
 * Module 6 – Formations agricoles : calendrier (Front Office), propositions des vendeurs,
 * CRUD et validation par l'administrateur, support de cours PDF, statistiques.
 * Toute la logique est ici : requêtes préparées, validation, règles métier.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/FormationModel.php';

class FormationController
{
    public const THEMES = ['Irrigation', 'Gestion de l’eau', 'Drones', 'Capteurs', 'Intelligence artificielle', 'Agriculture biologique'];
    public const NIVEAUX = ['debutant' => 'Débutant', 'intermediaire' => 'Intermédiaire', 'avance' => 'Avancé'];
    public const PROGRAMME_MAX = 3000;
    public const STATUTS = ['en_attente' => 'En attente', 'validee' => 'Validée', 'annulee' => 'Annulée'];
    public const PLACES_MAX = 200;
    public const PDF_MAX = 5 * 1024 * 1024;       // 5 Mo
    public const PER_PAGE = 8;
    public const PER_PAGE_CALENDRIER = 9;
    public const UPLOAD_DIR = __DIR__ . '/../uploads/formations/';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private static function csrfError(array $post): ?array
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null)
            ? null
            : ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
    }

    private static function now(): string
    {
        return date('Y-m-d H:i:s');
    }

    /**
     * Colonnes communes : formateur (jointure) et nombre d'inscrits actifs (sous-requête).
     * Les inscriptions annulées ne comptent pas dans les places occupées.
     */
    private const SELECT = "SELECT f.*, CONCAT(u.prenom, ' ', u.nom) AS nom_formateur,
            (SELECT COUNT(*) FROM inscription i WHERE i.id_formation = f.id_formation AND i.statut <> 'annule') AS nb_inscrits,
            (SELECT ROUND(AVG(i.note_avis), 1) FROM inscription i WHERE i.id_formation = f.id_formation AND i.note_avis IS NOT NULL) AS note_moyenne
        FROM formation f JOIN utilisateur u ON f.id_formateur = u.id_utilisateur";

    // ==============================================================
    // LECTURE (READ)
    // ==============================================================

    /** FRONT OFFICE : formations validées à venir, filtre par thème, recherche par titre, pagination. */
    public function calendrier(array $query, int $agriculteurId = 0): array
    {
        $q     = trim((string) ($query['q'] ?? ''));
        $theme = (string) ($query['theme'] ?? '');
        $page  = max(1, (int) ($query['page'] ?? 1));

        $where = ["f.statut = 'validee'", 'f.date_formation >= :now'];
        $params = ['now' => self::now()];
        if ($q !== '') {
            $where[] = 'f.titre LIKE :q';
            $params['q'] = '%' . $q . '%';
        }
        if (in_array($theme, self::THEMES, true)) {
            $where[] = 'f.theme = :theme';
            $params['theme'] = $theme;
        } else {
            $theme = '';
        }
        $whereSql = ' WHERE ' . implode(' AND ', $where);

        $count = $this->db->prepare('SELECT COUNT(*) FROM formation f' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE_CALENDRIER));
        $page  = min($page, $pages);

        // L'agriculteur connecté voit directement s'il est déjà inscrit
        $deja = ", (SELECT COUNT(*) FROM inscription i2 WHERE i2.id_formation = f.id_formation
                    AND i2.id_agriculteur = :uid AND i2.statut <> 'annule') AS deja_inscrit";
        $params['uid'] = $agriculteurId;
        $sql = str_replace(' FROM formation f', $deja . ' FROM formation f', self::SELECT);

        $stmt = $this->db->prepare($sql . $whereSql . ' ORDER BY f.date_formation ASC'
            . ' LIMIT ' . self::PER_PAGE_CALENDRIER . ' OFFSET ' . (($page - 1) * self::PER_PAGE_CALENDRIER));
        $stmt->execute($params);
        $formations = array_map([FormationModel::class, 'fromArray'], $stmt->fetchAll());

        return compact('formations', 'total', 'page', 'pages', 'q', 'theme');
    }

    /**
     * FRONT OFFICE : calendrier mensuel (métier avancé). Formations validées du mois, regroupées par jour.
     * $mois au format AAAA-MM ; un mois invalide ou hors limites revient au mois courant.
     */
    public function calendrierMois(string $mois, int $agriculteurId = 0): array
    {
        $debut = DateTime::createFromFormat('!Y-m', $mois);
        if (!$debut || $debut->format('Y-m') !== $mois || (int) $debut->format('Y') < 2020 || (int) $debut->format('Y') > 2035) {
            $debut = new DateTime(date('Y-m-01'));
        }
        $fin = (clone $debut)->modify('+1 month');

        $deja = ", (SELECT COUNT(*) FROM inscription i2 WHERE i2.id_formation = f.id_formation
                    AND i2.id_agriculteur = :uid AND i2.statut <> 'annule') AS deja_inscrit";
        $sql = str_replace(' FROM formation f', $deja . ' FROM formation f', self::SELECT);
        $stmt = $this->db->prepare($sql . " WHERE f.statut = 'validee' AND f.date_formation >= :debut AND f.date_formation < :fin
                                             ORDER BY f.date_formation ASC");
        $stmt->execute(['uid' => $agriculteurId, 'debut' => $debut->format('Y-m-d 00:00:00'), 'fin' => $fin->format('Y-m-d 00:00:00')]);

        $parJour = [];
        foreach ($stmt->fetchAll() as $row) {
            $f = FormationModel::fromArray($row);
            $parJour[date('Y-m-d', strtotime($f->getDateFormation()))][] = $f;
        }
        return [
            'debut'     => $debut,
            'parJour'   => $parJour,
            'total'     => array_sum(array_map('count', $parJour)),
            'precedent' => (clone $debut)->modify('-1 month')->format('Y-m'),
            'suivant'   => $fin->format('Y-m'),
        ];
    }

    /** Prochaines formations validées (assistant et calendrier). */
    public function prochaines(int $limite, int $agriculteurId = 0): array
    {
        $deja = ", (SELECT COUNT(*) FROM inscription i2 WHERE i2.id_formation = f.id_formation
                    AND i2.id_agriculteur = :uid AND i2.statut <> 'annule') AS deja_inscrit";
        $sql = str_replace(' FROM formation f', $deja . ' FROM formation f', self::SELECT);
        $stmt = $this->db->prepare($sql . " WHERE f.statut = 'validee' AND f.date_formation >= :now
                                             ORDER BY f.date_formation ASC LIMIT " . max(1, min(50, $limite)));
        $stmt->execute(['uid' => $agriculteurId, 'now' => self::now()]);
        return array_map([FormationModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Fichier iCalendar (.ics) d'une formation : l'agriculteur l'ajoute à l'agenda de son téléphone.
     * Durée indicative : 3 heures (la table ne stocke que l'heure de début).
     */
    public static function ics(FormationModel $f): string
    {
        $echapper = static fn (string $t): string => str_replace(["\\", ';', ',', "\n"], ['\\\\', '\\;', '\\,', '\\n'], $t);
        $debut = strtotime($f->getDateFormation());
        $lignes = [
            'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//AgriNoVa//Formations//FR', 'CALSCALE:GREGORIAN', 'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:formation-' . $f->getId() . '@agrinova.tn',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . date('Ymd\THis', $debut),
            'DTEND:' . date('Ymd\THis', $debut + 3 * 3600),
            'SUMMARY:' . $echapper('Formation AgriNoVa : ' . $f->getTitre()),
            'DESCRIPTION:' . $echapper($f->getTheme() . ' · niveau ' . (self::NIVEAUX[$f->getNiveau()] ?? '') . ' · formateur : ' . $f->getNomFormateur()),
            'END:VEVENT', 'END:VCALENDAR',
        ];
        return implode("\r\n", $lignes) . "\r\n";
    }

    public function find(int $id, int $agriculteurId = 0): ?FormationModel
    {
        $deja = ", (SELECT COUNT(*) FROM inscription i2 WHERE i2.id_formation = f.id_formation
                    AND i2.id_agriculteur = :uid AND i2.statut <> 'annule') AS deja_inscrit";
        $sql = str_replace(' FROM formation f', $deja . ' FROM formation f', self::SELECT);
        $stmt = $this->db->prepare($sql . ' WHERE f.id_formation = :id');
        $stmt->execute(['id' => $id, 'uid' => $agriculteurId]);
        $row = $stmt->fetch();
        return $row ? FormationModel::fromArray($row) : null;
    }

    /** Formations proposées par un vendeur (il ne voit que les siennes). */
    public function parFormateur(int $vendeurId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE f.id_formateur = :id ORDER BY f.date_formation DESC');
        $stmt->execute(['id' => $vendeurId]);
        return array_map([FormationModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** BACK OFFICE : recherche, filtres thème / statut, tri (liste blanche), pagination. */
    public function search(array $query): array
    {
        $q      = trim((string) ($query['q'] ?? ''));
        $theme  = (string) ($query['theme'] ?? '');
        $statut = (string) ($query['statut'] ?? '');
        $sort   = (string) ($query['sort'] ?? 'date');
        $page   = max(1, (int) ($query['page'] ?? 1));

        $where = [];
        $params = [];
        if ($q !== '') {
            $where[] = '(f.titre LIKE :q1 OR u.nom LIKE :q2 OR u.prenom LIKE :q3)';
            $params['q1'] = $params['q2'] = $params['q3'] = '%' . $q . '%';
        }
        if (in_array($theme, self::THEMES, true)) {
            $where[] = 'f.theme = :theme';
            $params['theme'] = $theme;
        } else {
            $theme = '';
        }
        if (array_key_exists($statut, self::STATUTS)) {
            $where[] = 'f.statut = :statut';
            $params['statut'] = $statut;
        } else {
            $statut = '';
        }
        $whereSql = $where ? ' WHERE ' . implode(' AND ', $where) : '';

        $orders = [
            'date'    => 'f.date_formation DESC',
            'titre'   => 'f.titre ASC',
            'inscrits'=> 'nb_inscrits DESC, f.date_formation DESC',
            'note'    => 'note_moyenne DESC, f.date_formation DESC',
        ];
        $sort = array_key_exists($sort, $orders) ? $sort : 'date';

        $count = $this->db->prepare('SELECT COUNT(*) FROM formation f JOIN utilisateur u ON f.id_formateur = u.id_utilisateur' . $whereSql);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page  = min($page, $pages);

        $stmt = $this->db->prepare(self::SELECT . $whereSql . ' ORDER BY ' . $orders[$sort]
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $stmt->execute($params);
        $formations = array_map([FormationModel::class, 'fromArray'], $stmt->fetchAll());

        return compact('formations', 'total', 'page', 'pages', 'q', 'theme', 'statut', 'sort');
    }

    /** BACK OFFICE : indicateurs, remplissage, note moyenne, thèmes les plus demandés. */
    public function stats(): array
    {
        $row = $this->db->query(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(statut = 'validee'), 0) AS validees,
                    COALESCE(SUM(statut = 'en_attente'), 0) AS en_attente
             FROM formation"
        )->fetch();
        $inscrits = (int) $this->db->query("SELECT COUNT(*) FROM inscription WHERE statut <> 'annule'")->fetchColumn();
        $note = $this->db->query('SELECT ROUND(AVG(note_avis), 1) FROM inscription WHERE note_avis IS NOT NULL')->fetchColumn();

        // Taux de remplissage moyen des formations validées
        $taux = $this->db->query(
            "SELECT ROUND(AVG(100.0 * (SELECT COUNT(*) FROM inscription i WHERE i.id_formation = f.id_formation AND i.statut <> 'annule') / f.places_max))
             FROM formation f WHERE f.statut = 'validee'"
        )->fetchColumn();

        // Thèmes les plus demandés (inscriptions actives par thème)
        $themes = $this->db->query(
            "SELECT f.theme, COUNT(i.id_inscription) AS nb
             FROM formation f JOIN inscription i ON i.id_formation = f.id_formation AND i.statut <> 'annule'
             GROUP BY f.theme ORDER BY nb DESC, f.theme ASC"
        )->fetchAll();

        return [
            'total'      => (int) $row['total'],
            'validees'   => (int) $row['validees'],
            'en_attente' => (int) $row['en_attente'],
            'inscrits'   => $inscrits,
            'note'       => $note !== false && $note !== null ? (float) $note : null,
            'taux'       => $taux !== false && $taux !== null ? (int) $taux : 0,
            'themes'     => $themes,
        ];
    }

    /** Vendeurs pouvant animer une formation (liste du formulaire admin). */
    public function formateurs(): array
    {
        return $this->db->query(
            "SELECT u.id_utilisateur, CONCAT(u.prenom, ' ', u.nom) AS nom
             FROM utilisateur u JOIN role r ON u.id_role = r.id_role
             WHERE r.libelle = 'vendeur' AND u.statut = 'actif' ORDER BY u.nom, u.prenom"
        )->fetchAll(PDO::FETCH_KEY_PAIR);
    }

    // ==============================================================
    // CRÉATION / MODIFICATION
    // ==============================================================

    /**
     * Vendeur : propose une formation (statut « en attente » jusqu'à la validation de l'admin).
     * Admin : crée une formation pour un vendeur, directement validée.
     * @return array erreurs (vide si succès)
     */
    public function create(array $post, array $files, ?int $vendeurId): array
    {
        if ($err = self::csrfError($post)) {
            return $err;
        }
        [$errors, $data] = $this->validate($post, 0, $vendeurId);
        $fichier = null;
        if (!$errors) {
            [$fichier, $fileError] = $this->enregistrerSupport($files['support_cours'] ?? null);
            if ($fileError) {
                $errors['support_cours'] = $fileError;
            }
        }
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'INSERT INTO formation (titre, theme, niveau, programme, date_formation, places_max, support_cours, statut, id_formateur)
             VALUES (:titre, :theme, :niveau, :programme, :date, :places, :support, :statut, :formateur)'
        );
        $stmt->execute($data + ['support' => $fichier, 'statut' => $vendeurId === null ? 'validee' : 'en_attente']);
        return [];
    }

    /**
     * Admin : toute formation. Vendeur ($vendeurId) : seulement les siennes, et seulement en attente
     * (une formation validée ne peut plus changer sans l'administrateur).
     */
    public function update(int $id, array $post, array $files, ?int $vendeurId): array
    {
        if ($err = self::csrfError($post)) {
            return $err;
        }
        $formation = $this->find($id);
        if ($formation === null || ($vendeurId !== null && $formation->getIdFormateur() !== $vendeurId)) {
            return ['global' => 'Formation introuvable.'];
        }
        if ($vendeurId !== null && $formation->getStatut() !== 'en_attente') {
            return ['global' => 'Cette formation a déjà été traitée par l’administrateur : contactez-le pour la modifier.'];
        }
        [$errors, $data] = $this->validate($post, $formation->getNbInscrits(), $vendeurId ?? $formation->getIdFormateur());
        $fichier = $formation->getSupportCours();
        if (!$errors && !empty($files['support_cours']['name'])) {
            [$nouveau, $fileError] = $this->enregistrerSupport($files['support_cours']);
            if ($fileError) {
                $errors['support_cours'] = $fileError;
            } else {
                $this->supprimerFichier($fichier);
                $fichier = $nouveau;
            }
        }
        if ($errors) {
            return $errors;
        }
        $stmt = $this->db->prepare(
            'UPDATE formation SET titre = :titre, theme = :theme, niveau = :niveau, programme = :programme, date_formation = :date, places_max = :places,
                    support_cours = :support, id_formateur = :formateur
             WHERE id_formation = :id'
        );
        $stmt->execute($data + ['support' => $fichier, 'id' => $id]);
        return [];
    }

    /** Contrôle de saisie côté serveur (le même que le JavaScript, qui peut être contourné). */
    private function validate(array $post, int $nbInscrits, ?int $vendeurId): array
    {
        $errors = [];
        $titre = trim((string) ($post['titre'] ?? ''));
        $theme = (string) ($post['theme'] ?? '');
        $date  = trim((string) ($post['date_formation'] ?? ''));
        $places = trim((string) ($post['places_max'] ?? ''));
        $niveau = (string) ($post['niveau'] ?? '');
        $programme = trim(str_replace("\r\n", "\n", (string) ($post['programme'] ?? '')));

        $len = textLength($titre);
        if ($len < 3 || $len > 150) {
            $errors['titre'] = 'Le titre doit contenir entre 3 et 150 caractères.';
        }
        if (!in_array($theme, self::THEMES, true)) {
            $errors['theme'] = 'Choisissez un thème de la liste.';
        }

        if (!array_key_exists($niveau, self::NIVEAUX)) {
            $errors['niveau'] = 'Choisissez un niveau de la liste.';
        }
        // Programme facultatif, mais s'il est donné il doit être assez détaillé pour être résumé par l'assistant
        $lenProg = textLength($programme);
        if ($programme !== '' && ($lenProg < 30 || $lenProg > self::PROGRAMME_MAX)) {
            $errors['programme'] = 'Le programme doit contenir entre 30 et ' . self::PROGRAMME_MAX . ' caractères (ou rester vide).';
        }

        // Champ « datetime-local » : 2027-01-12T09:00
        $dt = DateTime::createFromFormat('Y-m-d\TH:i', $date) ?: DateTime::createFromFormat('Y-m-d H:i:s', $date);
        if (!$dt || $dt->format('Y') < 2000) {
            $errors['date_formation'] = 'Date invalide.';
        } elseif ($dt->getTimestamp() <= time()) {
            $errors['date_formation'] = 'La date de la formation doit être dans le futur.';
        }

        if (!preg_match('/^\d+$/', $places) || (int) $places < 1 || (int) $places > self::PLACES_MAX) {
            $errors['places_max'] = 'Le nombre de places doit être un entier entre 1 et ' . self::PLACES_MAX . '.';
        } elseif ((int) $places < $nbInscrits) {
            // Règle métier : on ne peut pas retirer des places déjà prises
            $errors['places_max'] = $nbInscrits . ' agriculteur(s) sont déjà inscrits : impossible de descendre en dessous.';
        }

        // Admin : le formateur choisi doit être un vendeur actif
        $formateur = $vendeurId ?? (int) ($post['id_formateur'] ?? 0);
        if ($vendeurId === null && !array_key_exists($formateur, $this->formateurs())) {
            $errors['id_formateur'] = 'Choisissez un formateur (vendeur actif).';
        }

        $data = [
            'titre' => $titre, 'theme' => $theme, 'niveau' => $niveau,
            'programme' => $programme === '' ? null : $programme,
            'date' => $dt ? $dt->format('Y-m-d H:i:00') : '',
            'places' => (int) $places, 'formateur' => $formateur,
        ];
        return [$errors, $data];
    }

    // ==============================================================
    // SUPPORT DE COURS (PDF)
    // ==============================================================

    /** @return array [nom du fichier|null, message d'erreur|null] — fichier facultatif */
    private function enregistrerSupport(?array $file): array
    {
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return [null, $file['error'] === UPLOAD_ERR_INI_SIZE || $file['error'] === UPLOAD_ERR_FORM_SIZE
                ? 'Le fichier dépasse 5 Mo.' : 'Le fichier n’a pas pu être envoyé.'];
        }
        if ($file['size'] > self::PDF_MAX) {
            return [null, 'Le fichier dépasse 5 Mo.'];
        }
        // Type réel lu dans le contenu (l'extension et le type envoyé par le navigateur peuvent mentir)
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
        $debut = (string) file_get_contents($file['tmp_name'], false, null, 0, 5);
        if ($mime !== 'application/pdf' || $debut !== '%PDF-') {
            return [null, 'Seuls les fichiers PDF sont acceptés.'];
        }
        if (!is_dir(self::UPLOAD_DIR)) {
            mkdir(self::UPLOAD_DIR, 0775, true);
        }
        $nom = bin2hex(random_bytes(16)) . '.pdf';    // nom aléatoire : jamais le nom choisi par l'utilisateur
        if (!move_uploaded_file($file['tmp_name'], self::UPLOAD_DIR . $nom)) {
            return [null, 'Le fichier n’a pas pu être enregistré.'];
        }
        return [$nom, null];
    }

    private function supprimerFichier(?string $fichier): void
    {
        if ($fichier) {
            $chemin = self::UPLOAD_DIR . basename($fichier);
            if (is_file($chemin)) {
                unlink($chemin);
            }
        }
    }

    /**
     * Le PDF n'est pas accessible par une adresse directe (dossier protégé) :
     * seuls l'admin, le formateur et les agriculteurs inscrits peuvent le télécharger.
     * @return string|null chemin du fichier, ou null si l'accès est refusé
     */
    public function cheminSupport(int $id, int $userId, string $role): ?string
    {
        $formation = $this->find($id, $userId);
        if ($formation === null || $formation->getSupportCours() === null) {
            return null;
        }
        $autorise = $role === 'admin'
            || ($role === 'vendeur' && $formation->getIdFormateur() === $userId)
            || ($role === 'agriculteur' && $formation->isDejaInscrit());
        $chemin = self::UPLOAD_DIR . basename($formation->getSupportCours());
        return $autorise && is_file($chemin) ? $chemin : null;
    }

    // ==============================================================
    // STATUT (validation par l'admin) ET SUPPRESSION
    // ==============================================================

    public function changeStatut(int $id, string $statut, array $post): ?string
    {
        if (self::csrfError($post)) {
            return 'Jeton de sécurité invalide.';
        }
        if (!in_array($statut, ['validee', 'annulee'], true)) {
            return 'Statut non autorisé.';
        }
        $formation = $this->find($id);
        if ($formation === null) {
            return 'Formation introuvable.';
        }
        if ($formation->getStatut() === $statut) {
            return 'La formation a déjà ce statut.';
        }
        if ($statut === 'validee' && $formation->isPassee()) {
            return 'Impossible de valider une formation dont la date est passée.';
        }
        $this->db->prepare('UPDATE formation SET statut = :s WHERE id_formation = :id')
            ->execute(['s' => $statut, 'id' => $id]);
        return null;
    }

    /**
     * Admin : toute formation. Vendeur : seulement les siennes encore en attente.
     * Règle métier : une formation avec des inscrits ne se supprime pas, on l'annule
     * (les agriculteurs gardent la trace dans « Mes formations »).
     */
    public function delete(int $id, array $post, ?int $vendeurId): ?string
    {
        if (self::csrfError($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $formation = $this->find($id);
        if ($formation === null || ($vendeurId !== null && $formation->getIdFormateur() !== $vendeurId)) {
            return 'Formation introuvable.';
        }
        if ($vendeurId !== null && $formation->getStatut() !== 'en_attente') {
            return 'Seule une formation encore en attente peut être retirée.';
        }
        if ($formation->getNbInscrits() > 0) {
            return 'Des agriculteurs sont inscrits : annulez la formation au lieu de la supprimer.';
        }
        $this->db->prepare('DELETE FROM formation WHERE id_formation = :id')->execute(['id' => $id]);
        $this->supprimerFichier($formation->getSupportCours());
        return null;
    }
}
