<?php
/**
 * controllers/FavorisController.php  —  MODULE 2 : Marketplace · « Gestion des favoris (Wishlist) »
 * Front Office : le client ajoute / retire des produits de SA liste de favoris.
 * Back Office  : l'administrateur consulte, recherche et supprime les favoris de tous les clients.
 * Toute la logique est ici : SQL préparé (PDO), validation, CSRF, propriété des favoris.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/PromotionController.php';
require_once __DIR__ . '/AvisController.php';
require_once __DIR__ . '/../models/FavorisModel.php';
require_once __DIR__ . '/../models/ProduitModel.php';

class FavorisController
{
    public const PER_PAGE_ADMIN = 10;
    /** Recherche Back Office : dans quoi chercher ? */
    public const RECHERCHE_PAR = ['tout', 'client', 'produit'];
    /** MySQL : numéros d'erreur utilisés pour détecter un doublon et un produit disparu. */
    private const ERR_DOUBLON = 1062;
    private const ERR_CLE_ETRANGERE = 1452;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    // ==============================================================
    // FRONT OFFICE — lecture (READ) : chaque client ne voit QUE sa liste ($idUser vient de la session)
    // ==============================================================

    /** @return int[] identifiants des produits favoris du client (pour afficher ♥ ou ♡ dans le catalogue) */
    public function idsDe(int $idUser): array
    {
        $stmt = $this->db->prepare('SELECT id_produit FROM favoris WHERE id_user = :u');
        $stmt->execute(['u' => $idUser]);
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    /**
     * Page « Mes favoris » : jointures favoris — produit — catégorie (INNER JOIN : un produit supprimé n'apparaît plus).
     * @return FavorisModel[] les plus récents d'abord
     */
    public function mesFavoris(int $idUser): array
    {
        $stmt = $this->db->prepare(
            'SELECT f.id_favori, f.id_user, f.date_ajout, p.*, c.nom AS categorie_nom, \'\' AS vendeur_nom, '
            . PromotionController::SQL_COLONNE_PROMO . ', ' . AvisController::SQL_COLONNES_AVIS . '
             FROM favoris f
             JOIN produit p   ON f.id_produit = p.id_produit
             JOIN categorie c ON p.id_categorie = c.id_categorie
             WHERE f.id_user = :u
             ORDER BY f.date_ajout DESC, f.id_favori DESC'
        );
        $stmt->execute(['u' => $idUser]);
        $liste = [];
        foreach ($stmt->fetchAll() as $row) {
            $favori = FavorisModel::fromArray($row);
            $favori->setProduit(ProduitModel::fromArray($row));
            $liste[] = $favori;
        }
        return $liste;
    }

    // ==============================================================
    // FRONT OFFICE — création (CREATE)
    // @return array{ok: bool, message: string}
    // ==============================================================

    public function ajouter(array $post, int $idUser): array
    {
        if (!self::csrfOk($post)) {
            return ['ok' => false, 'message' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $idProduit = (int) ($post['id_produit'] ?? 0);
        $nom = $this->nomProduit($idProduit);
        if ($idProduit <= 0 || $nom === null) {
            return ['ok' => false, 'message' => 'Produit introuvable : il n’est peut-être plus au catalogue.'];
        }
        try {
            $this->db->prepare('INSERT INTO favoris (id_user, id_produit) VALUES (:u, :p)')
                ->execute(['u' => $idUser, 'p' => $idProduit]);
        } catch (PDOException $e) {
            $code = (int) ($e->errorInfo[1] ?? 0);
            if ($code === self::ERR_DOUBLON) {
                // Clé UNIQUE (id_user, id_produit) : même deux clics simultanés ne créent qu'une seule ligne
                return ['ok' => false, 'message' => '« ' . $nom . ' » est déjà dans vos favoris.'];
            }
            if ($code === self::ERR_CLE_ETRANGERE) {
                return ['ok' => false, 'message' => 'Produit introuvable : il n’est peut-être plus au catalogue.'];
            }
            error_log('Erreur favoris (ajout) : ' . $e->getMessage());
            return ['ok' => false, 'message' => 'Une erreur est survenue, le favori n’a pas été enregistré.'];
        }
        return ['ok' => true, 'message' => '« ' . $nom . ' » a été ajouté à vos favoris.'];
    }

    // ==============================================================
    // FRONT OFFICE — suppression (DELETE) : le client ne retire QUE ses propres favoris
    // (« AND id_user = :u » : il est impossible de supprimer le favori d'un autre client, même en trafiquant le formulaire)
    // ==============================================================

    public function retirer(array $post, int $idUser): array
    {
        if (!self::csrfOk($post)) {
            return ['ok' => false, 'message' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $idProduit = (int) ($post['id_produit'] ?? 0);
        $nom = $this->nomProduit($idProduit) ?? 'Ce produit';
        $stmt = $this->db->prepare('DELETE FROM favoris WHERE id_user = :u AND id_produit = :p');
        $stmt->execute(['u' => $idUser, 'p' => $idProduit]);
        if ($stmt->rowCount() !== 1) {
            return ['ok' => false, 'message' => 'Ce produit n’est pas dans vos favoris.'];
        }
        return ['ok' => true, 'message' => '« ' . $nom . ' » a été retiré de vos favoris.'];
    }

    private function nomProduit(int $idProduit): ?string
    {
        $stmt = $this->db->prepare('SELECT nom FROM produit WHERE id_produit = :p');
        $stmt->execute(['p' => $idProduit]);
        $nom = $stmt->fetchColumn();
        return $nom === false ? null : (string) $nom;
    }

    /**
     * Adresse de retour après une action : on n'accepte que les pages du catalogue / des favoris / d'une fiche produit
     * (liste blanche : pas de redirection vers un site extérieur).
     */
    public static function urlRetour(string $url): string
    {
        $ok = preg_match('/^index\.php\?action=(catalogue|favoris|produit_detail)(&[A-Za-z0-9_%.=+\-]*)*(#produit-\d+)?$/', $url);
        return $ok ? $url : 'index.php?action=catalogue';
    }

    // ==============================================================
    // BACK OFFICE — lecture : jointures favoris — utilisateur — produit — catégorie, recherche, pagination
    // ==============================================================

    public function search(array $query): array
    {
        $q    = trim((string) ($query['q'] ?? ''));
        $par  = (string) ($query['par'] ?? 'tout');
        $page = max(1, (int) ($query['page'] ?? 1));
        $par  = in_array($par, self::RECHERCHE_PAR, true) ? $par : 'tout';

        $where = '';
        $params = [];
        if ($q !== '') {
            $client  = "(CONCAT(u.prenom, ' ', u.nom) LIKE :q1 OR CONCAT(u.nom, ' ', u.prenom) LIKE :q2 OR u.email LIKE :q3)";
            $produit = '(p.nom LIKE :q4)';
            $where = ' WHERE ' . match ($par) {
                'client'  => $client,
                'produit' => $produit,
                default   => '(' . $client . ' OR ' . $produit . ')',
            };
            $like = '%' . $q . '%';
            $params = match ($par) {
                'client'  => ['q1' => $like, 'q2' => $like, 'q3' => $like],
                'produit' => ['q4' => $like],
                default   => ['q1' => $like, 'q2' => $like, 'q3' => $like, 'q4' => $like],
            };
        }
        $from = ' FROM favoris f
                  JOIN utilisateur u ON f.id_user = u.id_utilisateur
                  JOIN produit p     ON f.id_produit = p.id_produit
                  JOIN categorie c   ON p.id_categorie = c.id_categorie';

        $count = $this->db->prepare('SELECT COUNT(*)' . $from . $where);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE_ADMIN));
        $page  = min($page, $pages);

        $stmt = $this->db->prepare(
            "SELECT f.*, CONCAT(u.prenom, ' ', u.nom) AS user_nom, u.email AS user_email,
                    p.nom AS produit_nom, p.prix AS produit_prix, c.nom AS categorie_nom" . $from . $where
            . ' ORDER BY u.nom ASC, u.prenom ASC, f.date_ajout DESC, f.id_favori DESC'
            . ' LIMIT ' . self::PER_PAGE_ADMIN . ' OFFSET ' . (($page - 1) * self::PER_PAGE_ADMIN)
        );
        $stmt->execute($params);
        $favoris = array_map([FavorisModel::class, 'fromArray'], $stmt->fetchAll());
        return compact('favoris', 'total', 'page', 'pages', 'q', 'par');
    }

    /** Chiffres clés du Back Office : total, clients concernés, produit le plus ajouté en favori. */
    public function stats(): array
    {
        $t = $this->db->query('SELECT COUNT(*) AS nb, COUNT(DISTINCT id_user) AS clients FROM favoris')->fetch();
        $top = $this->db->query(
            'SELECT p.nom, COUNT(*) AS nb FROM favoris f JOIN produit p ON f.id_produit = p.id_produit
             GROUP BY p.id_produit, p.nom ORDER BY nb DESC, p.nom ASC LIMIT 1'
        )->fetch();
        return [
            'total' => (int) $t['nb'], 'clients' => (int) $t['clients'],
            'topNom' => $top ? (string) $top['nom'] : '—', 'topNb' => $top ? (int) $top['nb'] : 0,
        ];
    }

    // ==============================================================
    // BACK OFFICE — suppression : l'administrateur peut supprimer n'importe quel favori
    // ==============================================================

    public function supprimerAdmin(int $idFavori, array $post): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $stmt = $this->db->prepare('DELETE FROM favoris WHERE id_favori = :id');
        $stmt->execute(['id' => $idFavori]);
        return $stmt->rowCount() === 1 ? null : 'Favori introuvable.';
    }
}
