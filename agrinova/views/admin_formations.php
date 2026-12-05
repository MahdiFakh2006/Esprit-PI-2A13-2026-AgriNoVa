<?php
/**
 * views/admin_formations.php — BACK OFFICE : formations (Read), validation, statistiques.
 * Attend : $result (formations, total, page, pages, q, theme, statut, sort), $stats, $selection, $inscritsSelection, $csrfToken
 */
$title = 'Formations';
$active = 'm6';
$subtitle = 'Module 6 · sessions, validation des formations proposées et feuille de présence';
$topActions = '<a class="btn btn-primary" href="index.php?action=admin_formation_create">+ Nouvelle formation</a>';
$presents = count(array_filter($inscritsSelection, fn ($i) => $i->getStatut() === 'present'));
$query = ['action' => 'admin_formations', 'q' => $result['q'], 'theme' => $result['theme'], 'statut' => $result['statut'], 'sort' => $result['sort']];
$maxTheme = max(1, ...array_map(fn($t) => (int) $t['nb'], $stats['themes'] ?: [['nb' => 1]]));
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<section class="kpis">
    <article class="kpi"><p>Formations validées</p><strong><?= e($stats['validees']) ?></strong></article>
    <article class="kpi"><p>Inscriptions actives</p><strong><?= e($stats['inscrits']) ?></strong></article>
    <article class="kpi <?= $stats['en_attente'] > 0 ? 'kpi-warn' : '' ?>"><p>Formations à valider</p><strong><?= e($stats['en_attente']) ?></strong></article>
    <article class="kpi"><p>Remplissage moyen · note</p><strong><?= (int) $stats['taux'] ?> %<small class="kpi-unit"> · <?= $stats['note'] !== null ? e(number_format($stats['note'], 1, ',', '')) . '/5' : '—' ?></small></strong></article>
</section>

<div class="bo-split">
<div>
<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_formations">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Titre ou formateur" maxlength="100">
        <select name="theme">
            <option value="">Tous les thèmes</option>
            <?php foreach (FormationController::THEMES as $t): ?>
                <option value="<?= e($t) ?>" <?= $result['theme'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (FormationController::STATUTS as $code => $label): ?>
                <option value="<?= e($code) ?>" <?= $result['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort">
            <option value="date" <?= $result['sort'] === 'date' ? 'selected' : '' ?>>Date (récentes)</option>
            <option value="titre" <?= $result['sort'] === 'titre' ? 'selected' : '' ?>>Titre (A → Z)</option>
            <option value="inscrits" <?= $result['sort'] === 'inscrits' ? 'selected' : '' ?>>Plus d’inscrits</option>
            <option value="note" <?= $result['sort'] === 'note' ? 'selected' : '' ?>>Meilleure note</option>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <div class="panel-title"><h2>Sessions planifiées</h2><small><?= e($result['total']) ?> formation(s)</small></div>
    <table class="table f-table">
        <thead><tr><th>Formation</th><th>Date</th><th>Statut</th><th>Remplissage</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['formations']): ?>
            <tr><td colspan="5" class="empty">Aucune formation ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['formations'] as $f): ?>
            <tr>
                <td class="<?= $selection && $selection->getId() === $f->getId() ? 'is-current' : '' ?>"><b><?= e($f->getTitre()) ?></b><br><small class="muted"><?= e($f->getTheme()) ?> · <?= e($f->getNomFormateur()) ?></small></td>
                <td><?= e(date('d/m/Y H\hi', strtotime($f->getDateFormation()))) ?><?= $f->isPassee() ? '<br><small class="muted">passée</small>' : '' ?></td>
                <td><span class="f-status f-status-<?= e($f->getStatut()) ?>"><?= e(FormationController::STATUTS[$f->getStatut()] ?? '') ?></span></td>
                <td class="f-fill"><span><?= e($f->getNbInscrits()) ?> / <?= e($f->getPlacesMax()) ?></span><i class="f-gauge"><span style="width: <?= $f->getTauxRemplissage() ?>%"></span></i></td>
                <td class="actions">
                    <a class="btn btn-small <?= $selection && $selection->getId() === $f->getId() ? 'btn-dark' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $result['page'], 'voir' => $f->getId()])) ?>">Inscrits</a>
                    <a class="btn btn-small" href="index.php?action=admin_formation_edit&amp;id=<?= (int) $f->getId() ?>">Modifier</a>
                    <?php if ($f->getStatut() !== 'validee' && !$f->isPassee()): ?>
                        <form method="post" action="index.php?action=admin_formation_statut" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $f->getId() ?>">
                            <input type="hidden" name="statut" value="validee">
                            <button type="submit" class="btn btn-small btn-primary">Valider</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
                <a class="<?= $p === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $p])) ?>"><?= $p ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
</div>

<aside class="bo-side">
    <?php if ($selection): ?>
        <section class="panel">
            <div class="panel-title"><h2>Inscrits · <?= e($selection->getTitre()) ?></h2></div>
            <p class="muted f-side-meta"><?= e(date('d/m/Y à H\hi', strtotime($selection->getDateFormation()))) ?> · présents <?= $presents ?> sur <?= count($inscritsSelection) ?></p>
            <?php if (!$inscritsSelection): ?><p class="muted">Aucun inscrit pour l’instant.</p><?php endif; ?>
            <ul class="rank">
                <?php foreach ($inscritsSelection as $i): ?>
                    <li><span><?= e($i->getNomAgriculteur()) ?><br><small class="muted"><?= e($i->getEmailAgriculteur()) ?></small></span>
                        <span class="f-status f-status-<?= e($i->getStatut()) ?>"><?= e(['inscrit' => 'Inscrit', 'present' => 'Présent', 'absent' => 'Absent', 'annule' => 'Annulé'][$i->getStatut()] ?? $i->getStatut()) ?></span></li>
                <?php endforeach; ?>
            </ul>
            <a class="btn btn-dark btn-block f-side-btn" href="index.php?action=admin_inscrits&amp;id=<?= (int) $selection->getId() ?>">Feuille de présence</a>
            <div class="f-side-actions">
                <?php if ($selection->getStatut() !== 'annulee'): ?>
                    <form method="post" action="index.php?action=admin_formation_statut" data-confirm="Annuler la formation « <?= e($selection->getTitre()) ?> » ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $selection->getId() ?>">
                        <input type="hidden" name="statut" value="annulee">
                        <button type="submit" class="btn btn-small btn-block">Annuler la session</button>
                    </form>
                <?php endif; ?>
                <form method="post" action="index.php?action=admin_formation_delete" data-confirm="Supprimer définitivement « <?= e($selection->getTitre()) ?> » ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $selection->getId() ?>">
                    <button type="submit" class="btn btn-small btn-danger btn-block">Supprimer</button>
                </form>
            </div>
        </section>
    <?php endif; ?>
    <section class="panel">
        <div class="panel-title"><h2>Thèmes les plus demandés</h2></div>
        <?php if (!$stats['themes']): ?><p class="muted">Aucune inscription pour l’instant.</p><?php endif; ?>
        <?php foreach ($stats['themes'] as $t): ?>
            <div class="bar-row">
                <span><?= e($t['theme']) ?></span>
                <span class="bar-track"><span class="bar-fill bar-agriculteur" style="width: <?= (int) round($t['nb'] * 100 / $maxTheme) ?>%"></span></span>
                <span class="bar-value"><?= (int) $t['nb'] ?></span>
            </div>
        <?php endforeach; ?>
    </section>
</aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
