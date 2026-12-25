<?php
/**
 * views/verify_email.php — inscription, étape 2 sur 3 : code de vérification reçu par e-mail (design V2).
 * Attend : $pendingEmail (string), $errors (array), $csrfToken (string)
 */
$bodyClass = 'auth';
$title = 'Vérifier mon adresse e-mail';
require_once __DIR__ . '/_auth_scene.php';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/auth.css') ?>">

<div class="auth2">
    <?= authScene('Presque terminé', 'Encore une étape,', 'et c’est parti.', authSteps(2)) ?>

    <div class="auth2-main">
        <div class="auth2-form-wrap">
            <div>
                <p class="auth2-kicker">Étape 2 sur 3</p>
                <h1 class="auth2-title">Vérifiez votre e-mail</h1>
                <p class="auth2-sub">
                    Un code à 6 chiffres a été envoyé à <b><?= maskEmail($pendingEmail) ?></b>.
                    Il est valable <?= (int) AuthController::CODE_MINUTES ?> minutes.
                </p>
            </div>

            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['global']) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php?action=verify" class="js-validate auth2-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="field">
                    <label for="code">Code de vérification</label>
                    <input type="text" id="code" name="code" class="auth2-input auth2-code <?= invalid($errors, 'code') ?>"
                           data-rules="required|number" inputmode="numeric" pattern="[0-9]{6}"
                           maxlength="6" autocomplete="one-time-code" placeholder="123456">
                    <?= fieldError($errors, 'code') ?>
                </div>
                <button type="submit" class="auth2-cta">Vérifier et activer mon compte <?= authIcon('arrow') ?></button>
            </form>

            <form method="post" action="index.php?action=verify_resend" class="auth2-resend">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                Rien reçu ? Vérifiez vos spams, puis
                <button type="submit" class="btn btn-small btn-ghost">Renvoyer un code</button>
            </form>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
