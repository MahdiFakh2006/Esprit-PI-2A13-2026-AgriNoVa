<?php
declare(strict_types=1);

class Arbre
{
    private ?int $idArbre = null;
    private ?int $idAgriculteur = null;
    private string $variete = '';
    private int $ageAns = 0;
    private string $region = '';
    private float $prixAnnuel = 0.0;
    private string $statut = 'en_attente';
    private ?string $description = null;
    private ?string $journalRecolte = null;
    private ?float $latitude = null;   // position GPS de l'olivier (carte intelligente), facultative
    private ?float $longitude = null;

    public static function fromArray(array $row): self
    {
        $arbre = new self();
        if (isset($row['id_arbre']) && $row['id_arbre'] !== '') {
            $arbre->setIdArbre((int)$row['id_arbre']);
        }
        if (isset($row['id_agriculteur']) && $row['id_agriculteur'] !== '') {
            $arbre->setIdAgriculteur((int)$row['id_agriculteur']);
        }
        $arbre->setVariete((string)($row['variete'] ?? ''));
        $arbre->setAgeAns((int)($row['age_ans'] ?? 0));
        $arbre->setRegion((string)($row['region'] ?? ''));
        $arbre->setPrixAnnuel((float)($row['prix_annuel'] ?? 0));
        $arbre->setStatut((string)($row['statut'] ?? 'en_attente'));
        $arbre->setDescription($row['description'] ?? null);
        $arbre->setJournalRecolte($row['journal_recolte'] ?? null);
        $arbre->setLatitude(isset($row['latitude']) && $row['latitude'] !== '' ? (float) $row['latitude'] : null);
        $arbre->setLongitude(isset($row['longitude']) && $row['longitude'] !== '' ? (float) $row['longitude'] : null);
        return $arbre;
    }

    public function getIdArbre(): ?int { return $this->idArbre; }
    public function getIdAgriculteur(): ?int { return $this->idAgriculteur; }
    public function getVariete(): string { return $this->variete; }
    public function getAgeAns(): int { return $this->ageAns; }
    public function getRegion(): string { return $this->region; }
    public function getPrixAnnuel(): float { return $this->prixAnnuel; }
    public function getStatut(): string { return $this->statut; }
    public function getDescription(): ?string { return $this->description; }
    public function getJournalRecolte(): ?string { return $this->journalRecolte; }
    public function getLatitude(): ?float { return $this->latitude; }
    public function getLongitude(): ?float { return $this->longitude; }
    public function setLatitude(?float $lat): void { $this->latitude = $lat; }
    public function setLongitude(?float $lon): void { $this->longitude = $lon; }

    public function setIdArbre(?int $idArbre): void { $this->idArbre = $idArbre; }
    public function setIdAgriculteur(?int $idAgriculteur): void { $this->idAgriculteur = $idAgriculteur; }
    public function setVariete(string $variete): void { $this->variete = trim($variete); }
    public function setAgeAns(int $ageAns): void { $this->ageAns = max(0, $ageAns); }
    public function setRegion(string $region): void { $this->region = trim($region); }
    public function setPrixAnnuel(float $prixAnnuel): void { $this->prixAnnuel = max(0.0, $prixAnnuel); }

    public function setStatut(string $statut): void
    {
        $allowed = ['en_attente', 'valide', 'refuse'];
        $this->statut = in_array($statut, $allowed, true) ? $statut : 'en_attente';
    }

    public function setDescription(?string $description): void
    {
        $this->description = ($description !== null && trim($description) !== '') ? trim($description) : null;
    }

    public function setJournalRecolte(?string $journalRecolte): void
    {
        $this->journalRecolte = ($journalRecolte !== null && trim($journalRecolte) !== '') ? trim($journalRecolte) : null;
    }
}

class ArbreModel
{
    public function __construct(private PDO $db) {}

    public function findValides(?string $region = null, ?string $variete = null): array
    {
        $sql = "SELECT * FROM arbre WHERE statut = 'valide'";
        $params = [];

        if ($region !== null && trim($region) !== '') {
            $sql .= " AND region = :region";
            $params['region'] = trim($region);
        }
        if ($variete !== null && trim($variete) !== '') {
            $sql .= " AND variete LIKE :variete";
            $params['variete'] = '%' . trim($variete) . '%';
        }

        $sql .= " ORDER BY id_arbre DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function findByAgriculteur(int $idAgriculteur): array
    {
        $stmt = $this->db->prepare("SELECT * FROM arbre WHERE id_agriculteur = :id_agriculteur ORDER BY id_arbre DESC");
        $stmt->execute(['id_agriculteur' => $idAgriculteur]);
        return $stmt->fetchAll();
    }

    public function findAll(): array
    {
        return $this->db->query("SELECT * FROM arbre ORDER BY id_arbre DESC")->fetchAll();
    }

    public function findById(int $idArbre): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM arbre WHERE id_arbre = :id");
        $stmt->execute(['id' => $idArbre]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(Arbre $arbre): bool
    {
        $sql = "INSERT INTO arbre (id_agriculteur, variete, age_ans, region, prix_annuel, statut, description, journal_recolte, latitude, longitude)
                VALUES (:id_agriculteur, :variete, :age_ans, :region, :prix_annuel, :statut, :description, :journal_recolte, :latitude, :longitude)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id_agriculteur' => $arbre->getIdAgriculteur(),
            'variete' => $arbre->getVariete(),
            'age_ans' => $arbre->getAgeAns(),
            'region' => $arbre->getRegion(),
            'prix_annuel' => $arbre->getPrixAnnuel(),
            'statut' => $arbre->getStatut(),
            'description' => $arbre->getDescription(),
            'journal_recolte' => $arbre->getJournalRecolte(),
            'latitude' => $arbre->getLatitude(),
            'longitude' => $arbre->getLongitude(),
        ]);
    }

    public function updateStatut(int $idArbre, string $statut): bool
    {
        if (!in_array($statut, ['en_attente', 'valide', 'refuse'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE arbre SET statut = :statut WHERE id_arbre = :id");
        return $stmt->execute(['statut' => $statut, 'id' => $idArbre]);
    }

    public function updateJournal(int $idArbre, string $journalRecolte): bool
    {
        $stmt = $this->db->prepare("UPDATE arbre SET journal_recolte = :journal WHERE id_arbre = :id");
        return $stmt->execute(['journal' => trim($journalRecolte), 'id' => $idArbre]);
    }

    public function delete(int $idArbre): bool
    {
        $stmt = $this->db->prepare("DELETE FROM arbre WHERE id_arbre = :id");
        return $stmt->execute(['id' => $idArbre]);
    }
}
