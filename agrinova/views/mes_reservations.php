<?php
/**
 * views/mes_reservations.php — FRONT OFFICE (agriculteur) : mes réservations (jointure avec l'équipement).
 * Attend : $result (reservations, total, page, pages, q, statut), $csrfToken
 */
$title = 'Mes réservations';
$m4Tab = 'mes_reservations';
$query = ['action' => 'mes_reservations', 'q' => $result['q'], 'statut' => $result['statut']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<section class="hero">
    <h1>Mes réservations</h1>
    <p class="muted">Suivez vos demandes de location. Une demande en attente peut être modifiée ; une réservation acceptée s’annule jusqu’à <?= e(ReservationController::DELAI_ANNULATION) ?> jours avant son début.</p>
</section>
<?php require __DIR__ . '/_m4_tabs.php'; ?>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="mes_reservations">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Rechercher un équipement" maxlength="100">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ReservationController::STATUTS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $result['statut'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
    <a class="btn btn-primary" href="index.php?action=equipements">+ Nouvelle réservation</a>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> réservation(s)</p>
    <table class="table l-table">
        <thead><tr><th>Équipement</th><th>Période</th><th>Jours</th><th>Montant</th><th>Statut</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['reservations']): ?>
            <tr><td colspan="6" class="empty">Vous n’avez encore aucune réservation.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['reservations'] as $r): ?>
            <tr>
                <td>
                    <a href="index.php?action=equipement_detail&amp;id=<?= e($r->getIdEquipement()) ?>"><b><?= e($r->getEquipementNom()) ?></b></a><br>
                    <small class="muted"><?= e($r->getEquipementType()) ?></small>
                </td>
                <td>Du <?= e(dateFr($r->getDateDebut())) ?><br>au <?= e(dateFr($r->getDateFin())) ?></td>
                <td><?= e($r->getNbJours()) ?></td>
                <td><?= e(money($r->getMontant())) ?></td>
                <td><?= reservationBadge($r->getStatut()) ?></td>
                <td class="actions">
                    <?php if ($r->isEnAttente()): ?>
                        <a class="btn btn-small" href="index.php?action=reservation_edit&amp;id=<?= e($r->getId()) ?>">Modifier</a>
                    <?php endif; ?>
                    <?php if ($r->isOuverte()): ?>
                        <form method="post" action="index.php?action=reservation_cancel" class="inline"
                              data-confirm="Annuler la réservation de « <?= e($r->getEquipementNom()) ?> » ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                            <button type="submit" class="btn btn-small btn-danger">Annuler</button>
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
require __DIR__ . '/layout.php';
