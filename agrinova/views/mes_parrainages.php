<?php
/**
 * views/mes_parrainages.php — FRONT OFFICE M7 (parrain) : mes parrainages + journal de l'arbre (jointure).
 * Attend : $parrainages (array), $csrfToken
 */
$title = 'Mes parrainages';
$statuts = ['actif' => 'Actif', 'termine' => 'Terminé', 'annule' => 'Annulé'];
ob_start();
?>
<section class="hero">
    <h1>Mes parrainages d’oliviers</h1>
    <p class="muted"><a href="index.php?action=oliviers">Parrainer un autre olivier</a></p>
</section>

<?php if (!$parrainages): ?>
    <p class="muted">Vous n’avez encore parrainé aucun olivier.</p>
<?php else: ?>
<table class="table">
    <thead>
        <tr><th>Olivier</th><th>Région</th><th>Début</th><th>Durée</th><th>Prix/an</th><th>Statut</th><th>Journal</th></tr>
    </thead>
    <tbody>
        <?php foreach ($parrainages as $p): ?>
            <tr>
                <td><?= e($p['variete']) ?></td>
                <td><?= e($p['region']) ?></td>
                <td><?= e(date('d/m/Y', strtotime($p['date_debut']))) ?></td>
                <td><?= (int) $p['duree_mois'] ?> mois</td>
                <td><?= e(money($p['prix_annuel'])) ?></td>
                <td><span class="status status-<?= e($p['statut']) ?>"><?= e($statuts[$p['statut']] ?? $p['statut']) ?></span></td>
                <td><?= e($p['journal_recolte'] ?? '—') ?></td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
