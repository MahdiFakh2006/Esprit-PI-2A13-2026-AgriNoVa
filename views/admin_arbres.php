<?php $pageTitle = 'Administration — Oliviers'; require __DIR__ . '/layout_admin.php'; ?>
<section class="container">
    <h1>Validation des oliviers (M7)</h1>
    <?php if (!empty($success)): ?><p class="alert-success"><?= e($success) ?></p><?php endif; ?>
    <?php if (!empty($errors['general'])): ?><p class="alert-error"><?= e($errors['general']) ?></p><?php endif; ?>

    <table>
        <thead>
            <tr><th>ID</th><th>Variété</th><th>Région</th><th>Âge</th><th>Prix/an</th><th>Statut</th><th>Parrainage</th><th>Actions</th></tr>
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
                    <td><?= ((int)($a['nb_parrainages_actifs'] ?? 0)) > 0 ? 'Actif' : 'Libre' ?></td>
                    <td>
                        <form method="POST" action="index.php?action=admin_arbres" style="display:inline;">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="sub_action" value="statut">
                            <input type="hidden" name="id_arbre" value="<?= e((string)$a['id_arbre']) ?>">
                            <select name="statut">
                                <option value="valide" <?= $a['statut'] === 'valide' ? 'selected' : '' ?>>valide</option>
                                <option value="en_attente" <?= $a['statut'] === 'en_attente' ? 'selected' : '' ?>>en_attente</option>
                                <option value="refuse" <?= $a['statut'] === 'refuse' ? 'selected' : '' ?>>refuse</option>
                            </select>
                            <button type="submit">Valider</button>
                        </form>
                        <form method="POST" action="index.php?action=admin_arbres" style="display:inline;" onsubmit="return confirm('Confirmer la suppression de cet olivier ?');">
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
