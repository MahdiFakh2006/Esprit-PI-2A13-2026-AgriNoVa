<?php
/**
 * views/_demande_location.php — M4 (Back Office) : prévision de la demande sur 30 jours.
 * Attend : $demande (RecommandationLocationController::tableauDemande)
 */
$niveaux = ['forte' => 'Forte', 'moyenne' => 'Moyenne', 'faible' => 'Faible'];
?>
<link rel="stylesheet" href="<?= asset('assets/css/location-ia.css') ?>">
<section class="panel">
    <div class="panel-title">
        <h2>Prévision de la demande · 30 prochains jours</h2>
        <small>saison : <?= e($demande['saison']) ?></small>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr>
                <th>Équipement</th><th class="right">Jours déjà réservés</th><th class="right">Réservations (90 j)</th>
                <th>Tendance</th><th>Saison</th><th>Occupation prévue</th><th>Demande</th>
            </tr></thead>
            <tbody>
            <?php foreach (array_slice($demande['lignes'], 0, 8) as $l): $d = $l['demande']; $eq = $l['equipement']; ?>
                <tr>
                    <td><b><?= e($eq->getNom()) ?></b><br><small class="muted"><?= e($eq->getType()) ?> · <?= e($eq->getVendeurNom()) ?></small></td>
                    <td class="right"><?= (int) $d['jours_reserves'] ?> / 30</td>
                    <td class="right"><?= (int) $d['reservations_90'] ?> <small class="muted">(avant : <?= (int) $d['reservations_90_avant'] ?>)</small></td>
                    <td><?= $d['tendance'] > 0 ? '<span class="l-tend-up">▲ +' . (int) $d['tendance'] . ' %</span>' : ($d['tendance'] < 0 ? '<span class="l-tend-down">▼ ' . (int) $d['tendance'] . ' %</span>' : '<span class="muted">=</span>') ?></td>
                    <td><?= !empty($d['saison']) ? '<span class="l-type">De saison</span>' : '<span class="muted">—</span>' ?></td>
                    <td><span class="l-prev"><span class="bar-track"><span class="bar-fill l-dem-<?= e($d['niveau']) ?>" style="width: <?= max(2, (int) $d['prevision']) ?>%"></span></span><small><?= (int) $d['prevision'] ?> %</small></span></td>
                    <td><span class="l-dem l-dem-badge-<?= e($d['niveau']) ?>"><?= e($niveaux[$d['niveau']]) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="muted l-note">Occupation prévue = jours déjà réservés + tendance des réservations (90 derniers jours contre les 90 d’avant) + effet de la saison. Forte à partir de 60 %, moyenne à partir de 30 %.</p>
</section>
