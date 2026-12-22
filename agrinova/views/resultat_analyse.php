<?php
/**
 * views/resultat_analyse.php — FRONT OFFICE : résultat d'une analyse.
 * Attend : $analyse (AnalyseModel), $maladie (MaladieModel|null), $cultures (liste des cultures), $csrfToken
 */
$title = 'Résultat du diagnostic';
$confiance = (float) $analyse->getConfiance();
$atteinte  = (float) $analyse->getTauxAtteinte();
$douteux   = $confiance < AnalyseController::SEUIL_CONFIANCE;
$graviteCle = (string) $analyse->getGraviteMaladie();
$graviteLabel = MaladieController::GRAVITES[$graviteCle] ?? '';
$sourceDiag = AnalyseController::sourceDiagnostic($analyse->getId());   // méthode utilisée (IA ou couleurs)
$valideExpert = $confiance >= 100;

if ($analyse->isSaine()) {
    $statut = ['ok', 'Feuille saine', 'Aucune maladie détectée', 'Votre plante semble en bonne santé. Continuez à la surveiller régulièrement.'];
} elseif ($analyse->isInconnue()) {
    $statut = ['warn', 'Symptômes non identifiés', 'Des taches, mais pas de maladie connue',
        'Aucune maladie de notre base ne correspond pour la culture « ' . $analyse->getCulture() . ' ». Faites vérifier par un expert.'];
} else {
    $statut = ['bad', 'Maladie probable' . ($graviteLabel !== '' ? ' · gravité ' . mb_strtolower($graviteLabel) : ''),
        (string) $analyse->getNomMaladie(), 'Appliquez le traitement conseillé ci-dessous et surveillez l’évolution.'];
}
[$ton, $kicker, $titre, $phrase] = $statut;
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">

<p class="fo-crumb"><a href="index.php?action=dashboard">Accueil</a> / <a href="index.php?action=diagnostic">Diagnostic IA</a> / Résultat</p>
<?php $etapeCourante = 4; require __DIR__ . '/_diag_etapes.php'; ?>

<section class="res-hero res-<?= $ton ?>">
    <span class="res-icone" aria-hidden="true">
        <?php if ($ton === 'ok'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>
        <?php elseif ($ton === 'warn'): ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 9v4M12 17h.01"/><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/></svg>
        <?php else: ?>
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 7v6M12 16.5h.01"/></svg>
        <?php endif; ?>
    </span>
    <div class="res-hero-txt">
        <p class="res-kicker"><?= e($kicker) ?></p>
        <h1><?= e($titre) ?></h1>
        <p><?= e($phrase) ?></p>
    </div>
    <div class="res-hero-badges">
        <?php if ($valideExpert): ?><span class="res-pill res-pill-expert">✔ Validé par un expert</span><?php endif; ?>
        <?php if ($sourceDiag && $sourceDiag['source'] === 'ia'): ?><span class="res-pill">🤖 IA de vision · Gemini</span>
        <?php elseif ($sourceDiag): ?><span class="res-pill">Analyse des couleurs</span><?php endif; ?>
    </div>
</section>

<div class="res-grid">
    <aside class="res-photo panel">
        <img src="uploads/analyses/<?= e(rawurlencode(basename($analyse->getImage()))) ?>" alt="Feuille analysée">
        <dl class="res-meta">
            <dt>Culture</dt><dd><?= e(diagEmojiCulture($analyse->getCulture()) . ' ' . $analyse->getCulture()) ?></dd>
            <dt>Date</dt><dd><?= e(date('d/m/Y à H:i', strtotime($analyse->getDateAnalyse()) ?: time())) ?></dd>
            <dt>Analyse n°</dt><dd><?= (int) $analyse->getId() ?></dd>
        </dl>
    </aside>

    <div class="res-main">
        <div class="res-kpis">
            <div class="res-kpi">
                <span>Confiance</span>
                <b class="<?= $douteux ? 'txt-warn' : '' ?>"><?= e(number_format($confiance, 0)) ?> %</b>
                <i class="res-jauge"><span class="<?= $douteux ? 'diag-fill-warn' : 'diag-fill-ok' ?>" style="width: <?= (int) round(min(100, max(0, $confiance))) ?>%"></span></i>
            </div>
            <div class="res-kpi">
                <span>Feuille touchée</span>
                <b><?= e(number_format($atteinte, 1, ',', ' ')) ?> %</b>
                <i class="res-jauge"><span class="diag-fill-bad" style="width: <?= (int) round(min(100, max(0, $atteinte))) ?>%"></span></i>
            </div>
            <div class="res-kpi">
                <span>Gravité</span>
                <?php if ($graviteLabel !== '' && !$analyse->isSaine()): ?>
                    <b><span class="res-grav res-grav-<?= e($graviteCle) ?>"><?= e($graviteLabel) ?></span></b>
                <?php else: ?>
                    <b class="muted">—</b>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($douteux): ?>
            <div class="res-alerte">
                <b>Confiance faible : faites confirmer ce résultat.</b>
                Déposez une réclamation au support (Module 5) en joignant cette analyse, ou consultez les formations sur les maladies des cultures (Module 6).
                <span class="res-alerte-liens">
                    <a href="index.php?action=reclamation_new">Contacter le support →</a>
                    <a href="index.php?action=demande_maladie_new&amp;analyse=<?= (int) $analyse->getId() ?>">Proposer la bonne maladie →</a>
                </span>
            </div>
        <?php endif; ?>

        <?php if ($sourceDiag && $sourceDiag['source'] === 'ia' && $sourceDiag['explication'] !== ''): ?>
            <div class="res-carte res-carte-ia">
                <h3>🤖 Ce que l’IA voit sur la feuille</h3>
                <p><?= e($sourceDiag['explication']) ?></p>
            </div>
        <?php endif; ?>

        <?php if (!$analyse->isSaine() && !$analyse->isInconnue()): ?>
            <div class="res-cartes-2">
                <?php if ($maladie): ?>
                    <div class="res-carte"><h3>Symptômes</h3><p><?= e($maladie->getSymptomes()) ?></p></div>
                <?php endif; ?>
                <div class="res-carte res-carte-traitement"><h3>Traitement conseillé</h3><p><?= e($analyse->getTraitement()) ?></p></div>
            </div>
        <?php endif; ?>

        <div class="res-actions">
            <a class="btn btn-primary" href="index.php?action=diagnostic">+ Nouvelle analyse</a>
            <a class="btn btn-ghost" href="index.php?action=mes_analyses">Mes analyses</a>
            <form method="post" action="index.php?action=analyse_ia" class="js-ia-form inline">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $analyse->getId() ?>">
                <button type="submit" class="btn btn-dark btn-ia">🤖 <?= ($sourceDiag['source'] ?? '') === 'ia' ? 'Relancer l’analyse avec l’IA' : 'Analyser avec l’IA' ?></button>
            </form>
        </div>

        <details class="res-corriger">
            <summary>Mauvaise culture ? Corrigez-la : le diagnostic sera refait sur la même photo</summary>
            <form method="post" action="index.php?action=analyse_culture" class="js-validate res-corriger-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $analyse->getId() ?>">
                <div class="field">
                    <label for="culture">Bonne culture</label>
                    <select id="culture" name="culture" data-rules="required">
                        <option value="">— Choisir la culture —</option>
                        <?php foreach ($cultures as $c): if ($c === $analyse->getCulture()) continue; ?>
                            <option value="<?= e($c) ?>"><?= e(diagEmojiCulture($c) . ' ' . $c) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-small btn-dark">Modifier la culture</button>
            </form>
        </details>

        <p class="res-note">Résultat indicatif : il ne remplace pas l’avis d’un agronome.</p>
    </div>
</div>
<script src="<?= asset('assets/js/ia-bouton.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
