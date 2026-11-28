<?php
/**
 * views/formations.php — FRONT OFFICE : calendrier des formations validées à venir.
 * Attend : $result (formations, total, page, pages, q, theme), $csrfToken
 */
$title = 'Formations agricoles';
$isAgriculteur = AuthController::hasRole('agriculteur');
$query = ['action' => 'formations', 'q' => $result['q'], 'theme' => $result['theme']];
$mois = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
ob_start();
?>
<link rel="stylesheet" href="assets/css/formations.css">

<section class="hero">
    <h1>Formations agricoles</h1>
    <p class="muted">Apprenez à utiliser capteurs, drones et IA, et à mieux gérer l’eau, avec les vendeurs de la plateforme.</p>
</section>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="formations">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Rechercher un titre" maxlength="100">
        <select name="theme">
            <option value="">Tous les thèmes</option>
            <?php foreach (FormationController::THEMES as $t): ?>
                <option value="<?= e($t) ?>" <?= $result['theme'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
    <?php if ($isAgriculteur): ?>
        <a class="btn btn-ghost" href="index.php?action=mes_formations">Mes formations</a>
    <?php else: ?>
        <a class="btn btn-primary" href="index.php?action=formation_proposer">+ Proposer une formation</a>
    <?php endif; ?>
</div>

<p class="muted"><?= e($result['total']) ?> formation(s) à venir</p>

<?php if (!$result['formations']): ?>
    <section class="panel"><p class="empty">Aucune formation ne correspond à votre recherche.</p></section>
<?php endif; ?>

<div class="f-grid">
    <?php foreach ($result['formations'] as $f): $ts = strtotime($f->getDateFormation()); ?>
        <article class="f-card">
            <div class="f-head">
                <span class="f-date"><b><?= date('d', $ts) ?></b><small><?= e($mois[(int) date('n', $ts)]) ?></small></span>
                <div>
                    <span class="f-theme"><?= e($f->getTheme()) ?></span>
                    <h3><?= e($f->getTitre()) ?></h3>
                </div>
            </div>
            <p class="f-meta"><?= e(date('d/m/Y', $ts)) ?> à <?= e(date('H\hi', $ts)) ?> · par <?= e($f->getNomFormateur()) ?></p>
            <div class="f-gauge" title="Taux de remplissage"><span style="width: <?= $f->getTauxRemplissage() ?>%"></span></div>
            <p class="f-meta">
                <span class="f-places <?= $f->getPlacesRestantes() <= 2 ? 'f-places-low' : '' ?>">
                    <?= $f->isComplete() ? 'Complet' : e($f->getPlacesRestantes()) . ' place(s) restante(s)' ?>
                </span> sur <?= e($f->getPlacesMax()) ?>
            </p>
            <div class="f-actions">
                <a class="btn btn-small" href="index.php?action=formation_detail&amp;id=<?= (int) $f->getId() ?>">Voir</a>
                <?php if ($isAgriculteur): ?>
                    <?php if ($f->isDejaInscrit()): ?>
                        <span class="f-ok">✓ Inscrit</span>
                    <?php elseif (!$f->isComplete()): ?>
                        <form method="post" action="index.php?action=formation_inscrire" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $f->getId() ?>">
                            <button type="submit" class="btn btn-small btn-primary">S’inscrire</button>
                        </form>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
            <a class="<?= $p === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $p])) ?>"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
