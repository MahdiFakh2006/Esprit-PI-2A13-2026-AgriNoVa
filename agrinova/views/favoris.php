<?php
/**
 * views/favoris.php — « Mes favoris » (Front Office, client). Chaque client ne voit que SA liste.
 * Attend : $favoris (FavorisModel[]), $favorisIds (int[]), $canBuy, $csrfToken
 */
$title = 'Mes favoris';
$retourUrl = 'index.php?action=favoris';
ob_start();
?>
<link rel="stylesheet" href="assets/css/catalogue.css">
<script src="assets/js/favoris.js" defer></script>
<div class="catalogue">
    <section class="hero">
        <h1>♥ Mes favoris</h1>
        <p class="muted">Les produits que vous avez mis de côté pour les retrouver facilement.
            <?php if ($favoris): ?><span class="fav-count">· <?= e(count($favoris)) ?> produit(s)</span><?php endif; ?></p>
    </section>

    <div class="toolbar">
        <a class="btn btn-ghost" href="index.php?action=catalogue">← Retour au catalogue</a>
        <a class="btn btn-ghost" href="index.php?action=panier">Voir mon panier</a>
    </div>

    <?php if (!$favoris): ?>
        <div class="panel fav-empty">
            <p class="fav-empty-icon" aria-hidden="true">♡</p>
            <h2>Votre liste de favoris est vide</h2>
            <p class="muted">Parcourez le catalogue et cliquez sur « Ajouter aux favoris » pour retrouver un produit plus tard.</p>
            <a class="btn btn-primary" href="index.php?action=catalogue">Parcourir le catalogue</a>
        </div>
    <?php else: ?>
        <section class="product-grid">
            <?php foreach ($favoris as $f): $p = $f->getProduit(); ?>
                <?php require __DIR__ . '/_produit_card.php'; ?>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
