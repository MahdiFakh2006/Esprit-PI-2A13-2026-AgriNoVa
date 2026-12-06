<?php
/**
 * models/TraductionModel.php  —  [AgriNoVa+] MODULE 2 : traduction IA des produits
 * Représente UNE traduction d'un produit dans UNE langue (table traduction_produit).
 * Attributs privés + getters/setters + fromArray() ; aucun SQL (voir controllers/TraductionController.php).
 */
class TraductionModel
{
    private int $id = 0;
    private int $idProduit = 0;
    private string $langue = 'fr';
    private string $nom = '';
    private string $description = '';
    private string $statut = 'brouillon';
    private string $source = 'ia';
    private string $langueSource = '';
    private string $hashSource = '';
    private string $dateTraduction = '';
    private string $dateModification = '';

    public function getId(): int { return $this->id; }
    public function getIdProduit(): int { return $this->idProduit; }
    public function getLangue(): string { return $this->langue; }
    public function getNom(): string { return $this->nom; }
    public function getDescription(): string { return $this->description; }
    public function getStatut(): string { return $this->statut; }
    public function getSource(): string { return $this->source; }
    public function getLangueSource(): string { return $this->langueSource; }
    public function getHashSource(): string { return $this->hashSource; }
    public function getDateTraduction(): string { return $this->dateTraduction; }
    public function getDateModification(): string { return $this->dateModification; }
    public function isValide(): bool { return $this->statut === 'valide'; }

    /** Vrai si le nom ou la description originaux ont changé depuis la traduction. */
    public function isARevoir(string $hashActuel): bool
    {
        return $this->hashSource !== '' && !hash_equals($this->hashSource, $hashActuel);
    }

    public function setId(int $id): void { $this->id = $id; }
    public function setIdProduit(int $id): void { $this->idProduit = $id; }
    public function setLangue(string $langue): void { $this->langue = $langue; }
    public function setNom(string $nom): void { $this->nom = $nom; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function setStatut(string $statut): void { $this->statut = $statut; }
    public function setSource(string $source): void { $this->source = $source; }
    public function setLangueSource(string $langue): void { $this->langueSource = $langue; }
    public function setHashSource(string $hash): void { $this->hashSource = $hash; }
    public function setDateTraduction(string $date): void { $this->dateTraduction = $date; }
    public function setDateModification(string $date): void { $this->dateModification = $date; }

    public static function fromArray(array $row): self
    {
        $t = new self();
        $t->setId((int) ($row['id_traduction'] ?? 0));
        $t->setIdProduit((int) ($row['id_produit'] ?? 0));
        $t->setLangue((string) ($row['langue'] ?? 'fr'));
        $t->setNom((string) ($row['nom_traduit'] ?? ''));
        $t->setDescription((string) ($row['description_traduite'] ?? ''));
        $t->setStatut((string) ($row['statut'] ?? 'brouillon'));
        $t->setSource((string) ($row['source'] ?? 'ia'));
        $t->setLangueSource((string) ($row['langue_source'] ?? ''));
        $t->setHashSource((string) ($row['hash_source'] ?? ''));
        $t->setDateTraduction((string) ($row['date_traduction'] ?? ''));
        $t->setDateModification((string) ($row['date_modification'] ?? ''));
        return $t;
    }
}
