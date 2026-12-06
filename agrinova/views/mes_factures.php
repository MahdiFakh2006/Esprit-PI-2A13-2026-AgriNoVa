<?php
/**
 * views/mes_factures.php — [AgriNoVa+] factures du client connecté (Front Office).
 * Attend : $factures (FactureModel[])
 */
$title = 'Mes factures';
ob_start();
?>
<link rel="stylesheet" href="assets/css/metiers.css">
<section class="hero"><h1>Mes factures</h1>
    <p class="muted">Une facture est créée automatiquement dès que votre commande est confirmée.</p></section>

<?php if (!$factures): ?>
    <div class="panel"><p class="empty">Vous n’avez encore aucune facture.</p>
        <a class="btn btn-primary" href="index.php?action=mes_commandes">Voir mes commandes</a></div>
<?php else: ?>
    <section class="panel">
        <table class="table">
            <thead><tr><th>N° facture</th><th>Date</th><th>Commande</th><th class="right">Montant TTC</th><th>Statut</th><th class="right"></th></tr></thead>
            <tbody>
            <?php foreach ($factures as $f): ?>
                <tr>
                    <td><b class="mono"><?= e($f->getNumero()) ?></b></td>
                    <td><?= e(date('d/m/Y', strtotime($f->getDateFacture()) ?: time())) ?></td>
                    <td><?= $f->getIdCommande() !== null ? 'n° ' . e($f->getIdCommande()) : '—' ?></td>
                    <td class="right"><b><?= e(money($f->getMontantTtc())) ?></b></td>
                    <td><span class="fac-badge fac-<?= e($f->getStatut()) ?>"><?= e(FactureController::statutLabel($f->getStatut())) ?></span></td>
                    <td class="actions">
                        <a class="btn btn-small" href="index.php?action=facture_detail&amp;id=<?= e($f->getId()) ?>">Consulter</a>
                        <a class="btn btn-small btn-primary" href="index.php?action=facture_pdf&amp;id=<?= e($f->getId()) ?>">Télécharger (PDF)</a>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
