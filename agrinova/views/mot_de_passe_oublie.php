<?php
/**
 * views/mot_de_passe_oublie.php — M1 : demande d'un code pour réinitialiser son mot de passe (design V2).
 * Attend : $errors (array), $old (array), $csrfToken (string)
 */
$bodyClass = 'auth';
$title = 'Mot de passe oublié';
require_once __DIR__ . '/_auth_scene.php';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/auth.css') ?>">

<div class="auth2">
    <?= authScene('Accès à votre compte', 'Pas de panique,', 'on s’en occupe.',
        '<p class="auth2-lead">Un code à 6 chiffres arrive dans votre boîte mail : vous choisissez ensuite un nouveau mot de passe.</p>') ?>

    <div class="auth2-main">
        <div class="auth2-form-wrap">
            <div>
                <h1 class="auth2-title">Mot de passe oublié</h1>
                <p class="auth2-sub">Saisissez l’adresse de votre compte : vous recevrez un code valable <?= (int) AuthController::CODE_MINUTES ?> minutes.</p>
            </div>

            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['global']) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php?action=mot_de_passe_oublie" class="js-validate auth2-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <div class="auth2-input-wrap">
                        <span class="auth2-ico"><?= authIcon('mail') ?></span>
                        <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>"
                               class="auth2-input has-ico <?= invalid($errors, 'email') ?>"
                               data-rules="required|email" autocomplete="email" maxlength="150" placeholder="vous@exemple.com">
                    </div>
                    <?= fieldError($errors, 'email') ?>
                </div>
                <button type="submit" class="auth2-cta">Recevoir un code <?= authIcon('arrow') ?></button>
            </form>
            <p class="auth2-switch"><a href="index.php?action=login">← Retour à la connexion</a></p>
        </div>
    </div>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
