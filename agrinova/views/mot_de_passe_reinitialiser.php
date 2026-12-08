<?php
/**
 * views/mot_de_passe_reinitialiser.php — M1 : saisie du code reçu et du nouveau mot de passe.
 * Attend : $resetEmail (string), $errors (array), $csrfToken (string)
 */
$bodyClass = 'auth';
$title = 'Nouveau mot de passe';
ob_start();
?>
<section class="auth-card">
    <h1>Choisissez un nouveau mot de passe</h1>
    <p class="muted">Saisissez le code envoyé à <b><?= maskEmail($resetEmail) ?></b>, puis votre nouveau mot de passe.</p>

    <?php if (!empty($errors['global'])): ?>
        <div class="alert alert-error"><?= e($errors['global']) ?></div>
    <?php endif; ?>

    <form method="post" action="index.php?action=mot_de_passe_reinitialiser" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <div class="field">
            <label for="code">Code reçu par e-mail</label>
            <input type="text" id="code" name="code" class="<?= invalid($errors, 'code') ?>"
                   data-rules="required|integer|minlen:6|maxlen:6" inputmode="numeric" maxlength="6"
                   autocomplete="one-time-code" placeholder="123456">
            <?= fieldError($errors, 'code') ?>
        </div>
        <div class="field">
            <label for="mot_de_passe">Nouveau mot de passe</label>
            <input type="password" id="mot_de_passe" name="mot_de_passe" class="<?= invalid($errors, 'mot_de_passe') ?>"
                   data-rules="required|password" autocomplete="new-password">
            <small class="hint">8 caractères minimum, avec une majuscule, une minuscule et un chiffre.</small>
            <?= fieldError($errors, 'mot_de_passe') ?>
        </div>
        <div class="field">
            <label for="confirmation">Confirmer le mot de passe</label>
            <input type="password" id="confirmation" name="confirmation" class="<?= invalid($errors, 'confirmation') ?>"
                   data-rules="required|match:mot_de_passe" autocomplete="new-password">
            <?= fieldError($errors, 'confirmation') ?>
        </div>
        <button type="submit" class="btn btn-primary btn-block">Enregistrer le nouveau mot de passe</button>
    </form>
    <p class="auth-switch">Pas de code ? <a href="index.php?action=mot_de_passe_oublie">Demander un nouveau code</a></p>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
