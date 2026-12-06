<?php
/**
 * models/FavorisModel.php
 * Représente UN favori : un produit mis de côté par un client (Wishlist).
 * Uniquement des attributs privés + getters/setters. Aucune requête SQL ici (règle MVC du projet).
 */
require_once __DIR__ . '/ProduitModel.php';

class FavorisModel
{
    private int $id = 0;
    private int $idUser = 0;
    private int $idProduit = 0;
    private string $dateAjout = '';
    private string $userNom = '';      // jointure avec la table utilisateur (Back Office)
    private string $userEmail = '';    // jointure avec la table utilisateur (Back Office)
    private string $produitNom = '';   // jointure avec la table produit
    private float $produitPrix = 0.0;  // jointure avec la table produit
    private string $categorieNom = ''; // jointure avec la table categorie
    private ?ProduitModel $produit = null; // produit complet (promotion, note…) pour la page « Mes favoris »

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getIdUser(): int { return $this->idUser; }
    public function getIdProduit(): int { return $this->idProduit; }
    public function getDateAjout(): string { return $this->dateAjout; }
    public function getUserNom(): string { return $this->userNom; }
    public function getUserEmail(): string { return $this->userEmail; }
    public function getProduitNom(): string { return $this->produitNom; }
    public function getProduitPrix(): float { return $this->produitPrix; }
    public function getCategorieNom(): string { return $this->categorieNom; }
    public function getProduit(): ?ProduitModel { return $this->produit; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setIdUser(int $idUser): void { $this->idUser = $idUser; }
    public function setIdProduit(int $idProduit): void { $this->idProduit = $idProduit; }
    public function setDateAjout(string $dateAjout): void { $this->dateAjout = $dateAjout; }
    public function setUserNom(string $userNom): void { $this->userNom = $userNom; }
    public function setUserEmail(string $userEmail): void { $this->userEmail = $userEmail; }
    public function setProduitNom(string $produitNom): void { $this->produitNom = $produitNom; }
    public function setProduitPrix(float $produitPrix): void { $this->produitPrix = $produitPrix; }
    public function setCategorieNom(string $categorieNom): void { $this->categorieNom = $categorieNom; }
    public function setProduit(?ProduitModel $produit): void { $this->produit = $produit; }

    /** Transforme une ligne SQL (tableau associatif) en objet FavorisModel. */
    public static function fromArray(array $row): self
    {
        $f = new self();
        $f->setId((int) ($row['id_favori'] ?? 0));
        $f->setIdUser((int) ($row['id_user'] ?? 0));
        $f->setIdProduit((int) ($row['id_produit'] ?? 0));
        $f->setDateAjout((string) ($row['date_ajout'] ?? ''));
        $f->setUserNom((string) ($row['user_nom'] ?? ''));
        $f->setUserEmail((string) ($row['user_email'] ?? ''));
        $f->setProduitNom((string) ($row['produit_nom'] ?? ''));
        $f->setProduitPrix((float) ($row['produit_prix'] ?? 0));
        $f->setCategorieNom((string) ($row['categorie_nom'] ?? ''));
        return $f;
    }
}
