<?php
/**
 * views/admin_commandes.php — suivi des commandes du Marketplace (Back Office).
 * Attend : $result (commandes, total, page, pages, statut), $csrfToken
 */
$title = 'Commandes';
$active = 'commandes';
$query = ['action' => 'admin_commandes', 'statut' => $result['statut']];
ob_start();
?>
<link rel="stylesheet" href="assets/css/commande.css">
<link rel="stylesheet" href="assets/css/metiers.css"><!-- [AgriNoVa+] livraison, factures, SMS -->
<?php $livraisons = $livraisons ?? []; $facturesParCommande = $facturesParCommande ?? []; $smsParCommande = $smsParCommande ?? []; ?>
<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_commandes">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (CommandeController::STATUTS as $s): ?>
                <option value="<?= e($s) ?>" <?= $result['statut'] === $s ? 'selected' : '' ?>><?= e(commandeStatutLabel($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<?php if (!$result['commandes']): ?><section class="panel"><p class="empty">Aucune commande.</p></section><?php endif; ?>
<?php foreach ($result['commandes'] as $c): ?>
    <section class="panel">
        <div class="panel-head">
            <h2>Commande n° <?= e($c->getId()) ?> · <?= e($c->getAgriculteurNom()) ?>
                <span class="status status-cmd-<?= e($c->getStatut()) ?>"><?= e(commandeStatutLabel($c->getStatut())) ?></span>
                <?php if ($c->getStatut() === 'confirmee' && array_key_exists($c->getId(), $livraisons)): /* [AgriNoVa+] */ ?>
                    <span class="liv-badge liv-<?= e($livraisons[$c->getId()] ?? 'preparation') ?>"><?= e(CommandeController::livraisonLabel($livraisons[$c->getId()])) ?></span>
                <?php endif; ?></h2>
            <span class="muted"><?= e(date('d/m/Y H:i', strtotime($c->getDateCommande()) ?: time())) ?></span>
        </div>
        <?php if (!empty($smsParCommande[$c->getId()])): /* [AgriNoVa+] SMS envoyés pour cette commande */ ?>
            <p class="sms-trace">📱 SMS :
                <?php foreach ($smsParCommande[$c->getId()] as $ev => $st): ?>
                    <span class="sms-badge sms-<?= e($st) ?>" title="<?= e(SMSController::statutLabel($st)) ?>"><?= e(str_replace(['statut_', 'commande_creee'], ['', 'reçue'], $ev)) ?></span>
                <?php endforeach; ?></p>
        <?php endif; ?>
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
                <tr><td><?= e($l['nom_produit']) ?></td><td><?= e(money($l['prix_unitaire'])) ?></td>
                    <td><?= e($l['quantite']) ?></td><td><?= e(money($l['prix_unitaire'] * $l['quantite'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <div class="cart-total"><span>Total</span> <strong><?= e(money($c->getTotal())) ?></strong></div>
        <div class="form-actions">
            <?php if ($c->getStatut() === 'en_attente'): ?>
                <a class="btn btn-small btn-dark" href="index.php?action=admin_commande_edit&amp;id=<?= e($c->getId()) ?>">Modifier</a>
                <form method="post" action="index.php?action=admin_commande_statut" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($c->getId()) ?>">
                    <input type="hidden" name="statut" value="confirmee">
                    <button type="submit" class="btn btn-small btn-primary">Confirmer</button>
                </form>
                <form method="post" action="index.php?action=admin_commande_statut" class="inline"
                      data-confirm="Annuler la commande n° <?= e($c->getId()) ?> ? Le stock sera remis à jour.">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($c->getId()) ?>">
                    <input type="hidden" name="statut" value="annulee">
                    <button type="submit" class="btn btn-small btn-ghost">Annuler</button>
                </form>
            <?php endif; ?>
            <?php /* [AgriNoVa+] suivi de livraison (déclenche un SMS) et facture automatique */
            if ($c->getStatut() === 'confirmee' && array_key_exists($c->getId(), $livraisons)):
                $etapeSuivante = $livraisons[$c->getId()] === null ? 'expediee' : ($livraisons[$c->getId()] === 'expediee' ? 'livree' : null);
                if ($etapeSuivante !== null): ?>
                    <form method="post" action="index.php?action=admin_commande_livraison" class="inline"
                          data-confirm="Marquer la commande n° <?= e($c->getId()) ?> comme <?= e(mb_strtolower(CommandeController::livraisonLabel($etapeSuivante))) ?> ? Le client sera prévenu par SMS.">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($c->getId()) ?>">
                        <input type="hidden" name="etape" value="<?= e($etapeSuivante) ?>">
                        <button type="submit" class="btn btn-small btn-primary"><?= $etapeSuivante === 'expediee' ? '🚚 Marquer expédiée' : '📦 Marquer livrée' ?></button>
                    </form>
                <?php endif;
            endif; ?>
            <?php if (isset($facturesParCommande[$c->getId()])): $fac = $facturesParCommande[$c->getId()]; ?>
                <a class="btn btn-small" href="index.php?action=facture_detail&amp;id=<?= e($fac['id']) ?>">🧾 <?= e($fac['numero']) ?></a>
            <?php endif; ?>
            <form method="post" action="index.php?action=admin_commande_supprimer" class="inline"
                  data-confirm="Supprimer définitivement la commande n° <?= e($c->getId()) ?> ?<?= $c->getStatut() === 'en_attente' ? ' Le stock sera remis à jour.' : '' ?>">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($c->getId()) ?>">
                <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
            </form>
        </div>
    </section>
<?php endforeach; ?>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
