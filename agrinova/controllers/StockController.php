<?php
/**
 * controllers/StockController.php  —  MODULE 2 : Gestion intelligente du stock
 *
 * Règles métier :
 *   1. Chaque produit a une quantité en stock (colonne produit.stock).
 *   2. Une commande n'est acceptée que si la quantité demandée est disponible.
 *   3. Sinon elle est refusée avec un message explicatif.
 *   4. Quand la commande est enregistrée, le stock diminue automatiquement (dans la même transaction).
 *   5. Stock <= 5 : alerte affichée au vendeur du produit.
 *   6. Le stock ne peut jamais être négatif (contrôle PHP + UPDATE gardé + CHECK + trigger SQL).
 *
 * La vérification et la baisse du stock pendant la commande sont appelées par
 * CommandeController::placeOrder() ; ce contrôleur regroupe les règles pour qu'elles restent au même endroit.
 */
require_once __DIR__ . '/../models/ProduitModel.php';

class StockController
{
    public const SEUIL_ALERTE = ProduitModel::SEUIL_STOCK_BAS; // 5

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /**
     * Produits d'UN vendeur dont le stock est <= 5 (rupture comprise), les plus urgents d'abord.
     * @return ProduitModel[]
     */
    public function alertesVendeur(int $idVendeur): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, c.nom AS categorie_nom
             FROM produit p JOIN categorie c ON p.id_categorie = c.id_categorie
             WHERE p.id_vendeur = :v AND p.stock <= :seuil
             ORDER BY p.stock ASC, p.nom ASC'
        );
        $stmt->execute(['v' => $idVendeur, 'seuil' => self::SEUIL_ALERTE]);
        return array_map([ProduitModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /**
     * Diminue le stock de $quantite. UPDATE « gardé » : la condition stock >= :q est testée par MySQL
     * au moment même de l'écriture, donc le stock ne peut pas passer sous 0, même si deux clients
     * commandent en même temps.
     * @return bool true si le stock a été diminué, false s'il était insuffisant
     */
    public static function decrementer(PDO $db, int $idProduit, int $quantite): bool
    {
        if ($quantite < 1) {
            return false;
        }
        $stmt = $db->prepare('UPDATE produit SET stock = stock - :q WHERE id_produit = :p AND stock >= :q2');
        $stmt->execute(['q' => $quantite, 'p' => $idProduit, 'q2' => $quantite]);
        return $stmt->rowCount() === 1;
    }

    /** Message affiché au client quand le stock ne suffit pas. */
    public static function messageInsuffisant(string $nomProduit, int $demande, int $disponible): string
    {
        if ($disponible <= 0) {
            return 'Commande refusée : « ' . $nomProduit . ' » est en rupture de stock.';
        }
        return 'Commande refusée : stock insuffisant pour « ' . $nomProduit . ' ». Vous demandez '
            . $demande . ' exemplaire(s) mais il n’en reste que ' . $disponible . '. Réduisez la quantité dans votre panier.';
    }
}
