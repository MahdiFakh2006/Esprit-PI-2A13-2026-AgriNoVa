<?php
/**
 * views/mes_arbres.php — FRONT OFFICE M7 (agriculteur) : proposer un olivier, publier son journal.
 * Attend : $mesArbres (array), $errors, $old, $csrfToken
 */
$title = 'Mes oliviers';
$statuts = ['en_attente' => 'En attente', 'valide' => 'Validé', 'refuse' => 'Refusé'];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/oliviers.css') ?>">
<section class="hero">
    <h1>Proposer et gérer mes oliviers</h1>
    <p class="muted">Chaque olivier proposé est vérifié par l’administration avant d’être visible des parrains.</p>
</section>

<section class="panel">
    <h2>Proposer un olivier</h2>
    <form method="post" action="index.php?action=mes_arbres" class="js-validate" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="sub_action" value="create">

        <div class="field">
            <label for="variete">Variété</label>
            <input type="text" id="variete" name="variete" maxlength="80" value="<?= old($old, 'variete') ?>"
                   class="<?= invalid($errors, 'variete') ?>" data-rules="required|minlen:2|maxlen:80">
            <?= fieldError($errors, 'variete') ?>
        </div>
        <div class="field">
            <label for="region">Région</label>
            <input type="text" id="region" name="region" maxlength="80" value="<?= old($old, 'region') ?>"
                   class="<?= invalid($errors, 'region') ?>" data-rules="required|minlen:2|maxlen:80">
            <?= fieldError($errors, 'region') ?>
        </div>
        <div class="field">
            <label for="age_ans">Âge (ans)</label>
            <input type="number" id="age_ans" name="age_ans" min="0" value="<?= old($old, 'age_ans', '10') ?>"
                   class="<?= invalid($errors, 'age_ans') ?>" data-rules="required|integer|min:0|max:2000">
            <?= fieldError($errors, 'age_ans') ?>
        </div>
        <div class="field">
            <label for="prix_annuel">Prix annuel (DT)</label>
            <input type="number" id="prix_annuel" name="prix_annuel" step="0.01" min="0.01" value="<?= old($old, 'prix_annuel', '150') ?>"
                   class="<?= invalid($errors, 'prix_annuel') ?>" data-rules="required|number|min:0.01">
            <?= fieldError($errors, 'prix_annuel') ?>
        </div>
        <div class="field">
            <label>Position de l’olivier sur la carte (facultatif)</label>
            <input type="hidden" id="latitude" name="latitude" value="<?= old($old, 'latitude') ?>">
            <input type="hidden" id="longitude" name="longitude" value="<?= old($old, 'longitude') ?>">
            <div class="ol-choix-carte" data-carte-reelle data-maptiler="<?= e(CarteOlivierController::cleMaptiler()) ?>" data-mode="choix" data-zoom="6" data-centre='{"lat":34.3,"lon":9.6}'
                 data-champ-lat="latitude" data-champ-lon="longitude" data-info="position-info">
                <p class="cr-hors-ligne-msg">Carte indisponible sans internet : la position est facultative.</p>
            </div>
            <small class="hint" id="position-info">Cliquez sur la carte à l’endroit exact de votre olivier (zoomez avec la molette).</small>
            <?php if (!empty($errors['position'])): ?><span class="field-error"><?= e($errors['position']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="description">Description</label>
            <textarea id="description" name="description" maxlength="500" class="<?= invalid($errors, 'description') ?>" data-rules="maxlen:500"><?= old($old, 'description') ?></textarea>
            <?= fieldError($errors, 'description') ?>
        </div>
        <button type="submit" class="btn btn-primary">Proposer l’olivier</button>
    </form>
    <script src="<?= asset('assets/js/carte-reelle.js') ?>" defer></script>
</section>

<h2>Mes oliviers</h2>
<?php if (!$mesArbres): ?>
    <p class="muted">Vous n’avez encore proposé aucun olivier.</p>
<?php else: ?>
<table class="table">
    <thead>
        <tr><th>Variété</th><th>Région</th><th>Prix/an</th><th>Statut</th><th>Journal / Récolte</th></tr>
    </thead>
    <tbody>
        <?php foreach ($mesArbres as $a): ?>
            <tr>
                <td><?= e($a['variete']) ?></td>
                <td><?= e($a['region']) ?></td>
                <td><?= e(money($a['prix_annuel'])) ?></td>
                <td><span class="status status-<?= e($a['statut']) ?>"><?= e($statuts[$a['statut']] ?? $a['statut']) ?></span></td>
                <td>
                    <form method="post" action="index.php?action=mes_arbres" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="sub_action" value="journal">
                        <input type="hidden" name="id_arbre" value="<?= (int) $a['id_arbre'] ?>">
                        <input type="text" name="journal_recolte" maxlength="500" value="<?= e($a['journal_recolte'] ?? '') ?>" placeholder="Saison / récolte…">
                        <button type="submit" class="btn btn-small">Publier</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
    </tbody>
</table>
<?php endif; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
