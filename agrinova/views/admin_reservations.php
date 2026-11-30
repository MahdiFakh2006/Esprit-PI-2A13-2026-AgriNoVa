<?php
/**
 * views/admin_reservations.php — BACK OFFICE : supervision de toutes les réservations (jointure equipement ⨝ utilisateur).
 * Attend : $result (reservations, total, page, pages, q, statut), $stats, $csrfToken
 */
$title = 'Réservations';
$active = 'reservations';
$query = ['action' => 'admin_reservations', 'q' => $result['q'], 'statut' => $result['statut']];
ob_start();
?>
<link rel="stylesheet" href="assets/css/location.css">

<section class="l-kpis">
    <article class="kpi"><p>Réservations</p><strong><?= e($stats['total']) ?></strong></article>
    <article class="kpi kpi-wait"><p>En attente</p><strong><?= e($stats['en_attente']) ?></strong></article>
    <article class="kpi"><p>Acceptées</p><strong><?= e($stats['acceptees']) ?></strong></article>
    <article class="kpi"><p>Terminées</p><strong><?= e($stats['terminees']) ?></strong></article>
    <article class="kpi"><p>Chiffre d’affaires</p><strong><?= e(money($stats['ca'])) ?></strong></article>
</section>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_reservations">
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
    <p class="muted"><?= e($result['total']) ?> réservation(s) trouvée(s)</p>
    <table class="table l-table">
        <thead><tr><th>#</th><th>Équipement</th><th>Agriculteur</th><th>Période</th><th>Jours</th><th>Montant</th><th>Statut</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['reservations']): ?>
            <tr><td colspan="8" class="empty">Aucune réservation ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['reservations'] as $r): ?>
            <tr>
                <td><?= e($r->getId()) ?></td>
                <td><b><?= e($r->getEquipementNom()) ?></b><br><small class="muted"><?= e($r->getEquipementType()) ?></small></td>
                <td><?= e($r->getAgriculteurNom()) ?></td>
                <td>Du <?= e(dateFr($r->getDateDebut())) ?><br>au <?= e(dateFr($r->getDateFin())) ?></td>
                <td><?= e($r->getNbJours()) ?></td>
                <td><?= e(money($r->getMontant())) ?></td>
                <td><?= reservationBadge($r->getStatut()) ?></td>
                <td class="actions">
                    <?php if ($r->isOuverte()): ?>
                        <form method="post" action="index.php?action=admin_reservation_cancel" class="inline"
                              data-confirm="Annuler la réservation n° <?= e($r->getId()) ?> ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                            <button type="submit" class="btn btn-small">Annuler</button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="index.php?action=admin_reservation_delete" class="inline"
                              data-confirm="Supprimer définitivement la réservation n° <?= e($r->getId()) ?> ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                            <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                        </form>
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
require __DIR__ . '/layout_admin.php';
