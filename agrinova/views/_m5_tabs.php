<?php
/** views/_m5_tabs.php — onglets du Back Office du Module 5 (inclus par les vues admin M5). */
$m5Tab = $m5Tab ?? 'reclamations';
?>
<nav class="m3-tabs">
    <a class="<?= $m5Tab === 'reclamations' ? 'active' : '' ?>" href="index.php?action=admin_reclamations">Réclamations</a>
    <a class="<?= $m5Tab === 'stats' ? 'active' : '' ?>" href="index.php?action=admin_reclamations_stats">Statistiques avancées (âge, SLA, classement)</a>
    <a class="<?= $m5Tab === 'evaluations' ? 'active' : '' ?>" href="index.php?action=admin_evaluations">Satisfaction</a>
</nav>
