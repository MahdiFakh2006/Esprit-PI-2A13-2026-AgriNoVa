<?php
/**
 * controllers/CarteOlivierController.php
 * Module 7 – Adopte un olivier : carte intelligente des oliviers (outil IA).
 *
 * La carte de Tunisie est dessinée en SVG par PHP (aucune bibliothèque ni tuile externe : elle fonctionne
 * hors ligne et respecte la politique de sécurité du site, qui interdit les scripts et images d'autres sites).
 *
 * Ce qui la rend « intelligente » :
 *  1. Chaque olivier est placé dans son gouvernorat et COLORÉ selon le score de l'IA
 *     (litres d'huile prévus par dinar payé — OlivierIAController::prevoirRecolte) : or, argent ou bronze.
 *  2. Zone recommandée : l'IA compare les gouvernorats (huile prévue moyenne par dinar, oliviers libres)
 *     et met en évidence la meilleure zone pour parrainer maintenant.
 *  3. Proximité : le parrain choisit son gouvernorat ; la distance réelle à chaque olivier est calculée
 *     avec la formule de Haversine (distance sur la sphère terrestre), les plus proches sont listés
 *     et ceux à moins de 120 km sont signalés « visite possible ».
 */
require_once __DIR__ . '/OlivierIAController.php';

class CarteOlivierController
{
    /** Gouvernorats : [latitude, longitude] du chef-lieu. */
    public const GOUVERNORATS = [
        'Tunis' => [36.8065, 10.1815], 'Ariana' => [36.8625, 10.1956], 'Ben Arous' => [36.7531, 10.2189],
        'Manouba' => [36.8081, 10.0972], 'Nabeul' => [36.4561, 10.7376], 'Zaghouan' => [36.4029, 10.1429],
        'Bizerte' => [37.2744, 9.8739], 'Béja' => [36.7256, 9.1817], 'Jendouba' => [36.5011, 8.7802],
        'Le Kef' => [36.1742, 8.7049], 'Siliana' => [36.0849, 9.3708], 'Sousse' => [35.8256, 10.6084],
        'Monastir' => [35.7643, 10.8113], 'Mahdia' => [35.5047, 11.0622], 'Sfax' => [34.7406, 10.7603],
        'Kairouan' => [35.6781, 10.0963], 'Kasserine' => [35.1676, 8.8365], 'Sidi Bouzid' => [35.0382, 9.4849],
        'Gabès' => [33.8815, 10.0982], 'Médenine' => [33.3549, 10.5055], 'Tataouine' => [32.9297, 10.4518],
        'Gafsa' => [34.4250, 8.7842], 'Tozeur' => [33.9197, 8.1335], 'Kébili' => [33.7044, 8.9690],
    ];

    /** Contour simplifié de la Tunisie [latitude, longitude]. */
    private const CONTOUR = [
        [37.35, 9.85], [37.20, 10.15], [36.95, 10.30], [36.85, 10.35], [37.08, 11.05], [36.80, 11.10], [36.45, 10.75],
        [36.10, 10.50], [35.85, 10.65], [35.75, 10.85], [35.50, 11.06], [35.20, 11.12], [34.75, 10.80], [34.40, 10.40],
        [33.90, 10.10], [33.70, 10.45], [33.80, 10.95], [33.40, 11.10], [33.17, 11.55], [32.50, 11.50], [31.90, 10.90],
        [31.00, 10.30], [30.24, 9.55], [31.50, 9.00], [32.40, 8.30], [33.20, 7.80], [34.10, 7.55], [34.90, 8.25],
        [35.50, 8.30], [36.00, 8.35], [36.50, 8.20], [36.95, 8.60], [37.10, 9.10],
    ];

    // Cadre de la carte (degrés) et taille du dessin SVG
    private const LAT_MAX = 37.6;
    private const LAT_MIN = 30.0;
    private const LON_MIN = 7.3;
    private const LON_MAX = 11.8;
    public const LARGEUR = 340;
    public const HAUTEUR = 620;
    public const RAYON_VISITE_KM = 120;

    private static function sansAccents(string $t): string
    {
        $t = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
        return trim(strtr($t, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ô' => 'o', 'û' => 'u', 'ç' => 'c']));
    }

    /** Gouvernorat le plus proche d'un texte de région (« Sfax », « Béja », « region de Sfax »…). */
    public static function gouvernorat(string $region): ?string
    {
        $r = self::sansAccents($region);
        foreach (array_keys(self::GOUVERNORATS) as $g) {
            if (str_contains($r, self::sansAccents($g)) || ($g === 'Le Kef' && str_contains($r, 'kef'))) {
                return $g;
            }
        }
        return null;
    }

    /** Projection latitude/longitude → coordonnées du dessin (x, y), avec correction de la longitude. */
    public static function projeter(float $lat, float $lon): array
    {
        $x = ($lon - self::LON_MIN) / (self::LON_MAX - self::LON_MIN) * self::LARGEUR;
        $y = (self::LAT_MAX - $lat) / (self::LAT_MAX - self::LAT_MIN) * self::HAUTEUR;
        return [round($x, 1), round($y, 1)];
    }

    /** Distance réelle (km) entre deux points : formule de Haversine, rayon terrestre 6 371 km. */
    public static function distanceKm(array $a, array $b): float
    {
        [$lat1, $lon1] = array_map('deg2rad', $a);
        [$lat2, $lon2] = array_map('deg2rad', $b);
        $h = sin(($lat2 - $lat1) / 2) ** 2 + cos($lat1) * cos($lat2) * sin(($lon2 - $lon1) / 2) ** 2;
        return round(2 * 6371 * asin(min(1, sqrt($h))), 1);
    }

    /** Clé API MapTiler (config/maps.php, ignoré par git) ; '' si absente → plan OpenStreetMap. */
    public static function cleMaptiler(): string
    {
        $fichier = __DIR__ . '/../config/maps.php';
        if (is_file($fichier)) {
            require_once $fichier;
        }
        return defined('MAPTILER_KEY') ? (string) MAPTILER_KEY : '';
    }

    /** Vrai si le point est dans le cadre de la Tunisie (contrôle des coordonnées saisies sur la carte). */
    public static function dansLaTunisie(float $lat, float $lon): bool
    {
        return $lat >= 30.2 && $lat <= 37.6 && $lon >= 7.5 && $lon <= 11.7;
    }

    /** Contour SVG (attribut points d'un polygone). */
    public static function contourSvg(): string
    {
        return implode(' ', array_map(static fn ($p) => implode(',', self::projeter($p[0], $p[1])), self::CONTOUR));
    }

    /**
     * Toutes les données de la carte.
     * @param array $arbres      oliviers validés (avec est_parraine)
     * @param array $previsions  id_arbre => prévision IA
     * @param string $depart     gouvernorat choisi par le parrain ('' = aucun)
     */
    public static function carte(array $arbres, array $previsions, string $depart = ''): array
    {
        $depart = array_key_exists($depart, self::GOUVERNORATS) ? $depart : '';
        $parGouv = [];
        $points = [];
        $doublons = [];
        $rapports = [];
        foreach ($arbres as $a) {
            $p = $previsions[(int) $a['id_arbre']] ?? OlivierIAController::prevoirRecolte($a);
            $rapports[(int) $a['id_arbre']] = (float) $a['prix_annuel'] > 0 ? $p['huile'] / (float) $a['prix_annuel'] : 0;
        }
        $max = max($rapports ?: [0]) ?: 1;

        foreach ($arbres as $a) {
            $id = (int) $a['id_arbre'];
            $gouv = self::gouvernorat((string) $a['region']);
            $coord = $gouv ? self::GOUVERNORATS[$gouv] : [34.6, 9.6];
            // Plusieurs oliviers dans le même gouvernorat : petite spirale autour du chef-lieu (angle d'or)
            // Position GPS réelle si l'agriculteur l'a placée sur la carte ; sinon autour du chef-lieu (spirale, angle d'or)
            if (isset($a['latitude'], $a['longitude']) && $a['latitude'] !== null && $a['latitude'] !== '') {
                $lat = (float) $a['latitude'];
                $lon = (float) $a['longitude'];
                $precise = true;
                // Deux oliviers au même endroit : léger décalage pour que les deux restent cliquables
                $cle = round($lat, 4) . ',' . round($lon, 4);
                $doublons[$cle] = ($doublons[$cle] ?? -1) + 1;
                if ($doublons[$cle] > 0) {
                    $lat += 0.004 * sin($doublons[$cle] * 2.39996);
                    $lon += 0.004 * cos($doublons[$cle] * 2.39996);
                }
            } else {
                $rang = count($parGouv[$gouv ?? '?'] ?? []);
                $angle = $rang * 2.39996;
                $r = $rang === 0 ? 0 : 0.06 + 0.035 * sqrt($rang);
                $lat = $coord[0] + $r * sin($angle);
                $lon = $coord[1] + $r * cos($angle);
                $precise = false;
            }
            [$x, $y] = self::projeter($lat, $lon);

            $occupe = ((int) ($a['est_parraine'] ?? 0)) > 0;
            $indice = (int) round(100 * $rapports[$id] / $max);
            $classe = $occupe ? 'occupe' : ($indice >= 70 ? 'or' : ($indice >= 40 ? 'argent' : 'bronze'));
            $point = [
                'id' => $id, 'x' => $x, 'y' => $y, 'lat' => round($lat, 5), 'lon' => round($lon, 5), 'precise' => $precise,
                'gouv' => $gouv ?? $a['region'], 'variete' => $a['variete'],
                'age' => (int) $a['age_ans'], 'prix' => (float) $a['prix_annuel'], 'occupe' => $occupe,
                'huile' => $previsions[$id]['huile'] ?? 0, 'indice' => $indice, 'classe' => $classe,
                'distance' => $depart !== '' ? self::distanceKm(self::GOUVERNORATS[$depart], [$lat, $lon]) : null,
            ];
            $points[] = $point;
            $parGouv[$gouv ?? '?'][] = $point;
        }

        // Zone recommandée : meilleur indice moyen des oliviers LIBRES du gouvernorat
        $zones = [];
        foreach ($parGouv as $gouv => $liste) {
            $libres = array_values(array_filter($liste, static fn ($p) => !$p['occupe']));
            if (!$libres || $gouv === '?') {
                continue;
            }
            $zones[] = [
                'gouv' => $gouv, 'libres' => count($libres), 'total' => count($liste),
                'indice' => (int) round(array_sum(array_column($libres, 'indice')) / count($libres)),
                'huile' => round(array_sum(array_column($libres, 'huile')) / count($libres), 1),
                'x' => self::projeter(...self::GOUVERNORATS[$gouv])[0], 'y' => self::projeter(...self::GOUVERNORATS[$gouv])[1],
            ];
        }
        usort($zones, static fn ($a, $b) => [$b['indice'], $b['libres']] <=> [$a['indice'], $a['libres']]);

        $proches = [];
        if ($depart !== '') {
            $proches = array_values(array_filter($points, static fn ($p) => !$p['occupe']));
            usort($proches, static fn ($a, $b) => $a['distance'] <=> $b['distance']);
            $proches = array_slice($proches, 0, 5);
        }

        return [
            'points' => $points,
            'zones' => $zones,
            'meilleure' => $zones[0] ?? null,
            'depart' => $depart,
            'departXY' => $depart !== '' ? self::projeter(...self::GOUVERNORATS[$depart]) : null,
            'departLatLon' => $depart !== '' ? self::GOUVERNORATS[$depart] : null,
            'meilleureLatLon' => isset($zones[0]) ? self::GOUVERNORATS[$zones[0]['gouv']] : null,
            'proches' => $proches,
            'contour' => self::contourSvg(),
        ];
    }
}
