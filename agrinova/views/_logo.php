<?php
/**
 * views/_logo.php — logo AgriNoVa (concept A « Connected leaf ») : une feuille dont les nervures deviennent un circuit.
 * agrinovaMark('vert')   : feuille vert profond, nervures menthe (sur fond clair ou dans le carré menthe du header) ;
 * agrinovaMark('menthe') : feuille menthe, nervures vert nuit (sur fond sombre).
 * Le même dessin sert au favicon (assets/img/logo-agrinova.svg) et aux PDF (controllers/PdfCharte.php).
 */
if (!function_exists('agrinovaMark')) {
    function agrinovaMark(string $ton = 'vert', int $taille = 24): string
    {
        [$feuille, $nervure] = $ton === 'menthe' ? ['#86E3CE', '#0B2A1C'] : ['#0F5132', '#86E3CE'];
        return '<svg width="' . $taille . '" height="' . $taille . '" viewBox="0 0 100 100" aria-hidden="true" focusable="false">'
            . '<path d="M50 6 C78 22 88 54 66 84 C58 94 42 94 34 84 C12 54 22 22 50 6Z" fill="' . $feuille . '"/>'
            . '<path d="M50 90 V26 M50 62 L65 48 M50 46 L36 34 M50 76 L35 66" stroke="' . $nervure . '" stroke-width="6" stroke-linecap="round" fill="none"/>'
            . '<circle cx="65" cy="48" r="6" fill="' . $nervure . '"/><circle cx="36" cy="34" r="6" fill="' . $nervure . '"/><circle cx="35" cy="66" r="6" fill="' . $nervure . '"/>'
            . '</svg>';
    }
}
