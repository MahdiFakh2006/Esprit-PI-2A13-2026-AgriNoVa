<?php
/**
 * views/admin_stats_maladies.php — BACK OFFICE M3 (métier avancé) : statistiques des maladies probables.
 * Attend : $tb, $f, $culturesListe
 */
$title = 'Statistiques des maladies';
$subtitle = 'Module 3 · maladies probables détectées par le Diagnostic IA, tendances et alertes';
$csvUrl = 'index.php?' . http_build_query(['action' => 'admin_stats_maladies_csv', 'periode' => $f['periode'], 'culture' => $f['culture']]);
$topActions = '<a class="btn" href="' . e($csvUrl) . '">Exporter en CSV</a>';
$active = 'm3';
$m3Tab = 'stats';
$smAction = 'admin_stats_maladies';
$smPerso = false;
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">
<?php require __DIR__ . '/_m3_tabs.php'; ?>
<?php require __DIR__ . '/_stats_maladies.php'; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
