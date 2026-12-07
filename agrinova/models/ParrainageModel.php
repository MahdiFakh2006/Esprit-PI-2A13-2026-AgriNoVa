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
     * Métier avancé M7 (Amine, V2) : montant du parrainage avec remise selon la durée.
     * 5 % de remise à partir de 12 mois, 15 % à partir de 24 mois.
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
     * Métier avancé M7 (Amine, V2) : impact écologique du parrainage.
     * Huile : 4,5 L/an × maturité de l'arbre, ou la prévision IA de l'arbre si elle est fournie ;
     * CO2 : un olivier adulte absorbe environ 21,5 kg de CO2 par an.
     */
    public static function calculerImpactEcologique(int $ageAns, int $dureeMois, ?float $huileAnnuelle = null): array
    {
        $facteurMaturite = $ageAns >= 15 ? 1.3 : ($ageAns >= 5 ? 1.0 : 0.6);
        $annees = $dureeMois / 12.0;
        $huileLitres = round(($huileAnnuelle ?? 4.5 * $facteurMaturite) * $annees, 1);
        $co2Kg = round(21.5 * $facteurMaturite * $annees, 1);

        return [
            'huile_litres' => $huileLitres,
            'co2_kg' => $co2Kg,
        ];
    }

    /** Prix de référence d'un litre d'huile d'olive extra vierge en Tunisie (DT), modifiable par le parrain. */
    public const PRIX_HUILE_DEFAUT = 25.0;

    /**
     * Métier avancé M7 : calcul de l'investissement du parrain.
     *   coût net          = montant après remise (calculerMontantTotal)
     *   huile reçue (L)   = huile prévue par l'IA pour cet arbre × nombre d'années
     *   valeur de l'huile = huile reçue × prix du litre au marché
     *   gain              = valeur − coût net
     *   rendement (%)     = gain ÷ coût net × 100
     *   coût par litre    = coût net ÷ huile reçue ; économie (%) = (prix marché − coût par litre) ÷ prix marché × 100
     *   seuil (DT/L)      = prix du litre à partir duquel le parrainage est rentable (coût net ÷ huile reçue)
     *   retour (mois)     = durée au bout de laquelle la valeur de l'huile reçue couvre le coût
     */
    public static function calculerInvestissement(float $prixAnnuel, int $dureeMois, float $huileAnnuelle, float $prixHuile = self::PRIX_HUILE_DEFAUT): array
    {
        $montant = self::calculerMontantTotal($prixAnnuel, $dureeMois);
        $annees = $dureeMois / 12.0;
        $huile = round($huileAnnuelle * $annees, 1);
        $valeur = round($huile * $prixHuile, 2);
        $gain = round($valeur - $montant['net'], 2);
        $coutLitre = $huile > 0 ? round($montant['net'] / $huile, 2) : null;
        $valeurMensuelle = $huileAnnuelle * $prixHuile / 12;
        $coutMensuel = $dureeMois > 0 ? $montant['net'] / $dureeMois : 0;

        return [
            'cout' => $montant['net'],
            'remise_pct' => $montant['remise_pct'],
            'huile' => $huile,
            'prix_huile' => $prixHuile,
            'valeur' => $valeur,
            'gain' => $gain,
            'rendement_pct' => $montant['net'] > 0 ? round(100 * $gain / $montant['net'], 1) : 0.0,
            'cout_litre' => $coutLitre,
            'economie_pct' => $coutLitre !== null && $prixHuile > 0 ? round(100 * ($prixHuile - $coutLitre) / $prixHuile, 1) : null,
            'seuil' => $coutLitre,
            'rentable' => $gain >= 0,
            // Le coût est payé au début : mois nécessaires pour que l'huile reçue couvre le coût net
            'retour_mois' => $valeurMensuelle > 0 ? (int) ceil($montant['net'] / $valeurMensuelle) : null,
            'cout_mensuel' => round($coutMensuel, 2),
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

    /** id des oliviers qui ont un parrainage actif (pour ne recommander que des arbres libres). */
    public function arbresParraines(): array
    {
        return array_map('intval', $this->db->query("SELECT DISTINCT id_arbre FROM parrainage WHERE statut = 'actif'")->fetchAll(PDO::FETCH_COLUMN));
    }

    /** Régions des oliviers déjà parrainés par ce parrain (jointure parrainage ⨝ arbre). */
    public function regionsDuParrain(int $idParrain): array
    {
        $stmt = $this->db->prepare('SELECT DISTINCT a.region FROM parrainage p JOIN arbre a ON a.id_arbre = p.id_arbre WHERE p.id_parrain = :p');
        $stmt->execute(['p' => $idParrain]);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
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
