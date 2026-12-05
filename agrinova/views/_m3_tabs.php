<?php
/** views/_m3_tabs.php — onglets du Back Office du Module 3 (inclus par les vues admin M3). */
$m3Tab = $m3Tab ?? 'maladies';
?>
<nav class="m3-tabs">
    <a class="<?= $m3Tab === 'maladies' ? 'active' : '' ?>" href="index.php?action=admin_maladies">Maladies</a>
    <a class="<?= $m3Tab === 'analyses' ? 'active' : '' ?>" href="index.php?action=admin_analyses">Analyses et statistiques</a>
    <a class="<?= $m3Tab === 'demandes' ? 'active' : '' ?>" href="index.php?action=admin_demandes_maladie">Demandes des agriculteurs</a>
    <a class="<?= $m3Tab === 'stats' ? 'active' : '' ?>" href="index.php?action=admin_stats_maladies">Statistiques des maladies</a>
</nav>
