<?php $pageTitle = 'Mes parrainages'; require __DIR__ . '/layout.php'; ?>
<section class="container">
    <h1>Mes parrainages d'oliviers</h1>
    <?php if (!empty($_SESSION['flash_success'])): ?><p class="alert-success"><?= e($_SESSION['flash_success']) ?></p><?php unset($_SESSION['flash_success']); endif; ?>

    <table>
        <thead>
            <tr><th>Olivier</th><th>Région</th><th>Début</th><th>Durée</th><th>Prix/an</th><th>Statut</th><th>Journal</th></tr>
        </thead>
        <tbody>
            <?php foreach ($parrainages as $p): ?>
                <tr>
                    <td><?= e($p['variete']) ?></td>
                    <td><?= e($p['region']) ?></td>
                    <td><?= e($p['date_debut']) ?></td>
                    <td><?= e((string)$p['duree_mois']) ?> mois</td>
                    <td><?= e((string)$p['prix_annuel']) ?> DT</td>
                    <td><?= e($p['statut']) ?></td>
                    <td><?= e($p['journal_recolte'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</section>
