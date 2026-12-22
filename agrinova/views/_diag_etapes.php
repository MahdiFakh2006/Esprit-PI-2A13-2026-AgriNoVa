<?php
/**
 * views/_diag_etapes.php — Module 3 : barre des étapes du diagnostic
 *   1. Culture → 2. Photo → 3. Analyse IA → 4. Résultat
 * Attend : $etapeCourante (1 à 4). Les étapes avant elle sont « faites ».
 * Sur la page Diagnostic, assets/js/diagnostic-etapes.js fait avancer la barre en direct.
 */
$etapeCourante = (int) ($etapeCourante ?? 1);
$etapesDiag = [
    1 => ['Culture', 'Choisir la plante'],
    2 => ['Photo', 'Une feuille en gros plan'],
    3 => ['Analyse IA', 'Gemini examine la feuille'],
    4 => ['Résultat', 'Maladie et traitement'],
];
?>
<ol class="etapes" data-etapes aria-label="Étapes du diagnostic">
    <?php foreach ($etapesDiag as $n => [$etTitre, $etAide]):
        $etat = $n < $etapeCourante ? 'is-done' : ($n === $etapeCourante ? 'is-current' : ''); ?>
        <li class="etape <?= $etat ?>" data-etape-n="<?= $n ?>" <?= $n === $etapeCourante ? 'aria-current="step"' : '' ?>>
            <span class="etape-pastille" aria-hidden="true">
                <span class="etape-num"><?= $n ?></span>
                <svg class="etape-ok" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12.5 4.5 4.5L19 7.5"/></svg>
            </span>
            <span class="etape-txt"><b><?= e($etTitre) ?></b><small><?= e($etAide) ?></small></span>
        </li>
    <?php endforeach; ?>
</ol>
