<?php
/** views/_m4_tabs.php — onglets du Front Office du Module 4 (selon le rôle). Attend : $m4Tab. */
$m4Tab = $m4Tab ?? '';
?>
<nav class="m4-tabs">
    <?php if (AuthController::hasRole('agriculteur')): ?>
        <a class="<?= $m4Tab === 'catalogue' ? 'active' : '' ?>" href="index.php?action=equipements">Équipements à louer</a>
        <a class="<?= $m4Tab === 'mes_reservations' ? 'active' : '' ?>" href="index.php?action=mes_reservations">Mes réservations</a>
    <?php elseif (AuthController::hasRole('vendeur')): ?>
        <a class="<?= $m4Tab === 'catalogue' ? 'active' : '' ?>" href="index.php?action=equipements">Catalogue</a>
        <a class="<?= $m4Tab === 'mes_equipements' ? 'active' : '' ?>" href="index.php?action=mes_equipements">Mes équipements</a>
        <a class="<?= $m4Tab === 'recues' ? 'active' : '' ?>" href="index.php?action=reservations_recues">Réservations reçues</a>
    <?php endif; ?>
</nav>
