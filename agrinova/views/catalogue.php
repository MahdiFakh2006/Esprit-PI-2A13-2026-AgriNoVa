<?php
/**
 * views/catalogue.php — catalogue du Marketplace (Front Office).
 * Attend : $result (produits, total, page, pages, q, categorie, sort, prix_min, prix_max), $categories, $canBuy, $csrfToken
 */
$title = 'Marketplace';
$query = ['action' => 'catalogue', 'q' => $result['q'], 'categorie' => $result['categorie'] ?: '',
          'prix_min' => $result['prix_min'], 'prix_max' => $result['prix_max'], 'sort' => $result['sort']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/catalogue.css') ?>">
<section class="fo-hero">
    <div class="fo-hero-in">
        <div class="fo-hero-text">
            <p class="fo-crumb"><a href="index.php">Accueil</a> / Marketplace</p>
            <h1 class="fo-title">Matériel agricole intelligent</h1>
            <p class="fo-lead">Capteurs, drones, stations météo et kits IA, proposés par des vendeurs vérifiés. Achetez-les, ou louez du matériel à la journée.</p>
        </div>
        <nav class="mk-mode" aria-label="Mode d’acquisition">
            <a class="active" href="index.php?action=catalogue">Acheter</a>
            <a href="index.php?action=equipements">Louer</a>
        </nav>
    </div>
</section>

<div class="mk-layout">
    <form method="get" action="index.php" class="mk-side" aria-label="Filtres">
        <input type="hidden" name="action" value="catalogue">
        <input type="hidden" name="sort" value="<?= e($result['sort']) ?>">
        <div class="mk-group">
            <label for="mk-q">Rechercher</label>
            <input type="search" id="mk-q" name="q" value="<?= e($result['q']) ?>" placeholder="Nom, référence…" maxlength="100">
        </div>
        <fieldset class="mk-group">
            <legend>Catégorie</legend>
            <label class="mk-radio"><input type="radio" name="categorie" value="" <?= !$result['categorie'] ? 'checked' : '' ?>> Toutes</label>
            <?php foreach ($categories as $c): ?>
                <label class="mk-radio"><input type="radio" name="categorie" value="<?= e($c->getId()) ?>" <?= $result['categorie'] === $c->getId() ? 'checked' : '' ?>> <?= e($c->getNom()) ?></label>
            <?php endforeach; ?>
        </fieldset>
        <fieldset class="mk-group">
            <legend>Prix (DT)</legend>
            <div class="mk-prix">
                <input type="number" name="prix_min" value="<?= e($result['prix_min']) ?>" placeholder="Min" min="0" step="0.01" aria-label="Prix minimum">
                <input type="number" name="prix_max" value="<?= e($result['prix_max']) ?>" placeholder="Max" min="0" step="0.01" aria-label="Prix maximum">
            </div>
        </fieldset>
        <div class="mk-btns">
            <button type="submit" class="btn btn-dark">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?action=catalogue">Réinitialiser</a>
        </div>
        <?php if (AuthController::hasRole('agriculteur')): ?>
            <div class="mk-advice">
                <b>Besoin d’un conseil ?</b>
                <p>Faites d’abord un diagnostic IA : il identifie la maladie et vous oriente vers le bon matériel.</p>
                <a href="index.php?action=diagnostic">Lancer un diagnostic →</a>
            </div>
        <?php endif; ?>
    </form>

    <section class="mk-main">
        <div class="toolbar mk-toolbar">
            <p class="muted"><b><?= e($result['total']) ?></b> produit(s)</p>
            <div class="mk-toolbar-right">
                <nav class="lang-switch" aria-label="Langue du catalogue">
                    <?php foreach (TraductionController::LANGUES as $code => $libelle): ?>
                        <a class="<?= ($langue ?? 'fr') === $code ? 'actif' : '' ?>" lang="<?= e($code) ?>"
                           href="index.php?<?= e(http_build_query(['action' => 'catalogue', 'lang' => $code] + array_intersect_key($_GET, array_flip(['q', 'categorie', 'sort'])))) ?>"><?= e($libelle) ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php if ($canBuy): ?><a class="btn btn-ghost" href="index.php?action=favoris">♥ Mes favoris</a><?php endif; ?>
                <a class="btn btn-ghost" href="index.php?action=produit_comparer">Comparer deux produits</a>
                <form method="get" action="index.php" class="mk-sort">
                    <?php foreach (['action' => 'catalogue', 'q' => $result['q'], 'categorie' => $result['categorie'] ?: '', 'prix_min' => $result['prix_min'], 'prix_max' => $result['prix_max']] as $k => $v): ?>
                        <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
                    <?php endforeach; ?>
                    <label for="mk-sort">Trier par</label>
                    <select id="mk-sort" name="sort">
                        <option value="recent" <?= $result['sort'] === 'recent' ? 'selected' : '' ?>>Nouveautés</option>
                        <option value="prix_asc" <?= $result['sort'] === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="prix_desc" <?= $result['sort'] === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                        <option value="nom" <?= $result['sort'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
                    </select>
                    <button type="submit" class="btn btn-small">OK</button>
                </form>
            </div>
        </div>

        <?php if (!$result['produits']): ?>
            <div class="panel"><p class="empty">Aucun produit ne correspond à votre recherche.</p></div>
        <?php else: ?>
            <section class="product-grid">
                <?php foreach ($result['produits'] as $p): ?>
                    <?php require __DIR__ . '/_produit_card.php'; ?>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
