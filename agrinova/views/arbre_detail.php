<?php
/**
 * views/arbre_detail.php — FRONT OFFICE M7 : fiche d'un olivier + formulaire de parrainage.
 * Attend : $arbre (array), $errors, $old, $csrfToken
 */
$title = 'Olivier ' . $arbre['variete'];
$peutParrainer = AuthController::hasRole('parrain', 'admin');
ob_start();
?>
<p><a href="index.php?action=oliviers">← Retour aux oliviers</a></p>

<section class="panel">
    <h1><?= e($arbre['variete']) ?> (<?= e($arbre['region']) ?>)</h1>
    <p>Âge : <?= e($arbre['age_ans']) ?> ans · Prix annuel : <strong><?= e(money($arbre['prix_annuel'])) ?></strong></p>
    <p><strong>Description :</strong> <?= e($arbre['description'] ?? '—') ?></p>
    <p><strong>Journal / récolte :</strong> <?= e($arbre['journal_recolte'] ?? 'Aucun journal publié') ?></p>
</section>

<?php if ($peutParrainer): ?>
<section class="panel">
    <h2>Parrainer cet olivier</h2>
    <form method="post" action="index.php?action=parrainer" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id_arbre" value="<?= (int) $arbre['id_arbre'] ?>">

        <div class="field">
            <label for="date_debut">Date de début</label>
            <input type="date" id="date_debut" name="date_debut" value="<?= old($old, 'date_debut', date('Y-m-d')) ?>"
                   min="<?= e(date('Y-m-d')) ?>" class="<?= invalid($errors, 'date_debut') ?>" data-rules="required|date|futuredate">
            <?= fieldError($errors, 'date_debut') ?>
        </div>

        <div class="field">
            <label for="duree_mois">Durée (1 à 36 mois)</label>
            <input type="number" id="duree_mois" name="duree_mois" min="1" max="36" value="<?= old($old, 'duree_mois', '12') ?>"
                   class="<?= invalid($errors, 'duree_mois') ?>" data-rules="required|integer|min:1|max:36">
            <?= fieldError($errors, 'duree_mois') ?>
        </div>

        <button type="submit" class="btn btn-primary">Confirmer le parrainage</button>
    </form>
</section>
<?php else: ?>
    <p class="muted">Seuls les comptes « parrain » peuvent parrainer un olivier.</p>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
