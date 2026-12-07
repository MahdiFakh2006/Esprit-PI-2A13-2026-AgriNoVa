<?php
/**
 * controllers/OlivierIAController.php
 * Module 7 – Adopte un olivier : outil IA (prévision de récolte + recommandation d'olivier au parrain).
 *
 * 1. Prévision de récolte d'un olivier : modèle agronomique à plusieurs facteurs
 *      olives (kg) = production selon l'âge (courbe de maturité) × facteur variété × facteur pluie de la région
 *                    × alternance (l'olivier produit beaucoup une année sur deux)
 *      huile (L)   = olives × rendement en huile de la variété ÷ 0,916 (densité de l'huile)
 *    Le modèle APPREND du journal de récolte : si l'agriculteur a publié « Récolte 2026 : 38 kg », l'écart entre
 *    la récolte réelle et la prévision corrige l'estimation de cet arbre (calibrage), et la confiance augmente.
 * 2. Recommandation : chaque olivier disponible reçoit un score selon l'objectif du parrain (plus d'huile pour
 *    son budget, arbre jeune à suivre, arbre centenaire), sa région préférée, son budget et ses parrainages passés.
 */
require_once __DIR__ . '/AuthController.php';

class OlivierIAController
{
    /** Variété → [facteur de production, rendement en huile %]. */
    public const VARIETES = [
        'chemlali' => [0.90, 21], 'chetoui' => [1.00, 18], 'zalmati' => [0.80, 22], 'oueslati' => [0.95, 21],
        'zarrazi'  => [0.90, 19], 'gerboui' => [1.00, 18], 'meski'   => [1.10, 14], 'chemchali' => [0.85, 20],
    ];
    private const VARIETE_DEFAUT = [1.00, 19];

    /** Gouvernorat → zone de pluie. */
    private const ZONES = [
        'nord'   => ['bizerte', 'beja', 'jendouba', 'le kef', 'kef', 'siliana', 'zaghouan', 'nabeul', 'tunis', 'ariana', 'ben arous', 'manouba'],
        'centre' => ['sousse', 'monastir', 'mahdia', 'kairouan', 'sfax', 'sidi bouzid', 'kasserine'],
        'sud'    => ['gabes', 'medenine', 'tataouine', 'gafsa', 'tozeur', 'kebili', 'djerba', 'zarzis'],
    ];
    /** Zone → [facteur pluie, période de récolte]. */
    private const CLIMAT = [
        'nord'   => [1.15, 'décembre à janvier'],
        'centre' => [1.00, 'novembre à décembre'],
        'sud'    => [0.80, 'octobre à novembre'],
    ];
    private const DENSITE_HUILE = 0.916;

    public const OBJECTIFS = ['huile' => 'Le plus d’huile pour mon budget', 'jeune' => 'Un jeune olivier à suivre longtemps', 'ancien' => 'Un olivier ancien, chargé d’histoire'];
    public const ZONES_LIBELLES = ['' => 'Toutes les régions', 'nord' => 'Nord (plus de pluie)', 'centre' => 'Centre / Sahel', 'sud' => 'Sud'];

    private static function sansAccents(string $t): string
    {
        $t = function_exists('mb_strtolower') ? mb_strtolower($t, 'UTF-8') : strtolower($t);
        return trim(strtr($t, ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', 'â' => 'a', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'û' => 'u', 'ç' => 'c']));
    }

    public static function zone(string $region): string
    {
        $r = self::sansAccents($region);
        foreach (self::ZONES as $zone => $gouvernorats) {
            foreach ($gouvernorats as $g) {
                if (str_contains($r, $g)) {
                    return $zone;
                }
            }
        }
        return 'centre';
    }

    /** Production d'olives (kg/an) selon l'âge : entrée en production vers 4 ans, pleine production de 16 à 60 ans. */
    public static function productionSelonAge(int $age): float
    {
        return match (true) {
            $age < 4   => 0.0,
            $age < 8   => 5 + ($age - 4) * 3,
            $age < 16  => 17 + ($age - 8) * 2.25,
            $age <= 60 => 35.0,
            default    => max(20.0, 35 - ($age - 60) * 0.15),
        };
    }

    /** Dernière récolte publiée dans le journal : « Récolte 2026 : 38 kg » → [2026, 38.0]. */
    public static function recolteDuJournal(?string $journal): ?array
    {
        if ($journal === null || !preg_match('/r[ée]colte\s*(\d{4})?\s*:?\s*(\d+(?:[.,]\d+)?)\s*kg/iu', $journal, $m)) {
            return null;
        }
        return [$m[1] !== '' ? (int) $m[1] : null, (float) str_replace(',', '.', $m[2])];
    }

    /**
     * Prévision de la prochaine récolte d'un arbre (tableau de la table arbre).
     * @return array olives, min, max, huile, rendement, periode, zone, alternance, confiance, calibrage, facteurs
     */
    public static function prevoirRecolte(array $arbre, ?int $annee = null): array
    {
        $annee ??= (int) date('Y');   // campagne de l'année en cours (récolte d'octobre à janvier)
        $age = (int) ($arbre['age_ans'] ?? 0);
        [$facteurVariete, $rendement] = self::VARIETES[self::sansAccents((string) ($arbre['variete'] ?? ''))] ?? self::VARIETE_DEFAUT;
        $zone = self::zone((string) ($arbre['region'] ?? ''));
        [$facteurPluie, $periode] = self::CLIMAT[$zone];

        $base = self::productionSelonAge($age) * $facteurVariete * $facteurPluie;

        // Apprentissage sur le journal : la récolte réelle corrige le modèle pour CET arbre (moitié modèle, moitié réel)
        $calibrage = null;
        $reel = self::recolteDuJournal($arbre['journal_recolte'] ?? null);
        if ($reel !== null && $base > 0) {
            $ratio = max(0.5, min(1.5, $reel[1] / $base));
            $calibrage = ['annee' => $reel[0], 'kg' => $reel[1], 'correction' => (int) round(($ratio - 1) * 50)];
            $base *= 0.5 + 0.5 * $ratio;
        }

        // Alternance : année de forte charge / faible charge, en décalage d'un arbre à l'autre
        $forte = (($annee + (int) ($arbre['id_arbre'] ?? 0)) % 2) === 0;
        $olives = round($base * ($forte ? 1.12 : 0.88), 1);
        $marge = $calibrage ? 0.12 : 0.20;
        $huile = round($olives * $rendement / 100 / self::DENSITE_HUILE, 1);

        return [
            'annee' => $annee,
            'olives' => $olives,
            'min' => round($olives * (1 - $marge), 1),
            'max' => round($olives * (1 + $marge), 1),
            'huile' => $huile,
            'rendement' => $rendement,
            'periode' => $periode,
            'zone' => $zone,
            'alternance' => $forte ? 'année de forte charge' : 'année de faible charge',
            'confiance' => $age < 4 ? 'faible' : ($calibrage ? 'élevée' : 'moyenne'),
            'calibrage' => $calibrage,
            'facteurs' => [
                'Âge (' . $age . ' ans)' => round(self::productionSelonAge($age), 1) . ' kg',
                'Variété' => '× ' . number_format($facteurVariete, 2, ',', ''),
                'Pluie (' . $zone . ')' => '× ' . number_format($facteurPluie, 2, ',', ''),
                'Alternance' => $forte ? '× 1,12' : '× 0,88',
            ],
        ];
    }

    /** Critères validés (liste blanche) du formulaire de recommandation. */
    public static function criteres(array $query): array
    {
        $objectif = (string) ($query['objectif'] ?? 'huile');
        $zone = (string) ($query['zone'] ?? '');
        $budget = (int) ($query['budget'] ?? 0);
        return [
            'objectif' => array_key_exists($objectif, self::OBJECTIFS) ? $objectif : 'huile',
            'zone' => array_key_exists($zone, self::ZONES_LIBELLES) ? $zone : '',
            'budget' => $budget >= 20 && $budget <= 2000 ? $budget : 0,
        ];
    }

    /**
     * Recommande au plus 3 oliviers disponibles.
     * @param array $arbres oliviers validés (lignes de la table arbre)
     * @param array $dejaParraines id des arbres qui ont déjà un parrainage actif
     * @param array $historique régions des parrainages passés du parrain
     */
    public static function recommander(array $arbres, array $criteres, array $dejaParraines, array $historique): array
    {
        $candidats = [];
        foreach ($arbres as $a) {
            if (in_array((int) $a['id_arbre'], $dejaParraines, true)) {
                continue;
            }
            if ($criteres['budget'] > 0 && (float) $a['prix_annuel'] > $criteres['budget']) {
                continue;
            }
            $prev = self::prevoirRecolte($a);
            $candidats[] = ['arbre' => $a, 'prevision' => $prev,
                            'rapport' => (float) $a['prix_annuel'] > 0 ? $prev['huile'] / (float) $a['prix_annuel'] : 0];
        }
        if (!$candidats) {
            return [];
        }
        $meilleurRapport = max(array_column($candidats, 'rapport')) ?: 1;
        foreach ($candidats as &$c) {
            $a = $c['arbre'];
            $age = (int) $a['age_ans'];
            $raisons = [];
            $score = 3 * $c['rapport'] / $meilleurRapport;               // huile par dinar (0 à 3)
            $raisons[] = 'environ ' . number_format($c['prevision']['huile'], 1, ',', '') . ' L d’huile prévus par an';
            if ($criteres['objectif'] === 'huile') {
                $score += 2 * $c['rapport'] / $meilleurRapport;
            } elseif ($criteres['objectif'] === 'jeune' && $age < 20) {
                $score += 3;
                $raisons[] = 'jeune olivier (' . $age . ' ans) : sa production va encore augmenter';
            } elseif ($criteres['objectif'] === 'ancien' && $age >= 40) {
                $score += 3 + min(1, ($age - 40) / 60);
                $raisons[] = 'olivier de ' . $age . ' ans, déjà en pleine maturité';
            }
            if ($criteres['zone'] !== '' && $c['prevision']['zone'] === $criteres['zone']) {
                $score += 2;
                $raisons[] = 'dans la région choisie';
            } elseif ($historique && !in_array($a['region'], $historique, true)) {
                $score += 0.5;
                $raisons[] = 'une nouvelle région pour votre collection';
            }
            if ($c['prevision']['calibrage']) {
                $score += 0.5;
                $raisons[] = 'récolte réelle publiée par l’agriculteur';
            }
            $c['score'] = round($score, 2);
            $c['raisons'] = $raisons;
        }
        unset($c);
        usort($candidats, static fn ($x, $y) => $y['score'] <=> $x['score']);
        return array_slice($candidats, 0, 3);
    }
}
