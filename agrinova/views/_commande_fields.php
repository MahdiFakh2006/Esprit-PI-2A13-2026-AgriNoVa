<?php
/**
 * views/_commande_fields.php — champs communs à la commande (livraison + paiement).
 * Inclus par commande_form.php (création) et commande_edit.php (modification).
 * Attend : $old (valeurs saisies), $errors, $carteEnregistree (string : 4 derniers chiffres de la carte déjà enregistrée, ou '')
 */
$modePaiement = (string) ($old['mode_paiement'] ?? 'espece');
$carteEnregistree = $carteEnregistree ?? '';
// Si une carte est déjà enregistrée (modification), les champs carte deviennent facultatifs
$req = $carteEnregistree !== '' ? '' : 'required|';
?>
<h2>Adresse de livraison</h2>
<div class="field">
    <label for="adresse">Adresse exacte</label>
    <input type="text" id="adresse" name="adresse" value="<?= old($old, 'adresse') ?>" class="<?= invalid($errors, 'adresse') ?>"
           data-rules="required|minlen:8|maxlen:200" maxlength="200" placeholder="N°, rue, immeuble, repère (ex : 12 rue des Oliviers, près de la mosquée)">
    <?= fieldError($errors, 'adresse') ?>
</div>
<div class="grid-2">
    <div class="field">
        <label for="ville">Ville</label>
        <input type="text" id="ville" name="ville" value="<?= old($old, 'ville') ?>" class="<?= invalid($errors, 'ville') ?>"
               data-rules="required|minlen:2|maxlen:60" maxlength="60">
        <?= fieldError($errors, 'ville') ?>
    </div>
    <div class="field">
        <label for="code_postal">Code postal</label>
        <input type="text" id="code_postal" name="code_postal" value="<?= old($old, 'code_postal') ?>" class="<?= invalid($errors, 'code_postal') ?>"
               data-rules="required|integer|minlen:4|maxlen:4" maxlength="4" inputmode="numeric">
        <?= fieldError($errors, 'code_postal') ?>
    </div>
</div>
<div class="field">
    <label for="telephone">Numéro de téléphone</label>
    <input type="tel" id="telephone" name="telephone" value="<?= old($old, 'telephone') ?>" class="<?= invalid($errors, 'telephone') ?>"
           data-rules="required|phone" maxlength="20" placeholder="22 123 456 ou +216 22 123 456">
    <?= fieldError($errors, 'telephone') ?>
</div>

<h2>Mode de paiement</h2>
<div class="field">
    <label class="check"><input type="radio" name="mode_paiement" value="espece" <?= $modePaiement === 'espece' ? 'checked' : '' ?>> Espèces à la livraison</label>
    <label class="check"><input type="radio" name="mode_paiement" value="carte" <?= $modePaiement === 'carte' ? 'checked' : '' ?>> Carte bancaire</label>
    <?= fieldError($errors, 'mode_paiement') ?>
</div>

<div id="bloc-carte" class="card-block" <?= $modePaiement === 'carte' ? '' : 'hidden' ?>>
    <?php if ($carteEnregistree !== ''): ?>
        <p class="hint">Carte actuelle : •••• <?= e($carteEnregistree) ?>. Laissez ces champs vides pour la conserver, ou saisissez une nouvelle carte.</p>
    <?php else: ?>
        <p class="hint">Paiement simulé : seuls le nom du titulaire et les 4 derniers chiffres sont conservés. Le numéro complet et le CVV ne sont jamais enregistrés.</p>
    <?php endif; ?>
    <div class="field">
        <label for="carte_titulaire">Titulaire de la carte</label>
        <input type="text" id="carte_titulaire" name="carte_titulaire" value="<?= old($old, 'carte_titulaire') ?>" class="<?= invalid($errors, 'carte_titulaire') ?>"
               data-card-rules="<?= e($req) ?>minlen:2|maxlen:60" maxlength="60" autocomplete="off">
        <?= fieldError($errors, 'carte_titulaire') ?>
    </div>
    <div class="field">
        <label for="carte_numero">Numéro de carte</label>
        <input type="text" id="carte_numero" name="carte_numero" value="" class="<?= invalid($errors, 'carte_numero') ?>"
               data-card-rules="<?= e($req) ?>minlen:13|maxlen:23" maxlength="23" inputmode="numeric" autocomplete="off" placeholder="1234 5678 9012 3456">
        <?= fieldError($errors, 'carte_numero') ?>
    </div>
    <div class="grid-2">
        <div class="field">
            <label for="carte_expiration">Date d’expiration</label>
            <input type="text" id="carte_expiration" name="carte_expiration" value="<?= old($old, 'carte_expiration') ?>" class="<?= invalid($errors, 'carte_expiration') ?>"
                   data-card-rules="<?= e($req) ?>minlen:5|maxlen:5" maxlength="5" inputmode="numeric" autocomplete="off" placeholder="MM/AA">
            <?= fieldError($errors, 'carte_expiration') ?>
        </div>
        <div class="field">
            <label for="carte_cvv">Code de sécurité (CVV)</label>
            <input type="password" id="carte_cvv" name="carte_cvv" value="" class="<?= invalid($errors, 'carte_cvv') ?>"
                   data-card-rules="<?= e($req) ?>integer|minlen:3|maxlen:4" maxlength="4" inputmode="numeric" autocomplete="off">
            <?= fieldError($errors, 'carte_cvv') ?>
        </div>
    </div>
</div>
