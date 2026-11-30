<?php $pageTitle = 'Mes oliviers'; require __DIR__ . '/layout.php'; ?>
<section class="container">
    <h1>Proposer et gérer mes oliviers</h1>
    <?php if (!empty($success)): ?><p class="alert-success"><?= e($success) ?></p><?php endif; ?>
    <?php if (!empty($errors['general'])): ?><p class="alert-error"><?= e($errors['general']) ?></p><?php endif; ?>

    <form method="POST" action="index.php?action=mes_arbres" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="sub_action" value="create">

        <div class="field">
            <label>Variété</label>
            <input type="text" name="variete" value="<?= e(old('variete')) ?>" data-rules="required">
            <small class="field-error"><?= e(fieldError('variete', $errors)) ?></small>
        </div>
        <div class="field">
            <label>Région</label>
            <input type="text" name="region" value="<?= e(old('region')) ?>" data-rules="required">
            <small class="field-error"><?= e(fieldError('region', $errors)) ?></small>
        </div>
        <div class="field">
            <label>Âge (ans)</label>
            <input type="number" name="age_ans" min="0" value="<?= e(old('age_ans', '10')) ?>" data-rules="required|number|min:0">
            <small class="field-error"><?= e(fieldError('age_ans', $errors)) ?></small>
        </div>
        <div class="field">
            <label>Prix annuel (DT)</label>
            <input type="number" step="0.01" min="0.01" name="prix_annuel" value="<?= e(old('prix_annuel', '150')) ?>" data-rules="required|number|min:1">
            <small class="field-error"><?= e(fieldError('prix_annuel', $errors)) ?></small>
        </div>
        <div class="field">
            <label>Description</label>
            <textarea name="description"><?= e(old('description')) ?></textarea>
        </div>
        <button type="submit">Proposer l'olivier</button>
    </form>

    <h2>Mes oliviers</h2>
    <table>
        <thead>
            <tr><th>Variété</th><th>Région</th><th>Prix/an</th><th>Statut</th><th>Journal / Récolte</th></tr>
        </thead>
        <tbody>
            <?php foreach ($mesArbres as $a): ?>
                <tr>
                    <td><?= e($a['variete']) ?></td>
                    <td><?= e($a['region']) ?></td>
                    <td><?= e((string)$a['prix_annuel']) ?> DT</td>
                    <td><?= e($a['statut']) ?></td>
                    <td>
                        <form method="POST" action="index.php?action=mes_arbres">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="sub_action" value="journal">
                            <input type="hidden" name="id_arbre" value="<?= e((string)$a['id_arbre']) ?>">
                            <input type="text" name="journal_recolte" value="<?= e($a['journal_recolte'] ?? '') ?>" placeholder="Saison / récolte...">
                            <button type="submit">Publier</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
