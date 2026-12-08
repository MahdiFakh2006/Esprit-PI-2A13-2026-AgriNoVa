<?php
/**
 * models/ProduitModel.php
 * Représente UN produit du catalogue. Uniquement des attributs privés + getters/setters.
 * Aucune requête SQL ici (règle MVC du projet).
 */
class ProduitModel
{
    /** [AgriNoVa+] Stock : alerte vendeur quand le stock est inférieur ou égal à ce seuil. */
    public const SEUIL_STOCK_BAS = 5;

    private int $id = 0;
    private string $nom = '';
    private string $description = '';
    private float $prix = 0.0;
    private int $stock = 0;
    private string $image = '';
    private int $idCategorie = 0;
    private int $idVendeur = 0;
    private string $categorieNom = ''; // obtenu par jointure avec la table categorie
    private string $vendeurNom = '';   // obtenu par jointure avec la table utilisateur
    // [AgriNoVa+] Promotions et avis : valeurs calculées par la requête SQL du catalogue (aucun SQL ici)
    private int $promoPourcentage = 0;  // 0 = aucune promotion active aujourd'hui
    private string $promoDateFin = '';  // date de fin de la promotion active (AAAA-MM-JJ)
    private float $noteMoyenne = 0.0;   // moyenne des notes (0 si aucun avis)
    private int $nbAvis = 0;

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getId(): int { return $this->id; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getPrix(): float { return $this->prix; }
    public function getStock(): int { return $this->stock; }
    public function getImage(): string { return $this->image; }
    public function getIdCategorie(): int { return $this->idCategorie; }
    public function getIdVendeur(): int { return $this->idVendeur; }
    public function getCategorieNom(): string { return $this->categorieNom; }
    public function getVendeurNom(): string { return $this->vendeurNom; }
    public function isEnRupture(): bool { return $this->stock <= 0; }

    // [AgriNoVa+] Stock intelligent : vrai si le stock est <= 5 (rupture comprise)
    public function isStockBas(): bool { return $this->stock <= self::SEUIL_STOCK_BAS; }

    // [AgriNoVa+] Promotions
    public function getPromoPourcentage(): int { return $this->promoPourcentage; }
    public function getPromoDateFin(): string { return $this->promoDateFin; }
    public function hasPromo(): bool { return $this->promoPourcentage > 0; }
    /** Prix à payer : prix promotionnel si une promotion est active, sinon prix normal. */
    public function getPrixFinal(): float
    {
        return $this->hasPromo() ? self::calculerPrixPromo($this->prix, $this->promoPourcentage) : $this->prix;
    }
    /** UNIQUE formule du prix réduit (utilisée par l'affichage ET par la commande) : arrondi à 2 décimales, minimum 0,01. */
    public static function calculerPrixPromo(float $prix, int $pourcentage): float
    {
        if ($pourcentage <= 0) {
            return $prix;
        }
        return max(0.01, round($prix * (100 - $pourcentage) / 100, 2));
    }

    // [AgriNoVa+] Avis
    public function getNoteMoyenne(): float { return $this->noteMoyenne; }
    public function getNbAvis(): int { return $this->nbAvis; }

    // ---------- Setters ----------
    public function setId(int $id): void { $this->id = $id; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setPrix(float $prix): void { $this->prix = $prix; }
    public function setStock(int $stock): void { $this->stock = $stock; }
    public function setImage(string $image): void { $this->image = $image; }
    public function setIdCategorie(int $idCategorie): void { $this->idCategorie = $idCategorie; }
    public function setIdVendeur(int $idVendeur): void { $this->idVendeur = $idVendeur; }
    public function setCategorieNom(string $categorieNom): void { $this->categorieNom = $categorieNom; }
    public function setVendeurNom(string $vendeurNom): void { $this->vendeurNom = $vendeurNom; }
    public function setPromoPourcentage(int $promoPourcentage): void { $this->promoPourcentage = $promoPourcentage; }
    public function setPromoDateFin(string $promoDateFin): void { $this->promoDateFin = $promoDateFin; }
    public function setNoteMoyenne(float $noteMoyenne): void { $this->noteMoyenne = $noteMoyenne; }
    public function setNbAvis(int $nbAvis): void { $this->nbAvis = $nbAvis; }

    /** Transforme une ligne SQL (tableau associatif) en objet ProduitModel. */
    public static function fromArray(array $row): self
    {
        $p = new self();
        $p->setId((int) ($row['id_produit'] ?? 0));
        $p->setNom((string) ($row['nom'] ?? ''));
        $p->setDescription((string) ($row['description'] ?? ''));
        $p->setPrix((float) ($row['prix'] ?? 0));
        $p->setStock((int) ($row['stock'] ?? 0));
        $p->setImage((string) ($row['image'] ?? ''));
        $p->setIdCategorie((int) ($row['id_categorie'] ?? 0));
        $p->setIdVendeur((int) ($row['id_vendeur'] ?? 0));
        $p->setCategorieNom((string) ($row['categorie_nom'] ?? ''));
        $p->setVendeurNom((string) ($row['vendeur_nom'] ?? ''));
        $p->setPromoPourcentage((int) ($row['promo_pourcentage'] ?? 0));
        $p->setPromoDateFin((string) ($row['promo_date_fin'] ?? ''));
        $p->setNoteMoyenne((float) ($row['note_moyenne'] ?? 0));
        $p->setNbAvis((int) ($row['nb_avis'] ?? 0));
        return $p;
    }
}
