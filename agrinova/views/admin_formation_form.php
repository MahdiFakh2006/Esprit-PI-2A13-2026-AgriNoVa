<?php
/**
 * views/admin_formation_form.php — BACK OFFICE : ajout (Create) et modification (Update) d'une formation.
 * Attend : $editFormation (FormationModel|null), $formateurs, $old, $errors, $csrfToken
 */
$isEdit = $editFormation !== null;
$title = $isEdit ? 'Modifier une formation' : 'Ajouter une formation';
$active = 'm6';
$formAction = $isEdit ? 'index.php?action=admin_formation_edit&id=' . $editFormation->getId() : 'index.php?action=admin_formation_create';
$supportActuel = $isEdit ? $editFormation->getSupportCours() : null;
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<section class="panel form-panel f-form">
    <?php if (!$isEdit): ?><p class="muted">Une formation ajoutée par l’administrateur est directement validée.</p><?php endif; ?>
    <?php if ($isEdit && $editFormation->getNbInscrits() > 0): ?>
        <p class="f-hint"><?= e($editFormation->getNbInscrits()) ?> agriculteur(s) inscrit(s) : le nombre de places ne peut pas descendre en dessous.</p>
    <?php endif; ?>
    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

    <form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= FormationController::PDF_MAX ?>">
        <?php require __DIR__ . '/_formation_fields.php'; ?>
        <div class="form-actions">
            <a class="btn btn-ghost" href="index.php?action=admin_formations">Annuler</a>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : 'Ajouter la formation' ?></button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
