<?php
/**
 * views/catalogue.php — catalogue du Marketplace (Front Office), design V3 « vitrine encadrée ».
 * Module M2 (Eya) : mêmes données, mêmes filtres et mêmes formulaires ; seule la présentation change.
 * Attend : $result (produits, total, page, pages, q, categorie, sort, prix_min, prix_max), $categories, $canBuy, $csrfToken
 * Facultatif : $favorisIds (int[]), $langue ('fr' | 'ar' | 'en')
 *
 * La vitrine montre tous les produits ($vitrineProduits, 60 au plus ; les promotions d'abord),
 * seulement sur la 1re page sans filtre. Rien n'est inventé : nom, prix, note, stock et vendeur viennent de la base.
 * Sans JavaScript : la vitrine montre le 1er produit, le tri a son bouton « OK ».
 */
$title = 'Marketplace';
$stockFiltre = ($result['stock'] ?? '') === 'dispo' ? 'dispo' : '';
$query = ['action' => 'catalogue', 'q' => $result['q'], 'categorie' => $result['categorie'] ?: '',
          'prix_min' => $result['prix_min'], 'prix_max' => $result['prix_max'], 'sort' => $result['sort'], 'stock' => $stockFiltre];
$favorisIds = $favorisIds ?? [];

// ---------- Vitrine ----------
$filtresActifs = $result['q'] !== '' || $result['categorie'] || $result['prix_min'] !== '' || $result['prix_max'] !== '' || $stockFiltre !== '';
$vitrine = [];
if (!$filtresActifs && (int) $result['page'] === 1) {
    // Tous les produits (fournis par index.php, 60 au plus) : promotions d'abord, puis ceux en stock, puis les plus récents
    $vitrine = array_values($vitrineProduits ?? $result['produits']);
    usort($vitrine, fn(ProduitModel $a, ProduitModel $b) => [(int) $b->hasPromo(), (int) !$b->isEnRupture()] <=> [(int) $a->hasPromo(), (int) !$a->isEnRupture()]);
}
// Couleurs de la vitrine : [fond, encre, texte secondaire]
$teintes = [['#A9CBD9', '#0D2B38', '#2F5466'], ['#DDB97E', '#3A2410', '#6A4423'], ['#B7A7DA', '#2A1E52', '#4A3C7A'],
            ['#8CC4B2', '#0B3328', '#245446'], ['#D69F8E', '#3E1A10', '#6A3424'], ['#B3C68A', '#24320E', '#45552A']];
$motGeant = function (string $nom): string {
    $mot = preg_split('/\s+/u', trim($nom))[0] ?? '';
    return mb_strlen($mot) > 11 ? mb_substr($mot, 0, 11) : $mot;
};
$resume = function (string $texte): string {
    $t = trim(preg_replace('/\s+/u', ' ', strip_tags($texte)));
    return mb_strlen($t) > 150 ? rtrim(mb_substr($t, 0, 147)) . '…' : $t;
};
$hex = fn(string $contenu): string => '<span class="mk3-hex"><svg viewBox="0 0 100 112" aria-hidden="true"><path d="M50 5 L93 30 L93 82 L50 107 L7 82 L7 30 Z"/></svg><span>' . $contenu . '</span></span>';
$ic = fn(string $d, int $t = 20): string => '<svg width="' . $t . '" height="' . $t . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
$IC = [
    'etoile' => 'M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8L12 17.8 5.8 21l1.2-6.8-5-4.9 6.9-1z',
    'colis'  => 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
    'pdf'    => 'M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8zM14 2v6h6M9 15h6M9 18h4',
    'panier' => 'M6 6h15l-1.5 9h-12zM6 6 5 3H2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM18 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
    'coeur'  => 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z',
    'grille' => 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
    'compar' => 'M16 3h5v5M8 21H3v-5M21 3l-7 7M3 21l7-7',
    'photo'  => 'M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3zM12 16a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
];
$retourVitrine = 'index.php?' . http_build_query(['action' => 'catalogue']);
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/catalogue.css') ?>">
<link rel="stylesheet" href="<?= asset('assets/css/marketplace.css') ?>">

<?php if ($vitrine): ?>
<section class="mk3-vitrine" aria-label="Vitrine" style="--bg:<?= e($teintes[0][0]) ?>;--ink:<?= e($teintes[0][1]) ?>;--sub:<?= e($teintes[0][2]) ?>">
    <div class="mk3-vit-glow" aria-hidden="true"></div>
    <?php foreach ($vitrine as $n => $v): [$bg, $ink, $sub] = $teintes[$n % count($teintes)];
        $vFav = in_array($v->getId(), $favorisIds, true);
        $vLien = 'index.php?action=produit_detail&amp;id=' . e($v->getId()); ?>
        <div class="mk3-slide<?= $n === 0 ? ' is-on' : '' ?>" id="vitrine-<?= (int) $n ?>" data-bg="<?= e($bg) ?>" data-ink="<?= e($ink) ?>" data-sub="<?= e($sub) ?>"<?= $n === 0 ? '' : ' hidden' ?>>
            <div class="mk3-giant" aria-hidden="true"><?= e($motGeant($v->getNom())) ?></div>
            <div class="mk3-vit-grid">
                <div class="mk3-vit-left">
                    <div class="mk3-vit-id">
                        <?= $hex('<b>' . sprintf('%02d', $n + 1) . '</b>') ?>
                        <div>
                            <span class="mk3-kick">Vitrine de la semaine</span>
                            <a class="mk3-vit-name" href="<?= $vLien ?>"><?= e($v->getNom()) ?></a>
                            <?php if ($v->getVendeurNom() !== ''): ?><span class="mk3-vit-by">par <?= e($v->getVendeurNom()) ?></span><?php endif; ?>
                        </div>
                    </div>
                    <div class="mk3-vit-info">
                        <?php if ($resume($v->getDescription()) !== ''): ?><p><?= e($resume($v->getDescription())) ?></p><?php endif; ?>
                        <div class="mk3-vit-price">
                            <b><?= e(money($v->getPrixFinal())) ?></b>
                            <?php if ($v->hasPromo()): ?><s><?= e(money($v->getPrix())) ?></s><span class="mk3-vit-promo">−<?= e($v->getPromoPourcentage()) ?> %</span><?php endif; ?>
                        </div>
                        <span class="mk3-vit-stock"><span aria-hidden="true"></span><?= $v->isEnRupture() ? 'Rupture de stock' : e($v->getStock()) . ' en stock' ?></span>
                    </div>
                </div>

                <div class="mk3-vit-center">
                    <span class="mk3-vit-shadow" aria-hidden="true"></span>
                    <a class="mk3-vit-photo" href="<?= $vLien ?>" tabindex="-1" aria-hidden="true">
                        <?php if (produitImageUrl($v->getImage()) !== ''): ?>
                            <img src="<?= e(produitImageUrl($v->getImage())) ?>" alt="" <?= $n === 0 ? '' : 'loading="lazy"' ?>>
                        <?php else: ?>
                            <span class="mk3-vit-nophoto"><b><?= e(mb_strtoupper(mb_substr($v->getNom(), 0, 1))) ?></b>Photo bientôt disponible</span>
                        <?php endif; ?>
                    </a>
                </div>

                <div class="mk3-vit-right">
                    <div class="mk3-vit-specs">
                        <span class="mk3-vit-cat"><?= e($v->getCategorieNom()) ?></span>
                        <div class="mk3-spec"><?= $hex($ic($IC['etoile'])) ?><div><b><?= $v->getNbAvis() > 0 ? e(number_format($v->getNoteMoyenne(), 1, ',', '')) . ' / 5' : 'Nouveau' ?></b><span><?= $v->getNbAvis() > 0 ? e($v->getNbAvis()) . ' avis' : 'Pas encore d’avis' ?></span></div></div>
                        <div class="mk3-spec"><?= $hex($ic($IC['colis'])) ?><div><b><?= $v->isEnRupture() ? 'Épuisé' : e($v->getStock()) . ' pièces' ?></b><span>Disponibles</span></div></div>
                        <div class="mk3-spec"><?= $hex($ic($IC['pdf'])) ?><div><b>Facture PDF</b><span>Avec chaque commande</span></div></div>
                    </div>
                    <div class="mk3-vit-actions">
                        <?php if ($canBuy): ?>
                            <form method="post" action="index.php?action=<?= $vFav ? 'favori_retirer' : 'favori_ajouter' ?>">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id_produit" value="<?= e($v->getId()) ?>">
                                <input type="hidden" name="retour" value="<?= e($retourVitrine) ?>">
                                <button type="submit" class="mk3-vit-fav<?= $vFav ? ' actif' : '' ?>" aria-pressed="<?= $vFav ? 'true' : 'false' ?>">
                                    <span><svg width="18" height="18" viewBox="0 0 24 24" fill="<?= $vFav ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="<?= $IC['coeur'] ?>"/></svg></span>
                                    <?= $vFav ? 'Dans vos favoris' : 'Ajouter aux favoris' ?>
                                </button>
                            </form>
                            <?php if (!$v->isEnRupture()): ?>
                                <form method="post" action="index.php?action=panier_ajouter">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="id" value="<?= e($v->getId()) ?>">
                                    <input type="hidden" name="quantite" value="1">
                                    <button type="submit" class="mk3-vit-cart"><span><?= $ic($IC['panier'], 19) ?></span>Ajouter au panier</button>
                                </form>
                            <?php endif; ?>
                        <?php else: ?>
                            <a class="mk3-vit-cart" href="<?= $vLien ?>"><span><?= $ic('M5 12h14M13 6l6 6-6 6', 19) ?></span>Voir le produit</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    <?php endforeach; ?>

    <?php if (count($vitrine) > 1): ?>
        <div class="mk3-thumbs" role="group" aria-label="Choisir un produit de la vitrine" hidden>
            <button type="button" class="mk3-arrow" data-vit="prev" aria-label="Produit précédent"><?= $ic('M15 5l-7 7 7 7', 18) ?></button>
            <div class="mk3-thumb-row">
                <?php foreach ($vitrine as $n => $v): ?>
                    <button type="button" class="mk3-thumb<?= $n === 0 ? ' is-on' : '' ?>" data-vit="<?= (int) $n ?>" aria-controls="vitrine-<?= (int) $n ?>"
                            aria-pressed="<?= $n === 0 ? 'true' : 'false' ?>" aria-label="<?= e('Voir ' . $v->getNom()) ?>" style="--tbg:<?= e($teintes[$n % count($teintes)][0]) ?>;--tink:<?= e($teintes[$n % count($teintes)][1]) ?>">
                        <span class="mk3-thumb-disc"><?php if (produitImageUrl($v->getImage()) !== ''): ?><img src="<?= e(produitImageUrl($v->getImage())) ?>" alt="" loading="lazy"><?php else: ?><b><?= e(mb_strtoupper(mb_substr($v->getNom(), 0, 1))) ?></b><?php endif; ?></span>
                        <span class="mk3-thumb-lab" aria-hidden="true">Voir</span>
                    </button>
                <?php endforeach; ?>
            </div>
            <button type="button" class="mk3-arrow" data-vit="next" aria-label="Produit suivant"><?= $ic('M9 5l7 7-7 7', 18) ?></button>
            <span class="mk3-counter" aria-live="polite"><b id="mk3-pos">1</b> / <?= count($vitrine) ?></span>
        </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="mk3-head">
    <div>
        <p class="mk3-crumb"><a href="index.php">Accueil</a> / Marketplace</p>
        <h1>Matériel agricole intelligent</h1>
        <p>Capteurs, drones, stations météo et kits IA, proposés par les vendeurs de la plateforme. Achetez-les, ou louez du matériel à la journée.</p>
    </div>
    <nav class="mk3-mode" aria-label="Mode d’acquisition">
        <a aria-current="page" href="index.php?action=catalogue">Acheter</a>
        <a href="index.php?action=equipements">Louer à la journée</a>
    </nav>
</section>

<nav class="mk3-chips" aria-label="Catégories">
    <?php $base = ['action' => 'catalogue', 'q' => $result['q'], 'prix_min' => $result['prix_min'], 'prix_max' => $result['prix_max'], 'sort' => $result['sort'], 'stock' => $stockFiltre]; ?>
    <a class="<?= !$result['categorie'] ? 'is-on' : '' ?>" <?= !$result['categorie'] ? 'aria-current="true"' : '' ?>
       href="index.php?<?= e(http_build_query(array_filter($base, fn($v) => $v !== '' && $v !== null))) ?>"><?= $ic($IC['grille'], 17) ?>Tout</a>
    <?php foreach ($categories as $c): $on = $result['categorie'] === $c->getId(); ?>
        <a class="<?= $on ? 'is-on' : '' ?>" <?= $on ? 'aria-current="true"' : '' ?>
           href="index.php?<?= e(http_build_query(array_filter($base + ['categorie' => $c->getId()], fn($v) => $v !== '' && $v !== null))) ?>"><?= e($c->getNom()) ?></a>
    <?php endforeach; ?>
</nav>

<div class="mk3-layout">
    <aside class="mk3-side" aria-label="Filtres">
        <form method="get" action="index.php" class="mk3-filters">
            <input type="hidden" name="action" value="catalogue">
            <input type="hidden" name="sort" value="<?= e($result['sort']) ?>">
            <?php if ($result['categorie']): ?><input type="hidden" name="categorie" value="<?= e($result['categorie']) ?>"><?php endif; ?>
            <div class="mk3-filters-head"><b>Filtres</b><a href="index.php?action=catalogue">Réinitialiser</a></div>
            <div class="mk3-group">
                <label for="mk-q">Rechercher</label>
                <input class="mk3-inp" type="search" id="mk-q" name="q" value="<?= e($result['q']) ?>" placeholder="Nom, référence…" maxlength="100">
            </div>
            <fieldset class="mk3-group">
                <legend>Prix (DT)</legend>
                <div class="mk3-prix">
                    <input class="mk3-inp" type="number" name="prix_min" value="<?= e($result['prix_min']) ?>" placeholder="Min" min="0" step="0.01" aria-label="Prix minimum">
                    <input class="mk3-inp" type="number" name="prix_max" value="<?= e($result['prix_max']) ?>" placeholder="Max" min="0" step="0.01" aria-label="Prix maximum">
                </div>
            </fieldset>
            <fieldset class="mk3-group">
                <legend>Disponibilité</legend>
                <label class="mk3-check"><input type="checkbox" name="stock" value="dispo" <?= $stockFiltre === 'dispo' ? 'checked' : '' ?>> En stock uniquement</label>
            </fieldset>
            <button type="submit" class="mk3-btn">Filtrer</button>
        </form>
        <?php if (AuthController::hasRole('agriculteur')): ?>
            <div class="mk3-advice">
                <span><?= $ic($IC['photo']) ?></span>
                <b>Besoin d’un conseil ?</b>
                <p>Faites d’abord un diagnostic IA : il identifie la maladie et vous oriente vers le bon matériel.</p>
                <a href="index.php?action=diagnostic">Lancer un diagnostic →</a>
            </div>
        <?php endif; ?>
    </aside>

    <section class="mk3-main">
        <div class="mk3-toolbar">
            <p aria-live="polite"><b><?= e($result['total']) ?></b> produit(s)</p>
            <div class="mk3-tools">
                <nav class="mk3-lang" aria-label="Langue du catalogue">
                    <?php foreach (TraductionController::LANGUES as $code => $libelle): ?>
                        <a class="<?= ($langue ?? 'fr') === $code ? 'actif' : '' ?>" <?= ($langue ?? 'fr') === $code ? 'aria-current="true"' : '' ?> lang="<?= e($code) ?>"
                           href="index.php?<?= e(http_build_query(['action' => 'catalogue', 'lang' => $code] + array_intersect_key($_GET, array_flip(['q', 'categorie', 'sort'])))) ?>"><?= e($libelle) ?></a>
                    <?php endforeach; ?>
                </nav>
                <?php if ($canBuy): ?><a class="mk3-line" href="index.php?action=favoris"><?= $ic($IC['coeur'], 16) ?>Favoris<?php if ($favorisIds): ?> <span class="mk3-count"><?= count($favorisIds) ?></span><?php endif; ?></a><?php endif; ?>
                <a class="mk3-line" href="index.php?action=produit_comparer"><?= $ic($IC['compar'], 16) ?>Comparer</a>
                <form method="get" action="index.php" class="mk3-sort">
                    <?php foreach (['action' => 'catalogue', 'q' => $result['q'], 'categorie' => $result['categorie'] ?: '', 'prix_min' => $result['prix_min'], 'prix_max' => $result['prix_max'], 'stock' => $stockFiltre] as $k => $val): ?>
                        <?php if ($val !== '' && $val !== null): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($val) ?>"><?php endif; ?>
                    <?php endforeach; ?>
                    <label for="mk-sort" class="mk3-sr">Trier par</label>
                    <select id="mk-sort" name="sort" class="mk3-inp">
                        <option value="recent" <?= $result['sort'] === 'recent' ? 'selected' : '' ?>>Trier : nouveautés</option>
                        <option value="prix_asc" <?= $result['sort'] === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
                        <option value="prix_desc" <?= $result['sort'] === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
                        <option value="nom" <?= $result['sort'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
                    </select>
                    <button type="submit" class="btn btn-small mk3-sort-ok">OK</button>
                </form>
            </div>
        </div>

        <?php if (!$result['produits']): ?>
            <div class="mk3-empty"><b>Aucun produit ne correspond</b><span>Essayez une autre catégorie ou un autre mot-clé.</span>
                <a href="index.php?action=catalogue">Voir tous les produits</a></div>
        <?php else: ?>
            <div class="mk3-grid">
                <?php foreach ($result['produits'] as $i => $p): ?>
                    <?php require __DIR__ . '/_produit_card_v3.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($result['pages'] > 1): ?>
            <nav class="mk3-pages" aria-label="Pagination">
                <?php for ($n = 1; $n <= $result['pages']; $n++): ?>
                    <a class="<?= $n === $result['page'] ? 'current' : '' ?>" <?= $n === $result['page'] ? 'aria-current="page"' : '' ?>
                       href="index.php?<?= e(http_build_query(array_filter($query, fn($v) => $v !== '' && $v !== null) + ['page' => $n])) ?>"><?= $n ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>
</div>

<script src="<?= asset('assets/js/marketplace.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
