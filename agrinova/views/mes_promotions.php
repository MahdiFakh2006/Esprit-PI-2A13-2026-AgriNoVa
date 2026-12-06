<?php
/**
 * views/mes_promotions.php — « Mes promotions » du vendeur (Front Office) : créer une réduction + liste.
 * Attend : $promotions (PromotionModel[]), $produitsVendeur (id => nom), $errors, $old, $csrfToken
 */
$title = 'Mes promotions';
ob_start();
?>
<script src="assets/js/avance.js" defer></script>
<section class="hero"><h1>Mes promotions</h1>
    <p class="muted">Appliquez une réduction de 1 % à 50 % sur un de vos produits pendant une période. Le prix normal revient tout seul à la fin.</p></section>

<section class="panel form-panel">
    <h2>Nouvelle promotion</h2>
    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
    <?php if (!$produitsVendeur): ?>
        <p class="empty">Vous n’avez encore aucun produit. <a href="index.php?action=mes_produit_create">Ajouter un produit</a></p>
    <?php else: ?>
    <form method="post" action="index.php?action=mes_promotions" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="id_produit">Produit</label>
            <select id="id_produit" name="id_produit" class="<?= trim(invalid($errors, 'id_produit')) ?>" data-rules="required">
                <option value="">— Choisir un produit —</option>
                <?php foreach ($produitsVendeur as $id => $nom): ?>
                    <option value="<?= e($id) ?>" <?= (string) $id === (string) ($old['id_produit'] ?? '') ? 'selected' : '' ?>><?= e($nom) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fieldError($errors, 'id_produit') ?>
        </div>
        <div class="form-row">
            <div class="field">
                <label for="pourcentage">Réduction (%)</label>
                <input type="number" id="pourcentage" name="pourcentage" min="1" max="50" step="1" value="<?= old($old, 'pourcentage') ?>"
                       class="<?= trim(invalid($errors, 'pourcentage')) ?>" data-rules="required|integer|min:1|max:50" placeholder="1 à 50">
                <?= fieldError($errors, 'pourcentage') ?>
            </div>
            <div class="field">
                <label for="date_debut">Date de début</label>
                <input type="date" id="date_debut" name="date_debut" min="<?= e(date('Y-m-d')) ?>" value="<?= old($old, 'date_debut') ?>"
                       class="<?= trim(invalid($errors, 'date_debut')) ?>" data-rules="required|date|futuredate">
                <?= fieldError($errors, 'date_debut') ?>
            </div>
            <div class="field">
                <label for="date_fin">Date de fin (incluse)</label>
                <input type="date" id="date_fin" name="date_fin" min="<?= e(date('Y-m-d')) ?>" value="<?= old($old, 'date_fin') ?>"
                       class="<?= trim(invalid($errors, 'date_fin')) ?>" data-rules="required|date">
                <?= fieldError($errors, 'date_fin') ?>
            </div>
        </div>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer la promotion</button></div>
    </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Mes promotions</h2>
    <table class="table">
        <thead><tr><th>Produit</th><th>Réduction</th><th>Prix normal → promo</th><th>Période</th><th>Statut</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$promotions): ?>
            <tr><td colspan="6" class="empty">Aucune promotion pour le moment.</td></tr>
        <?php endif; ?>
        <?php foreach ($promotions as $pr): ?>
            <tr>
                <td><a href="index.php?action=produit_detail&amp;id=<?= e($pr->getIdProduit()) ?>"><b><?= e($pr->getProduitNom()) ?></b></a></td>
                <td><span class="promo-badge">−<?= e($pr->getPourcentage()) ?> %</span></td>
                <td><span class="price-old"><?= e(money($pr->getPrixNormal())) ?></span> <b><?= e(money($pr->getPrixPromo())) ?></b></td>
                <td>Du <?= e(dateFr($pr->getDateDebut())) ?> au <?= e(dateFr($pr->getDateFin())) ?></td>
                <td><span class="promo-status promo-<?= e($pr->getStatut()) ?>"><?= e(promoStatutLabel($pr->getStatut())) ?></span></td>
                <td class="actions">
                    <form method="post" action="index.php?action=mes_promotion_delete" class="inline"
                          data-confirm="Supprimer cette promotion ? Le produit reprendra son prix normal.">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($pr->getId()) ?>">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
