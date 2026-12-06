<?php
/**
 * controllers/PromotionController.php  —  MODULE 2 : Promotions automatiques
 *
 * Règles métier :
 *   1. Le vendeur applique une réduction sur UN DE SES produits (jamais sur celui d'un autre).
 *   2. La réduction est un pourcentage entier entre 1 % et 50 %.
 *   3. Prix promotionnel = prix normal × (100 − pourcentage) / 100, arrondi à 2 décimales.
 *   4. Une promotion a une date de début (pas dans le passé) et une date de fin (>= début).
 *   5. Elle n'est active que du jour de début au jour de fin INCLUS (comparaison avec CURDATE() de MySQL).
 *   6. Le lendemain de la date de fin, le produit retrouve son prix normal tout seul : le prix de base
 *      n'est jamais modifié et aucune tâche planifiée n'est nécessaire.
 *   7. Deux promotions d'un même produit ne peuvent pas se chevaucher.
 *   8. Le client voit : prix normal barré, prix promotionnel, pourcentage (et la date de fin sur la fiche).
 *   9. Le prix promotionnel est celui réellement facturé dans la commande.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/ProduitModel.php';
require_once __DIR__ . '/../models/PromotionModel.php';

class PromotionController
{
    /**
     * Colonnes SQL ajoutées aux requêtes produit (alias « p ») : pourcentage et date de fin de la promotion
     * ACTIVE aujourd'hui (0 / NULL s'il n'y en a pas). Réutilisé par le catalogue, le panier et la commande.
     */
    public const SQL_COLONNE_PROMO =
        'COALESCE((SELECT pr.pourcentage FROM promotion pr
                   WHERE pr.id_produit = p.id_produit AND CURDATE() BETWEEN pr.date_debut AND pr.date_fin
                   ORDER BY pr.pourcentage DESC, pr.id_promotion DESC LIMIT 1), 0) AS promo_pourcentage,
         (SELECT pr.date_fin FROM promotion pr
          WHERE pr.id_produit = p.id_produit AND CURDATE() BETWEEN pr.date_debut AND pr.date_fin
          ORDER BY pr.pourcentage DESC, pr.id_promotion DESC LIMIT 1) AS promo_date_fin';

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    /** Date du jour selon MySQL (la même horloge que celle qui décide si une promotion est active). */
    private function today(): string
    {
        return (string) $this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    /** « 2026-12-31 » → DateTimeImmutable, ou null si la date n'existe pas (ex : 2026-02-31). */
    private static function parseDate(string $raw): ?DateTimeImmutable
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', trim($raw));
        return ($d !== false && $d->format('Y-m-d') === trim($raw)) ? $d : null;
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    /** @return array<int, string> id_produit => nom des produits du vendeur (liste déroulante du formulaire) */
    public function produitsDuVendeur(int $idVendeur): array
    {
        $stmt = $this->db->prepare('SELECT id_produit, nom FROM produit WHERE id_vendeur = :v ORDER BY nom ASC');
        $stmt->execute(['v' => $idVendeur]);
        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[(int) $row['id_produit']] = (string) $row['nom'];
        }
        return $list;
    }

    /** @return PromotionModel[] toutes les promotions des produits du vendeur, les plus récentes d'abord */
    public function mesPromotions(int $idVendeur): array
    {
        $stmt = $this->db->prepare(
            "SELECT pr.*, p.nom AS produit_nom, p.prix,
                    CASE WHEN CURDATE() < pr.date_debut THEN 'a_venir'
                         WHEN CURDATE() > pr.date_fin   THEN 'terminee'
                         ELSE 'active' END AS statut_calcule
             FROM promotion pr JOIN produit p ON p.id_produit = pr.id_produit
             WHERE p.id_vendeur = :v
             ORDER BY pr.date_debut DESC, pr.id_promotion DESC"
        );
        $stmt->execute(['v' => $idVendeur]);
        return array_map([PromotionModel::class, 'fromArray'], $stmt->fetchAll());
    }

    // ==============================================================
    // CRÉATION (le vendeur applique une réduction)
    // @return array erreurs par champ ('global' pour une erreur générale) ; vide = succès
    // ==============================================================

    public function create(array $post, int $idVendeur): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $errors = [];

        // 1. Le produit doit appartenir au vendeur connecté
        $idProduit = (int) ($post['id_produit'] ?? 0);
        $stmt = $this->db->prepare('SELECT id_produit FROM produit WHERE id_produit = :p AND id_vendeur = :v');
        $stmt->execute(['p' => $idProduit, 'v' => $idVendeur]);
        if ($idProduit <= 0 || !$stmt->fetch()) {
            $errors['id_produit'] = 'Veuillez choisir un de vos produits.';
        }

        // 2. Pourcentage : entier de 1 à 50
        $pctRaw = trim((string) ($post['pourcentage'] ?? ''));
        $pct = 0;
        if (!preg_match('/^\d{1,3}$/', $pctRaw)) {
            $errors['pourcentage'] = 'Le pourcentage doit être un nombre entier.';
        } else {
            $pct = (int) $pctRaw;
            if ($pct < PromotionModel::POURCENTAGE_MIN || $pct > PromotionModel::POURCENTAGE_MAX) {
                $errors['pourcentage'] = 'La réduction doit être comprise entre ' . PromotionModel::POURCENTAGE_MIN
                    . ' % et ' . PromotionModel::POURCENTAGE_MAX . ' %.';
            }
        }

        // 3. Dates
        $debut = self::parseDate((string) ($post['date_debut'] ?? ''));
        $fin = self::parseDate((string) ($post['date_fin'] ?? ''));
        $today = $this->today();
        if ($debut === null) {
            $errors['date_debut'] = 'Date de début invalide.';
        } elseif ($debut->format('Y-m-d') < $today) {
            $errors['date_debut'] = 'La date de début ne peut pas être dans le passé.';
        }
        if ($fin === null) {
            $errors['date_fin'] = 'Date de fin invalide.';
        } elseif ($debut !== null && $fin < $debut) {
            $errors['date_fin'] = 'La date de fin doit être égale ou postérieure à la date de début.';
        }

        // 4. Pas de chevauchement avec une autre promotion du même produit
        if (!$errors) {
            $stmt = $this->db->prepare(
                'SELECT COUNT(*) FROM promotion WHERE id_produit = :p AND date_debut <= :fin AND date_fin >= :debut'
            );
            $stmt->execute(['p' => $idProduit, 'fin' => $fin->format('Y-m-d'), 'debut' => $debut->format('Y-m-d')]);
            if ((int) $stmt->fetchColumn() > 0) {
                $errors['date_debut'] = 'Ce produit a déjà une promotion sur cette période. Choisissez d’autres dates.';
            }
        }
        if ($errors) {
            return $errors;
        }

        $this->db->prepare(
            'INSERT INTO promotion (id_produit, pourcentage, date_debut, date_fin)
             VALUES (:p, :pct, :debut, :fin)'
        )->execute(['p' => $idProduit, 'pct' => $pct, 'debut' => $debut->format('Y-m-d'), 'fin' => $fin->format('Y-m-d')]);
        return [];
    }

    // ==============================================================
    // SUPPRESSION : un vendeur ne supprime que les promotions de SES produits
    // ==============================================================

    public function delete(int $idPromotion, array $post, int $idVendeur): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        $stmt = $this->db->prepare(
            'DELETE pr FROM promotion pr JOIN produit p ON p.id_produit = pr.id_produit
             WHERE pr.id_promotion = :id AND p.id_vendeur = :v'
        );
        $stmt->execute(['id' => $idPromotion, 'v' => $idVendeur]);
        return $stmt->rowCount() === 1 ? null : 'Promotion introuvable ou non autorisée.';
    }
}
