<?php
/**
 * views/_stock_alertes.php — alerte « stock bas » affichée au VENDEUR (fragment inclus par user_space.php et mes_produits.php).
 * Attend : $alertesStock (ProduitModel[] : produits du vendeur dont le stock est <= 5, les plus urgents d'abord)
 */
if (empty($alertesStock)) {
    return;
}
$seuil = StockController::SEUIL_ALERTE;
$nbRupture = count(array_filter($alertesStock, fn(ProduitModel $p) => $p->isEnRupture()));
?>
<link rel="stylesheet" href="<?= asset('assets/css/stock.css') ?>">
<section class="stock-alert <?= $nbRupture ? 'stock-alert-urgent' : '' ?>" role="alert" aria-labelledby="stock-alert-titre">
    <header class="stock-alert-head">
        <span class="stock-alert-icon" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4M12 17h.01"/></svg>
        </span>
        <div class="stock-alert-text">
            <h2 id="stock-alert-titre">Alerte stock</h2>
            <p><b><?= e(count($alertesStock)) ?></b> produit<?= count($alertesStock) > 1 ? 's' : '' ?> à <?= e($seuil) ?> exemplaires ou moins
                <?php if ($nbRupture): ?>· <b class="stock-txt-rupture"><?= e($nbRupture) ?> en rupture</b><?php endif; ?></p>
        </div>
        <a class="btn btn-small btn-primary stock-alert-cta" href="index.php?action=mes_produits&amp;stock=dispo&amp;sort=stock">Réapprovisionner</a>
    </header>

    <ul class="stock-list">
        <?php foreach ($alertesStock as $a): $img = produitImageUrl($a->getImage()); $pct = (int) round(min($a->getStock(), $seuil) / $seuil * 100); ?>
            <li class="stock-item">
                <span class="stock-thumb">
                    <?php if ($img !== ''): ?><img src="<?= e($img) ?>" alt="" width="44" height="44" loading="lazy"><?php else: ?><span aria-hidden="true">📦</span><?php endif; ?>
                </span>
                <span class="stock-info">
                    <a class="stock-name" href="index.php?action=mes_produit_edit&amp;id=<?= e($a->getId()) ?>"><?= e($a->getNom()) ?></a>
                    <small class="muted"><?= e($a->getCategorieNom()) ?></small>
                </span>
                <span class="stock-level" aria-label="Stock : <?= e($a->getStock()) ?> sur <?= e($seuil) ?>">
                    <span class="stock-gauge"><span class="stock-gauge-fill <?= $a->isEnRupture() ? 'is-out' : ($a->getStock() <= 2 ? 'is-low' : 'is-warn') ?>" style="width: <?= max(4, $pct) ?>%"></span></span>
                    <?php if ($a->isEnRupture()): ?>
                        <span class="stock-badge stock-badge-out">Rupture</span>
                    <?php else: ?>
                        <span class="stock-badge <?= $a->getStock() <= 2 ? 'stock-badge-low' : 'stock-badge-warn' ?>"><?= e($a->getStock()) ?> restant<?= $a->getStock() > 1 ? 's' : '' ?></span>
                    <?php endif; ?>
                </span>
                <a class="btn btn-small btn-ghost stock-edit" href="index.php?action=mes_produit_edit&amp;id=<?= e($a->getId()) ?>">Modifier le stock</a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
