<?php
/**
 * views/commande_edit.php — UPDATE : modifier une commande « en attente » (livraison, paiement, quantités).
 * Partagé par l'agriculteur (Front Office) et l'admin (Back Office).
 * Attend : $mode ('agriculteur'|'admin'), $commande (CommandeModel), $old, $errors, $csrfToken
 */
$isAdmin = $mode === 'admin';
$title = 'Modifier la commande n° ' . $commande->getId();
$active = 'commandes';
$layout = $isAdmin ? 'layout_admin.php' : 'layout.php';
$formAction = 'index.php?action=' . ($isAdmin ? 'admin_commande_edit' : 'commande_edit') . '&id=' . $commande->getId();
$listAction = $isAdmin ? 'admin_commandes' : 'mes_commandes';
$carteEnregistree = $commande->getModePaiement() === 'carte' ? $commande->getCarteDerniers4() : '';
ob_start();
?>
<link rel="stylesheet" href="assets/css/commande.css">
<script src="assets/js/commande.js" defer></script>
<section class="panel form-panel">
    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
    <p class="muted">Commande n° <?= e($commande->getId()) ?> · <?= e($commande->getAgriculteurNom()) ?> ·
        <?= e(date('d/m/Y H:i', strtotime($commande->getDateCommande()) ?: time())) ?></p>

    <form method="post" action="<?= e($formAction) ?>" class="js-validate js-commande" novalidate
          data-carte-enregistree="<?= $carteEnregistree !== '' ? '1' : '0' ?>">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <h2>Articles</h2>
        <table class="table">
            <thead><tr><th>Produit</th><th>Prix unitaire</th><th>Quantité</th></tr></thead>
            <tbody>
            <?php foreach ($commande->getLignes() as $l):
                $max = min(CommandeController::MAX_QTY, (int) $l['quantite'] + (int) ($l['stock_dispo'] ?? 0));
                $saisie = (is_array($old['quantites'] ?? null) ? $old['quantites'][$l['id_ligne']] ?? null : null) ?? $l['quantite']; ?>
                <tr>
                    <td><?= e($l['nom_produit']) ?></td>
                    <td><?= e(money($l['prix_unitaire'])) ?></td>
                    <td>
                        <input type="number" name="quantites[<?= e($l['id_ligne']) ?>]" value="<?= e(is_scalar($saisie) ? $saisie : $l['quantite']) ?>"
                               min="0" max="<?= e($max) ?>" step="1" class="narrow">
                        <small class="hint">0 = retirer l’article (max <?= e($max) ?>)</small>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>

        <?php require __DIR__ . '/_commande_fields.php'; ?>

        <div class="form-actions">
            <a class="btn btn-ghost" href="index.php?action=<?= e($listAction) ?>">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer les modifications</button>
        </div>
    </form>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/' . $layout;
