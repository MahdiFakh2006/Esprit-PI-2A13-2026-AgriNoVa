<?php
/**
 * views/oliviers.php — FRONT OFFICE M7 : oliviers validés à adopter (filtre région / variété).
 * Attend : $arbres (array), $csrfToken
 */
$title = 'Adopte un olivier';
$peutParrainer = AuthController::hasRole('parrain', 'admin');
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/oliviers.css') ?>">

<section class="ol-hero">
    <div class="ol-hero-text">
        <p class="ol-eyebrow">Adopte un olivier</p>
        <h1 class="fo-title">Parrainez un olivier tunisien. <span>Récoltez votre huile.</span></h1>
        <p>Votre parrainage garantit un revenu à un agriculteur pour cultiver durablement. En retour, vous suivez votre arbre toute l’année grâce à son journal.</p>
    </div>
    <ol class="ol-steps">
        <li><b>1</b>Choisissez un olivier ci-dessous</li>
        <li><b>2</b>Suivez son journal saison après saison</li>
        <li><b>3</b>Recevez votre part d’huile d’olive</li>
    </ol>
</section>

<div class="ol-layout">
    <section>
        <div class="ol-head">
            <h2>Oliviers disponibles</h2>
            <form method="get" action="index.php" class="filters ol-filters">
                <input type="hidden" name="action" value="oliviers">
                <input type="text" name="region" placeholder="Région (ex : Sfax)" maxlength="80" value="<?= e($_GET['region'] ?? '') ?>">
                <input type="text" name="variete" placeholder="Variété (ex : Chemlali)" maxlength="80" value="<?= e($_GET['variete'] ?? '') ?>">
                <button type="submit" class="btn btn-dark">Filtrer</button>
            </form>
        </div>

        <?php if (!$arbres): ?>
            <p class="muted">Aucun olivier disponible pour ces critères. <a href="index.php?action=oliviers">Voir tous les oliviers</a></p>
        <?php endif; ?>

        <?php foreach ($arbres as $a): ?>
            <article class="ol-card">
                <div class="ol-pic" aria-hidden="true">
                    <svg width="20" height="20" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><ellipse cx="24" cy="17" rx="13" ry="10"/><path d="M24 27v15M17 42h14"/></svg>
                </div>
                <div class="ol-body">
                    <p class="ol-tags"><span><?= e($a['region']) ?></span><span><?= (int) $a['age_ans'] ?> ans</span></p>
                    <h3>Olivier <?= e($a['variete']) ?></h3>
                    <p class="muted"><?= e($a['description'] ?? '') ?: 'Olivier cultivé par un agriculteur de la plateforme.' ?></p>
                </div>
                <div class="ol-buy">
                    <p><b><?= e(money($a['prix_annuel'])) ?></b> / an</p>
                    <a class="btn btn-dark" href="index.php?action=arbre_detail&amp;id=<?= (int) $a['id_arbre'] ?>"><?= $peutParrainer ? 'Parrainer' : 'Voir' ?></a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>

    <aside class="ol-journal" aria-label="Journal d’un arbre parrainé">
        <p class="ol-eyebrow">Journal de l’arbre</p>
        <h2>Ce que voit un parrain</h2>
        <ul>
            <li><b>Floraison</b>L’agriculteur publie l’état de l’arbre au printemps.</li>
            <li><b>Entretien et irrigation</b>Taille, soins et suivi de l’eau tout l’été.</li>
            <li><b>Récolte</b>Cueillette et pressage, avec la quantité obtenue.</li>
            <li><b>Votre huile</b>Envoi de votre part, ou don à l’agriculteur.</li>
        </ul>
        <?php if ($peutParrainer): ?>
            <a class="btn ol-cta" href="index.php?action=mes_parrainages">Mes parrainages</a>
        <?php endif; ?>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
