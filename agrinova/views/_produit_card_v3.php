<?php
/**
 * views/_produit_card_v3.php — carte produit du catalogue, design V3 (M2 d'Eya : mêmes formulaires, nouvelle présentation).
 * Attend : $p (ProduitModel), $canBuy (bool), $csrfToken, $i (rang, pour le petit décalage d'animation) ;
 * facultatif : $favorisIds (int[]), $retourUrl
 * Favori et panier restent de vrais formulaires POST avec jeton CSRF (comme _produit_card.php).
 */
$img = produitImageUrl($p->getImage());
$estFavori = in_array($p->getId(), $favorisIds ?? [], true);
$retourCarte = $retourUrl ?? ('index.php?' . http_build_query(array_intersect_key($_GET,
    array_flip(['action', 'q', 'categorie', 'sort', 'page', 'prix_min', 'prix_max', 'stock']))));
$lien = 'index.php?action=produit_detail&amp;id=' . e($p->getId());
$stockBas = !$p->isEnRupture() && $p->isStockBas();
?>
<article class="mk3-card" id="produit-<?= e($p->getId()) ?>" style="animation-delay:<?= (int) (($i ?? 0) * 60) ?>ms">
    <a class="mk3-card-img<?= $p->isEnRupture() ? ' is-out' : '' ?>" href="<?= $lien ?>" tabindex="-1" aria-hidden="true">
        <?php if ($img !== ''): ?>
            <img src="<?= e($img) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="mk3-noimg">Pas d’image</span>
        <?php endif; ?>
        <?php if ($p->hasPromo()): ?><span class="mk3-promo">−<?= e($p->getPromoPourcentage()) ?> %</span><?php endif; ?>
        <?php if ($p->isEnRupture()): ?><span class="mk3-out">Rupture de stock</span><?php endif; ?>
    </a>
    <?php if ($canBuy): ?>
        <form method="post" action="index.php?action=<?= $estFavori ? 'favori_retirer' : 'favori_ajouter' ?>" class="mk3-fav-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_produit" value="<?= e($p->getId()) ?>">
            <input type="hidden" name="retour" value="<?= e($retourCarte . '#produit-' . $p->getId()) ?>">
            <button type="submit" class="mk3-fav<?= $estFavori ? ' actif' : '' ?>" aria-pressed="<?= $estFavori ? 'true' : 'false' ?>"
                    aria-label="<?= e(($estFavori ? 'Retirer des favoris : ' : 'Ajouter aux favoris : ') . $p->getNom()) ?>">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="<?= $estFavori ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/></svg>
            </button>
        </form>
    <?php endif; ?>
    <div class="mk3-card-body">
        <div class="mk3-card-meta">
            <span class="mk3-cat"><?= e($p->getCategorieNom()) ?></span>
            <span class="mk3-note"><?= $p->getNbAvis() > 0
                ? '★ ' . e(number_format($p->getNoteMoyenne(), 1, ',', '')) . ' (' . e($p->getNbAvis()) . ')'
                : '<span class="is-none">Aucun avis</span>' ?></span>
        </div>
        <h3><a href="<?= $lien ?>"><?= e($p->getNom()) ?></a></h3>
        <?php if ($p->getVendeurNom() !== ''): ?><span class="mk3-vendeur">par <?= e($p->getVendeurNom()) ?></span><?php endif; ?>
        <div class="mk3-card-foot">
            <div class="mk3-price">
                <?php if ($p->hasPromo()): ?><s><?= e(money($p->getPrix())) ?></s><?php endif; ?>
                <b><?= e(money($p->getPrixFinal())) ?></b>
                <span class="mk3-stock <?= $p->isEnRupture() ? 'is-out' : ($stockBas ? 'is-low' : '') ?>">
                    <?= $p->isEnRupture() ? 'Indisponible' : ($stockBas ? 'Plus que ' . e($p->getStock()) . ' en stock' : e($p->getStock()) . ' en stock') ?>
                </span>
            </div>
            <?php if ($canBuy && !$p->isEnRupture()): ?>
                <form method="post" action="index.php?action=panier_ajouter" class="mk3-add-form">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($p->getId()) ?>">
                    <input type="hidden" name="quantite" value="1">
                    <button type="submit" class="mk3-add" aria-label="<?= e('Ajouter au panier : ' . $p->getNom()) ?>">
                        <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 6h15l-1.5 9h-12zM6 6 5 3H2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM18 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2z"/></svg>Ajouter
                    </button>
                </form>
            <?php elseif (!$canBuy): ?>
                <a class="mk3-add is-ghost" href="<?= $lien ?>">Voir</a>
            <?php endif; ?>
        </div>
    </div>
</article>
