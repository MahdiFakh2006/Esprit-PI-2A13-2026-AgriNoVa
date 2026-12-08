<?php
/**
 * views/admin_sms.php — [AgriNoVa+] historique des notifications SMS (Back Office).
 * Attend : $result (sms, total, page, pages, statut, type, q), $stats, $modeSms, $sidMasque, $nbConsentements,
 *          $errorsTest, $oldTest, $errorsPromo, $oldPromo, $csrfToken
 */
$title = 'Notifications SMS';
$active = 'sms';
$query = ['action' => 'admin_sms', 'statut' => $result['statut'], 'type' => $result['type'], 'q' => $result['q']];
$retour = http_build_query($query + ['page' => $result['page']]);
ob_start();
?>
<link rel="stylesheet" href="assets/css/metiers.css">

<div class="mode-banner mode-<?= e($modeSms) ?>">
    <?php if ($modeSms === 'reel'): ?>
        <span><b>Mode RÉEL</b> — les SMS partent via l’API Twilio (compte <?= e($sidMasque) ?>).</span>
    <?php else: ?>
        <span><b>Mode SIMULATION</b> — aucun SMS réel n’est envoyé, tout est enregistré ci-dessous.
        Pour activer l’envoi réel : <code>config/sms_config.php</code> → <code>SMS_MODE = 'reel'</code> + identifiants Twilio.</span>
    <?php endif; ?>
</div>

<section class="kpis">
    <article class="kpi"><p>SMS au total</p><strong><?= e($stats['total'] ?? 0) ?></strong></article>
    <article class="kpi"><p>Envoyés</p><strong><?= e($stats['envoyes'] ?? 0) ?></strong></article>
    <article class="kpi kpi-alert"><p>Échecs</p><strong><?= e($stats['echecs'] ?? 0) ?></strong></article>
    <article class="kpi"><p>Segments facturés</p><strong><?= e($stats['segments'] ?? 0) ?></strong></article>
</section>

<div class="admin-grid">
    <section class="panel">
        <h2>Envoyer un SMS de test</h2>
        <?php if (!empty($errorsTest['global'])): ?><div class="alert alert-error"><?= e($errorsTest['global']) ?></div><?php endif; ?>
        <form method="post" action="index.php?action=admin_sms_test" class="js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="test_tel">Numéro (Tunisie : +216…)</label>
                <input type="text" id="test_tel" name="telephone" value="<?= old($oldTest, 'telephone') ?>" placeholder="+216 22 123 456"
                       class="<?= invalid($errorsTest, 'telephone') ?>" data-rules="required|maxlen:20" maxlength="20">
                <?= fieldError($errorsTest, 'telephone') ?>
            </div>
            <div class="field">
                <label for="test_msg">Message</label>
                <textarea id="test_msg" name="message" rows="2" maxlength="300" class="<?= invalid($errorsTest, 'message') ?>"
                          data-rules="required|minlen:5|maxlen:300"><?= old($oldTest, 'message', 'AgriNoVa : test de notification SMS.') ?></textarea>
                <?= fieldError($errorsTest, 'message') ?>
            </div>
            <button type="submit" class="btn btn-dark">Envoyer le test</button>
        </form>
    </section>

    <section class="panel">
        <h2>Campagne promotionnelle</h2>
        <p class="muted">Envoyée <b>uniquement</b> aux <b><?= e($nbConsentements) ?></b> client(s) ayant accepté les SMS promotionnels.
            La mention de désinscription est ajoutée automatiquement. Un même texte n’est envoyé qu’une fois par jour et par client.</p>
        <?php if (!empty($errorsPromo['global'])): ?><div class="alert alert-error"><?= e($errorsPromo['global']) ?></div><?php endif; ?>
        <form method="post" action="index.php?action=admin_sms_campagne" class="js-validate" novalidate
              data-confirm="Envoyer ce SMS promotionnel à <?= e($nbConsentements) ?> client(s) consentant(s) ?">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <div class="field">
                <label for="promo_msg">Message (<?= SMSController::PROMO_MAX ?> caractères maximum)</label>
                <textarea id="promo_msg" name="message" rows="2" maxlength="<?= SMSController::PROMO_MAX ?>" class="<?= invalid($errorsPromo, 'message') ?>"
                          data-rules="required|minlen:10|maxlen:<?= SMSController::PROMO_MAX ?>"><?= old($oldPromo, 'message') ?></textarea>
                <?= fieldError($errorsPromo, 'message') ?>
            </div>
            <button type="submit" class="btn btn-primary" <?= $nbConsentements === 0 ? 'disabled' : '' ?>>Envoyer la campagne</button>
        </form>
    </section>
</div>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_sms">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Numéro, client, texte ou n° de commande" maxlength="100">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (SMSController::STATUTS as $s): ?>
                <option value="<?= e($s) ?>" <?= $result['statut'] === $s ? 'selected' : '' ?>><?= e(SMSController::statutLabel($s)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="type">
            <option value="">Tous les types</option>
            <?php foreach (SMSController::TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= $result['type'] === $t ? 'selected' : '' ?>><?= e(SMSController::typeLabel($t)) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
        <a class="btn btn-ghost" href="index.php?action=admin_sms">Réinitialiser</a>
    </form>
    <p class="muted"><?= e($result['total']) ?> SMS</p>
</div>

<section class="panel">
    <table class="table sms-table">
        <thead><tr><th>Date</th><th>Destinataire</th><th>Type</th><th>Message</th><th>Statut</th><th>Twilio</th><th class="right">Actions</th></tr></thead>
        <tbody>
        <?php if (!$result['sms']): ?><tr><td colspan="7" class="empty">Aucun SMS enregistré.</td></tr><?php endif; ?>
        <?php foreach ($result['sms'] as $s): ?>
            <tr>
                <td><?= e(date('d/m/Y H:i', strtotime($s->getDateCreation()) ?: time())) ?></td>
                <td><b><?= e($s->getTelephone()) ?></b>
                    <?php if ($s->getDestinataireNom() !== ''): ?><br><small class="muted"><?= e($s->getDestinataireNom()) ?></small><?php endif; ?>
                    <?php if ($s->getIdCommande() !== null): ?><br><small class="muted">Commande #<?= e($s->getIdCommande()) ?></small><?php endif; ?></td>
                <td><?= e(SMSController::typeLabel($s->getType())) ?><br><small class="muted"><?= e($s->getEvenement()) ?></small></td>
                <td class="sms-text"><?= e($s->getMessage()) ?><br>
                    <small class="muted"><?= e($s->getNbSegments()) ?> segment(s) · <?= e($s->getTentatives()) ?> tentative(s)</small></td>
                <td><span class="sms-badge sms-<?= e($s->getStatut()) ?>"><?= e(SMSController::statutLabel($s->getStatut())) ?></span>
                    <?php if ($s->isSimulation()): ?><br><small class="muted">simulation</small><?php endif; ?>
                    <?php if ($s->getMessageErreur() !== ''): ?>
                        <br><small class="sms-err"><?= e(($s->getCodeErreur() !== '' ? '[' . $s->getCodeErreur() . '] ' : '') . $s->getMessageErreur()) ?></small>
                    <?php endif; ?></td>
                <td><small><?= e($s->getStatutTwilio() !== '' ? $s->getStatutTwilio() : '—') ?></small>
                    <?php if ($s->getTwilioSid() !== ''): ?><br><small class="muted mono"><?= e(substr($s->getTwilioSid(), 0, 12)) ?>…</small><?php endif; ?></td>
                <td class="actions">
                    <?php if ($s->isEchec()): ?>
                        <form method="post" action="index.php?action=admin_sms_renvoyer" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($s->getId()) ?>">
                            <input type="hidden" name="retour" value="<?= e($retour) ?>">
                            <button type="submit" class="btn btn-small btn-primary">Renvoyer</button>
                        </form>
                    <?php endif; ?>
                    <?php if (!$s->isSimulation() && $s->getTwilioSid() !== ''): ?>
                        <form method="post" action="index.php?action=admin_sms_actualiser" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($s->getId()) ?>">
                            <input type="hidden" name="retour" value="<?= e($retour) ?>">
                            <button type="submit" class="btn btn-small">Actualiser</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
