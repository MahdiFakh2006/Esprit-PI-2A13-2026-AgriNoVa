<?php
/**
 * views/_produit_card.php — carte d'un produit (catalogue, favoris).
 * Attend : $p (ProduitModel), $canBuy (bool), $csrfToken ; facultatif : $favorisIds (int[]), $retourUrl
 * M2 avancé : prix promotionnel, note moyenne des avis, bouton favori (♥ / ♡).
 */
$img = produitImageUrl($p->getImage());
$estFavori = in_array($p->getId(), $favorisIds ?? [], true);
$retourCarte = $retourUrl ?? ('index.php?' . http_build_query(array_intersect_key($_GET,
    array_flip(['action', 'q', 'categorie', 'sort', 'page', 'prix_min', 'prix_max', 'stock']))));
?>
<article class="product-card" id="produit-<?= e($p->getId()) ?>">
    <a class="product-img" href="index.php?action=produit_detail&amp;id=<?= e($p->getId()) ?>">
        <?php if ($img !== ''): ?>
            <img src="<?= e($img) ?>" alt="<?= e($p->getNom()) ?>" loading="lazy">
        <?php else: ?>
            <span class="no-img">Pas d’image</span>
        <?php endif; ?>
        <?php if ($p->hasPromo()): ?><span class="promo-ruban">−<?= e($p->getPromoPourcentage()) ?> %</span><?php endif; ?>
    </a>
    <?php if ($canBuy): ?>
        <form method="post" action="index.php?action=<?= $estFavori ? 'favori_retirer' : 'favori_ajouter' ?>" class="fav-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_produit" value="<?= e($p->getId()) ?>">
            <input type="hidden" name="retour" value="<?= e($retourCarte . '#produit-' . $p->getId()) ?>">
            <button type="submit" class="fav-btn <?= $estFavori ? 'actif' : '' ?>"
                    aria-label="<?= $estFavori ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"
                    title="<?= $estFavori ? 'Retirer des favoris' : 'Ajouter aux favoris' ?>"><?= $estFavori ? '♥' : '♡' ?></button>
        </form>
    <?php endif; ?>
    <div class="product-body">
        <span class="chip"><?= e($p->getCategorieNom()) ?></span>
        <h3><a href="index.php?action=produit_detail&amp;id=<?= e($p->getId()) ?>"><?= e($p->getNom()) ?></a></h3>
        <p class="product-note"><?= noteMoyenneHtml($p) ?></p>
        <p class="price"><?= prixProduitHtml($p) ?></p>
        <?php if ($p->isEnRupture()): ?>
            <p class="stock stock-out">Rupture de stock</p>
        <?php else: ?>
            <p class="stock stock-ok"><?= e($p->getStock()) ?> en stock</p>
        <?php endif; ?>
        <?php if ($canBuy && !$p->isEnRupture()): ?>
            <form method="post" action="index.php?action=panier_ajouter" class="add-cart">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($p->getId()) ?>">
                <input type="hidden" name="quantite" value="1">
                <button type="submit" class="btn btn-primary btn-small">Ajouter au panier</button>
            </form>
        <?php endif; ?>
    </div>
</article>
