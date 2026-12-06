<?php
/**
 * views/admin_factures.php — [AgriNoVa+] toutes les factures (Back Office).
 * Attend : $result (factures, total, page, pages, statut, q, annee, annees), $stats, $csrfToken
 */
$title = 'Factures';
$active = 'factures';
$query = ['action' => 'admin_factures', 'statut' => $result['statut'], 'q' => $result['q'], 'annee' => $result['annee'] ?: ''];
ob_start();
?>
<link rel="stylesheet" href="assets/css/metiers.css">
<section class="kpis">
    <article class="kpi"><p>Factures émises</p><strong><?= e($stats['nb']) ?></strong></article>
    <article class="kpi"><p>Montant encaissé</p><strong class="kpi-small"><?= e(money($stats['encaisse'])) ?></strong></article>
    <article class="kpi"><p>En attente de paiement</p><strong class="kpi-small"><?= e(money($stats['attente'])) ?></strong></article>
    <article class="kpi kpi-alert"><p>Annulées</p><strong><?= e($stats['annulees']) ?></strong></article>
</section>

<?php if ($stats['manquantes'] > 0): ?>
    <div class="mode-banner mode-simulation">
        <?= e($stats['manquantes']) ?> commande(s) confirmée(s) n’ont pas encore de facture (commandes confirmées avant l’installation du module).
        <form method="post" action="index.php?action=admin_factures_generer" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn btn-small btn-primary">Générer les factures manquantes</button>
        </form>
    </div>
<?php endif; ?>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_factures">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="N° de facture, client, e-mail ou n° de commande" maxlength="100">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (FactureController::STATUTS as $s): ?>
                <option value="<?= e($s) ?>" <?= $result['statut'] === $s ? 'selected' : '' ?>><?= e(FactureController::statutLabel($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="annee">
            <option value="">Toutes les années</option>
            <?php foreach ($result['annees'] as $a): ?>
                <option value="<?= e($a) ?>" <?= $result['annee'] === $a ? 'selected' : '' ?>><?= e($a) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
        <a class="btn btn-ghost" href="index.php?action=admin_factures">Réinitialiser</a>
    </form>
    <p class="muted"><?= e($result['total']) ?> facture(s)</p>
</div>

<section class="panel">
    <table class="table">
        <thead><tr><th>N° facture</th><th>Date</th><th>Client</th><th>Commande</th><th class="right">Montant TTC</th><th>Statut</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['factures']): ?><tr><td colspan="7" class="empty">Aucune facture.</td></tr><?php endif; ?>
        <?php foreach ($result['factures'] as $f): ?>
            <tr>
                <td><b class="mono"><?= e($f->getNumero()) ?></b></td>
                <td><?= e(date('d/m/Y', strtotime($f->getDateFacture()) ?: time())) ?></td>
                <td><?= e($f->getClientNom()) ?><br><small class="muted"><?= e($f->getClientEmail()) ?></small></td>
                <td><?= $f->getIdCommande() !== null ? 'n° ' . e($f->getIdCommande()) : '<span class="muted">supprimée</span>' ?></td>
                <td class="right"><b><?= e(money($f->getMontantTtc())) ?></b></td>
                <td><span class="fac-badge fac-<?= e($f->getStatut()) ?>"><?= e(FactureController::statutLabel($f->getStatut())) ?></span></td>
                <td class="actions">
                    <a class="btn btn-small" href="index.php?action=facture_detail&amp;id=<?= e($f->getId()) ?>">Détails</a>
                    <a class="btn btn-small btn-dark" href="index.php?action=facture_pdf&amp;id=<?= e($f->getId()) ?>">PDF</a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
