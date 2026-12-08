<?php
/**
 * views/commande_form.php — CREATE : finaliser la commande (adresse, téléphone, paiement) — Front Office.
 * Attend : $cart (lignes, total), $old, $errors, $csrfToken
 */
$title = 'Finaliser ma commande';
$carteEnregistree = '';
ob_start();
?>
<link rel="stylesheet" href="assets/css/commande.css">
<script src="assets/js/commande.js" defer></script>
<section class="hero"><h1>Finaliser ma commande</h1></section>

<section class="panel">
    <h2>Récapitulatif</h2>
    <table class="table">
        <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th><th>Sous-total</th></tr></thead>
        <tbody>
        <?php foreach ($cart['lignes'] as $l): $p = $l['produit']; ?>
            <tr><td><?= e($p->getNom()) ?></td><td><?= prixProduitHtml($p) /* [AgriNoVa+] */ ?></td>
                <td><?= e($l['quantite']) ?></td><td><?= e(money($l['sous_total'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <div class="cart-total"><span>Total</span> <strong><?= e(money($cart['total'])) ?></strong></div>
</section>

<section class="panel form-panel">
    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
    <form method="post" action="index.php?action=commande_valider" class="js-validate js-commande" novalidate
          data-carte-enregistree="0">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <?php require __DIR__ . '/_commande_fields.php'; ?>
        <div class="form-actions">
            <a class="btn btn-ghost" href="index.php?action=panier">Retour au panier</a>
            <button type="submit" class="btn btn-primary">Confirmer la commande · <?= e(money($cart['total'])) ?></button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
