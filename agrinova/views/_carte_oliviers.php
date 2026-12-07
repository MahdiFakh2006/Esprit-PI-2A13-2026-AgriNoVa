<?php
/**
 * views/_carte_oliviers.php — M7 outil IA : carte intelligente des oliviers (SVG dessiné par PHP).
 * Attend : $carte (CarteOlivierController::carte)
 */
$nbFr = static fn (float $n, int $d = 1): string => number_format($n, $d, ',', ' ');
$classes = ['or' => 'Excellent rapport huile / prix', 'argent' => 'Bon rapport', 'bronze' => 'Rapport moyen', 'occupe' => 'Déjà parrainé'];
$meilleure = $carte['meilleure'];
// Données de la carte réelle (lues par assets/js/carte-reelle.js dans des attributs data-, sans script dans la page)
$pointsJs = array_map(static fn ($p) => [
    'id' => $p['id'], 'lat' => $p['lat'], 'lon' => $p['lon'], 'classe' => $p['classe'], 'occupe' => $p['occupe'],
    'variete' => $p['variete'], 'gouv' => $p['gouv'],
    'titre' => $p['variete'] . ' · ' . $p['gouv'] . ' · ≈ ' . $nbFr($p['huile']) . ' L d’huile prévus',
    'details' => $p['age'] . ' ans · ' . $nbFr($p['prix'], 0) . ' DT/an · ≈ ' . $nbFr($p['huile']) . ' L d’huile prévus par l’IA'
        . ' · indice ' . $p['indice'] . '/100' . ($p['occupe'] ? ' · déjà parrainé' : '')
        . ($p['distance'] !== null ? ' · ' . $nbFr($p['distance'], 0) . ' km de chez vous' : '')
        . ($p['precise'] ? '' : ' · position approximative (gouvernorat)'),
], $carte['points']);
$jsonAttr = static fn ($v): string => e(json_encode($v, JSON_UNESCAPED_UNICODE));
$centreJs = $carte['departLatLon'] ? ['lat' => $carte['departLatLon'][0], 'lon' => $carte['departLatLon'][1]] : ['lat' => 34.3, 'lon' => 9.6];
?>
<section class="ol-carte" aria-labelledby="ol-carte-titre">
    <div class="ol-carte-texte">
        <p class="ol-eyebrow">Carte intelligente · IA</p>
        <h2 id="ol-carte-titre">Où parrainer en Tunisie ?</h2>
        <p>Carte réelle de la Tunisie : chaque olivier est placé à sa position et coloré selon la <b>quantité d’huile prévue par l’IA pour chaque dinar</b>. Cliquez sur un olivier, déplacez la carte, zoomez.</p>

        <?php if ($meilleure): ?>
            <div class="ol-zone-or">
                <span>Zone recommandée</span>
                <b><?= e($meilleure['gouv']) ?></b>
                <small><?= (int) $meilleure['libres'] ?> olivier(s) libre(s) · ≈ <?= e($nbFr($meilleure['huile'])) ?> L d’huile prévus par arbre · indice <?= (int) $meilleure['indice'] ?>/100</small>
            </div>
        <?php endif; ?>

        <form method="get" action="index.php" class="ol-depart">
            <input type="hidden" name="action" value="oliviers">
            <label for="depart">Vous habitez :</label>
            <select id="depart" name="depart">
                <option value="">— choisir un gouvernorat —</option>
                <?php foreach (array_keys(CarteOlivierController::GOUVERNORATS) as $g): ?>
                    <option value="<?= e($g) ?>" <?= $carte['depart'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="btn btn-dark btn-small">Oliviers proches</button>
        </form>

        <?php if ($carte['depart'] !== ''): ?>
            <ol class="ol-proches">
                <?php foreach ($carte['proches'] as $p): ?>
                    <li>
                        <a href="index.php?action=arbre_detail&amp;id=<?= (int) $p['id'] ?>" data-point="<?= (int) $p['id'] ?>">
                            <b><?= e($p['variete']) ?> · <?= e($p['gouv']) ?></b>
                            <span><?= e($nbFr($p['distance'], 0)) ?> km<?= $p['distance'] <= CarteOlivierController::RAYON_VISITE_KM ? ' · visite possible' : '' ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
                <?php if (!$carte['proches']): ?><li class="muted">Aucun olivier libre pour le moment.</li><?php endif; ?>
            </ol>
            <p class="muted ol-note">Distances à vol d’oiseau (formule de Haversine). Visite possible à moins de <?= CarteOlivierController::RAYON_VISITE_KM ?> km.</p>
        <?php endif; ?>

        <ul class="ol-legende">
            <?php foreach ($classes as $cle => $libelle): ?><li><i class="ol-pt-<?= e($cle) ?>"></i><?= e($libelle) ?></li><?php endforeach; ?>
        </ul>
    </div>

    <div class="ol-carte-map" data-carte-reelle data-maptiler="<?= e(CarteOlivierController::cleMaptiler()) ?>" data-mode="affichage" data-zoom="<?= $carte['departLatLon'] ? 8 : 6 ?>"
         data-centre="<?= $jsonAttr($centreJs) ?>" data-points="<?= $jsonAttr($pointsJs) ?>"
         data-zone="<?= $meilleure ? $jsonAttr(['lat' => $carte['meilleureLatLon'][0], 'lon' => $carte['meilleureLatLon'][1], 'nom' => $meilleure['gouv']]) : 'null' ?>"
         data-domicile="<?= $carte['departLatLon'] ? $jsonAttr(['lat' => $carte['departLatLon'][0], 'lon' => $carte['departLatLon'][1], 'rayonKm' => CarteOlivierController::RAYON_VISITE_KM]) : 'null' ?>">
    <p class="cr-hors-ligne-msg">Hors ligne : carte simplifiée (le fond OpenStreetMap a besoin d’internet).</p>
    <svg class="ol-svg" viewBox="-10 -10 <?= CarteOlivierController::LARGEUR + 20 ?> <?= CarteOlivierController::HAUTEUR + 20 ?>"
         role="img" aria-label="Carte de la Tunisie avec les oliviers à parrainer">
        <polygon class="ol-pays" points="<?= e($carte['contour']) ?>"/>
        <?php foreach (CarteOlivierController::GOUVERNORATS as $g => $c): [$gx, $gy] = CarteOlivierController::projeter($c[0], $c[1]); ?>
            <circle class="ol-ville" cx="<?= $gx ?>" cy="<?= $gy ?>" r="1.6"/>
        <?php endforeach; ?>
        <?php if ($meilleure): ?>
            <circle class="ol-halo" cx="<?= $meilleure['x'] ?>" cy="<?= $meilleure['y'] ?>" r="26"/>
        <?php endif; ?>
        <?php if ($carte['departXY']): [$dx, $dy] = $carte['departXY']; ?>
            <circle class="ol-rayon" cx="<?= $dx ?>" cy="<?= $dy ?>"
                    r="<?= round(CarteOlivierController::RAYON_VISITE_KM / 111 * CarteOlivierController::HAUTEUR / 7.6, 1) ?>"/>
            <path class="ol-maison" d="M<?= $dx - 6 ?> <?= $dy + 4 ?> L<?= $dx ?> <?= $dy - 4 ?> L<?= $dx + 6 ?> <?= $dy + 4 ?> Z"/>
        <?php endif; ?>
        <?php foreach ($carte['points'] as $p): ?>
            <a href="index.php?action=arbre_detail&amp;id=<?= (int) $p['id'] ?>" class="ol-point" data-point="<?= (int) $p['id'] ?>">
                <title><?= e($p['variete'] . ' · ' . $p['gouv'] . ' · ' . $p['age'] . ' ans · ' . $nbFr($p['prix'], 0) . ' DT/an · ≈ '
                    . $nbFr($p['huile']) . ' L d’huile prévus' . ($p['occupe'] ? ' · déjà parrainé' : '')
                    . ($p['distance'] !== null ? ' · ' . $nbFr($p['distance'], 0) . ' km' : '')) ?></title>
                <circle class="ol-pt-<?= e($p['classe']) ?>" cx="<?= $p['x'] ?>" cy="<?= $p['y'] ?>" r="7"/>
            </a>
        <?php endforeach; ?>
        <?php if ($meilleure): ?>
            <text class="ol-zone-label" x="<?= $meilleure['x'] + 30 ?>" y="<?= $meilleure['y'] + 4 ?>"><?= e($meilleure['gouv']) ?></text>
        <?php endif; ?>
    </svg>
    </div>
</section>
<script src="<?= asset('assets/js/carte-oliviers.js') ?>" defer></script>
<script src="<?= asset('assets/js/carte-reelle.js') ?>" defer></script>
