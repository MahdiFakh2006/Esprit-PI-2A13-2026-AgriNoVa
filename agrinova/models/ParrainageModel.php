<?php
declare(strict_types=1);

class Parrainage
{
    private ?int $idParrainage = null;
    private int $idArbre = 0;
    private ?int $idParrain = null;
    private string $dateDebut = '';
    private int $dureeMois = 12;
    private string $statut = 'actif';

    public static function fromArray(array $row): self
    {
        $p = new self();
        if (isset($row['id_parrainage']) && $row['id_parrainage'] !== '') {
            $p->setIdParrainage((int)$row['id_parrainage']);
        }
        $p->setIdArbre((int)($row['id_arbre'] ?? 0));
        if (isset($row['id_parrain']) && $row['id_parrain'] !== '') {
            $p->setIdParrain((int)$row['id_parrain']);
        }
        $p->setDateDebut((string)($row['date_debut'] ?? ''));
        $p->setDureeMois((int)($row['duree_mois'] ?? 12));
        $p->setStatut((string)($row['statut'] ?? 'actif'));
        return $p;
    }

    public function getIdParrainage(): ?int { return $this->idParrainage; }
    public function getIdArbre(): int { return $this->idArbre; }
    public function getIdParrain(): ?int { return $this->idParrain; }
    public function getDateDebut(): string { return $this->dateDebut; }
    public function getDureeMois(): int { return $this->dureeMois; }
    public function getStatut(): string { return $this->statut; }

    public function setIdParrainage(?int $idParrainage): void { $this->idParrainage = $idParrainage; }
    public function setIdArbre(int $idArbre): void { $this->idArbre = max(0, $idArbre); }
    public function setIdParrain(?int $idParrain): void { $this->idParrain = $idParrain; }
    public function setDateDebut(string $dateDebut): void { $this->dateDebut = trim($dateDebut); }
    public function setDureeMois(int $dureeMois): void { $this->dureeMois = max(1, min(36, $dureeMois)); }

    public function setStatut(string $statut): void
    {
        $allowed = ['actif', 'termine', 'annule'];
        $this->statut = in_array($statut, $allowed, true) ? $statut : 'actif';
    }
}

class ParrainageModel
{
    public function __construct(private PDO $db) {}

    public function hasActiveParrainage(int $idArbre): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS nb FROM parrainage WHERE id_arbre = :id_arbre AND statut = 'actif'"
        );
        $stmt->execute(['id_arbre' => $idArbre]);
        return ((int)$stmt->fetch()['nb']) > 0;
    }

    public function create(Parrainage $parrainage): bool
    {
        $sql = "INSERT INTO parrainage (id_arbre, id_parrain, date_debut, duree_mois, statut)
                VALUES (:id_arbre, :id_parrain, :date_debut, :duree_mois, :statut)";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'id_arbre' => $parrainage->getIdArbre(),
            'id_parrain' => $parrainage->getIdParrain(),
            'date_debut' => $parrainage->getDateDebut(),
            'duree_mois' => $parrainage->getDureeMois(),
            'statut' => $parrainage->getStatut(),
        ]);
    }

    public function updateStatut(int $idParrainage, string $statut): bool
    {
        if (!in_array($statut, ['actif', 'termine', 'annule'], true)) {
            return false;
        }
        $stmt = $this->db->prepare("UPDATE parrainage SET statut = :statut WHERE id_parrainage = :id");
        return $stmt->execute(['statut' => $statut, 'id' => $idParrainage]);
    }

    public function findByParrainWithArbre(int $idParrain): array
    {
        $sql = "SELECT p.*, a.variete, a.region, a.age_ans, a.prix_annuel, a.journal_recolte
                FROM parrainage p
                INNER JOIN arbre a ON p.id_arbre = a.id_arbre
                WHERE p.id_parrain = :id_parrain
                ORDER BY p.id_parrainage DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id_parrain' => $idParrain]);
        return $stmt->fetchAll();
    }

    public function findAllWithArbre(): array
    {
        $sql = "SELECT p.*, a.variete, a.region, a.prix_annuel
                FROM parrainage p
                INNER JOIN arbre a ON p.id_arbre = a.id_arbre
                ORDER BY p.id_parrainage DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function getStatsParRegion(): array
    {
        $sql = "SELECT a.region,
                       COUNT(*) AS nb,
                       COALESCE(SUM(a.prix_annuel), 0) AS total
                FROM parrainage p
                INNER JOIN arbre a ON p.id_arbre = a.id_arbre
                WHERE p.statut = 'actif'
                GROUP BY a.region
                ORDER BY total DESC";
        return $this->db->query($sql)->fetchAll();
    }
}
