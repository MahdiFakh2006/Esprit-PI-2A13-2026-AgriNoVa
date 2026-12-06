<?php $pageTitle = 'Administration — Parrainages'; require __DIR__ . '/layout_admin.php'; ?>
<section class="container">
    <h1>Suivi des parrainages & revenus par région (M7)</h1>
    <?php if (!empty($success)): ?><p class="alert-success"><?= e($success) ?></p><?php endif; ?>

    <h2>Statistiques par région (Parrainages actifs)</h2>
    <table>
        <thead>
            <tr><th>Région</th><th>Parrainages actifs</th><th>Total revenus (DT)</th></tr>
        </thead>
        <tbody>
            <?php foreach ($statsRegions as $s): ?>
                <tr>
                    <td><?= e($s['region']) ?></td>
                    <td><?= e((string)$s['nb']) ?></td>
                    <td><?= e((string)$s['total']) ?> DT</td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Liste des parrainages</h2>
    <table>
        <thead>
            <tr><th>ID</th><th>Olivier</th><th>Région</th><th>Début</th><th>Durée</th><th>Montant</th><th>Statut</th><th>Action</th></tr>
        </thead>
        <tbody>
            <?php foreach ($parrainages as $p): ?>
                <tr>
                    <td><?= e((string)$p['id_parrainage']) ?></td>
                    <td><?= e($p['variete']) ?></td>
                    <td><?= e($p['region']) ?></td>
                    <td><?= e($p['date_debut']) ?></td>
                    <td><?= e((string)$p['duree_mois']) ?> mois</td>
                    <td><?= e((string)$p['montant_total']) ?> DT</td>
                    <td><?= e($p['statut']) ?></td>
                    <td>
                        <form method="POST" action="index.php?action=admin_parrainages">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id_parrainage" value="<?= e((string)$p['id_parrainage']) ?>">
                            <select name="statut">
                                <option value="actif" <?= $p['statut'] === 'actif' ? 'selected' : '' ?>>actif</option>
                                <option value="termine" <?= $p['statut'] === 'termine' ? 'selected' : '' ?>>termine</option>
                                <option value="annule" <?= $p['statut'] === 'annule' ? 'selected' : '' ?>>annule</option>
                            </select>
                            <button type="submit">MAJ</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
