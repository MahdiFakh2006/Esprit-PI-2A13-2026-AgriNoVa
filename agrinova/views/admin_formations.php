<?php
/**
 * views/admin_formations.php — BACK OFFICE : formations (Read), validation, statistiques.
 * Attend : $result (formations, total, page, pages, q, theme, statut, sort), $stats, $csrfToken
 */
$title = 'Formations agricoles';
$active = 'm6';
$query = ['action' => 'admin_formations', 'q' => $result['q'], 'theme' => $result['theme'], 'statut' => $result['statut'], 'sort' => $result['sort']];
$maxTheme = max(1, ...array_map(fn($t) => (int) $t['nb'], $stats['themes'] ?: [['nb' => 1]]));
ob_start();
?>
<link rel="stylesheet" href="assets/css/formations.css">

<section class="kpis">
    <div class="kpi"><p>Formations</p><strong><?= e($stats['total']) ?></strong></div>
    <div class="kpi"><p>Validées</p><strong><?= e($stats['validees']) ?></strong></div>
    <div class="kpi <?= $stats['en_attente'] > 0 ? 'kpi-alert' : '' ?>"><p>À valider</p><strong><?= e($stats['en_attente']) ?></strong></div>
    <div class="kpi"><p>Inscriptions</p><strong><?= e($stats['inscrits']) ?></strong></div>
    <div class="kpi"><p>Note moyenne</p><strong><?= $stats['note'] !== null ? e(number_format($stats['note'], 1, ',', '')) : '—' ?></strong></div>
</section>

<section class="admin-grid">
    <div class="panel">
        <h2>Thèmes les plus demandés</h2>
        <?php if (!$stats['themes']): ?><p class="muted">Aucune inscription pour l’instant.</p><?php endif; ?>
        <?php foreach ($stats['themes'] as $t): ?>
            <div class="bar-row">
                <span><?= e($t['theme']) ?></span>
                <span class="bar-track"><span class="bar-fill bar-agriculteur" style="width: <?= (int) round($t['nb'] * 100 / $maxTheme) ?>%"></span></span>
                <span class="bar-value"><?= (int) $t['nb'] ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="panel">
        <h2>Taux de remplissage moyen</h2>
        <p class="muted">Formations validées</p>
        <div class="bar-row">
            <span>Remplissage</span>
            <span class="bar-track"><span class="bar-fill bar-vendeur" style="width: <?= (int) $stats['taux'] ?>%"></span></span>
            <span class="bar-value"><?= (int) $stats['taux'] ?> %</span>
        </div>
    </div>
</section>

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
    <a class="btn btn-primary" href="index.php?action=admin_formation_create">+ Ajouter une formation</a>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> formation(s)</p>
    <table class="table f-table">
        <thead><tr><th>Formation</th><th>Date</th><th>Formateur</th><th>Statut</th><th>Remplissage</th><th>Note</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['formations']): ?>
            <tr><td colspan="7" class="empty">Aucune formation ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['formations'] as $f): ?>
            <tr>
                <td><b><?= e($f->getTitre()) ?></b><br><span class="f-theme"><?= e($f->getTheme()) ?></span></td>
                <td><?= e(date('d/m/Y H\hi', strtotime($f->getDateFormation()))) ?><?= $f->isPassee() ? '<br><small class="muted">passée</small>' : '' ?></td>
                <td><?= e($f->getNomFormateur()) ?></td>
                <td><span class="f-status f-status-<?= e($f->getStatut()) ?>"><?= e(FormationController::STATUTS[$f->getStatut()] ?? '') ?></span></td>
                <td><?= e($f->getNbInscrits()) ?> / <?= e($f->getPlacesMax()) ?> (<?= $f->getTauxRemplissage() ?> %)</td>
                <td><?= $f->getNoteMoyenne() !== null ? e(number_format($f->getNoteMoyenne(), 1, ',', '')) : '—' ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="index.php?action=admin_inscrits&amp;id=<?= (int) $f->getId() ?>">Inscrits</a>
                    <a class="btn btn-small" href="index.php?action=admin_formation_edit&amp;id=<?= (int) $f->getId() ?>">Modifier</a>
                    <?php if ($f->getStatut() !== 'validee' && !$f->isPassee()): ?>
                        <form method="post" action="index.php?action=admin_formation_statut" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $f->getId() ?>">
                            <input type="hidden" name="statut" value="validee">
                            <button type="submit" class="btn btn-small btn-primary">Valider</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($f->getStatut() !== 'annulee'): ?>
                        <form method="post" action="index.php?action=admin_formation_statut" class="inline" data-confirm="Annuler la formation « <?= e($f->getTitre()) ?> » ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $f->getId() ?>">
                            <input type="hidden" name="statut" value="annulee">
                            <button type="submit" class="btn btn-small">Annuler</button>
                        </form>
                    <?php endif; ?>
                    <form method="post" action="index.php?action=admin_formation_delete" class="inline" data-confirm="Supprimer définitivement « <?= e($f->getTitre()) ?> » ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $f->getId() ?>">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                    </form>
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
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
