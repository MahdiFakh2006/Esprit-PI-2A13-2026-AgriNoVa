<?php
/**
 * views/commande_form.php — CREATE : finaliser la commande (adresse, téléphone, paiement) — Front Office, design V3.
 * Module M2 (Eya) : même formulaire (_commande_fields.php, commande.js, validation.js) ; seule la présentation change.
 * Attend : $cart (lignes, total), $old, $errors, $csrfToken
 */
$title = 'Finaliser ma commande';
$carteEnregistree = '';
$nbArticles = array_sum(array_map(fn($l) => (int) $l['quantite'], $cart['lignes']));
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/commande.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/marketplace.css') ?>">
<script src="<?= asset('assets/js/commande.js') ?>" defer></script>

<section class="mk3-head mk3-head-tight">
    <div>
        <p class="mk3-crumb"><a href="index.php?action=panier">Panier</a> / Commande</p>
        <h1>Finaliser ma commande</h1>
        <p>Livraison, téléphone et paiement : il ne reste plus qu’une étape.</p>
    </div>
    <ol class="mk3-steps" aria-label="Étapes de la commande"><li class="is-done"><span>✓</span>Panier</li><li class="is-on" aria-current="step"><span>2</span>Livraison et paiement</li><li><span>3</span>Confirmation</li></ol>
</section>

<div class="mk3-cart mk3-checkout">
    <section class="mk3-checkout-form">
        <?php if (!empty($errors['global'])): ?><div class="alert alert-error" role="alert"><?= e($errors['global']) ?></div><?php endif; ?>
        <form method="post" action="index.php?action=commande_valider" class="js-validate js-commande" novalidate
              data-carte-enregistree="0">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <?php require __DIR__ . '/_commande_fields.php'; ?>
            <div class="mk3-checkout-actions">
                <a class="mk3-line" href="index.php?action=panier">← Retour au panier</a>
                <button type="submit" class="mk3-vit-cart"><span><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>Confirmer la commande · <?= e(money($cart['total'])) ?></button>
            </div>
        </form>
    </section>

    <aside class="mk3-summary" aria-label="Récapitulatif">
        <h2>Votre commande</h2>
        <ul class="mk3-recap">
            <?php foreach ($cart['lignes'] as $l): $p = $l['produit']; $img = produitImageUrl($p->getImage()); ?>
                <li>
                    <span class="mk3-recap-img"><?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php endif; ?><i><?= e($l['quantite']) ?></i></span>
                    <span class="mk3-recap-name"><?= e($p->getNom()) ?><small><?= e(money($p->getPrixFinal())) ?> × <?= e($l['quantite']) ?></small></span>
                    <b><?= e(money($l['sous_total'])) ?></b>
                </li>
            <?php endforeach; ?>
        </ul>
        <dl>
            <div><dt>Articles</dt><dd><?= e($nbArticles) ?></dd></div>
            <div class="is-total"><dt>Total</dt><dd><?= e(money($cart['total'])) ?></dd></div>
        </dl>
        <p class="mk3-summary-small">Paiement par carte simulé : seuls le titulaire et les 4 derniers chiffres sont gardés.</p>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
