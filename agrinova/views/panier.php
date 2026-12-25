<?php
/**
 * views/panier.php — panier de l'agriculteur (Front Office), design V3.
 * Module M2 (Eya) : mêmes formulaires (modifier, retirer, vider) avec jeton CSRF ; seule la présentation change.
 * Attend : $cart (lignes, total), $csrfToken
 */
$title = 'Mon panier';
$nbArticles = array_sum(array_map(fn($l) => (int) $l['quantite'], $cart['lignes']));
$economie = 0.0;
foreach ($cart['lignes'] as $l) {
    if ($l['produit']->hasPromo()) {
        $economie += ($l['produit']->getPrix() - $l['produit']->getPrixFinal()) * (int) $l['quantite'];
    }
}
$ic = fn(string $d, int $t = 18): string => '<svg width="' . $t . '" height="' . $t . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/catalogue.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/marketplace.css') ?>">

<section class="mk3-head mk3-head-tight">
    <div>
        <p class="mk3-crumb"><a href="index.php?action=catalogue">Marketplace</a> / Panier</p>
        <h1>Mon panier</h1>
        <?php if ($cart['lignes']): ?><p><?= e($nbArticles) ?> article<?= $nbArticles > 1 ? 's' : '' ?> · <?= e(count($cart['lignes'])) ?> produit<?= count($cart['lignes']) > 1 ? 's' : '' ?></p><?php endif; ?>
    </div>
    <?php if ($cart['lignes']): ?><ol class="mk3-steps" aria-label="Étapes de la commande"><li class="is-on" aria-current="step"><span>1</span>Panier</li><li><span>2</span>Livraison et paiement</li><li><span>3</span>Confirmation</li></ol><?php endif; ?>
</section>

<?php if (!$cart['lignes']): ?>
    <div class="mk3-empty mk3-empty-big">
        <span class="mk3-empty-ico"><?= $ic('M6 6h15l-1.5 9h-12zM6 6 5 3H2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM18 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2z', 28) ?></span>
        <b>Votre panier est vide</b>
        <span>Ajoutez des capteurs, des drones ou des kits IA depuis le catalogue.</span>
        <a class="mk3-btn mk3-btn-inline" href="index.php?action=catalogue">Parcourir le catalogue</a>
    </div>
<?php else: ?>
<div class="mk3-cart">
    <section class="mk3-cart-lines" aria-label="Articles du panier">
        <?php foreach ($cart['lignes'] as $l): $p = $l['produit']; $img = produitImageUrl($p->getImage());
            $lien = 'index.php?action=produit_detail&amp;id=' . e($p->getId()); $trop = $l['quantite'] > $p->getStock(); ?>
            <article class="mk3-line-item">
                <a class="mk3-line-img" href="<?= $lien ?>" tabindex="-1" aria-hidden="true">
                    <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="" loading="lazy"><?php else: ?><b><?= e(mb_strtoupper(mb_substr($p->getNom(), 0, 1))) ?></b><?php endif; ?>
                </a>
                <div class="mk3-line-main">
                    <span class="mk3-cat"><?= e($p->getCategorieNom()) ?></span>
                    <a class="mk3-line-name" href="<?= $lien ?>"><?= e($p->getNom()) ?></a>
                    <span class="mk3-line-unit">
                        <?php if ($p->hasPromo()): ?><s><?= e(money($p->getPrix())) ?></s> <?php endif; ?>
                        <?= e(money($p->getPrixFinal())) ?> / unité
                        <?php if ($p->hasPromo()): ?><span class="mk3-mini-promo">−<?= e($p->getPromoPourcentage()) ?> %</span><?php endif; ?>
                    </span>
                    <?php if ($trop): ?><small class="field-error">Stock disponible : <?= e($p->getStock()) ?></small><?php endif; ?>
                </div>
                <form method="post" action="index.php?action=panier_modifier" class="mk3-line-qty">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($p->getId()) ?>">
                    <label class="mk3-sr" for="qte-<?= e($p->getId()) ?>">Quantité de <?= e($p->getNom()) ?></label>
                    <div class="mk3-qty" data-qty data-qty-auto>
                        <button type="button" data-qty-step="-1" aria-label="Retirer un" hidden>−</button>
                        <input type="number" id="qte-<?= e($p->getId()) ?>" name="quantite" value="<?= e($l['quantite']) ?>" min="0" max="<?= e(min(99, $p->getStock())) ?>" inputmode="numeric">
                        <button type="button" data-qty-step="1" aria-label="Ajouter un" hidden>+</button>
                    </div>
                    <button type="submit" class="btn btn-small mk3-qty-ok">OK</button>
                </form>
                <b class="mk3-line-total"><?= e(money($l['sous_total'])) ?></b>
                <form method="post" action="index.php?action=panier_retirer" class="mk3-line-del">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($p->getId()) ?>">
                    <button type="submit" aria-label="<?= e('Retirer ' . $p->getNom() . ' du panier') ?>" title="Retirer"><?= $ic('M3 6h18M8 6V4h8v2M6 6l1 14h10l1-14M10 11v6M14 11v6') ?></button>
                </form>
            </article>
        <?php endforeach; ?>

        <div class="mk3-cart-foot">
            <a class="mk3-line" href="index.php?action=catalogue"><?= $ic('M15 5l-7 7 7 7', 16) ?>Continuer mes achats</a>
            <form method="post" action="index.php?action=panier_vider" data-confirm="Annuler la commande et vider le panier ?">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="mk3-line mk3-danger">Vider le panier</button>
            </form>
        </div>
    </section>

    <aside class="mk3-summary" aria-label="Récapitulatif">
        <h2>Récapitulatif</h2>
        <dl>
            <div><dt>Articles</dt><dd><?= e($nbArticles) ?></dd></div>
            <?php if ($economie > 0): ?><div class="is-save"><dt>Économie promotions</dt><dd>−<?= e(money($economie)) ?></dd></div><?php endif; ?>
            <div class="is-total"><dt>Total</dt><dd><?= e(money($cart['total'])) ?></dd></div>
        </dl>
        <a class="mk3-vit-cart mk3-summary-cta" href="index.php?action=commande_formulaire"><span><?= $ic('M5 12h14M13 6l6 6-6 6', 19) ?></span>Passer la commande</a>
        <ul class="mk3-summary-notes">
            <li><?= $ic('M2 7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2zM2 10h20', 16) ?>Espèces à la livraison ou carte bancaire</li>
            <li><?= $ic('M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6', 16) ?>Facture PDF dans votre espace</li>
        </ul>
    </aside>
</div>
<?php endif; ?>

<script src="<?= asset('assets/js/marketplace.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
