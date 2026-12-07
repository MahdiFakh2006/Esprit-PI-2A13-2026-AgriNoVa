<?php
/**
 * views/equipement_detail.php — FRONT OFFICE : fiche d'un équipement + calendrier des disponibilités.
 * Attend : $equipement (EquipementModel), $periodes (périodes déjà prises), $prochaineLibre (AAAA-MM-JJ), $csrfToken
 */
$title = $equipement->getNom();
$m4Tab = 'catalogue';
$isAgriculteur = AuthController::hasRole('agriculteur');
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">
<script src="<?= asset('assets/js/location.js') ?>" defer></script>

<section class="hero">
    <h1><?= e($equipement->getNom()) ?></h1>
    <p class="muted"><?= e($equipement->getType()) ?> · proposé par <?= e($equipement->getVendeurNom()) ?></p>
</section>
<?php require __DIR__ . '/_m4_tabs.php'; ?>

<div class="l-detail">
    <section class="panel">
        <?php $photo = equipementPhotoUrl($equipement->getPhoto()); ?>
        <?php if ($photo !== ''): ?>
            <img class="l-detail-photo" src="<?= e($photo) ?>" alt="<?= e($equipement->getNom()) ?>">
        <?php endif; ?>
        <h2>Informations</h2>
        <dl>
            <dt>Type</dt><dd><?= e($equipement->getType()) ?></dd>
            <dt>Tarif journalier</dt><dd><b><?= e(money($equipement->getTarifJour())) ?></b></dd>
            <dt>Caution</dt><dd><?= e(money($equipement->getCaution())) ?></dd>
            <dt>État</dt><dd><?= equipementEtatBadge($equipement->getEtat()) ?></dd>
            <dt>Vendeur</dt><dd><?= e($equipement->getVendeurNom()) ?></dd>
        </dl>

        <h2>Tarif dégressif</h2>
        <ul class="l-remises">
            <?php foreach (ReservationController::REMISES as $seuil => $pct): ?>
                <li>À partir de <?= e($seuil) ?> jours : <b>−<?= e($pct) ?> %</b> sur le montant de la location.</li>
            <?php endforeach; ?>
            <li>Durée maximale : <?= e(ReservationController::JOURS_MAX) ?> jours par réservation.</li>
        </ul>

        <p style="margin-top:1.2em">
            <?php if ($isAgriculteur && $equipement->isDisponible()): ?>
                <a class="btn btn-primary" href="index.php?action=reservation_create&amp;id_equipement=<?= e($equipement->getId()) ?>">Réserver cet équipement</a>
            <?php elseif ($isAgriculteur): ?>
                <span class="muted">Cet équipement n’est pas réservable pour le moment.</span>
            <?php endif; ?>
            <a class="btn btn-ghost" href="index.php?action=equipements">← Retour au catalogue</a>
        </p>
    </section>

    <section class="panel">
        <h2>Disponibilités</h2>
        <?php if ($equipement->isDisponible()): ?>
            <p>Prochaine date libre : <span class="l-free"><?= e(dateFr($prochaineLibre)) ?></span></p>
        <?php else: ?>
            <p class="muted">Équipement indisponible (<?= e(strtolower(EquipementController::ETATS[$equipement->getEtat()] ?? '')) ?>).</p>
        <?php endif; ?>

        <?php require __DIR__ . '/disponibilite.php'; ?>
        <h3>Périodes déjà réservées</h3>
        <?php if (!$periodes): ?>
            <p class="muted">Aucune réservation à venir : toutes les dates sont libres.</p>
        <?php else: ?>
            <ul class="l-periodes">
                <?php foreach ($periodes as $p): ?>
                    <li><span>Du <?= e(dateFr($p['date_debut'])) ?> au <?= e(dateFr($p['date_fin'])) ?></span><?= reservationBadge($p['statut']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
