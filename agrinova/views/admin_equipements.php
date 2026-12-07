<?php
/**
 * views/admin_equipements.php — BACK OFFICE : tous les équipements (Read) + statistiques (parc, taux d'occupation, chiffre d'affaires).
 * Attend : $result (equipements, total, page, pages, q, type, etat, sort), $stats, $csrfToken
 */
$title = 'Équipements';
$active = 'equipements';
$query = ['action' => 'admin_equipements', 'q' => $result['q'], 'type' => $result['type'], 'etat' => $result['etat'], 'sort' => $result['sort']];
$parc = $stats['parc'];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<section class="l-kpis">
    <article class="kpi"><p>Équipements</p><strong><?= e($parc['total']) ?></strong></article>
    <article class="kpi"><p>Disponibles</p><strong><?= e($parc['disponibles']) ?></strong></article>
    <article class="kpi kpi-alert"><p>Maintenance / hors service</p><strong><?= e($parc['maintenance'] + $parc['hors_service']) ?></strong></article>
    <article class="kpi"><p>Chiffre d’affaires des locations</p><strong><?= e(money($stats['caTotal'])) ?></strong></article>
</section>

<section class="panel l-bars">
    <h2>Taux d’occupation (<?= e($stats['fenetre']) ?> derniers jours)</h2>
    <?php if (!$stats['occupation']): ?><p class="muted">Aucun équipement.</p><?php endif; ?>
    <?php foreach ($stats['occupation'] as $row): ?>
        <div class="bar-row">
            <span class="bar-label"><?= e($row['nom']) ?></span>
            <span class="bar-track"><span class="bar-fill bar-agriculteur" style="width: <?= (int) $row['taux'] ?>%"></span></span>
            <span class="bar-value"><?= e($row['taux']) ?> %</span>
        </div>
    <?php endforeach; ?>
    <p class="muted">Jours loués (réservations acceptées ou terminées) ÷ <?= e($stats['fenetre']) ?> jours.</p>
</section>

<?php require __DIR__ . '/_demande_location.php'; // M4 : prévision de la demande ?>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_equipements">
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
        <select name="sort">
            <option value="recent" <?= $result['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="nom" <?= $result['sort'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
            <option value="tarif_asc" <?= $result['sort'] === 'tarif_asc' ? 'selected' : '' ?>>Tarif croissant</option>
            <option value="tarif_desc" <?= $result['sort'] === 'tarif_desc' ? 'selected' : '' ?>>Tarif décroissant</option>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
    <a class="btn btn-primary" href="index.php?action=admin_equipement_create">+ Ajouter un équipement</a>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> équipement(s) trouvé(s)</p>
    <table class="table l-table">
        <thead><tr><th>#</th><th>Équipement</th><th>Type</th><th>Vendeur</th><th>Tarif / jour</th><th>Caution</th><th>État</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['equipements']): ?>
            <tr><td colspan="8" class="empty">Aucun équipement ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['equipements'] as $eq): ?>
            <tr>
                <td><?= e($eq->getId()) ?></td>
                <td>
                    <span class="l-thumb-cell">
                        <?php $photo = equipementPhotoUrl($eq->getPhoto()); ?>
                        <?php if ($photo !== ''): ?><img class="l-thumb" src="<?= e($photo) ?>" alt=""><?php else: ?><span class="l-thumb l-thumb-vide" aria-hidden="true"></span><?php endif; ?>
                        <b><?= e($eq->getNom()) ?></b>
                    </span>
                </td>
                <td><?= e($eq->getType()) ?></td>
                <td><?= e($eq->getVendeurNom()) ?></td>
                <td><?= e(money($eq->getTarifJour())) ?></td>
                <td><?= e(money($eq->getCaution())) ?></td>
                <td><?= equipementEtatBadge($eq->getEtat()) ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="index.php?action=admin_equipement_edit&amp;id=<?= e($eq->getId()) ?>">Modifier</a>
                    <form method="post" action="index.php?action=admin_equipement_delete" class="inline"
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
require __DIR__ . '/layout_admin.php';
