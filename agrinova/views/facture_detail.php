<?php
/**
 * views/facture_detail.php — [AgriNoVa+] détail d'une facture (client : la sienne ; admin : toutes).
 * Attend : $facture (FactureModel), $isAdmin (bool), $errors (annulation), $csrfToken
 */
$title = 'Facture ' . $facture->getNumero();
$active = 'factures';
$layout = $isAdmin ? 'layout_admin.php' : 'layout.php';
ob_start();
?>
<link rel="stylesheet" href="assets/css/metiers.css">
<p><a href="index.php?action=<?= $isAdmin ? 'admin_factures' : 'mes_factures' ?>">← <?= $isAdmin ? 'Toutes les factures' : 'Mes factures' ?></a></p>

<section class="panel facture">
    <div class="facture-head">
        <div>
            <p class="facture-brand">AgriNoVa</p>
            <p class="muted"><?= e(PDFService::EMETTEUR['nom']) ?><br><?= e(PDFService::EMETTEUR['adresse']) ?><br><?= e(PDFService::EMETTEUR['contact']) ?></p>
        </div>
        <div class="right">
            <h2>FACTURE</h2>
            <p class="mono"><b><?= e($facture->getNumero()) ?></b></p>
            <span class="fac-badge fac-<?= e($facture->getStatut()) ?>"><?= e(FactureController::statutLabel($facture->getStatut())) ?></span>
        </div>
    </div>

    <div class="facture-grid">
        <div class="facture-box">
            <p class="facture-label">Facturé à</p>
            <p><b><?= e($facture->getClientNom()) ?></b><br><?= e($facture->getClientEmail()) ?>
                <?php if ($facture->getClientTelephone() !== ''): ?><br>Tél. : <?= e($facture->getClientTelephone()) ?><?php endif; ?>
                <?php if ($facture->getAdresseFacturation() !== ''): ?><br><?= e($facture->getAdresseFacturation()) ?><?php endif; ?></p>
        </div>
        <div class="facture-box">
            <p class="facture-label">Informations</p>
            <p>Date : <b><?= e(date('d/m/Y H:i', strtotime($facture->getDateFacture()) ?: time())) ?></b><br>
                Commande : <b><?= $facture->getIdCommande() !== null ? 'n° ' . e($facture->getIdCommande()) : 'supprimée' ?></b><br>
                Paiement : <b><?= e(paiementLabel($facture->getModePaiement())) ?></b>
                <?php if ($facture->getDatePaiement() !== ''): ?><br>Payée le : <b><?= e(date('d/m/Y', strtotime($facture->getDatePaiement()) ?: time())) ?></b><?php endif; ?>
                <?php if ($facture->isAnnulee()): ?><br>Annulée le : <b><?= e(date('d/m/Y', strtotime($facture->getDateAnnulation()) ?: time())) ?></b>
                    <br>Motif : <?= e($facture->getMotifAnnulation()) ?><?php endif; ?></p>
        </div>
    </div>

    <table class="table">
        <thead><tr><th>Produit</th><th class="right">Quantité</th><th class="right">Prix unitaire TTC</th><th class="right">Montant TTC</th></tr></thead>
        <tbody>
        <?php foreach ($facture->getLignes() as $l): ?>
            <tr><td><?= e($l['designation']) ?></td><td class="right"><?= e($l['quantite']) ?></td>
                <td class="right"><?= e(money($l['prix_unitaire'])) ?></td><td class="right"><?= e(money($l['montant'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="facture-totaux">
        <p><span>Total HT</span> <b><?= e(money($facture->getMontantHt())) ?></b></p>
        <p><span>TVA <?= e(rtrim(rtrim(number_format($facture->getTauxTva(), 2, ',', ''), '0'), ',')) ?> %</span> <b><?= e(money($facture->getMontantTva())) ?></b></p>
        <p class="facture-ttc"><span>Total TTC</span> <b><?= e(money($facture->getMontantTtc())) ?></b></p>
    </div>

    <div class="form-actions">
        <a class="btn btn-ghost" href="index.php?action=facture_pdf&amp;id=<?= e($facture->getId()) ?>&amp;voir=1" target="_blank" rel="noopener">Afficher le PDF</a>
        <a class="btn btn-primary" href="index.php?action=facture_pdf&amp;id=<?= e($facture->getId()) ?>">Télécharger le PDF</a>
    </div>
</section>

<?php if ($isAdmin && $facture->isEnAttente()): ?>
    <section class="panel form-panel">
        <h2>Gestion de la facture</h2>
        <p class="muted">Une facture payée ou annulée devient définitive : son contenu (montants, lignes, client) n’est jamais modifiable.</p>
        <form method="post" action="index.php?action=admin_facture_payer" class="inline"
              data-confirm="Marquer la facture <?= e($facture->getNumero()) ?> comme payée ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= e($facture->getId()) ?>">
            <button type="submit" class="btn btn-primary">Marquer comme payée</button>
        </form>
        <form method="post" action="index.php?action=admin_facture_annuler" class="js-validate fac-annuler" novalidate
              data-confirm="Annuler définitivement la facture <?= e($facture->getNumero()) ?> ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= e($facture->getId()) ?>">
            <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
            <div class="field">
                <label for="motif">Motif d’annulation</label>
                <input type="text" id="motif" name="motif" maxlength="255" class="<?= invalid($errors, 'motif') ?>" data-rules="required|minlen:5|maxlen:255">
                <?= fieldError($errors, 'motif') ?>
            </div>
            <button type="submit" class="btn btn-danger">Annuler la facture</button>
        </form>
    </section>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/' . $layout;
