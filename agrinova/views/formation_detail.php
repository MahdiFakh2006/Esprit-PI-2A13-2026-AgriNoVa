<?php
/**
 * views/formation_detail.php — FRONT OFFICE : fiche d'une formation.
 * Attend : $formation (FormationModel), $csrfToken
 */
$title = $formation->getTitre();
$isAgriculteur = AuthController::hasRole('agriculteur');
$ts = strtotime($formation->getDateFormation());
$ouverte = $formation->getStatut() === 'validee' && !$formation->isPassee();
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<p><a href="index.php?action=formations">← Toutes les formations</a></p>

<section class="panel f-detail">
    <div class="panel-head">
        <div>
            <span class="f-theme"><?= e($formation->getTheme()) ?></span>
            <span class="f-niveau f-niveau-<?= e($formation->getNiveau()) ?>"><?= e(FormationController::NIVEAUX[$formation->getNiveau()] ?? '') ?></span>
            <h1><?= e($formation->getTitre()) ?></h1>
        </div>
        <?php if ($formation->getStatut() !== 'validee'): ?>
            <span class="f-status f-status-<?= e($formation->getStatut()) ?>"><?= e(FormationController::STATUTS[$formation->getStatut()] ?? '') ?></span>
        <?php endif; ?>
    </div>

    <dl>
        <dt>Date</dt><dd><?= e(date('d/m/Y', $ts)) ?> à <?= e(date('H\hi', $ts)) ?></dd>
        <?php if ($formation->getProgramme()): ?>
            <dt>Programme</dt><dd class="f-programme"><?= nl2br(e($formation->getProgramme())) ?></dd>
        <?php endif; ?>
        <dt>Formateur</dt><dd><?= e($formation->getNomFormateur()) ?></dd>
        <dt>Places</dt>
        <dd>
            <span class="f-places <?= $formation->getPlacesRestantes() <= 2 ? 'f-places-low' : '' ?>">
                <?= $formation->isComplete() ? 'Complet' : e($formation->getPlacesRestantes()) . ' place(s) restante(s)' ?>
            </span> sur <?= e($formation->getPlacesMax()) ?>
            <div class="f-gauge"><span style="width: <?= $formation->getTauxRemplissage() ?>%"></span></div>
        </dd>
        <?php if ($formation->getNoteMoyenne() !== null): ?>
            <dt>Avis des participants</dt>
            <dd><span class="f-stars"><?= str_repeat('★', (int) round($formation->getNoteMoyenne())) . str_repeat('☆', 5 - (int) round($formation->getNoteMoyenne())) ?></span>
                <?= e(number_format($formation->getNoteMoyenne(), 1, ',', '')) ?> / 5</dd>
        <?php endif; ?>
        <dt>Support de cours</dt>
        <dd>
            <?php if ($formation->getSupportCours() === null): ?>
                <span class="muted">Aucun support pour l’instant.</span>
            <?php elseif ($formation->isDejaInscrit()): ?>
                <a href="index.php?action=formation_support&amp;id=<?= (int) $formation->getId() ?>">Télécharger le PDF</a>
            <?php else: ?>
                <span class="muted">Disponible pour les inscrits.</span>
            <?php endif; ?>
        </dd>
    </dl>

    <?php if ($formation->getStatut() === 'validee' && !$formation->isPassee()): ?>
        <p><a class="btn btn-ghost btn-small" href="index.php?action=formation_ics&amp;id=<?= (int) $formation->getId() ?>">Ajouter à mon agenda (.ics)</a></p>
    <?php endif; ?>

    <?php if ($isAgriculteur): ?>
        <div class="form-actions">
            <?php if ($formation->isDejaInscrit()): ?>
                <span class="f-ok">✓ Vous êtes inscrit</span>
                <?php if (!$formation->isPassee()): ?>
                    <form method="post" action="index.php?action=formation_annuler" class="inline"
                          data-confirm="Annuler votre inscription à « <?= e($formation->getTitre()) ?> » ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $formation->getId() ?>">
                        <button type="submit" class="btn btn-danger">Annuler mon inscription</button>
                    </form>
                <?php endif; ?>
            <?php elseif (!$ouverte): ?>
                <span class="muted">Les inscriptions sont fermées.</span>
            <?php elseif ($formation->isComplete()): ?>
                <span class="muted">Formation complète.</span>
            <?php else: ?>
                <form method="post" action="index.php?action=formation_inscrire" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $formation->getId() ?>">
                    <button type="submit" class="btn btn-primary">S’inscrire à cette formation</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
