<?php
/**
 * views/arbre_detail.php — FRONT OFFICE M7 : fiche d'un olivier + prévision IA de la récolte + parrainage simulé.
 * Attend : $arbre (array), $errors, $old, $csrfToken,
 *          $prevision (OlivierIAController::prevoirRecolte), $montant et $impact (Parrainage, pour $dureeSimu mois),
 *          $invest (Parrainage::calculerInvestissement), $dureeSimu, $dejaParraine
 */
$title = 'Olivier ' . $arbre['variete'];
$peutParrainer = AuthController::hasRole('parrain', 'admin');
$nb = static fn (float $n, int $d = 1): string => number_format($n, $d, ',', ' ');
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/oliviers.css') ?>">
<p><a href="index.php?action=oliviers">← Retour aux oliviers</a></p>

<div class="ol-detail">
    <section class="panel">
        <p class="ol-tags"><span><?= e($arbre['region']) ?></span><span><?= (int) $arbre['age_ans'] ?> ans</span></p>
        <h1 class="ol-detail-titre">Olivier <?= e($arbre['variete']) ?></h1>
        <p class="ol-detail-prix"><b><?= e(money($arbre['prix_annuel'])) ?></b> / an</p>
        <p><?= e($arbre['description'] ?? '') ?: 'Olivier cultivé par un agriculteur de la plateforme.' ?></p>
        <?php
        // Petite carte réelle : position de l'olivier (GPS si l'agriculteur l'a placé, sinon chef-lieu du gouvernorat)
        $gouvArbre = CarteOlivierController::gouvernorat((string) $arbre['region']);
        $posArbre = ($arbre['latitude'] ?? null) !== null
            ? [(float) $arbre['latitude'], (float) $arbre['longitude'], true]
            : ($gouvArbre ? [CarteOlivierController::GOUVERNORATS[$gouvArbre][0], CarteOlivierController::GOUVERNORATS[$gouvArbre][1], false] : null);
        ?>
        <?php if ($posArbre): ?>
            <div class="ol-mini" data-carte-reelle data-maptiler="<?= e(CarteOlivierController::cleMaptiler()) ?>" data-mode="affichage" data-zoom="<?= $posArbre[2] ? 12 : 9 ?>"
                 data-centre="<?= e(json_encode(['lat' => $posArbre[0], 'lon' => $posArbre[1]])) ?>"
                 data-points="<?= e(json_encode([[ 'id' => (int) $arbre['id_arbre'], 'lat' => $posArbre[0], 'lon' => $posArbre[1], 'classe' => 'or',
                     'occupe' => false, 'variete' => $arbre['variete'], 'gouv' => $arbre['region'],
                     'titre' => 'Olivier ' . $arbre['variete'] . ' · ' . $arbre['region'],
                     'details' => $posArbre[2] ? 'Position GPS placée par l’agriculteur' : 'Position approximative : chef-lieu du gouvernorat' ]], JSON_UNESCAPED_UNICODE)) ?>">
                <p class="cr-hors-ligne-msg">Carte indisponible hors ligne · <?= e($arbre['region']) ?></p>
            </div>
            <script src="<?= asset('assets/js/carte-reelle.js') ?>" defer></script>
        <?php endif; ?>
        <h2>Journal de récolte</h2>
        <p class="muted"><?= e($arbre['journal_recolte'] ?? '') ?: 'L’agriculteur n’a encore rien publié.' ?></p>
    </section>

    <!-- M7 outil IA : prévision de la récolte -->
    <section class="ol-prevision" aria-labelledby="ol-prev-titre">
        <p class="ol-eyebrow">Prévision IA · récolte <?= (int) $prevision['annee'] ?></p>
        <h2 id="ol-prev-titre">≈ <?= e($nb($prevision['huile'])) ?> L d’huile</h2>
        <p class="ol-prev-olives"><?= e($nb($prevision['olives'], 0)) ?> kg d’olives
            <small>(entre <?= e($nb($prevision['min'], 0)) ?> et <?= e($nb($prevision['max'], 0)) ?> kg)</small></p>
        <ul class="ol-prev-facteurs">
            <?php foreach ($prevision['facteurs'] as $libelle => $valeur): ?>
                <li><span><?= e($libelle) ?></span><b><?= e($valeur) ?></b></li>
            <?php endforeach; ?>
            <li><span>Rendement en huile</span><b><?= (int) $prevision['rendement'] ?> %</b></li>
        </ul>
        <p>Récolte prévue de <b><?= e($prevision['periode']) ?></b> · <?= e($prevision['alternance']) ?>.</p>
        <?php if ($prevision['calibrage']): ?>
            <p class="ol-prev-appris">Le modèle a appris de la récolte publiée
                (<?= e($nb($prevision['calibrage']['kg'], 0)) ?> kg<?= $prevision['calibrage']['annee'] ? ' en ' . (int) $prevision['calibrage']['annee'] : '' ?>) :
                correction de <?= $prevision['calibrage']['correction'] >= 0 ? '+' : '' ?><?= (int) $prevision['calibrage']['correction'] ?> %.</p>
        <?php endif; ?>
        <p class="ol-prev-conf">Confiance : <b><?= e($prevision['confiance']) ?></b></p>
    </section>
</div>

<?php if ($peutParrainer): ?>
<section class="panel ol-parrainer" id="parrainer">
    <h2>Parrainer cet olivier</h2>
    <?php if ($dejaParraine): ?>
        <p class="muted">Cet olivier a déjà un parrain. Choisissez-en un autre dans la liste.</p>
    <?php else: ?>
    <div class="ol-parrainer-grille">
        <form method="post" action="index.php?action=parrainer" class="js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_arbre" value="<?= (int) $arbre['id_arbre'] ?>">

            <div class="field">
                <label for="date_debut">Date de début</label>
                <input type="date" id="date_debut" name="date_debut" value="<?= old($old, 'date_debut', date('Y-m-d')) ?>"
                       min="<?= e(date('Y-m-d')) ?>" class="<?= invalid($errors, 'date_debut') ?>" data-rules="required|date|futuredate">
                <?= fieldError($errors, 'date_debut') ?>
            </div>

            <div class="field">
                <label for="duree_mois">Durée (1 à 36 mois)</label>
                <input type="number" id="duree_mois" name="duree_mois" min="1" max="36" value="<?= old($old, 'duree_mois', '12') ?>"
                       class="<?= invalid($errors, 'duree_mois') ?>" data-rules="required|integer|min:1|max:36">
                <?= fieldError($errors, 'duree_mois') ?>
                <small class="hint">−5 % à partir de 12 mois, −15 % à partir de 24 mois.</small>
            </div>

            <button type="submit" class="btn btn-primary">Confirmer le parrainage</button>
        </form>

        <!-- Métier avancé : simulation du prix (remise) et de l'impact écologique, mise à jour en direct -->
        <aside class="ol-simu" id="ol-simu" aria-live="polite"
               data-prix="<?= e((string) $arbre['prix_annuel']) ?>" data-age="<?= (int) $arbre['age_ans'] ?>"
               data-huile="<?= e((string) $prevision['huile']) ?>">
            <h3>Votre parrainage</h3>
            <p><span>Prix sans remise</span><b data-simu="brut"><?= e(money($montant['brut'])) ?></b></p>
            <p><span>Remise fidélité</span><b data-simu="remise"><?= (int) $montant['remise_pct'] ?> %</b></p>
            <p class="ol-simu-total"><span>Total à payer</span><b data-simu="net"><?= e(money($montant['net'])) ?></b></p>
            <h3>Votre investissement</h3>
            <div class="field ol-prix-huile">
                <label for="prix_huile">Prix de l’huile au marché (DT / litre)</label>
                <input type="number" id="prix_huile" min="5" max="80" step="0.5" value="<?= e((string) $invest['prix_huile']) ?>">
            </div>
            <p><span>Huile reçue (prévision IA)</span><b data-simu="huile"><?= e($nb($invest['huile'])) ?> L</b></p>
            <p><span>Valeur de cette huile</span><b data-simu="valeur"><?= e(money($invest['valeur'])) ?></b></p>
            <p><span>Votre coût par litre</span><b data-simu="cout_litre"><?= $invest['cout_litre'] !== null ? e(money($invest['cout_litre'])) : '—' ?></b></p>
            <p class="ol-simu-total <?= $invest['rentable'] ? 'ol-gain' : 'ol-perte' ?>" data-simu-bloc="gain">
                <span>Gain (valeur − coût)</span><b data-simu="gain"><?= e(money($invest['gain'])) ?></b></p>
            <p><span>Rendement</span><b data-simu="rendement"><?= e($nb($invest['rendement_pct'])) ?> %</b></p>
            <p><span>Économie par rapport au marché</span><b data-simu="economie"><?= $invest['economie_pct'] !== null ? e($nb($invest['economie_pct'])) . ' %' : '—' ?></b></p>
            <p><span>Rentable si l’huile vaut plus de</span><b data-simu="seuil"><?= $invest['seuil'] !== null ? e(money($invest['seuil'])) . ' / L' : '—' ?></b></p>
            <p><span>Coût couvert après</span><b data-simu="retour"><?= $invest['retour_mois'] !== null ? (int) $invest['retour_mois'] . ' mois' : '—' ?></b></p>
            <h3>Votre impact</h3>
            <p><span>CO₂ absorbé par l’arbre</span><b data-simu="co2"><?= e($nb($impact['co2_kg'])) ?> kg</b></p>
        </aside>
    </div>
    <?php endif; ?>
</section>
<script src="<?= asset('assets/js/parrainage.js') ?>" defer></script>
<?php else: ?>
    <p class="muted">Seuls les comptes « parrain » peuvent parrainer un olivier.</p>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
