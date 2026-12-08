<?php
/**
 * views/mes_commandes.php — historique des commandes de l'agriculteur (Front Office).
 * Attend : $commandes (CommandeModel[]), $csrfToken
 */
$title = 'Mes commandes';
ob_start();
?>
<link rel="stylesheet" href="assets/css/commande.css">
<link rel="stylesheet" href="assets/css/metiers.css"><!-- [AgriNoVa+] livraison, factures, SMS -->
<?php $livraisons = $livraisons ?? []; $facturesParCommande = $facturesParCommande ?? []; ?>
<section class="hero"><h1>Mes commandes</h1>
    <p><a href="index.php?action=mes_factures">🧾 Mes factures</a> · <a href="index.php?action=sms_preferences">📱 Préférences SMS</a></p></section>
<?php if (!$commandes): ?>
    <div class="panel"><p class="empty">Vous n’avez encore passé aucune commande.</p>
        <a class="btn btn-primary" href="index.php?action=catalogue">Parcourir le catalogue</a></div>
<?php endif; ?>
<?php foreach ($commandes as $c): ?>
    <section class="panel">
        <div class="panel-head">
            <h2>Commande n° <?= e($c->getId()) ?>
                <span class="status status-cmd-<?= e($c->getStatut()) ?>"><?= e(commandeStatutLabel($c->getStatut())) ?></span>
                <?php if ($c->getStatut() === 'confirmee' && array_key_exists($c->getId(), $livraisons)): /* [AgriNoVa+] */ ?>
                    <span class="liv-badge liv-<?= e($livraisons[$c->getId()] ?? 'preparation') ?>"><?= e(CommandeController::livraisonLabel($livraisons[$c->getId()])) ?></span>
                <?php endif; ?></h2>
            <span class="muted"><?= e(date('d/m/Y H:i', strtotime($c->getDateCommande()) ?: time())) ?></span>
        </div>
        <div class="livraison">
            <p><b>Adresse :</b> <?= $c->getAdresse() !== '' ? e($c->getAdresse() . ', ' . $c->getCodePostal() . ' ' . $c->getVille()) : '—' ?></p>
            <p><b>Téléphone :</b> <?= $c->getTelephone() !== '' ? e($c->getTelephone()) : '—' ?></p>
            <p><b>Paiement :</b> <?= e(paiementLabel($c->getModePaiement(), $c->getCarteDerniers4())) ?>
                <span class="pay-badge pay-<?= e($c->getStatutPaiement()) ?>"><?= e(statutPaiementLabel($c->getStatutPaiement())) ?></span></p>
        </div>
        <table class="table">
            <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
            <tbody>
            <?php foreach ($c->getLignes() as $l): ?>
                <tr>
                    <td><?= e($l['nom_produit']) ?>
                        <?php /* [AgriNoVa+] avis : possible seulement pour une commande confirmée (reçue), une fois par produit */
                        if ($c->getStatut() === AvisController::STATUT_RECU && !empty($l['id_produit'])): ?>
                            <br>
                            <?php if (!empty($avisDeposes[$c->getId() . '-' . $l['id_produit']])): ?>
                                <small class="muted">Avis donné ✓</small>
                            <?php else: ?>
                                <a class="avis-link" href="index.php?action=produit_detail&amp;id=<?= e($l['id_produit']) ?>&amp;commande=<?= e($c->getId()) ?>#avis">★ Donner un avis</a>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                    <td><?= e(money($l['prix_unitaire'])) ?></td>
                    <td><?= e($l['quantite']) ?></td>
                    <td><?= e(money($l['prix_unitaire'] * $l['quantite'])) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="cart-total"><span>Total</span> <strong><?= e(money($c->getTotal())) ?></strong></div>
        <div class="form-actions">
            <?php if (isset($facturesParCommande[$c->getId()])): $fac = $facturesParCommande[$c->getId()]; /* [AgriNoVa+] */ ?>
                <a class="btn btn-small" href="index.php?action=facture_detail&amp;id=<?= e($fac['id']) ?>">🧾 Facture <?= e($fac['numero']) ?></a>
                <a class="btn btn-small btn-dark" href="index.php?action=facture_pdf&amp;id=<?= e($fac['id']) ?>">PDF</a>
            <?php endif; ?>
            <?php if ($c->getStatut() === 'en_attente'): ?>
                <a class="btn btn-small btn-primary" href="index.php?action=commande_edit&amp;id=<?= e($c->getId()) ?>">Modifier</a>
                <form method="post" action="index.php?action=commande_annuler" class="inline"
                      data-confirm="Annuler la commande n° <?= e($c->getId()) ?> ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($c->getId()) ?>">
                    <button type="submit" class="btn btn-small btn-ghost">Annuler</button>
                </form>
            <?php endif; ?>
            <?php if ($c->getStatut() !== 'confirmee'): ?>
                <form method="post" action="index.php?action=commande_supprimer" class="inline"
                      data-confirm="Supprimer définitivement la commande n° <?= e($c->getId()) ?> ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($c->getId()) ?>">
                    <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                </form>
            <?php endif; ?>
        </div>
    </section>
<?php endforeach; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
