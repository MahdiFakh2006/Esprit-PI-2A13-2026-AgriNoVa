<?php
/**
 * views/reservations_recues.php — FRONT OFFICE (vendeur) : demandes de réservation portant sur SES équipements.
 * Attend : $result (reservations, total, page, pages, q, statut), $stats, $csrfToken
 */
$title = 'Réservations reçues';
$m4Tab = 'recues';
$query = ['action' => 'reservations_recues', 'q' => $result['q'], 'statut' => $result['statut']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<section class="hero">
    <h1>Réservations reçues</h1>
    <p class="muted">Acceptez ou refusez les demandes des agriculteurs pour vos équipements. Les demandes en attente apparaissent en premier.</p>
</section>
<?php require __DIR__ . '/_m4_tabs.php'; ?>

<section class="l-kpis">
    <article class="kpi kpi-wait"><p>À traiter</p><strong><?= e($stats['en_attente']) ?></strong></article>
    <article class="kpi"><p>Acceptées</p><strong><?= e($stats['acceptees']) ?></strong></article>
    <article class="kpi"><p>Terminées</p><strong><?= e($stats['terminees']) ?></strong></article>
    <article class="kpi"><p>Chiffre d’affaires</p><strong><?= e(money($stats['ca'])) ?></strong></article>
</section>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="reservations_recues">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Équipement ou agriculteur" maxlength="100">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ReservationController::STATUTS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $result['statut'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> réservation(s)</p>
    <table class="table l-table">
        <thead><tr><th>Équipement</th><th>Agriculteur</th><th>Période</th><th>Jours</th><th>Montant</th><th>Statut</th><th class="right">Décision</th></tr></thead>
        <tbody>
        <?php if (!$result['reservations']): ?>
            <tr><td colspan="7" class="empty">Aucune réservation pour le moment.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['reservations'] as $r): ?>
            <tr>
                <td><b><?= e($r->getEquipementNom()) ?></b><br><small class="muted"><?= e($r->getEquipementType()) ?></small></td>
                <td><?= e($r->getAgriculteurNom()) ?></td>
                <td>Du <?= e(dateFr($r->getDateDebut())) ?><br>au <?= e(dateFr($r->getDateFin())) ?></td>
                <td><?= e($r->getNbJours()) ?></td>
                <td><?= e(money($r->getMontant())) ?></td>
                <td><?= reservationBadge($r->getStatut()) ?></td>
                <td class="actions">
                    <?php if ($r->isEnAttente()): ?>
                        <?php foreach (['acceptee' => ['Accepter', 'btn-primary'], 'refusee' => ['Refuser', 'btn-danger']] as $decision => [$label, $cls]): ?>
                            <form method="post" action="index.php?action=reservation_decide" class="inline"
                                  data-confirm="<?= e($label) ?> la demande de <?= e($r->getAgriculteurNom()) ?> pour « <?= e($r->getEquipementNom()) ?> » ?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                                <input type="hidden" name="decision" value="<?= e($decision) ?>">
                                <button type="submit" class="btn btn-small <?= e($cls) ?>"><?= e($label) ?></button>
                            </form>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <span class="muted">—</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
