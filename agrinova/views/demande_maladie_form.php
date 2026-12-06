<?php
/**
 * views/demande_maladie_form.php — FRONT OFFICE (agriculteur) : proposer une maladie (Create) ou modifier sa demande (Update).
 * Attend : $editDemande (DemandeMaladieModel|null), $analyseOrigine (AnalyseModel|null), $old, $errors, $cultures, $csrfToken
 */
$isEdit = $editDemande !== null;
$title = $isEdit ? 'Modifier ma demande' : 'Proposer une maladie';
$formAction = $isEdit ? 'index.php?action=demande_maladie_edit&id=' . $editDemande->getId() : 'index.php?action=demande_maladie_new';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">

<p class="fo-crumb"><a href="index.php?action=diagnostic">Diagnostic IA</a> / <a href="index.php?action=mes_demandes_maladie">Mes demandes</a> / <?= e($title) ?></p>
<h1 class="fo-title diag-title"><?= e($title) ?></h1>

<div class="diag-grid">
    <section class="panel diag-new">
        <p class="muted">Le diagnostic n’a pas reconnu la maladie ? Décrivez-la : l’administrateur la vérifie, complète le traitement et l’ajoute au catalogue. Elle sera alors reconnue par les prochaines analyses.</p>
        <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

        <form method="post" action="<?= e($formAction) ?>" class="js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_analyse" value="<?= old($old, 'id_analyse') ?>">

            <div class="grid-2">
                <div class="field">
                    <label for="nom">Nom de la maladie</label>
                    <input type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>" class="<?= invalid($errors, 'nom') ?>"
                           data-rules="required|minlen:3|maxlen:120" maxlength="120" placeholder="Ex. : Tavelure">
                    <?= fieldError($errors, 'nom') ?>
                </div>
                <div class="field">
                    <label for="culture">Culture</label>
                    <input type="text" id="culture" name="culture" value="<?= old($old, 'culture') ?>" class="<?= invalid($errors, 'culture') ?>"
                           data-rules="required|name" maxlength="50" list="cultures-connues" placeholder="Ex. : Olivier">
                    <datalist id="cultures-connues">
                        <?php foreach ($cultures as $c): ?><option value="<?= e($c) ?>"><?php endforeach; ?>
                    </datalist>
                    <?= fieldError($errors, 'culture') ?>
                </div>
            </div>

            <div class="field">
                <label for="symptomes">Symptômes observés</label>
                <textarea id="symptomes" name="symptomes" rows="4" class="<?= invalid($errors, 'symptomes') ?>"
                          data-rules="required|minlen:10|maxlen:1000" maxlength="1000"
                          placeholder="Où sont les taches, leur forme, leur couleur, depuis quand…"><?= old($old, 'symptomes') ?></textarea>
                <?= fieldError($errors, 'symptomes') ?>
            </div>

            <div class="field">
                <label for="couleur_symptome">Couleur des taches (facultatif)</label>
                <select id="couleur_symptome" name="couleur_symptome" class="<?= invalid($errors, 'couleur_symptome') ?>">
                    <option value="">— Je ne sais pas —</option>
                    <?php foreach (MaladieController::COULEURS as $code => $label): ?>
                        <option value="<?= e($code) ?>" <?= ($old['couleur_symptome'] ?? '') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fieldError($errors, 'couleur_symptome') ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-dark"><?= $isEdit ? 'Enregistrer' : 'Envoyer la demande' ?></button>
                <a class="btn btn-ghost" href="index.php?action=mes_demandes_maladie">Annuler</a>
            </div>
        </form>
    </section>

    <aside class="diag-last">
        <div class="diag-last-head"><span class="diag-last-tag">Comment ça marche</span></div>
        <?php if ($analyseOrigine): ?>
            <div class="diag-last-main">
                <img src="uploads/analyses/<?= e(rawurlencode(basename($analyseOrigine->getImage()))) ?>" alt="Photo de l’analyse">
                <div>
                    <p class="diag-last-kicker">Analyse du <?= e(date('d/m/Y', strtotime($analyseOrigine->getDateAnalyse()) ?: time())) ?> · <?= e($analyseOrigine->getCulture()) ?></p>
                    <p class="diag-last-name"><?= e($analyseOrigine->isInconnue() ? 'Non identifiée' : $analyseOrigine->getNomMaladie()) ?></p>
                </div>
            </div>
        <?php endif; ?>
        <div class="diag-last-boxes">
            <div><b>1. Vous proposez</b><p>Le nom, la culture et les symptômes que vous voyez.</p></div>
            <div><b>2. L’administrateur vérifie</b><p>Il complète le traitement et accepte, ou refuse en expliquant pourquoi.</p></div>
        </div>
        <p class="diag-last-kicker">Au plus <?= (int) DemandeMaladieController::MAX_EN_ATTENTE ?> demandes en attente par compte. Une demande se modifie tant qu’elle n’a pas été traitée.</p>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
