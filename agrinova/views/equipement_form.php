<?php
/**
 * views/equipement_form.php — formulaire d'ajout (Create) et de modification (Update) d'un équipement.
 * Partagé par le vendeur (Front Office) et l'admin (Back Office).
 * Attend : $mode ('vendeur'|'admin'), $editEquipement (EquipementModel|null), $old, $errors, $vendeurs (admin), $csrfToken
 */
$isEdit = $editEquipement !== null;
$isAdmin = $mode === 'admin';
$title = $isEdit ? 'Modifier un équipement' : 'Ajouter un équipement';
$active = 'equipements';
$m4Tab = 'mes_equipements';
$layout = $isAdmin ? 'layout_admin.php' : 'layout.php';
$base = $isAdmin ? 'admin_equipement' : 'mes_equipement';
$listAction = $isAdmin ? 'admin_equipements' : 'mes_equipements';
$formAction = 'index.php?action=' . $base . ($isEdit ? '_edit&id=' . $editEquipement->getId() : '_create');
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<?php if (!$isAdmin): // Front Office : titre + onglets au-dessus du formulaire ?>
    <section class="hero"><h1><?= e($title) ?></h1></section>
    <?php require __DIR__ . '/_m4_tabs.php'; ?>
<?php endif; ?>

<section class="panel form-panel">
    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

    <form method="post" action="<?= e($formAction) ?>" class="js-validate l-form" enctype="multipart/form-data" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="field">
            <label for="nom">Nom de l’équipement</label>
            <input type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>" class="<?= invalid($errors, 'nom') ?>"
                   data-rules="required|minlen:2|maxlen:120" maxlength="120">
            <?= fieldError($errors, 'nom') ?>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="type">Type</label>
                <select id="type" name="type" class="<?= invalid($errors, 'type') ?>" data-rules="required">
                    <option value="">— Choisir —</option>
                    <?php foreach (EquipementController::TYPES as $t): ?>
                        <option value="<?= e($t) ?>" <?= ($old['type'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fieldError($errors, 'type') ?>
            </div>
            <div class="field">
                <label for="etat">État</label>
                <select id="etat" name="etat" class="<?= invalid($errors, 'etat') ?>" data-rules="required">
                    <?php foreach (EquipementController::ETATS as $k => $label): ?>
                        <option value="<?= e($k) ?>" <?= ($old['etat'] ?? 'disponible') === $k ? 'selected' : '' ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <small class="hint">Seul un équipement « disponible » peut être réservé.</small>
                <?= fieldError($errors, 'etat') ?>
            </div>
        </div>

        <div class="grid-2">
            <div class="field">
                <label for="tarif_jour">Tarif journalier (DT)</label>
                <input type="number" id="tarif_jour" name="tarif_jour" value="<?= old($old, 'tarif_jour') ?>" class="<?= invalid($errors, 'tarif_jour') ?>"
                       data-rules="required|number|min:0.01|max:99999.99" step="0.01" min="0.01" max="99999.99">
                <small class="hint">Strictement positif, 2 décimales maximum.</small>
                <?= fieldError($errors, 'tarif_jour') ?>
            </div>
            <div class="field">
                <label for="caution">Caution (DT)</label>
                <input type="number" id="caution" name="caution" value="<?= old($old, 'caution', '0') ?>" class="<?= invalid($errors, 'caution') ?>"
                       data-rules="required|number|min:0|max:999999.99" step="0.01" min="0" max="999999.99">
                <small class="hint">Dépôt de garantie : 0 ou plus.</small>
                <?= fieldError($errors, 'caution') ?>
            </div>
        </div>

        <?php if ($isAdmin): ?>
            <div class="field">
                <label for="id_vendeur">Vendeur propriétaire</label>
                <select id="id_vendeur" name="id_vendeur" class="<?= invalid($errors, 'id_vendeur') ?>" data-rules="required">
                    <option value="">— Choisir —</option>
                    <?php foreach ($vendeurs as $vid => $vnom): ?>
                        <option value="<?= e($vid) ?>" <?= (string) ($old['id_vendeur'] ?? '') === (string) $vid ? 'selected' : '' ?>><?= e($vnom) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= fieldError($errors, 'id_vendeur') ?>
            </div>
        <?php endif; ?>

        <div class="field">
            <label for="photo">Photo de l’équipement (JPG ou PNG, 2 Mo maximum<?= $isEdit ? ', facultatif' : ', conseillée' ?>)</label>
            <?php $photoActuelle = $isEdit ? equipementPhotoUrl($editEquipement->getPhoto()) : ''; ?>
            <?php if ($photoActuelle !== ''): ?>
                <img class="l-form-photo" src="<?= e($photoActuelle) ?>" alt="Photo actuelle de <?= e($editEquipement->getNom()) ?>">
                <small class="hint">Choisissez un fichier seulement pour remplacer cette photo.</small>
            <?php endif; ?>
            <input type="file" id="photo" name="photo" accept="image/jpeg,image/png" class="<?= invalid($errors, 'photo') ?>">
            <?= fieldError($errors, 'photo') ?>
        </div>

        <div class="form-actions">
            <a class="btn btn-ghost" href="index.php?action=<?= e($listAction) ?>">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter l’équipement' ?></button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/' . $layout;
