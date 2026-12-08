<?php
/**
 * views/_avis_section.php — avis et notes d'un produit + formulaire pour noter (fragment inclus par produit_detail.php).
 * Attend : $produit (ProduitModel), $avisData (avis, moyenne, total, repartition),
 *          $commandesEligibles (commandes reçues sans avis), $canBuy (true pour un agriculteur), $csrfToken
 */
?>
<section class="panel avis" id="avis">
    <div class="panel-head"><h2>Avis des clients</h2></div>

    <?php if ($avisData['total'] === 0): ?>
        <p class="muted">Aucun avis pour le moment.</p>
    <?php else: ?>
        <div class="avis-summary">
            <div>
                <strong class="avis-moyenne"><?= e(number_format($avisData['moyenne'], 1, ',', '')) ?></strong> / 5<br>
                <?= etoilesHtml($avisData['moyenne']) ?><br>
                <small class="muted"><?= e($avisData['total']) ?> avis</small>
            </div>
            <div class="avis-bars">
                <?php foreach ($avisData['repartition'] as $etoiles => $nb): ?>
                    <div class="avis-bar">
                        <span><?= e($etoiles) ?> ★</span>
                        <span class="avis-bar-track"><span class="avis-bar-fill" style="width: <?= (int) round($nb / $avisData['total'] * 100) ?>%"></span></span>
                        <span><?= e($nb) ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <ul class="avis-list">
            <?php foreach ($avisData['avis'] as $a): ?>
                <li class="avis-item">
                    <div class="avis-meta">
                        <?= etoilesHtml((float) $a->getNote()) ?>
                        <b><?= e($a->getAuteurNom()) ?></b>
                        <small class="muted"><?= e(dateFr($a->getDateAvis())) ?></small>
                    </div>
                    <?php if ($a->getCommentaire() !== ''): ?>
                        <p class="avis-comment"><?= e($a->getCommentaire()) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <?php if ($canBuy): ?>
        <?php if ($commandesEligibles): ?>
            <form method="post" action="index.php?action=avis_ajouter" class="avis-form js-validate" novalidate>
                <h3>Donner mon avis</h3>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_produit" value="<?= e($produit->getId()) ?>">
                <?php
                // Commande à noter : on la présélectionne si elle est passée dans l'adresse (?commande=...)
                $choisie = (int) ($_GET['commande'] ?? 0);
                ?>
                <?php if (count($commandesEligibles) === 1): ?>
                    <input type="hidden" name="id_commande" value="<?= e($commandesEligibles[0]['id_commande']) ?>">
                <?php else: ?>
                    <div class="field">
                        <label for="id_commande">Commande concernée</label>
                        <select id="id_commande" name="id_commande" data-rules="required">
                            <?php foreach ($commandesEligibles as $c): ?>
                                <option value="<?= e($c['id_commande']) ?>" <?= (int) $c['id_commande'] === $choisie ? 'selected' : '' ?>>
                                    Commande n° <?= e($c['id_commande']) ?> du <?= e(dateFr((string) $c['date_commande'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    </div>
                <?php endif; ?>
                <div class="field">
                    <label for="note">Votre note</label>
                    <select id="note" name="note" data-rules="required|integer|min:1|max:5">
                        <option value="">— Choisir —</option>
                        <option value="5">★★★★★ — Excellent</option>
                        <option value="4">★★★★☆ — Très bien</option>
                        <option value="3">★★★☆☆ — Correct</option>
                        <option value="2">★★☆☆☆ — Décevant</option>
                        <option value="1">★☆☆☆☆ — Mauvais</option>
                    </select>
                    <small class="field-error"></small>
                </div>
                <div class="field">
                    <label for="commentaire">Commentaire (facultatif)</label>
                    <textarea id="commentaire" name="commentaire" maxlength="<?= e(AvisController::MAX_COMMENTAIRE) ?>"
                              data-rules="maxlen:<?= e(AvisController::MAX_COMMENTAIRE) ?>"></textarea>
                    <small class="field-error"></small>
                </div>
                <button type="submit" class="btn btn-primary">Publier mon avis</button>
            </form>
        <?php else: ?>
            <p class="muted small">Vous pourrez donner votre avis une fois ce produit reçu (commande confirmée), à raison d’un avis par commande.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
