<?php
/**
 * views/produit_detail.php — fiche détaillée d'un produit (Front Office), design V3.
 * Module M2 (Eya) : mêmes données et mêmes formulaires (panier, favoris, avis, langues, comparer) ; seule la présentation change.
 * Attend : $produit (ProduitModel), $canBuy (bool), $csrfToken
 *          M2 avancé : $avisData, $commandesEligibles (avis, via _avis_section.php), $favorisIds, $langue
 */
$title = $produit->getNom();
$img = produitImageUrl($produit->getImage());
$estFavori = in_array($produit->getId(), $favorisIds ?? [], true);
$dir = TraductionController::direction($langue ?? 'fr');
$maxQte = (int) min(99, max(1, $produit->getStock()));
$stockBas = !$produit->isEnRupture() && $produit->isStockBas();
$ic = fn(string $d, int $t = 20): string => '<svg width="' . $t . '" height="' . $t . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
$IC = [
    'retour' => 'M15 5l-7 7 7 7',
    'panier' => 'M6 6h15l-1.5 9h-12zM6 6 5 3H2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM18 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
    'coeur'  => 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z',
    'compar' => 'M16 3h5v5M8 21H3v-5M21 3l-7 7M3 21l7-7',
    'colis'  => 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
    'pdf'    => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 15h6M9 18h4',
    'carte'  => 'M2 7a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v10a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2zM2 10h20M6 15h4',
    'vendeur'=> 'M3 9l1-5h16l1 5M3 9h18M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M5 12v8h14v-8',
];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/catalogue.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/avance.css') ?>"><?php /* étoiles et barres des avis (M2) */ ?>
<link rel="stylesheet" href="<?= asset('assets/css/marketplace.css') ?>">

<nav class="mk3-topnav" aria-label="Fil d’Ariane">
    <a class="mk3-back" href="index.php?action=catalogue"><?= $ic($IC['retour'], 16) ?>Retour au catalogue</a>
    <nav class="mk3-lang" aria-label="Langue de la fiche">
        <?php foreach (TraductionController::LANGUES as $code => $libelle): ?>
            <a class="<?= ($langue ?? 'fr') === $code ? 'actif' : '' ?>" <?= ($langue ?? 'fr') === $code ? 'aria-current="true"' : '' ?> lang="<?= e($code) ?>"
               href="index.php?action=produit_detail&amp;id=<?= e($produit->getId()) ?>&amp;lang=<?= e($code) ?>"><?= e($libelle) ?></a>
        <?php endforeach; ?>
    </nav>
</nav>

<section class="mk3-pd">
    <div class="mk3-pd-media">
        <div class="mk3-pd-glow" aria-hidden="true"></div>
        <?php if ($img !== ''): ?>
            <img src="<?= e($img) ?>" alt="<?= e($produit->getNom()) ?>">
        <?php else: ?>
            <span class="mk3-vit-nophoto"><b><?= e(mb_strtoupper(mb_substr($produit->getNom(), 0, 1))) ?></b>Photo bientôt disponible</span>
        <?php endif; ?>
        <?php if ($produit->hasPromo()): ?><span class="mk3-promo mk3-pd-promo">−<?= e($produit->getPromoPourcentage()) ?> %</span><?php endif; ?>
    </div>

    <div class="mk3-pd-info">
        <span class="mk3-cat"><?= e($produit->getCategorieNom()) ?></span>
        <h1 dir="<?= e($dir) ?>"><?= e($produit->getNom()) ?></h1>
        <div class="mk3-pd-meta">
            <a href="#avis" class="mk3-pd-note"><?= noteMoyenneHtml($produit) ?></a>
            <?php if ($produit->getVendeurNom() !== ''): ?><span class="mk3-pd-by"><?= $ic($IC['vendeur'], 16) ?>par <?= e($produit->getVendeurNom()) ?></span><?php endif; ?>
        </div>

        <div class="mk3-pd-price">
            <b><?= e(money($produit->getPrixFinal())) ?></b>
            <?php if ($produit->hasPromo()): ?>
                <s><?= e(money($produit->getPrix())) ?></s>
                <span class="mk3-vit-promo">−<?= e($produit->getPromoPourcentage()) ?> %</span>
            <?php endif; ?>
        </div>
        <?php if ($produit->hasPromo() && $produit->getPromoDateFin() !== ''): ?>
            <p class="mk3-pd-promofin">Promotion valable jusqu’au <?= e(dateFr($produit->getPromoDateFin())) ?></p>
        <?php endif; ?>

        <p class="mk3-pd-stock <?= $produit->isEnRupture() ? 'is-out' : ($stockBas ? 'is-low' : '') ?>"><span aria-hidden="true"></span>
            <?= $produit->isEnRupture() ? 'Rupture de stock' : ($stockBas ? 'Plus que ' . e($produit->getStock()) . ' en stock' : e($produit->getStock()) . ' en stock') ?></p>

        <div class="mk3-pd-desc" dir="<?= e($dir) ?>"><?= nl2br(e($produit->getDescription() !== '' ? $produit->getDescription() : 'Aucune description.')) ?></div>

        <?php if ($canBuy && !$produit->isEnRupture()): ?>
            <form method="post" action="index.php?action=panier_ajouter" class="js-validate mk3-pd-buy" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($produit->getId()) ?>">
                <div class="field mk3-qty-field">
                    <label for="quantite">Quantité</label>
                    <div class="mk3-qty" data-qty>
                        <button type="button" data-qty-step="-1" aria-label="Retirer un" hidden>−</button>
                        <input type="number" id="quantite" name="quantite" value="1" min="1" max="<?= e($maxQte) ?>"
                               data-rules="required|integer|min:1|max:<?= e($maxQte) ?>" inputmode="numeric">
                        <button type="button" data-qty-step="1" aria-label="Ajouter un" hidden>+</button>
                    </div>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="mk3-vit-cart mk3-pd-cart"><span><?= $ic($IC['panier'], 19) ?></span>Ajouter au panier</button>
            </form>
        <?php endif; ?>

        <div class="mk3-pd-actions">
            <?php if ($canBuy): ?>
                <form method="post" action="index.php?action=<?= $estFavori ? 'favori_retirer' : 'favori_ajouter' ?>">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_produit" value="<?= e($produit->getId()) ?>">
                    <input type="hidden" name="retour" value="index.php?action=produit_detail&amp;id=<?= e($produit->getId()) ?>">
                    <button type="submit" class="mk3-line<?= $estFavori ? ' is-fav' : '' ?>" aria-pressed="<?= $estFavori ? 'true' : 'false' ?>">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="<?= $estFavori ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $IC['coeur'] ?>"/></svg>
                        <?= $estFavori ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>
                    </button>
                </form>
            <?php endif; ?>
            <a class="mk3-line" href="index.php?action=produit_comparer&amp;a=<?= e($produit->getId()) ?>"><?= $ic($IC['compar'], 16) ?>Comparer avec un autre produit</a>
        </div>

        <ul class="mk3-pd-perks">
            <li><span><?= $ic($IC['carte']) ?></span><div><b>Paiement au choix</b><small>Espèces à la livraison ou carte bancaire</small></div></li>
            <li><span><?= $ic($IC['pdf']) ?></span><div><b>Facture PDF</b><small>Dans votre espace, avec chaque commande</small></div></li>
            <li><span><?= $ic($IC['colis']) ?></span><div><b>Suivi de commande</b><small>Statut mis à jour à chaque étape</small></div></li>
        </ul>
    </div>
</section>

<div class="mk3-avis">
    <?php require __DIR__ . '/_avis_section.php'; /* M2 (Eya) : avis et notes du produit */ ?>
</div>

<script src="<?= asset('assets/js/marketplace.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
