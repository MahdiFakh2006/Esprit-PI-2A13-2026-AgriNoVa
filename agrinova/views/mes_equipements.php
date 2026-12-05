<?php
/**
 * views/mes_equipements.php — FRONT OFFICE (vendeur) : « Mes équipements » = liste + accès au CRUD de SES équipements.
 * Attend : $result (equipements, total, page, pages, q, type, etat, sort), $stats, $csrfToken
 */
$title = 'Mes équipements';
$m4Tab = 'mes_equipements';
$query = ['action' => 'mes_equipements', 'q' => $result['q'], 'type' => $result['type'], 'etat' => $result['etat'], 'sort' => $result['sort']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<section class="hero">
    <h1>Mes équipements</h1>
    <p class="muted">Mettez votre matériel en location, fixez vos tarifs et gardez la main sur sa disponibilité.</p>
</section>
<?php require __DIR__ . '/_m4_tabs.php'; ?>

<section class="l-kpis">
    <article class="kpi kpi-wait"><p>Demandes à traiter</p><strong><?= e($stats['en_attente']) ?></strong></article>
    <article class="kpi"><p>Réservations acceptées</p><strong><?= e($stats['acceptees']) ?></strong></article>
    <article class="kpi"><p>Locations terminées</p><strong><?= e($stats['terminees']) ?></strong></article>
    <article class="kpi"><p>Chiffre d’affaires</p><strong><?= e(money($stats['ca'])) ?></strong></article>
</section>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="mes_equipements">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Rechercher un équipement" maxlength="100">
        <select name="type">
            <option value="">Tous les types</option>
            <?php foreach (EquipementController::TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= $result['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="etat">
            <option value="">Tous les états</option>
            <?php foreach (EquipementController::ETATS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $result['etat'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
    <a class="btn btn-primary" href="index.php?action=mes_equipement_create">+ Ajouter un équipement</a>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> équipement(s)</p>
    <table class="table l-table">
        <thead><tr><th>Équipement</th><th>Type</th><th>Tarif / jour</th><th>Caution</th><th>État</th><th>Réserv. actives</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['equipements']): ?>
            <tr><td colspan="7" class="empty">Vous n’avez encore aucun équipement.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['equipements'] as $eq): ?>
            <tr>
                <td><a href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>"><b><?= e($eq->getNom()) ?></b></a></td>
                <td><?= e($eq->getType()) ?></td>
                <td><?= e(money($eq->getTarifJour())) ?></td>
                <td><?= e(money($eq->getCaution())) ?></td>
                <td><?= equipementEtatBadge($eq->getEtat()) ?></td>
                <td><?= e($eq->getNbReservationsActives()) ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="index.php?action=mes_equipement_edit&amp;id=<?= e($eq->getId()) ?>">Modifier</a>
                    <form method="post" action="index.php?action=mes_equipement_delete" class="inline"
                          data-confirm="Supprimer définitivement « <?= e($eq->getNom()) ?> » et son historique de réservations ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($eq->getId()) ?>">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                    </form>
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
