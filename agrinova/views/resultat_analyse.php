<?php
/**
 * views/resultat_analyse.php — FRONT OFFICE : résultat d'une analyse.
 * Attend : $analyse (AnalyseModel), $maladie (MaladieModel|null), $cultures (liste des cultures), $csrfToken
 */
$title = 'Résultat du diagnostic';
$confiance = (float) $analyse->getConfiance();
$atteinte  = (float) $analyse->getTauxAtteinte();
$douteux   = $confiance < AnalyseController::SEUIL_CONFIANCE;
$graviteLabel = MaladieController::GRAVITES[$analyse->getGraviteMaladie()] ?? '';
$sourceDiag = AnalyseController::sourceDiagnostic($analyse->getId());   // méthode utilisée (IA ou couleurs)
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">

<section class="panel diag-result">
    <div class="diag-result-photo">
        <img src="uploads/analyses/<?= e(rawurlencode(basename($analyse->getImage()))) ?>" alt="Feuille analysée">
        <p class="muted"><small><?= e($analyse->getCulture()) ?> · <?= e(date('d/m/Y à H:i', strtotime($analyse->getDateAnalyse()) ?: time())) ?></small></p>
    </div>

    <div class="diag-result-text">
        <?php if ($analyse->isSaine()): ?>
            <p class="badge diag-ok">Feuille saine</p>
            <h1>Aucune maladie détectée 🌿</h1>
            <p>Seulement <b><?= e(number_format($atteinte, 1, ',', ' ')) ?> %</b> de la feuille présente des taches.</p>
        <?php elseif ($analyse->isInconnue()): ?>
            <p class="badge diag-warn">Symptômes non identifiés</p>
            <h1>Des taches, mais pas de maladie connue</h1>
            <p><b><?= e(number_format($atteinte, 1, ',', ' ')) ?> %</b> de la feuille est touchée, mais aucune maladie de notre base ne correspond pour la culture « <?= e($analyse->getCulture()) ?> ».</p>
        <?php else: ?>
            <p class="badge diag-bad">Maladie probable · gravité <?= e(mb_strtolower($graviteLabel)) ?></p>
            <h1><?= e($analyse->getNomMaladie()) ?></h1>
            <p><b><?= e(number_format($atteinte, 1, ',', ' ')) ?> %</b> de la feuille est touchée.</p>
            <?php if ($maladie): ?>
                <h3>Symptômes</h3>
                <p><?= e($maladie->getSymptomes()) ?></p>
            <?php endif; ?>
            <h3>Traitement conseillé</h3>
            <p><?= e($analyse->getTraitement()) ?></p>
        <?php endif; ?>

        <?php if ($sourceDiag && $sourceDiag['source'] === 'ia'): ?>
            <div class="diag-ia">
                <b>🤖 Analyse par l’IA de vision (Google Gemini)</b>
                <?php if ($sourceDiag['explication'] !== ''): ?><p><?= e($sourceDiag['explication']) ?></p><?php endif; ?>
            </div>
        <?php elseif ($sourceDiag): ?>
            <p class="muted"><small>Analyse des couleurs de la feuille (mode hors ligne : IA non disponible).</small></p>
        <?php endif; ?>

        <div class="diag-meter">
            <span>Confiance</span>
            <span class="bar-track"><span class="bar-fill <?= $douteux ? 'diag-fill-warn' : 'diag-fill-ok' ?>" style="width: <?= (int) round($confiance) ?>%"></span></span>
            <b><?= e(number_format($confiance, 0)) ?> %</b>
        </div>

        <?php if ($douteux): ?>
            <div class="alert alert-error">
                Confiance faible : faites confirmer ce résultat par un expert. Déposez une réclamation au support (Module 5)
                en joignant cette analyse, ou consultez les formations sur les maladies des cultures (Module 6).
            </div>
        <?php endif; ?>

        <?php if ($confiance >= 100): ?>
            <p class="badge diag-ok">✔ Diagnostic validé par un expert</p>
        <?php endif; ?>

        <form method="post" action="index.php?action=analyse_ia" class="js-ia-form diag-ia-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $analyse->getId() ?>">
            <button type="submit" class="btn btn-dark btn-ia">🤖 <?= ($sourceDiag['source'] ?? '') === 'ia' ? 'Relancer l’analyse avec l’IA' : 'Analyser avec l’IA' ?></button>
        </form>

        <form method="post" action="index.php?action=analyse_culture" class="js-validate diag-edit" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= (int) $analyse->getId() ?>">
            <div class="field">
                <label for="culture">Mauvaise culture ? Corrigez-la, le diagnostic sera refait sur la même photo</label>
                <select id="culture" name="culture" data-rules="required">
                    <option value="">— Choisir la culture —</option>
                    <?php foreach ($cultures as $c): if ($c === $analyse->getCulture()) continue; ?>
                        <option value="<?= e($c) ?>"><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error"></small>
            </div>
            <button type="submit" class="btn btn-small btn-dark">Modifier la culture</button>
        </form>

        <p class="muted"><small>Résultat indicatif : il ne remplace pas l’avis d’un agronome.</small></p>
        <p>
            <a class="btn btn-primary" href="index.php?action=diagnostic">Nouvelle analyse</a>
            <a class="btn btn-ghost" href="index.php?action=mes_analyses">Mes analyses</a>
            <?php if ($analyse->isInconnue() || $douteux): ?>
                <a class="btn btn-ghost" href="index.php?action=demande_maladie_new&amp;analyse=<?= (int) $analyse->getId() ?>">Proposer la bonne maladie</a>
            <?php endif; ?>
        </p>
    </div>
</section>
<script src="<?= asset('assets/js/ia-bouton.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
