<?php
/**
 * views/admin_evaluations.php — M5 (Back Office) : satisfaction des utilisateurs sur le traitement de leurs réclamations.
 * Attend : $evalList (items, total, page, pages), $evalSummary (count, average, distribution)
 */
$title = 'Réclamations';
$active = 'm5';
$subtitle = 'Module 5 · satisfaction : notes données par les utilisateurs après le traitement';
$m5Tab = 'evaluations';
$maxDist = max(1, ...array_values($evalSummary['distribution']));
ob_start();
require __DIR__ . '/_m5_tabs.php';
?>
<section class="kpis kpis-3">
    <article class="kpi"><p>Évaluations</p><strong><?= e($evalSummary['count']) ?></strong></article>
    <article class="kpi"><p>Note moyenne</p><strong><?= $evalSummary['average'] === null ? '—' : e(number_format($evalSummary['average'], 1, ',', ' ')) . ' / 5' ?></strong></article>
    <article class="kpi"><p>Satisfaits (4 ou 5 ★)</p><strong><?= $evalSummary['count'] ? e((int) round(100 * ($evalSummary['distribution'][5] + $evalSummary['distribution'][4]) / $evalSummary['count'])) . ' %' : '—' ?></strong></article>
</section>

<div class="bo-split">
<section class="panel">
    <div class="panel-title"><h2>Dernières évaluations</h2><small><?= e($evalList['total']) ?> au total</small></div>
    <table class="table">
        <thead><tr><th>Réclamation</th><th>Utilisateur</th><th>Note</th><th>Commentaire</th><th>Date</th></tr></thead>
        <tbody>
        <?php if (!$evalList['items']): ?>
            <tr><td colspan="5" class="empty">Aucune évaluation pour le moment.</td></tr>
        <?php endif; ?>
        <?php foreach ($evalList['items'] as $ev): ?>
            <tr>
                <td><a href="index.php?action=admin_reclamation_detail&amp;id=<?= e($ev->getIdReclamation()) ?>"><?= e($ev->getSujet()) ?></a></td>
                <td><?= e($ev->getAuteurNom()) ?></td>
                <td class="stars-static" aria-label="<?= e($ev->getNote()) ?> sur 5"><?= e(stars($ev->getNote())) ?></td>
                <td><?= $ev->getCommentaire() ? e($ev->getCommentaire()) : '<span class="muted">—</span>' ?></td>
                <td><?= e(dateHeureFr($ev->getDateEvaluation(), false)) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($evalList['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $evalList['pages']; $i++): ?>
                <a class="<?= $i === $evalList['page'] ? 'current' : '' ?>" href="index.php?action=admin_evaluations&amp;page=<?= $i ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
<aside class="bo-side">
    <section class="panel">
        <div class="panel-title"><h2>Répartition des notes</h2></div>
        <?php foreach ($evalSummary['distribution'] as $etoiles => $nb): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($etoiles) ?> ★</span>
                <span class="bar-track"><span class="bar-fill bar-cat" style="width: <?= (int) round($nb / $maxDist * 100) ?>%"></span></span>
                <span class="bar-value"><?= e($nb) ?></span>
            </div>
        <?php endforeach; ?>
    </section>
</aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
