<?php
/**
 * views/mot_de_passe_oublie.php — M1 : demande d'un code pour réinitialiser son mot de passe.
 * Attend : $errors (array), $old (array), $csrfToken (string)
 */
$bodyClass = 'auth';
$title = 'Mot de passe oublié';
ob_start();
?>
<section class="auth-card">
    <h1>Mot de passe oublié</h1>
    <p class="muted">Saisissez l’adresse de votre compte : vous recevrez un code à 6 chiffres, valable <?= (int) AuthController::CODE_MINUTES ?> minutes.</p>

    <?php if (!empty($errors['global'])): ?>
        <div class="alert alert-error"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?action=mot_de_passe_oublie" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="email">Adresse e-mail</label>
            <input type="email" id="email" name="email" value="<?= e($old['email'] ?? '') ?>" class="<?= invalid($errors, 'email') ?>"
                   data-rules="required|email" autocomplete="email" maxlength="150">
            <?= fieldError($errors, 'email') ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Recevoir un code</button>
    </form>
    <p class="auth-switch"><a href="index.php?action=login">← Retour à la connexion</a></p>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
