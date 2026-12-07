<?php
/**
 * views/reservation_form.php — FRONT OFFICE (agriculteur) : réserver un équipement (Create) ou modifier sa demande (Update).
 * Attend : $equipement, $editReservation (ReservationModel|null), $old, $errors, $periodes, $prochaineLibre, $csrfToken
 */
$isEdit = $editReservation !== null;
$title = $isEdit ? 'Modifier ma réservation' : 'Réserver un équipement';
$m4Tab = 'mes_reservations';
$formAction = $isEdit
    ? 'index.php?action=reservation_edit&id=' . $editReservation->getId()
    : 'index.php?action=reservation_create&id_equipement=' . $equipement->getId();
$dec = fn(float $n): string => number_format($n, 2, '.', '');
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">
<script src="<?= asset('assets/js/location.js') ?>" defer></script>

<section class="hero">
    <h1><?= e($title) ?></h1>
    <p class="muted"><?= e($equipement->getNom()) ?> · <?= e($equipement->getType()) ?> · <?= e(money($equipement->getTarifJour())) ?> / jour</p>
</section>
<?php require __DIR__ . '/_m4_tabs.php'; ?>

<div class="l-detail">
    <section class="panel form-panel">
        <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

        <form method="post" action="<?= e($formAction) ?>" class="js-validate l-form" novalidate
              data-location data-tarif="<?= e($dec($equipement->getTarifJour())) ?>" data-caution="<?= e($dec($equipement->getCaution())) ?>"
              data-remises="<?= e(ReservationController::remisesPourJs()) ?>" data-max-jours="<?= e(ReservationController::JOURS_MAX) ?>">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_equipement" value="<?= e($equipement->getId()) ?>">

            <div class="grid-2">
                <div class="field">
                    <label for="date_debut">Date de début</label>
                    <input type="date" id="date_debut" name="date_debut" value="<?= old($old, 'date_debut') ?>" min="<?= e(todayDate()) ?>"
                           class="<?= invalid($errors, 'date_debut') ?>" data-rules="required|date|futuredate">
                    <small class="hint">Aujourd’hui ou plus tard.</small>
                    <?= fieldError($errors, 'date_debut') ?>
                </div>
                <div class="field">
                    <label for="date_fin">Date de fin</label>
                    <input type="date" id="date_fin" name="date_fin" value="<?= old($old, 'date_fin') ?>" min="<?= e(todayDate()) ?>"
                           class="<?= invalid($errors, 'date_fin') ?>" data-rules="required|date|notbefore:date_debut">
                    <small class="hint">Égale ou postérieure au début (<?= e(ReservationController::JOURS_MAX) ?> jours maximum).</small>
                    <?= fieldError($errors, 'date_fin') ?>
                </div>
            </div>

            <div class="l-recap" aria-live="polite">
                <table>
                    <tr><td>Durée</td><td id="recap-jours">—</td></tr>
                    <tr><td>Montant avant remise</td><td id="recap-brut">—</td></tr>
                    <tr><td>Remise dégressive</td><td id="recap-remise">—</td></tr>
                    <tr class="l-total"><td>Montant de la location</td><td id="recap-montant">—</td></tr>
                    <tr><td>Caution à prévoir</td><td><?= e(money($equipement->getCaution())) ?></td></tr>
                    <tr><td>Total à prévoir (location + caution)</td><td id="recap-total">—</td></tr>
                </table>
                <p class="l-note">Le montant définitif est recalculé par le serveur. La demande doit être acceptée par le vendeur.</p>
            </div>

            <div class="form-actions">
                <a class="btn btn-ghost" href="index.php?action=<?= $isEdit ? 'mes_reservations' : 'equipement_detail&amp;id=' . e($equipement->getId()) ?>">Annuler</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Enregistrer les modifications' : 'Envoyer la demande' ?></button>
            </div>
        </form>
    </section>

    <section class="panel">
        <h2>Disponibilités</h2>
        <p>Prochaine date libre : <span class="l-free"><?= e(dateFr($prochaineLibre)) ?></span></p>
        <?php require __DIR__ . '/disponibilite.php'; ?>
        <h3>Périodes déjà réservées</h3>
        <?php if (!$periodes): ?>
            <p class="muted">Aucune réservation à venir.</p>
        <?php else: ?>
            <ul class="l-periodes">
                <?php foreach ($periodes as $p): ?>
                    <li><span>Du <?= e(dateFr($p['date_debut'])) ?> au <?= e(dateFr($p['date_fin'])) ?></span><?= reservationBadge($p['statut']) ?></li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <ul class="l-remises">
            <?php foreach (ReservationController::REMISES as $seuil => $pct): ?>
                <li>Dès <?= e($seuil) ?> jours : −<?= e($pct) ?> %</li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
