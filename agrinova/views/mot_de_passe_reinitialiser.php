<?php
/**
 * views/mot_de_passe_reinitialiser.php — M1 : saisie du code reçu et du nouveau mot de passe (design V2).
 * Attend : $resetEmail (string), $errors (array), $csrfToken (string)
 */
$bodyClass = 'auth';
$title = 'Nouveau mot de passe';
require_once __DIR__ . '/_auth_scene.php';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/auth.css') ?>">

<div class="auth2">
    <?= authScene('Accès à votre compte', 'Un nouveau départ,', 'en toute sécurité.',
        '<p class="auth2-lead">Choisissez un mot de passe que vous n’utilisez nulle part ailleurs.</p>') ?>

    <div class="auth2-main">
        <div class="auth2-form-wrap">
            <div>
                <h1 class="auth2-title">Nouveau mot de passe</h1>
                <p class="auth2-sub">Saisissez le code envoyé à <b><?= maskEmail($resetEmail) ?></b>, puis votre nouveau mot de passe.</p>
            </div>

            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['global']) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php?action=mot_de_passe_reinitialiser" class="js-validate auth2-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="field">
                    <label for="code">Code reçu par e-mail</label>
                    <input type="text" id="code" name="code" class="auth2-input auth2-code <?= invalid($errors, 'code') ?>"
                           data-rules="required|integer|minlen:6|maxlen:6" inputmode="numeric" maxlength="6"
                           autocomplete="one-time-code" placeholder="123456">
                    <?= fieldError($errors, 'code') ?>
                </div>
                <div class="field">
                    <label for="mot_de_passe">Nouveau mot de passe</label>
                    <div class="auth2-input-wrap">
                        <input type="password" id="mot_de_passe" name="mot_de_passe"
                               class="auth2-input has-eye <?= invalid($errors, 'mot_de_passe') ?>"
                               data-rules="required|password" autocomplete="new-password" aria-describedby="mdp-aide">
                        <?= authEye('mot_de_passe') ?>
                    </div>
                    <div class="auth2-meter" data-pw-meter="mot_de_passe" data-pw-label="mdp-force" data-score="0" aria-hidden="true" hidden><span></span><span></span><span></span><span></span></div>
                    <span class="auth2-meter-label" id="mdp-force" aria-live="polite"></span>
                    <small class="hint" id="mdp-aide">8 caractères minimum, avec une majuscule, une minuscule et un chiffre.</small>
                    <?= fieldError($errors, 'mot_de_passe') ?>
                </div>
                <div class="field">
                    <label for="confirmation">Confirmer le mot de passe</label>
                    <div class="auth2-input-wrap">
                        <input type="password" id="confirmation" name="confirmation"
                               class="auth2-input has-eye <?= invalid($errors, 'confirmation') ?>"
                               data-rules="required|match:mot_de_passe" autocomplete="new-password">
                        <?= authEye('confirmation') ?>
                    </div>
                    <?= fieldError($errors, 'confirmation') ?>
                </div>
                <button type="submit" class="auth2-cta">Enregistrer le nouveau mot de passe <?= authIcon('arrow') ?></button>
            </form>
            <p class="auth2-switch">Pas de code ? <a href="index.php?action=mot_de_passe_oublie">Demander un nouveau code</a></p>
        </div>
    </div>
</div>

<script src="<?= asset('assets/js/auth.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
