<?php
/**
 * views/formations.php — FRONT OFFICE : calendrier des formations validées à venir.
 * Attend : $result (formations, total, page, pages, q, theme), $csrfToken
 */
$title = 'Formations agricoles';
$isAgriculteur = AuthController::hasRole('agriculteur');
$query = ['action' => 'formations', 'q' => $result['q'], 'theme' => $result['theme']];
$mois = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$prochaine = $result['formations'][0] ?? null;
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<section class="fo-hero fo-hero-green">
    <div class="fo-hero-in">
        <div class="fo-hero-text">
            <p class="fo-eyebrow">Formations agricoles</p>
            <h1 class="fo-title">Faites pousser <em>vos compétences</em>, comme vos cultures.</h1>
            <p class="fo-lead">Capteurs, drones, irrigation, IA : des sessions animées par les professionnels de la plateforme, et une attestation après chaque formation suivie.</p>
            <div class="f-hero-actions">
                <?php if ($isAgriculteur): ?>
                    <a class="btn btn-primary" href="index.php?action=mes_formations">Mes formations</a>
                    <a class="btn btn-ghost" href="#assistant" data-cb-open>Demander à l’assistant IA</a>
                <?php else: ?>
                    <a class="btn btn-primary" href="index.php?action=formation_proposer">+ Proposer une formation</a>
                <?php endif; ?>
                <a class="btn btn-ghost" href="index.php?action=formations_calendrier">Voir le calendrier</a>
            </div>
        </div>
        <div class="fo-hero-side f-hero-themes">
            <p class="f-hero-kicker">Thèmes proposés</p>
            <div class="f-hero-chips">
                <?php foreach (FormationController::THEMES as $t): ?>
                    <a class="f-theme" href="index.php?action=formations&amp;theme=<?= e(rawurlencode($t)) ?>#calendrier"><?= e($t) ?></a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($prochaine && $result['page'] === 1 && $result['q'] === '' && $result['theme'] === ''):
    $ts = strtotime($prochaine->getDateFormation());
    $reste = max(0, $ts - time()); ?>
    <section class="f-next">
        <div>
            <p class="f-next-tag">Prochaine session · <?= e(date('d/m/Y', $ts)) ?> à <?= e(date('H\hi', $ts)) ?></p>
            <h2><?= e($prochaine->getTitre()) ?></h2>
            <p class="f-next-meta">Animée par <?= e($prochaine->getNomFormateur()) ?> · <?= e($prochaine->getPlacesRestantes()) ?> place(s) restante(s) sur <?= e($prochaine->getPlacesMax()) ?></p>
        </div>
        <div class="f-countdown" aria-label="Temps restant avant la session">
            <span><b><?= intdiv($reste, 86400) ?></b>jours</span>
            <span><b><?= intdiv($reste % 86400, 3600) ?></b>heures</span>
            <a class="btn f-next-btn" href="index.php?action=formation_detail&amp;id=<?= (int) $prochaine->getId() ?>">Voir la session</a>
        </div>
    </section>
<?php endif; ?>

<div class="fo-section-head" id="calendrier">
    <div>
        <h2>Calendrier des sessions</h2>
        <nav class="f-vues" aria-label="Affichage">
            <a class="f-vue actif" href="index.php?action=formations#calendrier">Liste</a>
            <a class="f-vue" href="index.php?action=formations_calendrier">Mois</a>
        </nav>
    </div>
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
</div>

<p class="muted"><?= e($result['total']) ?> formation(s) à venir</p>

<?php if (!$result['formations']): ?>
    <section class="panel"><p class="empty">Aucune formation ne correspond à votre recherche.</p></section>
<?php endif; ?>

<div class="f-list">
    <?php foreach ($result['formations'] as $f): $ts = strtotime($f->getDateFormation()); ?>
        <article class="f-row">
            <span class="f-cal"><small><?= e($mois[(int) date('n', $ts)]) ?></small><b><?= date('d', $ts) ?></b></span>
            <div class="f-row-main">
                <span class="f-theme"><?= e($f->getTheme()) ?></span>
                <span class="f-niveau f-niveau-<?= e($f->getNiveau()) ?>"><?= e(FormationController::NIVEAUX[$f->getNiveau()] ?? '') ?></span>
                <h3><a href="index.php?action=formation_detail&amp;id=<?= (int) $f->getId() ?>"><?= e($f->getTitre()) ?></a></h3>
                <p class="f-meta"><?= e(date('d/m/Y', $ts)) ?> à <?= e(date('H\hi', $ts)) ?> · par <?= e($f->getNomFormateur()) ?></p>
            </div>
            <div class="f-row-places">
                <p class="f-meta">
                    <span class="f-places <?= $f->getPlacesRestantes() <= 2 ? 'f-places-low' : '' ?>"><?= $f->isComplete() ? 'Complet' : e($f->getNbInscrits()) . ' / ' . e($f->getPlacesMax()) . ' inscrits' ?></span>
                </p>
                <div class="f-gauge" title="Taux de remplissage"><span style="width: <?= $f->getTauxRemplissage() ?>%"></span></div>
            </div>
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
            <a class="<?= $p === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $p])) ?>#calendrier"><?= $p ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>

<section class="f-attest">
    <div>
        <p class="fo-eyebrow">Attestation</p>
        <h2>Repartez avec une attestation à votre nom</h2>
        <p>Après chaque formation suivie (présence validée par le formateur), l’attestation est disponible dans « Mes formations », avec le support de cours à télécharger.</p>
    </div>
    <div class="f-attest-card" aria-hidden="true">
        <p class="f-attest-top">AgriNoVa · Attestation de formation</p>
        <p class="f-attest-small">Décernée à</p>
        <p class="f-attest-name"><?= e((string) ($_SESSION['user_name'] ?? 'Votre nom')) ?></p>
        <p class="f-attest-small">pour avoir suivi la formation</p>
        <p class="f-attest-title"><?= e($prochaine ? $prochaine->getTitre() : 'Irrigation goutte à goutte connectée') ?></p>
        <span class="f-attest-seal">Validée</span>
    </div>
</section>
<?php if ($isAgriculteur) { require __DIR__ . '/_chatbot_formations.php'; } ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
