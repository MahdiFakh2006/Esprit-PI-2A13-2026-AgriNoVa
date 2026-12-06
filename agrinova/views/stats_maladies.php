<?php
/**
 * views/stats_maladies.php — FRONT OFFICE M3 (métier avancé) : statistiques des maladies de l'agriculteur
 * + maladies qui circulent sur la plateforme ces 30 derniers jours (sans aucun nom d'agriculteur).
 * Attend : $tb, $f, $culturesListe, $circulation
 */
$title = 'Statistiques de mes cultures';
$smAction = 'stats_maladies';
$smPerso = true;
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">

<p class="fo-crumb"><a href="index.php?action=diagnostic">Diagnostic IA</a> / Statistiques</p>
<h1 class="fo-title diag-title">Statistiques de mes cultures</h1>

<?php if ($circulation): ?>
    <section class="sm-circulation">
        <div>
            <p class="sm-circ-tag">Sur la plateforme · 30 derniers jours</p>
            <h2>Maladies qui circulent en ce moment</h2>
        </div>
        <ol>
            <?php foreach ($circulation as $c): ?>
                <li><b><?= e($c['nom']) ?></b> <span><?= e($c['culture']) ?> · <?= (int) $c['nb'] ?> cas</span>
                    <span class="sm-grav sm-grav-<?= e($c['gravite']) ?>"><?= e(StatistiqueMaladieController::GRAVITES[$c['gravite']] ?? '') ?></span></li>
            <?php endforeach; ?>
        </ol>
    </section>
<?php endif; ?>

<?php if ($tb['kpis']['total'] === 0 && $f['periode'] === 0 && $f['culture'] === ''): ?>
    <section class="panel">
        <p class="empty">Vous n’avez encore analysé aucune feuille : vos statistiques apparaîtront après votre premier diagnostic.</p>
        <p><a class="btn btn-primary" href="index.php?action=diagnostic">Faire un diagnostic</a></p>
    </section>
<?php else: ?>
    <?php require __DIR__ . '/_stats_maladies.php'; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
