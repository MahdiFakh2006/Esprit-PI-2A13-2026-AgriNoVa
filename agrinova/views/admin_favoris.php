<?php
/**
 * views/admin_favoris.php — favoris des clients (Back Office) : consultation, recherche, suppression.
 * Attend : $result (favoris, total, page, pages, q, par), $stats, $csrfToken
 */
$title = 'Favoris des clients';
$active = 'favoris';
$query = ['action' => 'admin_favoris', 'q' => $result['q'], 'par' => $result['par']];
ob_start();
?>
<link rel="stylesheet" href="assets/css/catalogue.css">
<section class="kpis kpis-3">
    <article class="kpi"><p>Favoris enregistrés</p><strong><?= e($stats['total']) ?></strong></article>
    <article class="kpi"><p>Clients concernés</p><strong><?= e($stats['clients']) ?></strong></article>
    <article class="kpi"><p>Produit le plus ajouté</p><strong class="kpi-text"><?= e($stats['topNom']) ?></strong>
        <?php if ($stats['topNb'] > 0): ?><small class="muted"> · <?= e($stats['topNb']) ?> fois</small><?php endif; ?></article>
</section>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_favoris">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Nom, e-mail du client ou produit" maxlength="100">
        <select name="par" aria-label="Rechercher dans">
            <option value="tout" <?= $result['par'] === 'tout' ? 'selected' : '' ?>>Client ou produit</option>
            <option value="client" <?= $result['par'] === 'client' ? 'selected' : '' ?>>Par client</option>
            <option value="produit" <?= $result['par'] === 'produit' ? 'selected' : '' ?>>Par produit</option>
        </select>
        <button type="submit" class="btn btn-dark">Rechercher</button>
        <a class="btn btn-ghost" href="index.php?action=admin_favoris">Réinitialiser</a>
    </form>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> favori(s)</p>
    <table class="table">
        <thead><tr><th>Client</th><th>Produit favori</th><th>Catégorie</th><th>Prix</th><th>Ajouté le</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['favoris']): ?>
            <tr><td colspan="6" class="empty"><?= $result['q'] !== '' ? 'Aucun favori ne correspond à la recherche.' : 'Aucun client n’a encore ajouté de favori.' ?></td></tr>
        <?php endif; ?>
        <?php foreach ($result['favoris'] as $f): ?>
            <tr>
                <td><b><?= e($f->getUserNom()) ?></b><br><small class="muted"><?= e($f->getUserEmail()) ?></small></td>
                <td><a href="index.php?action=produit_detail&amp;id=<?= e($f->getIdProduit()) ?>"><?= e($f->getProduitNom()) ?></a></td>
                <td><?= e($f->getCategorieNom()) ?></td>
                <td><?= e(money($f->getProduitPrix())) ?></td>
                <td><?= e(date('d/m/Y H:i', strtotime($f->getDateAjout()) ?: time())) ?></td>
                <td class="actions">
                    <form method="post" action="index.php?action=admin_favori_supprimer" class="inline"
                          data-confirm="Supprimer « <?= e($f->getProduitNom()) ?> » des favoris de <?= e($f->getUserNom()) ?> ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($f->getId()) ?>">
                        <input type="hidden" name="retour_page" value="<?= e($result['page']) ?>">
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
