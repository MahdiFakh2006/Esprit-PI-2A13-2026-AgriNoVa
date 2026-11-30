<?php $pageTitle = 'Détail olivier'; require __DIR__ . '/layout.php'; ?>
<section class="container">
    <h1><?= e($arbre['variete']) ?> (<?= e($arbre['region']) ?>)</h1>
    <?php if (!empty($_SESSION['flash_error'])): ?><p class="alert-error"><?= e($_SESSION['flash_error']) ?></p><?php unset($_SESSION['flash_error']); endif; ?>
    <p>Âge : <?= e((string)$arbre['age_ans']) ?> ans | Prix annuel : <?= e((string)$arbre['prix_annuel']) ?> DT</p>
    <p>Description : <?= e($arbre['description'] ?? '—') ?></p>
    <p>Journal / récolte : <?= e($arbre['journal_recolte'] ?? 'Aucun journal publié') ?></p>

    <h2>Parrainer cet olivier</h2>
    <form method="POST" action="index.php?action=parrainer" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="id_arbre" value="<?= e((string)$arbre['id_arbre']) ?>">

        <div class="field">
            <label>Date de début</label>
            <input type="date" name="date_debut" value="<?= e(old('date_debut', date('Y-m-d'))) ?>" data-rules="required">
            <small class="field-error"><?= e(fieldError('date_debut', $errors ?? [])) ?></small>
        </div>

        <div class="field">
            <label>Durée (1 à 36 mois)</label>
            <input type="number" name="duree_mois" min="1" max="36" value="<?= e(old('duree_mois', '12')) ?>" data-rules="required|number|min:1">
            <small class="field-error"><?= e(fieldError('duree_mois', $errors ?? [])) ?></small>
        </div>

        <button type="submit">Confirmer le parrainage</button>
    </form>
</section>
