<?php
/**
 * views/produit_detail.php — fiche détaillée d'un produit (Front Office).
 * Attend : $produit (ProduitModel), $canBuy (bool), $csrfToken
 *          M2 avancé : $avisData, $commandesEligibles (avis, via _avis_section.php), $favorisIds, $langue
 */
$title = $produit->getNom();
$img = produitImageUrl($produit->getImage());
$estFavori = in_array($produit->getId(), $favorisIds ?? [], true);
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/catalogue.css') ?>">
<p class="detail-nav">
    <a href="index.php?action=catalogue">← Retour au catalogue</a>
    <span class="lang-switch" aria-label="Langue de la fiche">
        <?php foreach (TraductionController::LANGUES as $code => $libelle): ?>
            <a class="<?= ($langue ?? 'fr') === $code ? 'actif' : '' ?>" lang="<?= e($code) ?>"
               href="index.php?action=produit_detail&amp;id=<?= e($produit->getId()) ?>&amp;lang=<?= e($code) ?>"><?= e($libelle) ?></a>
        <?php endforeach; ?>
    </span>
</p>
<section class="panel detail">
    <div class="detail-img">
        <?php if ($img !== ''): ?>
            <img src="<?= e($img) ?>" alt="<?= e($produit->getNom()) ?>">
        <?php else: ?>
            <span class="no-img">Pas d’image</span>
        <?php endif; ?>
    </div>
    <div class="detail-info">
        <span class="chip"><?= e($produit->getCategorieNom()) ?></span>
        <h1 dir="<?= e(TraductionController::direction($langue ?? 'fr')) ?>"><?= e($produit->getNom()) ?></h1>
        <p class="product-note"><?= noteMoyenneHtml($produit) ?></p>
        <p class="price price-big"><?= prixProduitHtml($produit) ?></p>
        <?php if ($produit->hasPromo()): ?>
            <p class="promo-fin">Promotion valable jusqu’au <?= e(dateFr($produit->getPromoDateFin())) ?></p>
        <?php endif; ?>
        <p dir="<?= e(TraductionController::direction($langue ?? 'fr')) ?>"><?= nl2br(e($produit->getDescription() !== '' ? $produit->getDescription() : 'Aucune description.')) ?></p>
        <table class="info">
            <tr><th>Vendeur</th><td><?= e($produit->getVendeurNom()) ?></td></tr>
            <tr><th>Disponibilité</th>
                <td><?= $produit->isEnRupture()
                    ? '<span class="stock stock-out">Rupture de stock</span>'
                    : '<span class="stock stock-ok">' . e($produit->getStock()) . ' en stock</span>' ?></td></tr>
        </table>

        <?php if ($canBuy && !$produit->isEnRupture()): ?>
            <form method="post" action="index.php?action=panier_ajouter" class="js-validate add-cart-big" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($produit->getId()) ?>">
                <div class="field">
                    <label for="quantite">Quantité</label>
                    <input type="number" id="quantite" name="quantite" value="1" min="1" max="<?= e(min(99, $produit->getStock())) ?>"
                           data-rules="required|integer|min:1|max:<?= e(min(99, $produit->getStock())) ?>">
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Ajouter au panier</button>
            </form>
        <?php endif; ?>
        <p class="detail-actions">
            <?php if ($canBuy): ?>
                <form method="post" action="index.php?action=<?= $estFavori ? 'favori_retirer' : 'favori_ajouter' ?>" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_produit" value="<?= e($produit->getId()) ?>">
                    <input type="hidden" name="retour" value="index.php?action=produit_detail&amp;id=<?= e($produit->getId()) ?>">
                    <button type="submit" class="btn btn-ghost"><?= $estFavori ? '♥ Retirer des favoris' : '♡ Ajouter aux favoris' ?></button>
                </form>
            <?php endif; ?>
            <a class="btn btn-ghost" href="index.php?action=produit_comparer&amp;a=<?= e($produit->getId()) ?>">Comparer avec un autre produit</a>
        </p>
    </div>
</section>

<?php require __DIR__ . '/_avis_section.php'; /* M2 (Eya) : avis et notes du produit */ ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
