<?php
/**
 * views/face_login.php — 2e étape de connexion : visage + sourire + geste secret.
 * Attend : $errors, $codeErrors, $attemptsLeft, $gestes, $nbGestes, $csrfToken
 */
$title = 'Vérification biométrique';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/biometrie.css') ?>">

<section class="panel bio" data-bio="login" data-nb-gestes="<?= (int) $nbGestes ?>"
         data-auto="<?= $attemptsLeft > 0 ? '1' : '0' ?>">
    <h2>Vérification biométrique</h2>
    <p class="muted">Mot de passe correct. Dernière étape : montrez-nous que c’est bien vous.</p>

    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

    <?php if ($attemptsLeft > 0): ?>
    <div class="bio-layout">
        <div class="bio-camera">
            <div class="bio-stage">
                <video id="bio-video" playsinline muted></video>
                <canvas id="bio-canvas"></canvas>
                <div class="bio-placeholder" id="bio-placeholder">
                    <button type="button" class="btn btn-primary" id="bio-start">📷 Démarrer la caméra</button>
                </div>
            </div>
            <p class="bio-status" id="bio-status" aria-live="polite">Chargement de l’intelligence artificielle…</p>
        </div>

        <form method="post" action="index.php?action=face_login" class="bio-steps" id="bio-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="descripteur" id="bio-descripteur">
            <input type="hidden" name="gestes" id="bio-gestes">

            <div class="bio-step" data-step="visage">
                <h3><span class="bio-check">1</span> Regardez la caméra</h3>
                <div class="bio-progress"><span id="bio-face-progress"></span></div>
            </div>
            <div class="bio-step" data-step="sourire">
                <h3><span class="bio-check">2</span> Souriez 😀</h3>
                <p class="muted">Partez d’un visage neutre, puis souriez : une photo ne peut pas changer d’expression, c’est la preuve que vous êtes bien là.</p>
            </div>
            <div class="bio-step" data-step="gestes">
                <h3><span class="bio-check">3</span> Faites vos <?= (int) $nbGestes ?> gestes secrets</h3>
                <p class="muted">Gardez chaque geste une seconde, puis baissez la main avant le suivant.</p>
                <div class="bio-slots" id="bio-slots"></div>
                <button type="button" class="btn btn-small btn-ghost" id="bio-reset">Recommencer les gestes</button>
            </div>
            <p class="muted"><small>Essais restants : <?= (int) $attemptsLeft ?></small></p>
        </form>
    </div>
    <?php endif; ?>

    <details class="bio-fallback" <?= ($attemptsLeft === 0 || $codeErrors) ? 'open' : '' ?>>
        <summary>Pas de caméra ou visage non reconnu ? Recevoir un code par e-mail</summary>
        <form method="post" action="index.php?action=face_login_code" class="inline">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="etape" value="envoyer">
            <button type="submit" class="btn btn-small">Envoyer un code</button>
        </form>
        <form method="post" action="index.php?action=face_login_code" class="js-validate bio-code" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="etape" value="verifier">
            <div class="field">
                <label for="code">Code reçu (6 chiffres)</label>
                <input type="text" id="code" name="code" class="<?= invalid($codeErrors, 'code') ?>" data-rules="required|integer"
                       inputmode="numeric" maxlength="6" autocomplete="one-time-code" placeholder="123456">
                <?= fieldError($codeErrors, 'code') ?>
            </div>
            <button type="submit" class="btn btn-primary btn-small">Valider le code</button>
        </form>
    </details>

    <p><a href="index.php?action=face_login_cancel">← Annuler et revenir à la connexion</a></p>
</section>

<?php if ($attemptsLeft > 0): ?>
<script type="module" src="<?= asset('assets/js/biometrie.js') ?>"></script>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
