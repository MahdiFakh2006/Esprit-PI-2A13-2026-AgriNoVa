<?php
/**
 * models/PromotionModel.php  —  MODULE 2 : Promotions automatiques
 * Représente UNE promotion d'un produit. Uniquement des attributs privés + getters/setters.
 * Aucune requête SQL ici (règle MVC du projet).
 */
require_once __DIR__ . '/ProduitModel.php';

class PromotionModel
{
    public const POURCENTAGE_MIN = 1;
    public const POURCENTAGE_MAX = 50;

    private int $id = 0;
    private int $idProduit = 0;
    private int $pourcentage = 0;
    private string $dateDebut = '';
    private string $dateFin = '';
    private string $statut = 'a_venir';   // a_venir | active | terminee (calculé par SQL avec CURDATE())
    private string $produitNom = '';      // jointure avec la table produit
    private float $prixNormal = 0.0;      // jointure avec la table produit

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getIdProduit(): int { return $this->idProduit; }
    public function getPourcentage(): int { return $this->pourcentage; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDateFin(): string { return $this->dateFin; }
    public function getStatut(): string { return $this->statut; }
    public function getProduitNom(): string { return $this->produitNom; }
    public function getPrixNormal(): float { return $this->prixNormal; }
    public function getPrixPromo(): float { return ProduitModel::calculerPrixPromo($this->prixNormal, $this->pourcentage); }
    public function isActive(): bool { return $this->statut === 'active'; }

    public function setId(int $id): void { $this->id = $id; }
    public function setIdProduit(int $idProduit): void { $this->idProduit = $idProduit; }
    public function setPourcentage(int $pourcentage): void { $this->pourcentage = $pourcentage; }
    public function setDateDebut(string $dateDebut): void { $this->dateDebut = $dateDebut; }
    public function setDateFin(string $dateFin): void { $this->dateFin = $dateFin; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setProduitNom(string $produitNom): void { $this->produitNom = $produitNom; }
    public function setPrixNormal(float $prixNormal): void { $this->prixNormal = $prixNormal; }

    /** Transforme une ligne SQL (tableau associatif) en objet PromotionModel. */
    public static function fromArray(array $row): self
    {
        $m = new self();
        $m->setId((int) ($row['id_promotion'] ?? 0));
        $m->setIdProduit((int) ($row['id_produit'] ?? 0));
        $m->setPourcentage((int) ($row['pourcentage'] ?? 0));
        $m->setDateDebut((string) ($row['date_debut'] ?? ''));
        $m->setDateFin((string) ($row['date_fin'] ?? ''));
        $m->setStatut((string) ($row['statut_calcule'] ?? 'a_venir'));
        $m->setProduitNom((string) ($row['produit_nom'] ?? ''));
        $m->setPrixNormal((float) ($row['prix'] ?? 0));
        return $m;
    }
}
