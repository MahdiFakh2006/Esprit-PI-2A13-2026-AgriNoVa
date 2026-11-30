<?php
/**
 * views/equipements.php — FRONT OFFICE : catalogue des équipements à louer (recherche, filtres, tri, pagination).
 * Attend : $result (equipements, total, page, pages, q, type, etat, sort), $csrfToken
 */
$title = 'Location d’équipements';
$m4Tab = 'catalogue';
$query = ['action' => 'equipements', 'q' => $result['q'], 'type' => $result['type'], 'etat' => $result['etat'], 'sort' => $result['sort']];
ob_start();
?>
<link rel="stylesheet" href="assets/css/location.css">

<section class="hero">
    <h1>Location d’équipements</h1>
    <p class="muted">Tracteurs, drones, pulvérisateurs… Louez le matériel dont vous avez besoin quelques jours, au lieu de l’acheter.</p>
</section>
<?php require __DIR__ . '/_m4_tabs.php'; ?>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="equipements">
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
</div>

<p class="muted"><?= e($result['total']) ?> équipement(s)</p>

<?php if (!$result['equipements']): ?>
    <section class="panel"><p class="muted">Aucun équipement ne correspond à votre recherche.</p></section>
<?php endif; ?>

<div class="l-grid">
    <?php foreach ($result['equipements'] as $eq): ?>
        <article class="l-card">
            <span class="l-type"><?= e($eq->getType()) ?></span>
            <h3><a href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>"><?= e($eq->getNom()) ?></a></h3>
            <p class="l-meta">Proposé par <?= e($eq->getVendeurNom()) ?></p>
            <p class="l-meta">Caution : <?= e(money($eq->getCaution())) ?></p>
            <div class="l-foot">
                <span class="l-price"><?= e(money($eq->getTarifJour())) ?> <small>/ jour</small></span>
                <?= equipementEtatBadge($eq->getEtat()) ?>
            </div>
            <a class="btn btn-small btn-primary" href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>">Voir la fiche</a>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
