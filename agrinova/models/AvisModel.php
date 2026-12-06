<?php
/**
 * models/AvisModel.php  —  MODULE 2 : Système d'avis et de notation
 * Représente UN avis (note de 1 à 5 + commentaire) d'un agriculteur sur un produit.
 * Uniquement des attributs privés + getters/setters. Aucune requête SQL ici (règle MVC du projet).
 */
class AvisModel
{
    public const NOTE_MIN = 1;
    public const NOTE_MAX = 5;

    private int $id = 0;
    private int $idProduit = 0;
    private int $idCommande = 0;
    private int $idAgriculteur = 0;
    private int $note = 0;
    private string $commentaire = '';
    private string $dateAvis = '';
    private string $auteurNom = '';   // « Karim B. » (jointure avec utilisateur ; le nom complet reste privé)
    private string $produitNom = '';  // jointure avec produit (liste du Back Office)

    public function __construct()
    {
    }

    public function getId(): int { return $this->id; }
    public function getIdProduit(): int { return $this->idProduit; }
    public function getIdCommande(): int { return $this->idCommande; }
    public function getIdAgriculteur(): int { return $this->idAgriculteur; }
    public function getNote(): int { return $this->note; }
    public function getCommentaire(): string { return $this->commentaire; }
    public function getDateAvis(): string { return $this->dateAvis; }
    public function getAuteurNom(): string { return $this->auteurNom; }
    public function getProduitNom(): string { return $this->produitNom; }

    public function setId(int $id): void { $this->id = $id; }
    public function setIdProduit(int $idProduit): void { $this->idProduit = $idProduit; }
    public function setIdCommande(int $idCommande): void { $this->idCommande = $idCommande; }
    public function setIdAgriculteur(int $idAgriculteur): void { $this->idAgriculteur = $idAgriculteur; }
    public function setNote(int $note): void { $this->note = $note; }
    public function setCommentaire(string $commentaire): void { $this->commentaire = $commentaire; }
    public function setDateAvis(string $dateAvis): void { $this->dateAvis = $dateAvis; }
    public function setAuteurNom(string $auteurNom): void { $this->auteurNom = $auteurNom; }
    public function setProduitNom(string $produitNom): void { $this->produitNom = $produitNom; }

    /** Transforme une ligne SQL (tableau associatif) en objet AvisModel. */
    public static function fromArray(array $row): self
    {
        $a = new self();
        $a->setId((int) ($row['id_avis'] ?? 0));
        $a->setIdProduit((int) ($row['id_produit'] ?? 0));
        $a->setIdCommande((int) ($row['id_commande'] ?? 0));
        $a->setIdAgriculteur((int) ($row['id_agriculteur'] ?? 0));
        $a->setNote((int) ($row['note'] ?? 0));
        $a->setCommentaire((string) ($row['commentaire'] ?? ''));
        $a->setDateAvis((string) ($row['date_avis'] ?? ''));
        $a->setAuteurNom((string) ($row['auteur_nom'] ?? ''));
        $a->setProduitNom((string) ($row['produit_nom'] ?? ''));
        return $a;
    }
}
