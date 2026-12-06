<?php
/**
 * views/traduction_produit.php — [AgriNoVa+] gestion des traductions des produits.
 * Deux affichages :
 *   - $detail === null : liste des produits avec l'état FR / AR / EN (filtre « non traduits », « à revoir »…) ;
 *   - $detail (array produit + traductions) : consultation, modification, régénération IA, suppression.
 * Partagé par le vendeur (ses produits, Front Office) et l'administrateur (tous les produits, Back Office).
 * Attend : $isAdmin, $csrfToken, et soit $liste, soit $detail + $errors + $old
 */
$active = 'traductions';
$layout = $isAdmin ? 'layout_admin.php' : 'layout.php';
$listAction = 'traductions';
ob_start();
?>
<link rel="stylesheet" href="assets/css/metiers.css">
<?php if ($detail === null): ?>
    <?php $title = 'Traductions des produits';
    $query = ['action' => $listAction, 'etat' => $liste['etat'], 'q' => $liste['q']]; ?>
    <?php if (!$isAdmin): ?><section class="hero"><h1>Traductions de mes produits</h1></section><?php endif; ?>
    <section class="kpis kpis-3">
        <article class="kpi"><p>Produits</p><strong><?= e($liste['total']) ?></strong></article>
        <article class="kpi kpi-alert"><p>Pas encore traduits (3 langues)</p><strong><?= e($liste['nonTraduits']) ?></strong></article>
        <article class="kpi"><p>Langues</p><strong class="kpi-small">🇫🇷 🇹🇳 🇬🇧</strong></article>
    </section>
    <div class="toolbar">
        <form method="get" action="index.php" class="filters">
            <input type="hidden" name="action" value="<?= e($listAction) ?>">
            <input type="search" name="q" value="<?= e($liste['q']) ?>" placeholder="Nom du produit" maxlength="100">
            <select name="etat">
                <option value="">Tous les produits</option>
                <option value="non_traduits" <?= $liste['etat'] === 'non_traduits' ? 'selected' : '' ?>>Non traduits / incomplets</option>
                <option value="a_revoir" <?= $liste['etat'] === 'a_revoir' ? 'selected' : '' ?>>À revoir (original modifié)</option>
                <option value="complets" <?= $liste['etat'] === 'complets' ? 'selected' : '' ?>>Traduits dans les 3 langues</option>
            </select>
            <button type="submit" class="btn btn-dark">Filtrer</button>
            <a class="btn btn-ghost" href="index.php?action=<?= e($listAction) ?>">Réinitialiser</a>
        </form>
    </div>
    <section class="panel">
        <table class="table">
            <thead><tr><th>Produit</th><?php if ($isAdmin): ?><th>Vendeur</th><?php endif; ?><th>FR</th><th>AR</th><th>EN</th><th class="right"></th></tr></thead>
            <tbody>
            <?php if (!$liste['produits']): ?><tr><td colspan="6" class="empty">Aucun produit.</td></tr><?php endif; ?>
            <?php foreach ($liste['produits'] as $p): ?>
                <tr>
                    <td><b><?= e($p['nom']) ?></b>
                        <?php if ((int) $p['nb_a_revoir'] > 0): ?><br><span class="tr-badge tr-revoir">À revoir</span><?php endif; ?></td>
                    <?php if ($isAdmin): ?><td><?= e($p['vendeur_nom']) ?></td><?php endif; ?>
                    <?php foreach (array_keys(TraductionController::LANGUES) as $lang):
                        $s = $p['etats'][$lang] ?? ''; ?>
                        <td><?php if ($s === 'valide'): ?><span class="tr-badge tr-valide">✓ Publiée</span>
                            <?php elseif ($s === 'brouillon'): ?><span class="tr-badge tr-brouillon">Brouillon</span>
                            <?php else: ?><span class="tr-badge tr-absente">✗ Absente</span><?php endif; ?></td>
                    <?php endforeach; ?>
                    <td class="actions"><a class="btn btn-small btn-primary" href="index.php?action=traduction_produit&amp;id=<?= e($p['id_produit']) ?>">Gérer</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
    <?php if ($liste['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $liste['pages']; $i++): ?>
                <a class="<?= $i === $liste['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>

<?php else: ?>
    <?php
    $prod = $detail['produit'];
    $title = 'Traductions : ' . $prod['nom'];
    $trEtats = $detail['traductions'];
    $trHash = $detail['hash'];
    $trErrors = $errors;
    $trProduitId = (int) $prod['id_produit'];
    $trSourceNom = '';
    $trSourceDesc = '';
    $trTexteNom = (string) $prod['nom'];
    $trTexteDesc = (string) $prod['description'];
    $trValeurs = [];
    $trLangueSource = '';
    foreach ($trEtats as $lang => $t) {
        $trValeurs[$lang] = ['nom' => $t->getNom(), 'description' => $t->getDescription(), 'source' => $t->getSource()];
        $trLangueSource = $trLangueSource ?: $t->getLangueSource();
    }
    if (!empty($old['traductions']) && is_array($old['traductions'])) {
        $trValeurs = $old['traductions']; // réaffichage après une erreur de validation
    }
    ?>
    <p><a href="index.php?action=<?= e($listAction) ?>">← Toutes les traductions</a></p>
    <?php if (!$isAdmin): ?><section class="hero"><h1><?= e($title) ?></h1></section><?php endif; ?>

    <section class="panel">
        <h2>Texte original <small class="muted">(jamais modifié par l’IA)</small></h2>
        <p><b><?= e($prod['nom']) ?></b></p>
        <p class="muted"><?= nl2br(e($prod['description'] !== '' ? $prod['description'] : 'Aucune description.')) ?></p>
        <p class="hint">Prix, stock et caractéristiques techniques restent ceux de la fiche produit : seuls le nom et la description sont traduits.</p>
    </section>

    <section class="panel">
        <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
        <form method="post" action="index.php?action=traduction_produit&amp;id=<?= e($trProduitId) ?>" class="js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <?php require __DIR__ . '/_traduction_champs.php'; ?>
            <div class="form-actions">
                <button type="submit" name="publier" value="0" class="btn btn-ghost">Enregistrer (brouillon)</button>
                <button type="submit" name="publier" value="1" class="btn btn-primary">Valider et publier les traductions</button>
            </div>
        </form>
    </section>

    <?php if ($trEtats): ?>
        <section class="panel">
            <h2>Supprimer une traduction</h2>
            <p class="muted">Le catalogue affichera alors le texte original pour cette langue.</p>
            <?php foreach ($trEtats as $lang => $t): ?>
                <form method="post" action="index.php?action=traduction_supprimer" class="inline"
                      data-confirm="Supprimer la traduction <?= e(TraductionController::LANGUES[$lang]) ?> de ce produit ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_produit" value="<?= e($trProduitId) ?>">
                    <input type="hidden" name="langue" value="<?= e($lang) ?>">
                    <button type="submit" class="btn btn-small btn-danger"><?= TraductionController::DRAPEAUX[$lang] ?> Supprimer <?= e(strtoupper($lang)) ?></button>
                </form>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/' . $layout;
