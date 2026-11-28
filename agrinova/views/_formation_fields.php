<?php
/**
 * views/_formation_fields.php — champs communs des formulaires de formation
 * (proposition par le vendeur, ajout / modification par l'admin).
 * Attend : $old, $errors ; facultatif : $formateurs (admin), $supportActuel
 */
$dateValue = old($old, 'date_formation');
if ($dateValue !== '' && strpos($dateValue, ' ') !== false) {
    $dateValue = e(date('Y-m-d\TH:i', strtotime(html_entity_decode($dateValue))));   // format attendu par datetime-local
}
?>
<div class="field">
    <label for="titre">Titre de la formation</label>
    <input type="text" id="titre" name="titre" value="<?= old($old, 'titre') ?>" class="<?= invalid($errors, 'titre') ?>"
           data-rules="required|minlen:3|maxlen:150" maxlength="150">
    <?= fieldError($errors, 'titre') ?>
</div>

<div class="grid-2">
    <div class="field">
        <label for="theme">Thème</label>
        <select id="theme" name="theme" class="<?= invalid($errors, 'theme') ?>" data-rules="required">
            <option value="">— Choisir —</option>
            <?php foreach (FormationController::THEMES as $t): ?>
                <option value="<?= e($t) ?>" <?= ($old['theme'] ?? '') === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <?= fieldError($errors, 'theme') ?>
    </div>
    <div class="field">
        <label for="date_formation">Date et heure</label>
        <input type="datetime-local" id="date_formation" name="date_formation" value="<?= $dateValue ?>"
               class="<?= invalid($errors, 'date_formation') ?>" data-rules="required|date|futuredate">
        <?= fieldError($errors, 'date_formation') ?>
    </div>
</div>

<div class="grid-2">
    <div class="field">
        <label for="places_max">Nombre de places</label>
        <input type="number" id="places_max" name="places_max" value="<?= old($old, 'places_max') ?>" min="1" max="<?= FormationController::PLACES_MAX ?>"
               class="<?= invalid($errors, 'places_max') ?>" data-rules="required|integer|min:1|max:<?= FormationController::PLACES_MAX ?>">
        <?= fieldError($errors, 'places_max') ?>
    </div>
    <?php if (isset($formateurs)): ?>
        <div class="field">
            <label for="id_formateur">Formateur (vendeur)</label>
            <select id="id_formateur" name="id_formateur" class="<?= invalid($errors, 'id_formateur') ?>" data-rules="required">
                <option value="">— Choisir —</option>
                <?php foreach ($formateurs as $id => $nom): ?>
                    <option value="<?= (int) $id ?>" <?= (int) ($old['id_formateur'] ?? 0) === (int) $id ? 'selected' : '' ?>><?= e($nom) ?></option>
                <?php endforeach; ?>
            </select>
            <?= fieldError($errors, 'id_formateur') ?>
        </div>
    <?php endif; ?>
</div>

<div class="field">
    <label for="support_cours">Support de cours (PDF, 5 Mo maximum, facultatif)</label>
    <input type="file" id="support_cours" name="support_cours" accept="application/pdf,.pdf" class="<?= invalid($errors, 'support_cours') ?>">
    <?php if (!empty($supportActuel)): ?><p class="f-hint">Un support est déjà en ligne : choisissez un fichier seulement pour le remplacer.</p><?php endif; ?>
    <?= fieldError($errors, 'support_cours') ?>
</div>
