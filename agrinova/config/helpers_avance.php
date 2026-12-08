<?php
/**
 * config/helpers_avance.php
 * Fonctions d'affichage des 3 fonctionnalités avancées du Module 2 (stock, promotions, avis).
 * Séparées de config/helpers.php pour ne pas modifier ce fichier partagé.
 * Toutes les valeurs affichées passent par e() (protection XSS).
 */

/** Étoiles « ★★★★☆ » pour une note de 0 à 5 (arrondie à l'entier le plus proche). */
function etoilesHtml(float $note): string
{
    $pleines = max(0, min(5, (int) round($note)));
    $label = 'Note : ' . number_format($note, 1, ',', '') . ' sur 5';
    return '<span class="stars" role="img" aria-label="' . e($label) . '">'
        . str_repeat('★', $pleines) . '<span class="stars-off">' . str_repeat('★', 5 - $pleines) . '</span></span>';
}

/** Note moyenne d'un produit pour les cartes : « ★★★★☆ 4,3 (12) » ou « Aucun avis ». */
function noteMoyenneHtml(ProduitModel $p): string
{
    if ($p->getNbAvis() === 0) {
        return '<span class="muted small">Aucun avis</span>';
    }
    return etoilesHtml($p->getNoteMoyenne()) . ' <small class="muted">'
        . e(number_format($p->getNoteMoyenne(), 1, ',', '')) . ' (' . e($p->getNbAvis()) . ')</small>';
}

/**
 * Prix d'un produit : sans promotion → « 189,00 DT » ;
 * avec promotion → prix normal barré + prix promotionnel + pourcentage « −20 % ».
 */
function prixProduitHtml(ProduitModel $p): string
{
    if (!$p->hasPromo()) {
        return '<span class="price-now">' . e(money($p->getPrix())) . '</span>';
    }
    return '<span class="price-old" title="Prix normal">' . e(money($p->getPrix())) . '</span> '
        . '<span class="price-now price-promo" title="Prix promotionnel">' . e(money($p->getPrixFinal())) . '</span> '
        . '<span class="promo-badge">−' . e($p->getPromoPourcentage()) . ' %</span>';
}

/** Date AAAA-MM-JJ → JJ/MM/AAAA (déjà définie dans helpers.php par le module 4 : on ne la redéclare pas). */
if (!function_exists('dateFr')) {
    function dateFr(string $date): string
    {
        $t = strtotime($date);
        return $t ? date('d/m/Y', $t) : '';
    }
}

/** Libellé d'une promotion selon son statut calculé par SQL. */
function promoStatutLabel(string $statut): string
{
    return ['a_venir' => 'À venir', 'active' => 'Active', 'terminee' => 'Terminée'][$statut] ?? ucfirst($statut);
}
