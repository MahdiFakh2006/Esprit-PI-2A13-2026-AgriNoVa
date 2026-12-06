<?php
/**
 * controllers/ReclamationStatsController.php
 * MODULE 5 — Fonctionnalités avancées métier (statistiques) :
 *   1. statistique des réclamations selon la tranche d'âge des utilisateurs ;
 *   2. gestion des délais de traitement (SLA) : réclamations hors délai + taux de respect ;
 *   3. système de récompenses : points des utilisateurs et classement.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/ReclamationController.php';

class ReclamationStatsController
{
    /** Tranches d'âge : clé => [libellé, âge minimum, âge maximum]. « nd » = date de naissance non renseignée. */
    public const TRANCHES = [
        'moins18' => ['Moins de 18 ans', 0, 17],
        '18_25'   => ['18 – 25 ans', 18, 25],
        '26_35'   => ['26 – 35 ans', 26, 35],
        '36_45'   => ['36 – 45 ans', 36, 45],
        '46_60'   => ['46 – 60 ans', 46, 60],
        'plus60'  => ['Plus de 60 ans', 61, 200],
        'nd'      => ['Non renseigné', -1, -1],
    ];

    /** Niveaux de récompense : points minimum => [libellé, classe CSS]. */
    public const NIVEAUX = [
        60 => ['Or', 'niveau-or'],
        30 => ['Argent', 'niveau-argent'],
        10 => ['Bronze', 'niveau-bronze'],
        0  => ['Débutant', 'niveau-debutant'],
    ];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Niveau d'un utilisateur selon ses points => [libellé, classe CSS]. */
    public static function niveau(int $points): array
    {
        foreach (self::NIVEAUX as $seuil => $niveau) {
            if ($points >= $seuil) {
                return $niveau;
            }
        }
        return self::NIVEAUX[0];
    }

    // ==============================================================
    // 1. STATISTIQUE SELON L'ÂGE
    // ==============================================================

    private static function trancheOf(?int $age): string
    {
        if ($age === null) {
            return 'nd';
        }
        foreach (self::TRANCHES as $cle => [, $min, $max]) {
            if ($cle !== 'nd' && $age >= $min && $age <= $max) {
                return $cle;
            }
        }
        return 'nd';
    }

    /**
     * Réclamations par tranche d'âge de leur auteur. Pour chaque tranche :
     * nombre de réclamations, d'utilisateurs, répartition en cours / résolues, catégorie la plus fréquente, % du total.
     */
    public function byAge(): array
    {
        $rows = $this->db->query(
            'SELECT r.id_utilisateur, r.categorie, r.statut,
                    TIMESTAMPDIFF(YEAR, u.date_naissance, CURDATE()) AS age
             FROM reclamation r
             JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur'
        )->fetchAll();

        $out = [];
        foreach (self::TRANCHES as $cle => [$libelle]) {
            $out[$cle] = [
                'label' => $libelle, 'nb' => 0, 'users' => [], 'en_cours' => 0, 'resolue' => 0, 'categories' => [],
            ];
        }
        foreach ($rows as $row) {
            $cle = self::trancheOf($row['age'] === null ? null : (int) $row['age']);
            $out[$cle]['nb']++;
            $out[$cle]['users'][(int) $row['id_utilisateur']] = true;
            if ($row['statut'] === 'resolue') {
                $out[$cle]['resolue']++;
            } else {
                $out[$cle]['en_cours']++;
            }
            $out[$cle]['categories'][$row['categorie']] = ($out[$cle]['categories'][$row['categorie']] ?? 0) + 1;
        }

        $total = max(1, count($rows));
        foreach ($out as $cle => $t) {
            arsort($t['categories']);
            $top = array_key_first($t['categories']);
            $out[$cle]['nb_users'] = count($t['users']);
            $out[$cle]['pourcentage'] = (int) round($t['nb'] / $total * 100);
            $out[$cle]['top_categorie'] = $top === null ? null : ReclamationController::categorieLabel((string) $top);
            unset($out[$cle]['users'], $out[$cle]['categories']);
        }
        return $out;
    }

    // ==============================================================
    // 2. DÉLAIS DE TRAITEMENT (SLA)
    // ==============================================================

    /**
     * Résolues dans les délais / en retard, en cours hors délai / dans les délais, taux de respect, détail par priorité.
     * Taux de respect = réclamations traitées à temps ÷ (traitées à temps + traitées en retard + en cours hors délai).
     */
    public function sla(): array
    {
        $sql = "SELECT
                    COALESCE(SUM(statut = 'resolue' AND date_resolution <= date_limite), 0) AS resolues_ok,
                    COALESCE(SUM(statut = 'resolue' AND date_resolution >  date_limite), 0) AS resolues_tard,
                    COALESCE(SUM(statut = 'en_cours' AND date_limite <  NOW()), 0)          AS hors_delai,
                    COALESCE(SUM(statut = 'en_cours' AND date_limite >= NOW()), 0)          AS dans_delai
                FROM reclamation";

        $calc = static function (array $row): array {
            $ok = (int) $row['resolues_ok'];
            $tard = (int) $row['resolues_tard'];
            $hors = (int) $row['hors_delai'];
            $base = $ok + $tard + $hors;
            return [
                'resolues_ok' => $ok, 'resolues_tard' => $tard, 'hors_delai' => $hors, 'dans_delai' => (int) $row['dans_delai'],
                'taux' => $base === 0 ? null : (int) round($ok / $base * 100),
            ];
        };

        $global = $calc($this->db->query($sql)->fetch());

        $parPriorite = [];
        foreach (array_keys(ReclamationController::PRIORITES) as $p) {
            $stmt = $this->db->prepare(str_replace('FROM reclamation', 'FROM reclamation WHERE priorite = :p', $sql));
            $stmt->execute([':p' => $p]);
            $parPriorite[$p] = $calc($stmt->fetch()) + ['delai_heures' => ReclamationController::SLA_HEURES[$p]];
        }

        // Les réclamations dont le délai est dépassé (les plus en retard d'abord)
        $retards = $this->db->query(
            "SELECT r.id_reclamation, r.sujet, r.priorite, r.date_limite,
                    CONCAT(u.prenom, ' ', u.nom) AS auteur_nom,
                    TIMESTAMPDIFF(MINUTE, r.date_limite, NOW()) AS retard_minutes
             FROM reclamation r JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
             WHERE r.statut = 'en_cours' AND r.date_limite < NOW()
             ORDER BY r.date_limite ASC LIMIT 10"
        )->fetchAll();

        return ['global' => $global, 'parPriorite' => $parPriorite, 'retards' => $retards];
    }

    // ==============================================================
    // 3. RÉCOMPENSES : POINTS ET CLASSEMENT
    // ==============================================================

    /**
     * Classement des utilisateurs les plus actifs (points des réclamations validées).
     * Pour la vie privée, seuls le prénom et l'initiale du nom sont exposés.
     */
    public function ranking(int $limit = 10): array
    {
        $stmt = $this->db->query(
            "SELECT u.id_utilisateur, u.prenom, u.nom, SUM(r.points_attribues) AS points, COUNT(*) AS nb
             FROM reclamation r
             JOIN utilisateur u ON u.id_utilisateur = r.id_utilisateur
             WHERE r.points_attribues > 0
             GROUP BY u.id_utilisateur, u.prenom, u.nom
             ORDER BY points DESC, nb DESC, u.prenom ASC
             LIMIT " . (int) $limit
        );
        $out = [];
        $rang = 0;
        foreach ($stmt->fetchAll() as $row) {
            $rang++;
            $points = (int) $row['points'];
            $out[] = [
                'rang'    => $rang,
                'id'      => (int) $row['id_utilisateur'],
                'nom'     => $row['prenom'] . ' ' . mb_strtoupper(mb_substr((string) $row['nom'], 0, 1)) . '.',
                'points'  => $points,
                'nb'      => (int) $row['nb'],
                'niveau'  => self::niveau($points),
            ];
        }
        return $out;
    }

    /** Points d'un utilisateur et nombre de réclamations validées. */
    public function pointsOf(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT COALESCE(SUM(points_attribues), 0) AS points, COALESCE(SUM(points_attribues > 0), 0) AS nb
             FROM reclamation WHERE id_utilisateur = :u'
        );
        $stmt->execute([':u' => $userId]);
        $row = $stmt->fetch();
        $points = (int) $row['points'];
        return ['points' => $points, 'nb' => (int) $row['nb'], 'niveau' => self::niveau($points)];
    }

    /** Position de l'utilisateur dans le classement complet (null s'il n'a encore aucun point). */
    public function rankOf(int $userId): ?int
    {
        $mine = $this->pointsOf($userId)['points'];
        if ($mine <= 0) {
            return null;
        }
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) FROM (
                 SELECT id_utilisateur FROM reclamation WHERE points_attribues > 0
                 GROUP BY id_utilisateur HAVING SUM(points_attribues) > :mine
             ) meilleurs'
        );
        $stmt->execute([':mine' => $mine]);
        return (int) $stmt->fetchColumn() + 1;
    }
}
