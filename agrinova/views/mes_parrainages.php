<?php
/**
 * views/mes_parrainages.php — FRONT OFFICE M7 (parrain) : mes parrainages + journal de l'arbre (jointure).
 * Attend : $parrainages (array), $csrfToken
 */
$title = 'Mes parrainages';
$statuts = ['actif' => 'Actif', 'termine' => 'Terminé', 'annule' => 'Annulé'];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/oliviers.css') ?>">
<?php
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
        <tr><th>Olivier</th><th>Région</th><th>Début</th><th>Durée</th><th>Prix/an</th><th>Total (remise)</th><th>Investissement</th><th>Impact prévu</th><th>Statut</th><th>Journal</th></tr>
    </thead>
    <tbody>
        <?php foreach ($parrainages as $p): ?>
            <tr>
                <td><?= e($p['variete']) ?></td>
                <td><?= e($p['region']) ?></td>
                <td><?= e(date('d/m/Y', strtotime($p['date_debut']))) ?></td>
                <td><?= (int) $p['duree_mois'] ?> mois</td>
                <td><?= e(money($p['prix_annuel'])) ?></td>
                <?php
                // Métier avancé M7 : montant avec remise et impact écologique (prévision IA de l'huile de l'arbre)
                $m = Parrainage::calculerMontantTotal((float) $p['prix_annuel'], (int) $p['duree_mois']);
                $prev = OlivierIAController::prevoirRecolte($p + ['id_arbre' => $p['id_arbre']]);
                $imp = Parrainage::calculerImpactEcologique((int) $p['age_ans'], (int) $p['duree_mois'], $prev['huile']);
                ?>
                <td><b><?= e(money($m['net'])) ?></b><?= $m['remise_pct'] ? ' <small class="muted">(−' . (int) $m['remise_pct'] . ' %)</small>' : '' ?></td>
                <?php $inv = Parrainage::calculerInvestissement((float) $p['prix_annuel'], (int) $p['duree_mois'], $prev['huile']); ?>
                <td><b class="<?= $inv['rentable'] ? 'ol-txt-gain' : 'ol-txt-perte' ?>"><?= $inv['gain'] >= 0 ? '+' : '' ?><?= e(number_format($inv['rendement_pct'], 1, ',', ' ')) ?> %</b>
                    <br><small class="muted"><?= e(money($inv['valeur'])) ?> d’huile à <?= e(number_format($inv['prix_huile'], 0)) ?> DT/L</small></td>
                <td><?= e(number_format($imp['huile_litres'], 1, ',', ' ')) ?> L d’huile<br><small class="muted"><?= e(number_format($imp['co2_kg'], 1, ',', ' ')) ?> kg de CO₂</small></td>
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
