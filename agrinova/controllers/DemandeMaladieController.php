<?php
/**
 * controllers/DemandeMaladieController.php
 * Module 3 – Diagnostic IA : demandes d'ajout de maladie.
 *  - Front Office (agriculteur) : proposer une maladie absente du catalogue (CRUD de ses demandes en attente).
 *  - Back Office (admin) : accepter (la maladie est créée dans le catalogue) ou refuser avec un motif.
 * Jointures : demande_maladie ⨝ utilisateur (auteur) ⟕ analyse (photo d'origine) ⟕ maladie (maladie créée).
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/MaladieController.php';
require_once __DIR__ . '/../models/DemandeMaladieModel.php';

class DemandeMaladieController
{
    public const MAX_EN_ATTENTE = 5;   // règle métier : 5 demandes en attente au plus par agriculteur
    public const PER_PAGE = 10;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private const SELECT = "SELECT d.*, CONCAT(u.prenom, ' ', u.nom) AS nom_agriculteur, u.email AS email_agriculteur,
                                   a.image AS image_analyse
                            FROM demande_maladie d
                            JOIN utilisateur u ON u.id_utilisateur = d.id_agriculteur
                            LEFT JOIN analyse a ON a.id_analyse = d.id_analyse";

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    public function find(int $id): ?DemandeMaladieModel
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE d.id_demande = :id');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? DemandeMaladieModel::fromArray($row) : null;
    }

    public function findForOwner(int $id, int $agriculteurId): ?DemandeMaladieModel
    {
        $d = $this->find($id);
        return ($d && $d->getIdAgriculteur() === $agriculteurId) ? $d : null;
    }

    /** Front Office : demandes de l'agriculteur, les plus récentes d'abord. */
    public function mesDemandes(int $agriculteurId): array
    {
        $stmt = $this->db->prepare(self::SELECT . ' WHERE d.id_agriculteur = :id ORDER BY d.date_demande DESC, d.id_demande DESC');
        $stmt->execute(['id' => $agriculteurId]);
        return array_map([DemandeMaladieModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Back Office : toutes les demandes, filtre par statut, en attente d'abord, pagination. */
    public function search(array $query): array
    {
        $statut = (string) ($query['statut'] ?? '');
        $page = max(1, (int) ($query['page'] ?? 1));
        $where = '';
        $params = [];
        if (array_key_exists($statut, DemandeMaladieModel::STATUTS)) {
            $where = ' WHERE d.statut = :statut';
            $params['statut'] = $statut;
        } else {
            $statut = '';
        }
        $count = $this->db->prepare('SELECT COUNT(*) FROM demande_maladie d' . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);

        $stmt = $this->db->prepare(self::SELECT . $where
            . " ORDER BY (d.statut = 'en_attente') DESC, d.date_demande DESC, d.id_demande DESC"
            . ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $stmt->execute($params);
        $demandes = array_map([DemandeMaladieModel::class, 'fromArray'], $stmt->fetchAll());
        return compact('demandes', 'total', 'page', 'pages', 'statut');
    }

    /** Nombre de demandes en attente (onglet du Back Office, tableau de bord). */
    public function countEnAttente(?int $agriculteurId = null): int
    {
        $sql = "SELECT COUNT(*) FROM demande_maladie WHERE statut = 'en_attente'";
        $params = [];
        if ($agriculteurId !== null) {
            $sql .= ' AND id_agriculteur = :id';
            $params['id'] = $agriculteurId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn();
    }

    // ==============================================================
    // FRONT OFFICE : créer / modifier / supprimer sa demande
    // ==============================================================

    public function create(array $post, int $agriculteurId): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        // Règle métier : pas plus de MAX_EN_ATTENTE demandes en attente par agriculteur
        if ($this->countEnAttente($agriculteurId) >= self::MAX_EN_ATTENTE) {
            return ['global' => 'Vous avez déjà ' . self::MAX_EN_ATTENTE . ' demandes en attente : attendez la réponse de l’administrateur.'];
        }
        [$errors, $data] = $this->validate($post, $agriculteurId);
        if ($errors) {
            return $errors;
        }
        $data['agriculteur'] = $agriculteurId;
        $this->db->prepare(
            'INSERT INTO demande_maladie (id_agriculteur, id_analyse, nom, culture, symptomes, couleur_symptome)
             VALUES (:agriculteur, :analyse, :nom, :culture, :symptomes, :couleur)'
        )->execute($data);
        return [];
    }

    public function update(int $id, array $post, int $agriculteurId): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $demande = $this->findForOwner($id, $agriculteurId);
        if ($demande === null) {
            return ['global' => 'Demande introuvable.'];
        }
        if (!$demande->isModifiable()) {
            return ['global' => 'Cette demande a déjà été traitée : elle ne peut plus être modifiée.'];
        }
        $post['id_analyse'] = (string) ($demande->getIdAnalyse() ?? '');
        [$errors, $data] = $this->validate($post, $agriculteurId, $id);
        if ($errors) {
            return $errors;
        }
        $data['id'] = $id;
        unset($data['analyse']);
        $this->db->prepare(
            'UPDATE demande_maladie SET nom = :nom, culture = :culture, symptomes = :symptomes, couleur_symptome = :couleur
             WHERE id_demande = :id'
        )->execute($data);
        return [];
    }

    /** Agriculteur : sa demande en attente seulement. Administrateur ($agriculteurId null) : n'importe laquelle. */
    public function delete(int $id, array $post, ?int $agriculteurId): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $demande = $agriculteurId === null ? $this->find($id) : $this->findForOwner($id, $agriculteurId);
        if ($demande === null) {
            return 'Demande introuvable.';
        }
        if ($agriculteurId !== null && !$demande->isModifiable()) {
            return 'Cette demande a déjà été traitée : elle ne peut plus être supprimée.';
        }
        $this->db->prepare('DELETE FROM demande_maladie WHERE id_demande = :id')->execute(['id' => $id]);
        return null;
    }

    // ==============================================================
    // BACK OFFICE : accepter / refuser
    // ==============================================================

    /**
     * Accepter : l'administrateur complète le traitement, la gravité et la couleur ;
     * la maladie est créée dans le catalogue et la demande est liée à elle (transaction).
     */
    public function accepter(int $id, array $post): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $demande = $this->find($id);
        if ($demande === null) {
            return ['global' => 'Demande introuvable.'];
        }
        if (!$demande->isModifiable()) {
            return ['global' => 'Cette demande a déjà été traitée.'];
        }
        $traitement = trim((string) ($post['traitement'] ?? ''));
        $gravite = (string) ($post['gravite'] ?? '');
        $couleur = (string) ($post['couleur_symptome'] ?? '');
        $commentaire = trim((string) ($post['commentaire_admin'] ?? ''));
        $errors = [];
        if (mb_strlen($traitement) < 10 || mb_strlen($traitement) > 1000) {
            $errors['traitement'] = 'Décrivez le traitement en 10 à 1000 caractères.';
        }
        if (!array_key_exists($gravite, MaladieController::GRAVITES)) {
            $errors['gravite'] = 'Choisissez la gravité.';
        }
        if (!array_key_exists($couleur, MaladieController::COULEURS)) {
            $errors['couleur_symptome'] = 'Choisissez la couleur des symptômes.';
        }
        if (mb_strlen($commentaire) > 255) {
            $errors['commentaire_admin'] = '255 caractères au maximum.';
        }
        // Règle métier : la maladie ne doit pas déjà exister pour cette culture
        if ($this->maladieExiste($demande->getNom(), $demande->getCulture())) {
            $errors['global'] = '« ' . $demande->getNom() . ' » existe déjà pour la culture « ' . $demande->getCulture() . ' » : refusez la demande.';
        }
        if ($errors) {
            return $errors;
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                'INSERT INTO maladie (nom, culture, symptomes, traitement, couleur_symptome, gravite)
                 VALUES (:nom, :culture, :symptomes, :traitement, :couleur, :gravite)'
            )->execute([
                'nom' => $demande->getNom(), 'culture' => $demande->getCulture(), 'symptomes' => $demande->getSymptomes(),
                'traitement' => $traitement, 'couleur' => $couleur, 'gravite' => $gravite,
            ]);
            $idMaladie = (int) $this->db->lastInsertId();
            $this->db->prepare(
                "UPDATE demande_maladie SET statut = 'acceptee', id_maladie_creee = :maladie, commentaire_admin = :commentaire,
                        couleur_symptome = :couleur, date_traitement = :date
                 WHERE id_demande = :id AND statut = 'en_attente'"
            )->execute(['maladie' => $idMaladie, 'commentaire' => $commentaire !== '' ? $commentaire : null,
                        'couleur' => $couleur, 'date' => date('Y-m-d H:i:s'), 'id' => $id]);
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            return ['global' => 'La maladie n’a pas pu être créée. Réessayez.'];
        }
        return [];
    }

    /** Refuser : un motif est obligatoire, l'agriculteur le voit dans « Mes demandes ». */
    public function refuser(int $id, array $post): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $demande = $this->find($id);
        if ($demande === null) {
            return ['global' => 'Demande introuvable.'];
        }
        if (!$demande->isModifiable()) {
            return ['global' => 'Cette demande a déjà été traitée.'];
        }
        $motif = trim((string) ($post['motif'] ?? ''));
        if (mb_strlen($motif) < 5 || mb_strlen($motif) > 255) {
            return ['motif' => 'Expliquez le refus en 5 à 255 caractères.'];
        }
        $this->db->prepare(
            "UPDATE demande_maladie SET statut = 'refusee', commentaire_admin = :motif, date_traitement = :date
             WHERE id_demande = :id AND statut = 'en_attente'"
        )->execute(['motif' => $motif, 'date' => date('Y-m-d H:i:s'), 'id' => $id]);
        return [];
    }

    // ==============================================================
    // VALIDATION (contrôles de saisie côté serveur) + règles métier
    // ==============================================================

    private function maladieExiste(string $nom, string $culture): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM maladie WHERE LOWER(nom) = LOWER(:nom) AND LOWER(culture) = LOWER(:culture)');
        $stmt->execute(['nom' => $nom, 'culture' => $culture]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** @return array [erreurs par champ, valeurs nettoyées] */
    private function validate(array $post, int $agriculteurId, int $exceptId = 0): array
    {
        $data = [
            'nom'       => trim((string) ($post['nom'] ?? '')),
            'culture'   => trim((string) ($post['culture'] ?? '')),
            'symptomes' => trim((string) ($post['symptomes'] ?? '')),
            'couleur'   => (string) ($post['couleur_symptome'] ?? ''),
            'analyse'   => (int) ($post['id_analyse'] ?? 0),
        ];
        $errors = [];
        if (mb_strlen($data['nom']) < 3 || mb_strlen($data['nom']) > 120) {
            $errors['nom'] = 'Le nom doit contenir de 3 à 120 caractères.';
        } elseif (!preg_match("/^[\p{L}0-9][\p{L}0-9 '’\-()]*$/u", $data['nom'])) {
            $errors['nom'] = 'Le nom contient des caractères non autorisés.';
        }
        if ($e = Validator::name($data['culture'], 'Culture')) {
            $errors['culture'] = $e;
        }
        if (mb_strlen($data['symptomes']) < 10 || mb_strlen($data['symptomes']) > 1000) {
            $errors['symptomes'] = 'Décrivez les symptômes observés en 10 à 1000 caractères.';
        }
        if ($data['couleur'] !== '' && !array_key_exists($data['couleur'], MaladieController::COULEURS)) {
            $errors['couleur_symptome'] = 'Couleur invalide.';
        }
        $data['couleur'] = $data['couleur'] !== '' ? $data['couleur'] : null;

        // L'analyse d'origine doit appartenir à l'agriculteur
        if ($data['analyse'] > 0) {
            $stmt = $this->db->prepare('SELECT COUNT(*) FROM analyse WHERE id_analyse = :id AND id_agriculteur = :agriculteur');
            $stmt->execute(['id' => $data['analyse'], 'agriculteur' => $agriculteurId]);
            if ((int) $stmt->fetchColumn() === 0) {
                $data['analyse'] = 0;
            }
        }
        $data['analyse'] = $data['analyse'] > 0 ? $data['analyse'] : null;

        if (!isset($errors['nom']) && !isset($errors['culture'])) {
            // Règle métier 1 : la maladie existe déjà dans le catalogue
            if ($this->maladieExiste($data['nom'], $data['culture'])) {
                $errors['nom'] = '« ' . $data['nom'] . ' » existe déjà pour cette culture : le diagnostic la reconnaît déjà.';
            } else {
                // Règle métier 2 : une demande identique attend déjà une réponse
                $stmt = $this->db->prepare(
                    "SELECT COUNT(*) FROM demande_maladie WHERE statut = 'en_attente' AND id_demande <> :id
                     AND LOWER(nom) = LOWER(:nom) AND LOWER(culture) = LOWER(:culture)"
                );
                $stmt->execute(['id' => $exceptId, 'nom' => $data['nom'], 'culture' => $data['culture']]);
                if ((int) $stmt->fetchColumn() > 0) {
                    $errors['nom'] = 'Cette maladie a déjà été proposée et attend la réponse de l’administrateur.';
                }
            }
        }
        return [$errors, $data];
    }
}
