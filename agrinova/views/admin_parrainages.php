<?php
/**
 * views/admin_parrainages.php — BACK OFFICE M7 : suivi des parrainages et revenus par région.
 * Attend : $parrainages (array), $statsRegions (array), $csrfToken
 */
$title = 'Parrainages';
$active = 'm7';
$statuts = ['actif' => 'Actif', 'termine' => 'Terminé', 'annule' => 'Annulé'];
ob_start();
?>
<p><a href="index.php?action=admin_arbres">← Voir les oliviers</a></p>

<section class="panel">
    <h2>Statistiques par région (parrainages actifs)</h2>
    <table class="table">
        <thead>
            <tr><th>Région</th><th>Parrainages actifs</th><th>Total revenus / an</th></tr>
        </thead>
        <tbody>
            <?php if (!$statsRegions): ?>
                <tr><td colspan="3" class="muted">Aucun parrainage actif.</td></tr>
            <?php endif; ?>
            <?php foreach ($statsRegions as $s): ?>
                <tr>
                    <td><?= e($s['region']) ?></td>
                    <td><?= (int) $s['nb'] ?></td>
                    <td><?= e(money($s['total'])) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>

<h2>Liste des parrainages</h2>
<table class="table">
    <thead>
        <tr><th>ID</th><th>Olivier</th><th>Région</th><th>Début</th><th>Durée</th><th>Statut</th><th>Action</th></tr>
    </thead>
    <tbody>
        <?php if (!$parrainages): ?>
            <tr><td colspan="7" class="muted">Aucun parrainage.</td></tr>
        <?php endif; ?>
        <?php foreach ($parrainages as $p): ?>
            <tr>
                <td><?= (int) $p['id_parrainage'] ?></td>
                <td><?= e($p['variete']) ?></td>
                <td><?= e($p['region']) ?></td>
                <td><?= e(date('d/m/Y', strtotime($p['date_debut']))) ?></td>
                <td><?= (int) $p['duree_mois'] ?> mois</td>
                <td><span class="status status-<?= e($p['statut']) ?>"><?= e($statuts[$p['statut']] ?? $p['statut']) ?></span></td>
                <td>
                    <form method="post" action="index.php?action=admin_parrainages" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id_parrainage" value="<?= (int) $p['id_parrainage'] ?>">
                        <select name="statut">
                            <?php foreach ($statuts as $code => $label): ?>
                                <option value="<?= e($code) ?>" <?= $p['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-small btn-primary">Mettre à jour</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
