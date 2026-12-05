<?php
/**
 * views/formation_form.php — FRONT OFFICE (vendeur) : proposer ou modifier une formation,
 * et suivre ses formations proposées (statut, inscrits).
 * Attend : $editFormation (FormationModel|null), $mesFormations (FormationModel[]), $old, $errors, $csrfToken
 */
$isEdit = $editFormation !== null;
$title = $isEdit ? 'Modifier ma formation' : 'Proposer une formation';
$formAction = $isEdit ? 'index.php?action=formation_modifier&id=' . $editFormation->getId() : 'index.php?action=formation_proposer';
$supportActuel = $isEdit ? $editFormation->getSupportCours() : null;
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<section class="panel form-panel f-form">
    <h2><?= e($title) ?></h2>
    <p class="muted">Votre formation sera visible dans le calendrier après validation par l’administrateur.</p>
    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

    <form method="post" action="<?= e($formAction) ?>" enctype="multipart/form-data" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="MAX_FILE_SIZE" value="<?= FormationController::PDF_MAX ?>">
        <?php require __DIR__ . '/_formation_fields.php'; ?>
        <div class="form-actions">
            <?php if ($isEdit): ?><a class="btn btn-ghost" href="index.php?action=formation_proposer">Annuler</a><?php endif; ?>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer' : 'Proposer la formation' ?></button>
        </div>
    </form>
</section>

<section class="panel">
    <h2>Mes formations proposées (<?= count($mesFormations) ?>)</h2>
    <table class="table f-table">
        <thead><tr><th>Formation</th><th>Date</th><th>Statut</th><th>Inscrits</th><th>Avis</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$mesFormations): ?>
            <tr><td colspan="6" class="empty">Vous n’avez encore proposé aucune formation.</td></tr>
        <?php endif; ?>
        <?php foreach ($mesFormations as $f): ?>
            <tr>
                <td><b><?= e($f->getTitre()) ?></b><br><span class="f-theme"><?= e($f->getTheme()) ?></span></td>
                <td><?= e(date('d/m/Y H\hi', strtotime($f->getDateFormation()))) ?></td>
                <td><span class="f-status f-status-<?= e($f->getStatut()) ?>"><?= e(FormationController::STATUTS[$f->getStatut()] ?? '') ?></span></td>
                <td><?= e($f->getNbInscrits()) ?> / <?= e($f->getPlacesMax()) ?></td>
                <td><?= $f->getNoteMoyenne() !== null ? e(number_format($f->getNoteMoyenne(), 1, ',', '')) . ' / 5' : '—' ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="index.php?action=formation_inscrits&amp;id=<?= (int) $f->getId() ?>">Inscrits</a>
                    <?php if ($f->getStatut() === 'en_attente'): ?>
                        <a class="btn btn-small" href="index.php?action=formation_modifier&amp;id=<?= (int) $f->getId() ?>">Modifier</a>
                        <form method="post" action="index.php?action=formation_retirer" class="inline" data-confirm="Retirer la formation « <?= e($f->getTitre()) ?> » ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= (int) $f->getId() ?>">
                            <button type="submit" class="btn btn-small btn-danger">Retirer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
