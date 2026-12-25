<?php
/**
 * views/register.php — inscription, étape 1 sur 3 (design V2 « Oliveraie »).
 * Attend : $errors (array), $old (array), $csrfToken (string)
 * Étape 2 : code reçu par e-mail (verify_email.php). Étape 3 (facultative) : visage, depuis Mon espace.
 */
$bodyClass = 'auth';
$title = 'Créer un compte';
require_once __DIR__ . '/_auth_scene.php';
$roleChoices = [
    'agriculteur' => ['Agriculteur', 'J’achète, je loue, je fais diagnostiquer mes cultures.', 'sprout'],
    'vendeur'     => ['Vendeur', 'Je vends ou je loue du matériel agricole intelligent.', 'shop'],
    'parrain'     => ['Parrain', 'J’adopte un olivier et je soutiens un agriculteur.', 'heart'],
];
$selectedRole = $old['role'] ?? 'agriculteur';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/auth.css') ?>">

<div class="auth2">
    <?= authScene('Inscription en 2 minutes', 'Rejoignez', 'la communauté.', authSteps(1)) ?>

    <div class="auth2-main">
        <div class="auth2-form-wrap auth2-wide">
            <div>
                <p class="auth2-kicker">Étape 1 sur 3</p>
                <h1 class="auth2-title">Créer un compte</h1>
                <p class="auth2-sub">Choisissez votre profil : nous adaptons AgriNoVa à votre métier.</p>
            </div>

            <?php if (!empty($errors['global'])): ?>
                <div class="alert alert-error" role="alert"><?= e($errors['global']) ?></div>
            <?php endif; ?>

            <form method="post" action="index.php?action=register" class="js-validate auth2-form" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                <fieldset class="field">
                    <legend>Type de compte</legend>
                    <div class="auth2-roles">
                        <?php foreach ($roleChoices as $value => [$label, $desc, $icone]): ?>
                            <label class="auth2-role">
                                <input type="radio" name="role" value="<?= e($value) ?>" data-label="<?= e(strtolower($label)) ?>"
                                    <?= $selectedRole === $value ? 'checked' : '' ?>>
                                <span class="auth2-role-card">
                                    <span class="auth2-role-top">
                                        <span class="auth2-role-ico"><?= authIcon($icone) ?></span>
                                        <span class="auth2-role-check"><svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="3.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg></span>
                                    </span>
                                    <b><?= e($label) ?></b>
                                    <small><?= e($desc) ?></small>
                                </span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                    <?= fieldError($errors, 'role') ?>
                </fieldset>

                <div class="grid-2">
                    <div class="field">
                        <label for="prenom">Prénom</label>
                        <input type="text" id="prenom" name="prenom" value="<?= old($old, 'prenom') ?>"
                               class="auth2-input <?= invalid($errors, 'prenom') ?>" data-rules="required|name" maxlength="50"
                               autocomplete="given-name" placeholder="Karim">
                        <?= fieldError($errors, 'prenom') ?>
                    </div>
                    <div class="field">
                        <label for="nom">Nom</label>
                        <input type="text" id="nom" name="nom" value="<?= old($old, 'nom') ?>"
                               class="auth2-input <?= invalid($errors, 'nom') ?>" data-rules="required|name" maxlength="50"
                               autocomplete="family-name" placeholder="Ben Salah">
                        <?= fieldError($errors, 'nom') ?>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="email">Adresse e-mail</label>
                        <input type="email" id="email" name="email" value="<?= old($old, 'email') ?>"
                               class="auth2-input <?= invalid($errors, 'email') ?>" data-rules="required|email" maxlength="150"
                               autocomplete="email" placeholder="vous@exemple.com">
                        <?= fieldError($errors, 'email') ?>
                    </div>
                    <div class="field">
                        <label for="telephone">Téléphone</label>
                        <div class="auth2-tel">
                            <span aria-hidden="true">+216</span>
                            <input type="tel" id="telephone" name="telephone" value="<?= old($old, 'telephone') ?>"
                                   class="auth2-input <?= invalid($errors, 'telephone') ?>" data-rules="required|phone"
                                   placeholder="22 123 456" maxlength="20" autocomplete="tel-national" inputmode="tel">
                        </div>
                        <?= fieldError($errors, 'telephone') ?>
                    </div>
                </div>

                <div class="grid-2">
                    <div class="field">
                        <label for="mot_de_passe">Mot de passe</label>
                        <div class="auth2-input-wrap">
                            <input type="password" id="mot_de_passe" name="mot_de_passe"
                                   class="auth2-input has-eye <?= invalid($errors, 'mot_de_passe') ?>" data-rules="required|password"
                                   autocomplete="new-password" aria-describedby="mdp-aide">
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
                                   class="auth2-input has-eye <?= invalid($errors, 'confirmation') ?>" data-rules="required|match:mot_de_passe"
                                   autocomplete="new-password">
                            <?= authEye('confirmation') ?>
                        </div>
                        <?= fieldError($errors, 'confirmation') ?>
                    </div>
                </div>

                <div class="field">
                    <label class="check">
                        <input type="checkbox" name="cgu" value="1" data-rules="checked" <?= !empty($old['cgu']) ? 'checked' : '' ?>>
                        J’accepte les conditions d’utilisation d’AgriNoVa.
                    </label>
                    <?= fieldError($errors, 'cgu') ?>
                </div>

                <button type="submit" class="auth2-cta"><span data-role-label>Créer mon compte</span> <?= authIcon('arrow') ?></button>
            </form>

            <p class="auth2-switch">Déjà inscrit ? <a href="index.php?action=login">Se connecter</a></p>
        </div>
    </div>
</div>

<script src="<?= asset('assets/js/auth.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
