<?php
/**
 * views/admin_avis.php — modération des avis (Back Office) : l'administrateur supprime un avis inapproprié.
 * Attend : $result (avis, total, page, pages, q, note), $csrfToken
 */
$title = 'Avis des clients';
$active = 'avis';
$query = ['action' => 'admin_avis', 'q' => $result['q'], 'note' => $result['note'] ?: ''];
ob_start();
?>
<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_avis">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Produit ou commentaire" maxlength="100">
        <select name="note">
            <option value="">Toutes les notes</option>
            <?php for ($n = 5; $n >= 1; $n--): ?>
                <option value="<?= $n ?>" <?= $result['note'] === $n ? 'selected' : '' ?>><?= $n ?> étoile<?= $n > 1 ? 's' : '' ?></option>
            <?php endfor; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> avis</p>
    <table class="table">
        <thead><tr><th>Date</th><th>Produit</th><th>Client</th><th>Note</th><th>Commentaire</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['avis']): ?>
            <tr><td colspan="6" class="empty">Aucun avis.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['avis'] as $a): ?>
            <tr>
                <td><?= e(dateFr($a->getDateAvis())) ?></td>
                <td><?= e($a->getProduitNom()) ?><br><small class="muted">Commande n° <?= e($a->getIdCommande()) ?></small></td>
                <td><?= e($a->getAuteurNom()) ?></td>
                <td><?= etoilesHtml((float) $a->getNote()) ?></td>
                <td><?= $a->getCommentaire() !== '' ? e($a->getCommentaire()) : '<span class="muted">—</span>' ?></td>
                <td class="actions">
                    <form method="post" action="index.php?action=admin_avis_delete" class="inline"
                          data-confirm="Supprimer cet avis inapproprié ? La moyenne du produit sera recalculée.">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($a->getId()) ?>">
                        <input type="hidden" name="page" value="<?= e($result['page']) ?>">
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
