<?php $pageTitle = 'Administration — Oliviers'; require __DIR__ . '/layout_admin.php'; ?>
<section class="container">
    <h1>Validation des oliviers (M7)</h1>
    <?php if (!empty($success)): ?><p class="alert-success"><?= e($success) ?></p><?php endif; ?>
    <?php if (!empty($errors['general'])): ?><p class="alert-error"><?= e($errors['general']) ?></p><?php endif; ?>

    <table>
        <thead>
            <tr><th>ID</th><th>Variété</th><th>Région</th><th>Âge</th><th>Prix/an</th><th>Statut</th><th>Actions</th></tr>
        </thead>
        <tbody>
            <?php foreach ($arbres as $a): ?>
                <tr>
                    <td><?= e((string)$a['id_arbre']) ?></td>
                    <td><?= e($a['variete']) ?></td>
                    <td><?= e($a['region']) ?></td>
                    <td><?= e((string)$a['age_ans']) ?></td>
                    <td><?= e((string)$a['prix_annuel']) ?> DT</td>
                    <td><?= e($a['statut']) ?></td>
                    <td>
                        <form method="POST" action="index.php?action=admin_arbres" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="sub_action" value="statut">
                            <input type="hidden" name="id_arbre" value="<?= e((string)$a['id_arbre']) ?>">
                            <select name="statut">
                                <option value="valide">valide</option>
                                <option value="en_attente">en_attente</option>
                                <option value="refuse">refuse</option>
                            </select>
                            <button type="submit">Valider</button>
                        </form>
                        <form method="POST" action="index.php?action=admin_arbres" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="sub_action" value="delete">
                            <input type="hidden" name="id_arbre" value="<?= e((string)$a['id_arbre']) ?>">
                            <button type="submit">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
