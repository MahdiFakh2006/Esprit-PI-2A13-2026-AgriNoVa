<?php
/**
 * controllers/StatistiqueMaladieController.php
 * Module 3 – Diagnostic IA, métier avancé : statistiques des maladies probables.
 *
 *  - Classement des maladies détectées (nombre de cas, part, confiance et atteinte moyennes, gravité,
 *    dernière détection) avec la TENDANCE : 30 derniers jours comparés aux 30 jours précédents.
 *  - Alertes automatiques (règles métier) : maladie en progression, maladie grave détectée récemment.
 *  - Évolution mensuelle sur 6 mois (feuilles saines / malades), indice de risque par culture,
 *    répartition des cas par niveau d'atteinte, tableau croisé culture × maladie, export CSV.
 *
 * Back Office : toutes les analyses. Front Office : les analyses de l'agriculteur connecté + les
 * maladies qui circulent sur la plateforme (sans aucun nom d'agriculteur).
 * Jointures : analyse ⨝ maladie (LEFT JOIN pour garder les feuilles saines), filtrées par période / culture.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../models/AnalyseModel.php';

class StatistiqueMaladieController
{
    public const PERIODES = [30 => '30 derniers jours', 90 => '3 derniers mois', 365 => '12 derniers mois', 0 => 'Depuis le début'];
    public const GRAVITES = ['faible' => 'Faible', 'moyenne' => 'Moyenne', 'elevee' => 'Élevée'];
    private const POIDS_GRAVITE = ['faible' => 1, 'moyenne' => 2, 'elevee' => 3];
    public const TRANCHES_ATTEINTE = ['< 10 %' => [0, 10], '10 – 25 %' => [10, 25], '25 – 50 %' => [25, 50], '≥ 50 %' => [50, 101]];

    /** Règles d'alerte */
    public const ALERTE_MIN_CAS = 2;          // au moins 2 cas sur les 30 derniers jours…
    public const ALERTE_HAUSSE = 50;          // …et +50 % par rapport aux 30 jours d'avant (ou maladie nouvelle)

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    /** Filtres validés (liste blanche) : période en jours (0 = tout) et culture. */
    public function filtres(array $query, ?int $agriculteurId = null): array
    {
        $periode = (int) ($query['periode'] ?? 90);
        if (!array_key_exists($periode, self::PERIODES)) {
            $periode = 90;
        }
        $culture = trim((string) ($query['culture'] ?? ''));
        if ($culture !== '' && !in_array($culture, $this->cultures($agriculteurId), true)) {
            $culture = '';
        }
        return ['periode' => $periode, 'culture' => $culture];
    }

    /** Cultures qui ont au moins une analyse. */
    public function cultures(?int $agriculteurId = null): array
    {
        $sql = "SELECT DISTINCT culture FROM analyse WHERE culture <> ''";
        $params = [];
        if ($agriculteurId !== null) {
            $sql .= ' AND id_agriculteur = :u';
            $params['u'] = $agriculteurId;
        }
        $stmt = $this->db->prepare($sql . ' ORDER BY culture');
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    /** Clause WHERE commune (période, culture, agriculteur). */
    private function where(array $f, ?int $agriculteurId): array
    {
        $where = ["a.statut = 'terminee'"];
        $params = [];
        if ($f['periode'] > 0) {
            $where[] = 'a.date_analyse >= :depuis';
            $params['depuis'] = date('Y-m-d H:i:s', strtotime('-' . $f['periode'] . ' days'));
        }
        if ($f['culture'] !== '') {
            $where[] = 'a.culture = :culture';
            $params['culture'] = $f['culture'];
        }
        if ($agriculteurId !== null) {
            $where[] = 'a.id_agriculteur = :uid';
            $params['uid'] = $agriculteurId;
        }
        return [' WHERE ' . implode(' AND ', $where), $params];
    }

    /**
     * Toutes les statistiques d'une page.
     * @param int|null $agriculteurId null = toute la plateforme (Back Office)
     */
    public function tableauDeBord(array $f, ?int $agriculteurId = null): array
    {
        [$whereSql, $params] = $this->where($f, $agriculteurId);

        // ---------- Chiffres clés ----------
        $stmt = $this->db->prepare(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN a.id_maladie IS NOT NULL THEN 1 ELSE 0 END) AS malades,
                    AVG(a.confiance) AS confiance,
                    AVG(CASE WHEN a.id_maladie IS NOT NULL THEN a.taux_atteinte END) AS atteinte,
                    SUM(CASE WHEN m.gravite = \'elevee\' THEN 1 ELSE 0 END) AS graves
             FROM analyse a LEFT JOIN maladie m ON m.id_maladie = a.id_maladie' . $whereSql
        );
        $stmt->execute($params);
        $k = $stmt->fetch() ?: [];
        $kpis = [
            'total'     => (int) ($k['total'] ?? 0),
            'malades'   => (int) ($k['malades'] ?? 0),
            'confiance' => $k['confiance'] !== null ? round((float) $k['confiance'], 1) : null,
            'atteinte'  => $k['atteinte'] !== null ? round((float) $k['atteinte'], 1) : null,
            'graves'    => (int) ($k['graves'] ?? 0),
        ];
        $kpis['taux_malades'] = $kpis['total'] ? (int) round(100 * $kpis['malades'] / $kpis['total']) : 0;

        // ---------- Classement des maladies probables + tendance 30 j / 30 j précédents ----------
        $j30 = date('Y-m-d H:i:s', strtotime('-30 days'));
        $j60 = date('Y-m-d H:i:s', strtotime('-60 days'));
        $stmt = $this->db->prepare(
            'SELECT m.id_maladie, m.nom, m.culture, m.gravite, m.traitement,
                    COUNT(*) AS nb,
                    AVG(a.confiance) AS confiance,
                    AVG(a.taux_atteinte) AS atteinte,
                    MAX(a.date_analyse) AS derniere,
                    SUM(CASE WHEN a.date_analyse >= :j30 THEN 1 ELSE 0 END) AS cas30,
                    SUM(CASE WHEN a.date_analyse >= :j60 AND a.date_analyse < :j30b THEN 1 ELSE 0 END) AS cas30prec
             FROM analyse a JOIN maladie m ON m.id_maladie = a.id_maladie' . $whereSql . '
             GROUP BY m.id_maladie, m.nom, m.culture, m.gravite, m.traitement
             ORDER BY nb DESC, derniere DESC'
        );
        $stmt->execute($params + ['j30' => $j30, 'j60' => $j60, 'j30b' => $j30]);
        $classement = [];
        foreach ($stmt->fetchAll() as $r) {
            $cas30 = (int) $r['cas30'];
            $prec = (int) $r['cas30prec'];
            $classement[] = [
                'id' => (int) $r['id_maladie'],
                'nom' => (string) $r['nom'],
                'culture' => (string) $r['culture'],
                'gravite' => (string) $r['gravite'],
                'traitement' => (string) $r['traitement'],
                'nb' => (int) $r['nb'],
                'part' => $kpis['malades'] ? (int) round(100 * $r['nb'] / $kpis['malades']) : 0,
                'confiance' => round((float) $r['confiance'], 1),
                'atteinte' => $r['atteinte'] !== null ? round((float) $r['atteinte'], 1) : null,
                'derniere' => (string) $r['derniere'],
                'cas30' => $cas30,
                'cas30prec' => $prec,
                'tendance' => self::tendance($cas30, $prec),
            ];
        }

        return [
            'kpis' => $kpis,
            'classement' => $classement,
            'alertes' => self::alertes($classement),
            'evolution' => $this->evolution($f, $agriculteurId),
            'risques' => $this->risquesParCulture($whereSql, $params),
            'tranches' => $this->tranchesAtteinte($whereSql, $params),
            'croise' => self::tableauCroise($classement),
        ];
    }

    /** Variation entre deux périodes : ['sens' => hausse|baisse|stable|nouveau|aucun, 'pct' => int|null]. */
    public static function tendance(int $recent, int $avant): array
    {
        if ($recent === 0 && $avant === 0) {
            return ['sens' => 'aucun', 'pct' => null];
        }
        if ($avant === 0) {
            return ['sens' => 'nouveau', 'pct' => null];
        }
        $pct = (int) round(100 * ($recent - $avant) / $avant);
        return ['sens' => $pct > 0 ? 'hausse' : ($pct < 0 ? 'baisse' : 'stable'), 'pct' => $pct];
    }

    /** Règles métier d'alerte, appliquées au classement. */
    public static function alertes(array $classement): array
    {
        $alertes = [];
        foreach ($classement as $m) {
            $t = $m['tendance'];
            if ($m['cas30'] >= self::ALERTE_MIN_CAS
                && ($t['sens'] === 'nouveau' || ($t['sens'] === 'hausse' && $t['pct'] >= self::ALERTE_HAUSSE))) {
                $alertes[] = [
                    'niveau' => 'danger',
                    'titre' => $m['nom'] . ' (' . $m['culture'] . ') en progression',
                    'texte' => $m['cas30'] . ' cas sur les 30 derniers jours'
                        . ($t['sens'] === 'nouveau' ? ', aucun le mois d’avant.' : ', soit +' . $t['pct'] . ' % par rapport au mois d’avant.'),
                    'conseil' => $m['traitement'],
                ];
            } elseif ($m['gravite'] === 'elevee' && $m['cas30'] >= 1) {
                $alertes[] = [
                    'niveau' => 'warn',
                    'titre' => $m['nom'] . ' (' . $m['culture'] . ') : maladie grave détectée',
                    'texte' => $m['cas30'] . ' cas sur les 30 derniers jours. Une intervention rapide limite la propagation.',
                    'conseil' => $m['traitement'],
                ];
            }
        }
        return $alertes;
    }

    /** 6 derniers mois (mois en cours compris) : analyses saines et malades par mois. */
    private function evolution(array $f, ?int $agriculteurId): array
    {
        $debut = new DateTime(date('Y-m-01'));
        $debut->modify('-5 months');
        $mois = [];
        for ($i = 0; $i < 6; $i++) {
            $cle = (clone $debut)->modify("+$i months")->format('Y-m');
            $mois[$cle] = ['saines' => 0, 'malades' => 0];
        }
        // La période choisie ne s'applique pas ici (on montre toujours 6 mois), la culture oui
        [$whereSql, $params] = $this->where(['periode' => 0, 'culture' => $f['culture']], $agriculteurId);
        $stmt = $this->db->prepare('SELECT a.date_analyse, a.id_maladie FROM analyse a' . $whereSql . ' AND a.date_analyse >= :debut6');
        $stmt->execute($params + ['debut6' => $debut->format('Y-m-d 00:00:00')]);
        foreach ($stmt->fetchAll() as $r) {
            $cle = date('Y-m', strtotime($r['date_analyse']));
            if (isset($mois[$cle])) {
                $mois[$cle][$r['id_maladie'] !== null ? 'malades' : 'saines']++;
            }
        }
        return $mois;
    }

    /**
     * Indice de risque par culture (0 à 100) = part des analyses malades × gravité moyenne des cas / 3.
     * Élevé à partir de 50, moyen à partir de 25.
     */
    private function risquesParCulture(string $whereSql, array $params): array
    {
        $stmt = $this->db->prepare(
            'SELECT a.culture, COUNT(*) AS total,
                    SUM(CASE WHEN a.id_maladie IS NOT NULL THEN 1 ELSE 0 END) AS malades,
                    SUM(CASE m.gravite WHEN \'elevee\' THEN 3 WHEN \'moyenne\' THEN 2 WHEN \'faible\' THEN 1 ELSE 0 END) AS poids
             FROM analyse a LEFT JOIN maladie m ON m.id_maladie = a.id_maladie' . $whereSql . '
             GROUP BY a.culture ORDER BY total DESC'
        );
        $stmt->execute($params);
        $risques = [];
        foreach ($stmt->fetchAll() as $r) {
            $total = (int) $r['total'];
            $malades = (int) $r['malades'];
            $graviteMoy = $malades ? (int) $r['poids'] / $malades : 0;
            $indice = $total ? (int) round(100 * ($malades / $total) * ($graviteMoy / 3)) : 0;
            $risques[] = [
                'culture' => (string) $r['culture'] ?: '—',
                'total' => $total,
                'malades' => $malades,
                'indice' => $indice,
                'niveau' => $indice >= 50 ? 'eleve' : ($indice >= 25 ? 'moyen' : 'faible'),
            ];
        }
        usort($risques, static fn ($a, $b) => $b['indice'] <=> $a['indice']);
        return $risques;
    }

    /** Nombre de cas malades par niveau d'atteinte de la feuille. */
    private function tranchesAtteinte(string $whereSql, array $params): array
    {
        $stmt = $this->db->prepare('SELECT a.taux_atteinte FROM analyse a' . $whereSql . ' AND a.id_maladie IS NOT NULL AND a.taux_atteinte IS NOT NULL');
        $stmt->execute($params);
        $tranches = array_fill_keys(array_keys(self::TRANCHES_ATTEINTE), 0);
        foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $taux) {
            foreach (self::TRANCHES_ATTEINTE as $libelle => [$min, $max]) {
                if ((float) $taux >= $min && (float) $taux < $max) {
                    $tranches[$libelle]++;
                    break;
                }
            }
        }
        return $tranches;
    }

    /** Tableau croisé culture × maladie (nombre de cas). */
    private static function tableauCroise(array $classement): array
    {
        $croise = [];
        foreach ($classement as $m) {
            $croise[$m['culture']][$m['nom']] = $m['nb'];
        }
        ksort($croise);
        return $croise;
    }

    /** Maladies qui circulent sur la plateforme ces 30 derniers jours (aucune donnée personnelle). */
    public function enCirculation(int $limite = 3): array
    {
        $stmt = $this->db->prepare(
            "SELECT m.nom, m.culture, m.gravite, COUNT(*) AS nb
             FROM analyse a JOIN maladie m ON m.id_maladie = a.id_maladie
             WHERE a.statut = 'terminee' AND a.date_analyse >= :j30
             GROUP BY m.id_maladie, m.nom, m.culture, m.gravite
             ORDER BY nb DESC LIMIT " . max(1, min(10, $limite))
        );
        $stmt->execute(['j30' => date('Y-m-d H:i:s', strtotime('-30 days'))]);
        return $stmt->fetchAll();
    }

    /** Export CSV (séparateur « ; » et BOM UTF-8 pour Excel) du classement filtré. */
    public static function csv(array $classement): string
    {
        $lignes = ["\xEF\xBB\xBF" . 'Maladie;Culture;Gravité;Cas;Part des cas malades (%);Confiance moyenne (%);Atteinte moyenne (%);Cas 30 derniers jours;Cas 30 jours précédents;Tendance;Dernière détection'];
        // Une cellule qui commence par = + - @ serait exécutée comme formule par Excel : on la neutralise
        $cellule = static function ($v): string {
            $v = (string) $v;
            if (preg_match('/^[=+\-@\t\r]/', $v)) {
                $v = "'" . $v;
            }
            return '"' . str_replace('"', '""', $v) . '"';
        };
        foreach ($classement as $m) {
            $t = $m['tendance'];
            $lignes[] = implode(';', array_map($cellule, [
                $m['nom'], $m['culture'], self::GRAVITES[$m['gravite']] ?? $m['gravite'], $m['nb'], $m['part'],
                number_format($m['confiance'], 1, ',', ''), $m['atteinte'] !== null ? number_format($m['atteinte'], 1, ',', '') : '',
                $m['cas30'], $m['cas30prec'],
                match ($t['sens']) {
                    'nouveau' => 'nouvelle', 'hausse' => 'hausse de ' . $t['pct'] . ' %',
                    'baisse' => 'baisse de ' . abs((int) $t['pct']) . ' %', 'stable' => 'stable', default => '',
                },
                date('d/m/Y', strtotime($m['derniere'])),
            ]));
        }
        return implode("\r\n", $lignes) . "\r\n";
    }
}
