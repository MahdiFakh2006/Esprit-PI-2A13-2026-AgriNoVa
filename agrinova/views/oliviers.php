<?php
/**
 * views/oliviers.php — FRONT OFFICE M7 : oliviers validés à adopter (filtre région / variété).
 * Attend : $arbres (array), $csrfToken
 */
$title = 'Adopte un olivier';
ob_start();
?>
<section class="hero">
    <h1>Oliviers à adopter</h1>
    <p class="muted">Choisissez un olivier tunisien et suivez sa saison grâce au journal de l’agriculteur.</p>
</section>

<form method="get" action="index.php" class="filters">
    <input type="hidden" name="action" value="oliviers">
    <input type="text" name="region" placeholder="Région (ex : Béja, Sfax)" maxlength="80" value="<?= e($_GET['region'] ?? '') ?>">
    <input type="text" name="variete" placeholder="Variété (ex : Chemlali)" maxlength="80" value="<?= e($_GET['variete'] ?? '') ?>">
    <button type="submit" class="btn btn-primary">Filtrer</button>
    <a class="btn btn-ghost" href="index.php?action=oliviers">Réinitialiser</a>
</form>

<?php if (!$arbres): ?>
    <p class="muted">Aucun olivier disponible pour ces critères.</p>
<?php endif; ?>

<div class="grid">
    <?php foreach ($arbres as $a): ?>
        <article class="card">
            <h3><?= e($a['variete']) ?> — <?= e($a['region']) ?></h3>
            <p>Âge : <?= e($a['age_ans']) ?> ans · Prix annuel : <strong><?= e(money($a['prix_annuel'])) ?></strong></p>
            <a class="btn btn-small btn-primary" href="index.php?action=arbre_detail&amp;id=<?= (int) $a['id_arbre'] ?>">Voir &amp; parrainer</a>
        </article>
    <?php endforeach; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
