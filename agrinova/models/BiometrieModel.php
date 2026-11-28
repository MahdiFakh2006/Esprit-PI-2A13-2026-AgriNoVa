<?php
/**
 * models/BiometrieModel.php
 * Représente LA configuration biométrique d'un utilisateur (visage + geste secret).
 * Uniquement des attributs privés + getters/setters. Aucune requête SQL ici (règle MVC du projet).
 */
class BiometrieModel
{
    private int $idUtilisateur = 0;
    private array $descripteurVisage = [];   // 1024 nombres calculés par l'IA (aucune photo n'est stockée)
    private string $gestesHash = '';         // séquence de gestes hachée, comme un mot de passe
    private string $dateActivation = '';
    private ?string $derniereUtilisation = null;

    public function __construct()
    {
    }

    // ---------- Getters ----------
    public function getIdUtilisateur(): int { return $this->idUtilisateur; }
    public function getDescripteurVisage(): array { return $this->descripteurVisage; }
    public function getGestesHash(): string { return $this->gestesHash; }
    public function getDateActivation(): string { return $this->dateActivation; }
    public function getDerniereUtilisation(): ?string { return $this->derniereUtilisation; }

    // ---------- Setters ----------
    public function setIdUtilisateur(int $id): void { $this->idUtilisateur = $id; }
    public function setDescripteurVisage(array $descripteur): void { $this->descripteurVisage = $descripteur; }
    public function setGestesHash(string $hash): void { $this->gestesHash = $hash; }
    public function setDateActivation(string $date): void { $this->dateActivation = $date; }
    public function setDerniereUtilisation(?string $date): void { $this->derniereUtilisation = $date; }

    /** Transforme une ligne SQL en objet BiometrieModel. */
    public static function fromArray(array $row): self
    {
        $bio = new self();
        $bio->setIdUtilisateur((int) ($row['id_utilisateur'] ?? 0));
        $bio->setDescripteurVisage(json_decode((string) ($row['descripteur_visage'] ?? '[]'), true) ?: []);
        $bio->setGestesHash((string) ($row['gestes_hash'] ?? ''));
        $bio->setDateActivation((string) ($row['date_activation'] ?? ''));
        $bio->setDerniereUtilisation(isset($row['derniere_utilisation']) ? (string) $row['derniere_utilisation'] : null);
        return $bio;
    }
}
