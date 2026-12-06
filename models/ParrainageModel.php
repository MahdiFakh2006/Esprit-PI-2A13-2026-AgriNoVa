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

    /**
     * Calcul mathématique du coût total avec remise fidélité
     * - >= 24 mois : -15% de réduction
     * - >= 12 mois : -5% de réduction
     */
    public static function calculerMontantTotal(float $prixAnnuel, int $dureeMois): array
    {
        $montantBrut = ($prixAnnuel / 12.0) * $dureeMois;
        $tauxRemise = 0;
        if ($dureeMois >= 24) {
            $tauxRemise = 15;
        } elseif ($dureeMois >= 12) {
            $tauxRemise = 5;
        }
        $montantNet = round($montantBrut * (1 - $tauxRemise / 100), 2);
        return [
            'brut' => round($montantBrut, 2),
            'remise_pct' => $tauxRemise,
            'net' => $montantNet,
        ];
    }

    /**
     * Estimation écologique (Litres d'huile d'olive + kg CO2 absorbé)
     */
    public static function calculerImpactEcologique(int $ageAns, int $dureeMois): array
    {
        $facteurMaturite = $ageAns >= 15 ? 1.3 : ($ageAns >= 5 ? 1.0 : 0.6);
        $annees = $dureeMois / 12.0;
        $huileLitres = round(4.5 * $facteurMaturite * $annees, 1);
        $co2Kg = round(21.5 * $annees, 1);

        return [
            'huile_litres' => $huileLitres,
            'co2_kg' => $co2Kg,
        ];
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
        $rows = $stmt->fetchAll();

        foreach ($rows as &$r) {
            $calc = Parrainage::calculerMontantTotal((float)$r['prix_annuel'], (int)$r['duree_mois']);
            $impact = Parrainage::calculerImpactEcologique((int)$r['age_ans'], (int)$r['duree_mois']);
            $r['montant_total'] = $calc['net'];
            $r['remise_pct'] = $calc['remise_pct'];
            $r['huile_estimee'] = $impact['huile_litres'];
            $r['co2_absorbe'] = $impact['co2_kg'];
        }
        return $rows;
    }

    public function findAllWithArbre(): array
    {
        $sql = "SELECT p.*, a.variete, a.region, a.age_ans, a.prix_annuel
                FROM parrainage p
                INNER JOIN arbre a ON p.id_arbre = a.id_arbre
                ORDER BY p.id_parrainage DESC";
        $rows = $this->db->query($sql)->fetchAll();

        foreach ($rows as &$r) {
            $calc = Parrainage::calculerMontantTotal((float)$r['prix_annuel'], (int)$r['duree_mois']);
            $r['montant_total'] = $calc['net'];
            $r['remise_pct'] = $calc['remise_pct'];
        }
        return $rows;
    }

    public function getStatsParRegion(): array
    {
        $sql = "SELECT a.region,
                       COUNT(*) AS nb,
                       ROUND(SUM(
                           ((a.prix_annuel / 12) * p.duree_mois) *
                           CASE
                               WHEN p.duree_mois >= 24 THEN 0.85
                               WHEN p.duree_mois >= 12 THEN 0.95
                               ELSE 1.00
                           END
                       ), 2) AS total
                FROM parrainage p
                INNER JOIN arbre a ON p.id_arbre = a.id_arbre
                WHERE p.statut = 'actif'
                GROUP BY a.region
                ORDER BY total DESC";
        return $this->db->query($sql)->fetchAll();
    }
}
