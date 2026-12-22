<?php
/**
 * views/diagnostic.php — FRONT OFFICE (agriculteur) : envoyer la photo d'une feuille.
 * Attend : $errors, $old, $cultures (string[]), $recentes (AnalyseModel[]), $derniere, $maladieDerniere, $csrfToken
 */
$title = 'Diagnostic IA';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">

<p class="fo-crumb"><a href="index.php?action=dashboard">Accueil</a> / Diagnostic IA</p>
<h1 class="fo-title diag-title">Diagnostic de vos cultures</h1>
<p class="diag-sous-titre">Photographiez une feuille : l’IA de vision repère la maladie probable et vous propose un traitement.</p>
<?php $etapeCourante = 1; require __DIR__ . '/_diag_etapes.php'; ?>

<div class="diag-grid">
    <section class="panel diag-new">
        <h2>Nouvelle analyse</h2>
        <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

        <form method="post" action="index.php?action=diagnostic" enctype="multipart/form-data" class="js-validate js-ia-form" novalidate id="diag-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="field diag-field-culture">
                <label for="culture"><span class="diag-num">1</span> Quelle culture ?</label>
                <div class="diag-chips" role="group" aria-label="Choisir la culture" data-culture-chips hidden>
                    <?php foreach ($cultures as $c): ?>
                        <button type="button" class="diag-chip<?= ($old['culture'] ?? '') === $c ? ' is-on' : '' ?>" data-culture-chip="<?= e($c) ?>" aria-pressed="<?= ($old['culture'] ?? '') === $c ? 'true' : 'false' ?>">
                            <span aria-hidden="true"><?= e(diagEmojiCulture($c)) ?></span><?= e($c) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
                <select id="culture" name="culture" class="<?= invalid($errors, 'culture') ?>" data-rules="required">
                    <option value="">— Choisir —</option>
                    <?php foreach ($cultures as $c): ?>
                        <option value="<?= e($c) ?>" <?= ($old['culture'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fieldError($errors, 'culture') ?>
            </div>

            <div class="field">
                <span class="diag-label"><span class="diag-num">2</span> Photo de la feuille</span>
                <label for="image" class="diag-drop" data-drop>
                    <span class="diag-drop-vide">
                        <span class="diag-drop-icon" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5"/><path d="M12 3v12"/></svg></span>
                        <b>Glissez une photo ici ou cliquez pour choisir</b>
                        <small>JPG ou PNG · 5 Mo maximum · une seule feuille, bien éclairée, en gros plan</small>
                    </span>
                    <span class="diag-drop-plein" hidden>
                        <img alt="" data-drop-img>
                        <span><b data-drop-nom></b><small>Photo prête · cliquez pour en choisir une autre</small></span>
                    </span>
                    <input type="file" id="image" name="image" accept="image/jpeg,image/png" class="<?= invalid($errors, 'image') ?>" data-rules="required">
                </label>
                <?= fieldError($errors, 'image') ?>
                <ul class="diag-conseils">
                    <li>✓ Une seule feuille, qui remplit la photo</li>
                    <li>✓ Lumière du jour, sans flash</li>
                    <li>✓ Fond uni (main, papier, mur)</li>
                </ul>
            </div>

            <p class="diag-note">Le résultat est indicatif et ne remplace pas l’avis d’un agronome. Limite : <?= (int) AnalyseController::MAX_PAR_JOUR ?> analyses par jour.</p>
            <?php $problemeIA = VisionIAService::probleme(); ?>
            <p class="diag-ia-etat <?= $problemeIA ? 'off' : 'on' ?>">
                <?= $problemeIA ? '⚠ IA non disponible : l’analyse des couleurs sera utilisée.' : '● IA de vision prête (Google Gemini)' ?>
            </p>
            <button type="submit" class="btn btn-dark btn-block btn-ia"><span class="diag-num diag-num-clair">3</span> 🤖 Analyser avec l’IA</button>
        </form>
        <p class="diag-propose">Une maladie absente du catalogue ? <a href="index.php?action=demande_maladie_new">Proposez-la</a> · <a href="index.php?action=mes_demandes_maladie">Mes demandes</a></p>
    </section>

    <section class="diag-last" aria-label="Résultat de la dernière analyse">
        <?php if ($derniere): $conf = (float) $derniere->getConfiance(); ?>
            <div class="diag-last-head">
                <span class="diag-last-tag">Dernier résultat</span>
                <span><?= e(date('d/m/Y · H:i', strtotime($derniere->getDateAnalyse()) ?: time())) ?></span>
            </div>
            <div class="diag-last-main">
                <img src="uploads/analyses/<?= e(rawurlencode(basename($derniere->getImage()))) ?>" alt="Feuille analysée">
                <div>
                    <p class="diag-last-kicker">
                        <?= $derniere->isSaine() ? 'Plante saine' : ($derniere->isInconnue() ? 'Maladie non identifiée' : 'Maladie probable') ?> · <?= e($derniere->getCulture()) ?>
                    </p>
                    <p class="diag-last-name">
                        <?= e($derniere->isSaine() ? 'Feuille saine' : ($derniere->isInconnue() ? 'À vérifier' : $derniere->getNomMaladie())) ?>
                    </p>
                    <div class="diag-last-conf"><span>Confiance</span><b><?= e(number_format($conf, 0)) ?> %</b></div>
                    <i class="diag-last-bar"><span style="width: <?= (int) round(min(100, max(0, $conf))) ?>%"></span></i>
                </div>
            </div>
            <?php if ($maladieDerniere): ?>
                <div class="diag-last-boxes">
                    <div><b>Symptômes</b><p><?= e($maladieDerniere->getSymptomes()) ?></p></div>
                    <div><b>Traitement conseillé</b><p><?= e($maladieDerniere->getTraitement()) ?></p></div>
                </div>
            <?php endif; ?>
            <div class="diag-last-actions">
                <a class="btn btn-primary" href="index.php?action=analyse_resultat&amp;id=<?= (int) $derniere->getId() ?>">Voir le résultat complet</a>
                <a class="btn btn-light" href="index.php?action=reclamation_new">Demander l’avis du support</a>
            </div>
        <?php else: ?>
            <div class="diag-last-head"><span class="diag-last-tag">Comment ça marche</span></div>
            <p class="diag-last-name">Une photo, un diagnostic.</p>
            <div class="diag-last-boxes">
                <div><b>1. Photographiez</b><p>Une seule feuille, en gros plan, sur un fond uni.</p></div>
                <div><b>2. Recevez le résultat</b><p>La maladie la plus probable, la confiance et le traitement conseillé.</p></div>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="panel diag-preview" id="diag-preview" hidden>
    <h2>Aperçu de l’analyse</h2>
    <div class="diag-images">
        <figure><img id="diag-photo" alt="Photo choisie"><figcaption>Votre photo</figcaption></figure>
        <figure><canvas id="diag-carte"></canvas><figcaption>Taches repérées</figcaption></figure>
    </div>
    <div id="diag-barres"></div>
    <p class="muted"><small>Aperçu calculé dans votre navigateur. Le diagnostic final est fait par le serveur.</small></p>
</section>

<section class="panel diag-history">
    <div class="panel-head">
        <h2>Mes analyses</h2>
        <span class="diag-history-links">
            <a href="index.php?action=stats_maladies">Mes statistiques →</a>
            <?php if (count($recentes) > 5): ?><a href="index.php?action=mes_analyses">Voir les <?= count($recentes) ?> analyses →</a><?php endif; ?>
        </span>
    </div>
    <?php if (!$recentes): ?>
        <p class="muted">Vous n’avez encore analysé aucune feuille.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Date</th><th>Culture</th><th>Résultat</th><th>Confiance</th><th class="right"></th></tr></thead>
            <tbody>
            <?php foreach (array_slice($recentes, 0, 5) as $a): ?>
                <tr>
                    <td><?= e(date('d/m/Y', strtotime($a->getDateAnalyse()) ?: time())) ?></td>
                    <td><?= e($a->getCulture()) ?></td>
                    <td>
                        <?php if ($a->isSaine()): ?><span class="badge diag-ok">Plante saine</span>
                        <?php elseif ($a->isInconnue()): ?><span class="badge diag-warn">Non identifiée</span>
                        <?php else: ?><span class="badge diag-bad"><?= e($a->getNomMaladie()) ?></span><?php endif; ?>
                    </td>
                    <td><b><?= e(number_format((float) $a->getConfiance(), 0)) ?> %</b></td>
                    <td class="right"><a href="index.php?action=analyse_resultat&amp;id=<?= (int) $a->getId() ?>">Voir</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<script src="<?= asset('assets/js/diagnostic.js') ?>" defer></script>
<script src="<?= asset('assets/js/ia-bouton.js') ?>" defer></script>
<script src="<?= asset('assets/js/diagnostic-etapes.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
