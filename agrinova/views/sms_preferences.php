<?php
/**
 * views/sms_preferences.php — [AgriNoVa+] préférences SMS du client (Front Office) : consentement aux promotions.
 * Attend : $consentement (bool), $telephoneMasque (string), $historique (SMSModel[]), $csrfToken
 */
$title = 'Préférences SMS';
ob_start();
?>
<link rel="stylesheet" href="assets/css/metiers.css">
<p><a href="index.php?action=mes_commandes">← Mes commandes</a></p>
<section class="hero"><h1>Préférences SMS</h1>
    <p class="muted">Numéro de votre compte : <b><?= e($telephoneMasque) ?></b> (modifiable dans « Mon profil »).</p></section>

<section class="panel form-panel">
    <h2>Notifications de commande</h2>
    <p>Vous recevez automatiquement un SMS lorsque votre commande est <b>enregistrée</b>, <b>confirmée</b>, <b>expédiée</b>,
        <b>livrée</b> ou <b>annulée</b>. Ces messages sont liés à votre achat et sont envoyés au numéro saisi lors de la commande.</p>

    <h2>Offres promotionnelles</h2>
    <form method="post" action="index.php?action=sms_preferences">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <label class="check">
            <input type="checkbox" name="promo_sms" value="1" <?= $consentement ? 'checked' : '' ?>>
            J’accepte de recevoir par SMS les promotions du Marketplace AgriNoVa (2 à 4 messages par mois maximum).
        </label>
        <p class="hint">Vous pouvez retirer votre accord à tout moment depuis cette page. Sans votre accord, aucun SMS promotionnel ne vous est envoyé.</p>
        <div class="form-actions"><button type="submit" class="btn btn-primary">Enregistrer mes préférences</button></div>
    </form>
</section>

<section class="panel">
    <h2>Mes derniers SMS</h2>
    <?php if (!$historique): ?>
        <p class="muted">Aucun SMS reçu pour le moment.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Date</th><th>Message</th><th>Statut</th></tr></thead>
            <tbody>
            <?php foreach ($historique as $s): ?>
                <tr><td><?= e(date('d/m/Y H:i', strtotime($s->getDateCreation()) ?: time())) ?></td>
                    <td><?= e($s->getMessage()) ?></td>
                    <td><span class="sms-badge sms-<?= e($s->getStatut()) ?>"><?= e(SMSController::statutLabel($s->getStatut())) ?></span></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
