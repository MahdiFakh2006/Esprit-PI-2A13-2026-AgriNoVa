<?php
/**
 * controllers/RecommandationLocationController.php
 * Module 4 – Location : outil IA de recommandation d'équipement + prévision de la demande.
 *
 * 1. Recommandation (Front Office, agriculteur) : chaque équipement disponible reçoit un score à partir
 *    du PROFIL de l'agriculteur, lu dans la base :
 *      - maladie détectée récemment par le Diagnostic IA (M3) → matériel de traitement (pulvérisateur, drone) ;
 *      - cultures analysées (M3) → matériel adapté à la culture ;
 *      - saison (mois en cours) → travaux agricoles du moment (récolte des olives, moisson, labour…) ;
 *      - historique de location (types déjà loués) et popularité de l'équipement.
 *    Les 3 meilleurs sont proposés avec leurs raisons.
 * 2. Prévision de la demande (Back Office) : pour chaque équipement, jours déjà réservés sur les 30 prochains
 *    jours, tendance des réservations (90 derniers jours / 90 jours d'avant) et effet de saison
 *    → taux d'occupation prévu et niveau de demande (forte / moyenne / faible).
 *
 * Jointures : equipement ⨝ utilisateur (vendeur), reservation ⨝ equipement, analyse ⨝ maladie (M3).
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/EquipementModel.php';

class RecommandationLocationController
{
    private const NB_RECOMMANDATIONS = 3;
    private const HORIZON_JOURS = 30;

    /** Culture analysée (M3) → types d'équipement utiles. */
    private const TYPES_PAR_CULTURE = [
        'Olivier'        => ['Pulvérisateur', 'Autre', 'Remorque', 'Tracteur'],
        'Blé'            => ['Moissonneuse', 'Charrue', 'Tracteur', 'Remorque'],
        'Orge'           => ['Moissonneuse', 'Charrue', 'Tracteur'],
        'Tomate'         => ['Irrigation', 'Motoculteur', 'Pulvérisateur'],
        'Pomme de terre' => ['Motoculteur', 'Irrigation', 'Charrue'],
        'Agrumes'        => ['Pulvérisateur', 'Irrigation', 'Remorque'],
        'Vigne'          => ['Pulvérisateur', 'Motoculteur', 'Remorque'],
        'Palmier'        => ['Irrigation', 'Remorque', 'Autre'],
    ];

    /** Mois → travaux du moment (calendrier agricole tunisien) : [types, libellé]. */
    private const SAISONS = [
        1  => [['Autre', 'Remorque', 'Charrue'], 'fin de la récolte des olives et labours d’hiver'],
        2  => [['Charrue', 'Pulvérisateur', 'Tracteur'], 'labours et premiers traitements'],
        3  => [['Pulvérisateur', 'Motoculteur', 'Drone'], 'traitements de printemps'],
        4  => [['Pulvérisateur', 'Irrigation', 'Drone'], 'traitements et reprise de l’irrigation'],
        5  => [['Irrigation', 'Pulvérisateur', 'Drone'], 'irrigation et surveillance des cultures'],
        6  => [['Moissonneuse', 'Remorque', 'Irrigation'], 'moisson des céréales'],
        7  => [['Moissonneuse', 'Remorque', 'Irrigation'], 'fin de la moisson et irrigation d’été'],
        8  => [['Irrigation', 'Charrue', 'Tracteur'], 'irrigation d’été et préparation des sols'],
        9  => [['Charrue', 'Tracteur', 'Remorque'], 'labours de rentrée'],
        10 => [['Charrue', 'Tracteur', 'Autre'], 'semis et début de la récolte des olives'],
        11 => [['Autre', 'Remorque', 'Tracteur'], 'récolte des olives'],
        12 => [['Autre', 'Remorque', 'Pulvérisateur'], 'récolte des olives et traitement d’hiver'],
    ];

    /** Types utiles pour traiter une maladie détectée. */
    private const TYPES_TRAITEMENT = ['Pulvérisateur', 'Drone'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // 1. RECOMMANDATION D'ÉQUIPEMENT (agriculteur)
    // ==============================================================

    /** Profil de l'agriculteur tiré de la base (M3 + M4). */
    public function profil(int $agriculteurId): array
    {
        // Cultures analysées les 12 derniers mois (de la plus fréquente à la moins fréquente)
        $stmt = $this->db->prepare("SELECT culture, COUNT(*) AS nb FROM analyse
                                    WHERE id_agriculteur = :u AND statut = 'terminee' AND culture <> '' AND date_analyse >= :depuis
                                    GROUP BY culture ORDER BY nb DESC");
        $stmt->execute(['u' => $agriculteurId, 'depuis' => date('Y-m-d H:i:s', strtotime('-12 months'))]);
        $cultures = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Dernière maladie détectée sur les 60 derniers jours (jointure analyse ⨝ maladie)
        $stmt = $this->db->prepare("SELECT m.nom, m.gravite, a.culture, a.date_analyse
                                    FROM analyse a JOIN maladie m ON m.id_maladie = a.id_maladie
                                    WHERE a.id_agriculteur = :u AND a.statut = 'terminee' AND a.date_analyse >= :depuis
                                    ORDER BY a.date_analyse DESC LIMIT 1");
        $stmt->execute(['u' => $agriculteurId, 'depuis' => date('Y-m-d H:i:s', strtotime('-60 days'))]);
        $maladie = $stmt->fetch() ?: null;

        // Types déjà loués (jointure reservation ⨝ equipement)
        $stmt = $this->db->prepare("SELECT DISTINCT e.type FROM reservation r JOIN equipement e ON e.id_equipement = r.id_equipement
                                    WHERE r.id_agriculteur = :u AND r.statut IN ('acceptee', 'terminee')");
        $stmt->execute(['u' => $agriculteurId]);
        $dejaLoues = $stmt->fetchAll(PDO::FETCH_COLUMN);

        $mois = (int) date('n');
        return [
            'cultures' => $cultures,
            'maladie' => $maladie,
            'deja_loues' => $dejaLoues,
            'saison_types' => self::SAISONS[$mois][0],
            'saison' => self::SAISONS[$mois][1],
        ];
    }

    /**
     * @return array ['profil' => …, 'recommandations' => [['equipement' => EquipementModel, 'score' => float,
     *                'raisons' => string[], 'demande' => array], …]]
     */
    public function recommander(int $agriculteurId): array
    {
        $profil = $this->profil($agriculteurId);
        $demandes = $this->indicateursDemande();

        $stmt = $this->db->query("SELECT e.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
                                  FROM equipement e JOIN utilisateur u ON u.id_utilisateur = e.id_vendeur
                                  WHERE e.etat = 'disponible'");
        $notes = [];
        foreach ($stmt->fetchAll() as $row) {
            $eq = EquipementModel::fromArray($row);
            $type = $eq->getType();
            $score = 0.0;
            $raisons = [];

            if ($profil['maladie'] && in_array($type, self::TYPES_TRAITEMENT, true)) {
                $score += 4;
                $raisons[] = 'pour traiter la ' . mb_strtolower($profil['maladie']['nom']) . ' détectée le '
                    . date('d/m', strtotime($profil['maladie']['date_analyse'])) . ' (' . $profil['maladie']['culture'] . ')';
            }
            foreach ($profil['cultures'] as $rang => $culture) {
                if (in_array($type, self::TYPES_PAR_CULTURE[$culture] ?? [], true)) {
                    $score += $rang === 0 ? 3 : 1.5;
                    $raisons[] = 'adapté à vos cultures (' . $culture . ')';
                    break;
                }
            }
            if (in_array($type, $profil['saison_types'], true)) {
                $score += 2;
                $raisons[] = 'de saison : ' . $profil['saison'];
            }
            if (in_array($type, $profil['deja_loues'], true)) {
                $score += 1;
                $raisons[] = 'vous louez déjà ce type de matériel';
            }
            $d = $demandes[$eq->getId()] ?? self::demandeVide();
            $score += min(1, $d['reservations_90'] / 5);          // popularité (0 à 1)
            if ($d['niveau'] === 'forte') {
                $score -= 0.5;                                    // déjà très réservé : moins de dates libres
                $raisons[] = 'forte demande : réservez tôt';
            }
            if ($score > 0) {
                $notes[] = ['equipement' => $eq, 'score' => round($score, 1), 'raisons' => $raisons, 'demande' => $d];
            }
        }
        usort($notes, static fn ($a, $b) => [$b['score'], $a['equipement']->getTarifJour()] <=> [$a['score'], $b['equipement']->getTarifJour()]);
        return ['profil' => $profil, 'recommandations' => array_slice($notes, 0, self::NB_RECOMMANDATIONS)];
    }

    // ==============================================================
    // 2. PRÉVISION DE LA DEMANDE (Back Office)
    // ==============================================================

    private static function demandeVide(): array
    {
        return ['jours_reserves' => 0, 'occupation' => 0, 'reservations_90' => 0, 'reservations_90_avant' => 0,
                'tendance' => 0, 'prevision' => 0, 'niveau' => 'faible'];
    }

    /**
     * Indicateurs par équipement (clé = id_equipement).
     * prevision (%) = occupation déjà réservée sur 30 jours + effet de tendance + effet de saison, bornée à 100.
     */
    public function indicateursDemande(): array
    {
        $aujourdhui = date('Y-m-d');
        $fin = date('Y-m-d', strtotime('+' . (self::HORIZON_JOURS - 1) . ' days'));
        $j90 = date('Y-m-d', strtotime('-90 days'));
        $j180 = date('Y-m-d', strtotime('-180 days'));

        // Réservations qui chevauchent les 30 prochains jours (en attente ou acceptées)
        $stmt = $this->db->prepare("SELECT r.id_equipement, r.date_debut, r.date_fin FROM reservation r
                                    WHERE r.statut IN ('en_attente', 'acceptee') AND r.date_debut <= :fin AND r.date_fin >= :debut");
        $stmt->execute(['debut' => $aujourdhui, 'fin' => $fin]);
        $jours = [];
        foreach ($stmt->fetchAll() as $r) {
            $debut = max($r['date_debut'], $aujourdhui);
            $finR = min($r['date_fin'], $fin);
            $n = (int) ((strtotime($finR) - strtotime($debut)) / 86400) + 1;
            $jours[(int) $r['id_equipement']] = min(self::HORIZON_JOURS, ($jours[(int) $r['id_equipement']] ?? 0) + max(0, $n));
        }

        // Tendance : réservations créées sur les 90 derniers jours / les 90 jours d'avant (date de début)
        $stmt = $this->db->prepare("SELECT e.id_equipement, e.type,
                    SUM(CASE WHEN r.date_debut >= :j90 THEN 1 ELSE 0 END) AS recentes,
                    SUM(CASE WHEN r.date_debut >= :j180 AND r.date_debut < :j90b THEN 1 ELSE 0 END) AS avant
                FROM equipement e LEFT JOIN reservation r ON r.id_equipement = e.id_equipement AND r.statut IN ('acceptee', 'terminee', 'en_attente')
                GROUP BY e.id_equipement, e.type");
        $stmt->execute(['j90' => $j90, 'j180' => $j180, 'j90b' => $j90]);
        $saisonTypes = self::SAISONS[(int) date('n')][0];

        $resultat = [];
        foreach ($stmt->fetchAll() as $r) {
            $id = (int) $r['id_equipement'];
            $recentes = (int) $r['recentes'];
            $avant = (int) $r['avant'];
            $occupation = (int) round(100 * ($jours[$id] ?? 0) / self::HORIZON_JOURS);
            $tendance = $avant > 0 ? (int) round(100 * ($recentes - $avant) / $avant) : ($recentes > 0 ? 100 : 0);
            $prevision = $occupation
                + ($tendance > 0 ? min(20, $tendance / 5) : max(-10, $tendance / 10))
                + (in_array($r['type'], $saisonTypes, true) ? 15 : 0)
                + min(10, $recentes * 2);
            $prevision = (int) max(0, min(100, round($prevision)));
            $resultat[$id] = [
                'jours_reserves' => $jours[$id] ?? 0,
                'occupation' => $occupation,
                'reservations_90' => $recentes,
                'reservations_90_avant' => $avant,
                'tendance' => $tendance,
                'saison' => in_array($r['type'], $saisonTypes, true),
                'prevision' => $prevision,
                'niveau' => $prevision >= 60 ? 'forte' : ($prevision >= 30 ? 'moyenne' : 'faible'),
            ];
        }
        return $resultat;
    }

    /** Tableau du Back Office : équipements triés du plus demandé au moins demandé. */
    public function tableauDemande(): array
    {
        $indicateurs = $this->indicateursDemande();
        $stmt = $this->db->query("SELECT e.*, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom
                                  FROM equipement e JOIN utilisateur u ON u.id_utilisateur = e.id_vendeur");
        $lignes = [];
        foreach ($stmt->fetchAll() as $row) {
            $eq = EquipementModel::fromArray($row);
            $lignes[] = ['equipement' => $eq, 'demande' => $indicateurs[$eq->getId()] ?? self::demandeVide()];
        }
        usort($lignes, static fn ($a, $b) => $b['demande']['prevision'] <=> $a['demande']['prevision']);
        return ['lignes' => $lignes, 'saison' => self::SAISONS[(int) date('n')][1]];
    }
}
