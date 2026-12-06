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

    /**
     * Retourne les oliviers validés avec indication s'ils ont déjà un parrainage actif
     */
    public function findValides(?string $region = null, ?string $variete = null, string $tri = 'recent'): array
    {
        $sql = "SELECT a.*,
                       (SELECT COUNT(*) FROM parrainage p WHERE p.id_arbre = a.id_arbre AND p.statut = 'actif') AS est_parraine
                FROM arbre a
                WHERE a.statut = 'valide'";
        $params = [];

        if ($region !== null && trim($region) !== '') {
            $sql .= " AND a.region LIKE :region";
            $params['region'] = '%' . trim($region) . '%';
        }
        if ($variete !== null && trim($variete) !== '') {
            $sql .= " AND a.variete LIKE :variete";
            $params['variete'] = '%' . trim($variete) . '%';
        }

        $sql .= match ($tri) {
            'prix_asc'  => " ORDER BY a.prix_annuel ASC",
            'prix_desc' => " ORDER BY a.prix_annuel DESC",
            'age_desc'  => " ORDER BY a.age_ans DESC",
            default     => " ORDER BY a.id_arbre DESC",
        };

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
        $sql = "SELECT a.*,
                       (SELECT COUNT(*) FROM parrainage p WHERE p.id_arbre = a.id_arbre AND p.statut = 'actif') AS nb_parrainages_actifs
                FROM arbre a
                ORDER BY a.id_arbre DESC";
        return $this->db->query($sql)->fetchAll();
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
        $sql = "INSERT INTO arbre (id_agriculteur, variete, age_ans, region, prix_annuel, statut, description, journal_recolte)
                VALUES (:id_agriculteur, :variete, :age_ans, :region, :prix_annuel, :statut, :description, :journal_recolte)";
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
