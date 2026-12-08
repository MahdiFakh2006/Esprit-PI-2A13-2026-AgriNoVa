<?php
/**
 * views/_traduction_champs.php — [AgriNoVa+] bloc « Traduire avec IA » + champs FR / AR / EN.
 * Fragment inclus DANS un formulaire par produit_form.php et traduction_produit.php.
 * Attend : $trValeurs (array lang => ['nom', 'description', 'source']), $trErrors (array), $trProduitId (int, 0 = nouveau produit),
 *          $trLangueSource (string), $trSourceNom / $trSourceDesc (sélecteurs CSS des champs à traduire ou ''),
 *          $trTexteNom / $trTexteDesc (texte original si pas de champ), facultatif : $trEtats (array lang => TraductionModel), $trHash
 */
$trEtats = $trEtats ?? [];
?>
<div class="ai-translate" data-endpoint="index.php?action=traduction_generer" data-produit="<?= e($trProduitId) ?>"
     data-nom-field="<?= e($trSourceNom) ?>" data-desc-field="<?= e($trSourceDesc) ?>"
     data-nom="<?= e($trTexteNom ?? '') ?>" data-desc="<?= e($trTexteDesc ?? '') ?>">
    <div class="ai-head">
        <div>
            <h3>Traductions multilingues <span class="ai-tag">IA</span></h3>
            <p class="hint">L’IA détecte la langue du texte et propose le nom et la description en français, arabe et anglais.
                Vérifiez et corrigez chaque version avant de la publier. Le texte original n’est jamais modifié.</p>
        </div>
        <button type="button" class="btn btn-dark" data-ai-action="traduire">✨ Traduire avec IA</button>
    </div>
    <p class="ai-status" role="status" aria-live="polite"></p>
    <ul class="ai-remarques" hidden></ul>
    <input type="hidden" name="traduction_langue_source" value="<?= e($trLangueSource) ?>" data-ai-langue-source>

    <div class="tr-grid">
        <?php foreach (TraductionController::LANGUES as $lang => $label):
            $v = $trValeurs[$lang] ?? ['nom' => '', 'description' => '', 'source' => ''];
            $etat = $trEtats[$lang] ?? null;
            $dir = TraductionController::direction($lang); ?>
            <fieldset class="tr-lang" data-lang="<?= e($lang) ?>">
                <legend><?= TraductionController::DRAPEAUX[$lang] ?> <?= e($label) ?>
                    <?php if ($etat !== null): ?>
                        <span class="tr-badge tr-<?= e($etat->getStatut()) ?>"><?= $etat->isValide() ? 'Publiée' : 'Brouillon' ?></span>
                        <?php if (isset($trHash) && $etat->isARevoir($trHash)): ?><span class="tr-badge tr-revoir">À revoir</span><?php endif; ?>
                    <?php endif; ?>
                </legend>
                <input type="hidden" name="traductions[<?= e($lang) ?>][source]" value="<?= e($v['source'] ?? '') ?>" data-ai-source>
                <div class="field">
                    <label for="tr-<?= e($lang) ?>-nom">Nom (<?= e(strtoupper($lang)) ?>)</label>
                    <input type="text" id="tr-<?= e($lang) ?>-nom" name="traductions[<?= e($lang) ?>][nom]" dir="<?= $dir ?>" lang="<?= e($lang) ?>"
                           value="<?= e($v['nom'] ?? '') ?>" maxlength="<?= TraductionController::NOM_MAX ?>" data-rules="maxlen:<?= TraductionController::NOM_MAX ?>"
                           class="<?= invalid($trErrors, 'tr_' . $lang . '_nom') ?>" data-ai-champ="nom">
                    <?= fieldError($trErrors, 'tr_' . $lang . '_nom') ?>
                </div>
                <div class="field">
                    <label for="tr-<?= e($lang) ?>-description">Description (<?= e(strtoupper($lang)) ?>)</label>
                    <textarea id="tr-<?= e($lang) ?>-description" name="traductions[<?= e($lang) ?>][description]" rows="4" dir="<?= $dir ?>" lang="<?= e($lang) ?>"
                              maxlength="<?= TraductionController::DESCRIPTION_MAX ?>" data-rules="maxlen:<?= TraductionController::DESCRIPTION_MAX ?>"
                              class="<?= invalid($trErrors, 'tr_' . $lang . '_description') ?>" data-ai-champ="description"><?= e($v['description'] ?? '') ?></textarea>
                    <?= fieldError($trErrors, 'tr_' . $lang . '_description') ?>
                </div>
                <button type="button" class="btn btn-small btn-ghost" data-ai-action="regenerer" data-lang="<?= e($lang) ?>">↻ Régénérer cette langue</button>
                <?php if ($etat !== null): ?>
                    <small class="muted tr-meta">Source : <?= e(TraductionController::sourceLabel($etat->getSource())) ?>
                        · <?= e(date('d/m/Y H:i', strtotime($etat->getDateTraduction()) ?: time())) ?></small>
                <?php endif; ?>
            </fieldset>
        <?php endforeach; ?>
    </div>
</div>
<script src="assets/js/traduction.js" defer></script>
