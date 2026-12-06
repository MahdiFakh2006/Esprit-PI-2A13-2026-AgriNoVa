<?php
/**
 * views/admin_arbres.php — BACK OFFICE M7 : validation des oliviers proposés.
 * Attend : $arbres (array), $csrfToken
 */
$title = 'Oliviers';
$active = 'm7';
$statuts = ['en_attente' => 'En attente', 'valide' => 'Validé', 'refuse' => 'Refusé'];
ob_start();
?>
<p><a href="index.php?action=admin_parrainages">Voir les parrainages →</a></p>

<table class="table">
    <thead>
        <tr><th>ID</th><th>Variété</th><th>Région</th><th>Âge</th><th>Prix/an</th><th>Statut</th><th>Actions</th></tr>
    </thead>
    <tbody>
        <?php if (!$arbres): ?>
            <tr><td colspan="7" class="muted">Aucun olivier proposé.</td></tr>
        <?php endif; ?>
        <?php foreach ($arbres as $a): ?>
            <tr>
                <td><?= (int) $a['id_arbre'] ?></td>
                <td><?= e($a['variete']) ?></td>
                <td><?= e($a['region']) ?></td>
                <td><?= (int) $a['age_ans'] ?> ans</td>
                <td><?= e(money($a['prix_annuel'])) ?></td>
                <td><span class="status status-<?= e($a['statut']) ?>"><?= e($statuts[$a['statut']] ?? $a['statut']) ?></span></td>
                <td>
                    <form method="post" action="index.php?action=admin_arbres" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="sub_action" value="statut">
                        <input type="hidden" name="id_arbre" value="<?= (int) $a['id_arbre'] ?>">
                        <select name="statut">
                            <?php foreach ($statuts as $code => $label): ?>
                                <option value="<?= e($code) ?>" <?= $a['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-small btn-primary">Enregistrer</button>
                    </form>
                    <form method="post" action="index.php?action=admin_arbres" class="inline" data-confirm="Supprimer cet olivier et ses parrainages ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="sub_action" value="delete">
                        <input type="hidden" name="id_arbre" value="<?= (int) $a['id_arbre'] ?>">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
