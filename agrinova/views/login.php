<?php
/**
 * views/login.php — connexion (design V2 « Oliveraie »).
 * Attend : $errors (array), $oldEmail (string), $csrfToken (string)
 * Si la connexion biométrique est activée, le contrôleur envoie ensuite vers face_login (visage + geste secret).
 */
$bodyClass = 'auth';
$title = 'Connexion';
require_once __DIR__ . '/_auth_scene.php';
$errors = $errors ?? [];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/auth.css') ?>">

<div class="auth2">
    <?= authScene('Pensé pour les agriculteurs tunisiens', 'Du champ au marché,', 'en un seul geste.',
        '<p class="auth2-lead">Diagnostic de vos cultures par IA, marketplace, location de matériel et parrainage d’oliviers : tout votre métier au même endroit.</p>'
        . '<ul class="auth2-chips">'
        . '<li>' . authIcon('leaf') . 'Diagnostic IA</li>'
        . '<li>' . authIcon('cart') . 'Marketplace</li>'
        . '<li>' . authIcon('tractor') . 'Location de matériel</li>'
        . '<li>' . authIcon('tree') . 'Oliviers parrainés</li>'
        . '</ul>') ?>

    <div class="auth2-main">
        <div class="auth2-form-wrap">
            <div>
                <h1 class="auth2-title">Bon retour !</h1>
                <p class="auth2-sub">Connectez-vous pour retrouver votre exploitation.</p>
            </div>

            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['global']) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php?action=login" class="js-validate auth2-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <div class="field">
                    <label for="email">Adresse e-mail</label>
                    <div class="auth2-input-wrap">
                        <span class="auth2-ico"><?= authIcon('mail') ?></span>
                        <input type="email" id="email" name="email" value="<?= e($oldEmail) ?>"
                               class="auth2-input has-ico <?= invalid($errors, 'email') ?>"
                               data-rules="required|email" autocomplete="email" maxlength="150" placeholder="vous@exemple.com">
                    </div>
                    <?= fieldError($errors, 'email') ?>
                </div>

                <div class="field">
                    <div class="auth2-labelrow">
                        <label for="mot_de_passe">Mot de passe</label>
                        <a href="index.php?action=mot_de_passe_oublie">Mot de passe oublié ?</a>
                    </div>
                    <div class="auth2-input-wrap">
                        <span class="auth2-ico"><?= authIcon('lock') ?></span>
                        <input type="password" id="mot_de_passe" name="mot_de_passe"
                               class="auth2-input has-ico has-eye <?= invalid($errors, 'mot_de_passe') ?>"
                               data-rules="required" autocomplete="current-password" placeholder="Votre mot de passe">
                        <?= authEye('mot_de_passe') ?>
                    </div>
                    <?= fieldError($errors, 'mot_de_passe') ?>
                </div>

                <button type="submit" class="auth2-cta">Se connecter <?= authIcon('arrow') ?></button>
            </form>

            <p class="auth2-note"><?= authIcon('face') ?>
                <span><b>Connexion par le visage activée ?</b> Après votre mot de passe, on vous demandera votre visage et votre geste secret.</span></p>

            <p class="auth2-switch">Pas encore de compte ? <a href="index.php?action=register">Créer un compte</a></p>
        </div>
    </div>
</div>

<script src="<?= asset('assets/js/auth.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
