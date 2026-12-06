<?php
/**
 * views/biometrie_setup.php — activation de la connexion « visage + geste secret ».
 * Attend : $bio (BiometrieModel|null), $errors, $gestes, $nbGestes, $csrfToken, $layout
 */
$title = 'Connexion biométrique';
$active = 'profile';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/biometrie.css') ?>">

<section class="panel bio" data-bio="setup" data-nb-gestes="<?= (int) $nbGestes ?>">
    <h2><?= $bio ? 'Modifier' : 'Activer' ?> la connexion biométrique</h2>
    <p class="muted">Tout est calculé dans votre navigateur : seule une empreinte de 1024 nombres est enregistrée, jamais une photo.</p>

    <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>

    <div class="bio-layout">
        <div class="bio-camera">
            <div class="bio-stage">
                <video id="bio-video" playsinline muted></video>
                <canvas id="bio-canvas"></canvas>
                <div class="bio-placeholder" id="bio-placeholder">
                    <button type="button" class="btn btn-primary" id="bio-start">📷 Démarrer la caméra</button>
                </div>
            </div>
            <p class="bio-status" id="bio-status" aria-live="polite">La caméra n’est pas encore démarrée.</p>
        </div>

        <form method="post" action="index.php?action=biometrie" class="bio-steps js-validate" novalidate id="bio-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="descripteur" id="bio-descripteur">
            <input type="hidden" name="gestes" id="bio-gestes">

            <div class="bio-step" data-step="visage">
                <h3><span class="bio-check">1</span> Enregistrer mon visage</h3>
                <p class="muted">Regardez la caméra, bien éclairé, sans lunettes de soleil.</p>
                <div class="bio-progress"><span id="bio-face-progress"></span></div>
                <?= fieldError($errors, 'visage') ?>
            </div>

            <div class="bio-step" data-step="gestes">
                <h3><span class="bio-check">2</span> Choisir mes <?= (int) $nbGestes ?> gestes secrets</h3>
                <p class="muted">Cliquez dans l’ordre. Essayez-les devant la caméra : le geste reconnu s’affiche en direct.</p>
                <div class="bio-palette">
                    <?php foreach ($gestes as $code => [$emoji, $label]): ?>
                        <button type="button" class="bio-gesture" data-geste="<?= e($code) ?>" title="<?= e($label) ?>">
                            <span class="bio-emoji"><?= e($emoji) ?></span><small><?= e($label) ?></small>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="bio-slots" id="bio-slots"></div>
                <button type="button" class="btn btn-small btn-ghost" id="bio-reset">Effacer la séquence</button>
                <p class="bio-live">Geste vu par la caméra : <b id="bio-live">—</b></p>
                <?= fieldError($errors, 'gestes') ?>
            </div>

            <div class="bio-step" data-step="confirmer">
                <h3><span class="bio-check">3</span> Confirmer avec mon mot de passe</h3>
                <div class="field">
                    <label for="mot_de_passe">Mot de passe actuel</label>
                    <input type="password" id="mot_de_passe" name="mot_de_passe" class="<?= invalid($errors, 'mot_de_passe') ?>"
                           data-rules="required" autocomplete="current-password">
                    <?= fieldError($errors, 'mot_de_passe') ?>
                </div>
                <button type="submit" class="btn btn-primary" id="bio-submit" disabled>Activer</button>
                <a class="btn btn-ghost" href="index.php?action=profile">Annuler</a>
            </div>
        </form>
    </div>
</section>

<script type="module" src="<?= asset('assets/js/biometrie.js') ?>"></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/' . $layout;
