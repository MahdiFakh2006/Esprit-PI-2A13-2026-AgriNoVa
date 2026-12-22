<?php
/**
 * config/helpers.php
 * Petites fonctions d'affichage utilisées par les vues.
 */

/** Échappe une valeur avant de l'afficher dans le HTML (protection XSS). */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Valeur précédemment saisie (pour réafficher un formulaire après une erreur). */
function old(array $old, string $field, string $default = ''): string
{
    return e($old[$field] ?? $default);
}

/** Message d'erreur sous un champ (vide s'il n'y a pas d'erreur). */
function fieldError(array $errors, string $field): string
{
    return '<small class="field-error" data-for="' . e($field) . '">' . e($errors[$field] ?? '') . '</small>';
}

/** Classe CSS ajoutée à un champ en erreur. */
function invalid(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' is-invalid' : '';
}

/** Libellé lisible d'un rôle. */
function roleLabel(string $role): string
{
    return [
        'admin'       => 'Administrateur',
        'agriculteur' => 'Agriculteur',
        'vendeur'     => 'Vendeur',
        'parrain'     => 'Parrain',
    ][$role] ?? ucfirst($role);
}

/** Masque une adresse e-mail pour l'affichage : karim@agrinova.tn → ka***@agrinova.tn */
function maskEmail(string $email): string
{
    [$name, $domain] = array_pad(explode('@', $email, 2), 2, '');
    return e(mb_substr($name, 0, 2) . str_repeat('*', max(1, mb_strlen($name) - 2)) . '@' . $domain);
}

// ---------------------------------------------------------------------
// MODULE 2 : Marketplace
// ---------------------------------------------------------------------

/** Montant en dinars : 1 250,50 DT */
function money(float|int|string $value): string
{
    return number_format((float) $value, 2, ',', ' ') . ' DT';
}

/** Adresse (relative) de l'image d'un produit, ou chaîne vide s'il n'y en a pas. */
function produitImageUrl(string $image): string
{
    return photoMaterielUrl('produits', $image);
}

/**
 * Adresse de la photo d'un produit ou d'un équipement : d'abord le fichier envoyé par le vendeur
 * (uploads/<dossier>/), sinon la photo de démonstration (assets/img/materiel/), sinon '' (pas de photo).
 */
function photoMaterielUrl(string $dossier, ?string $nom): string
{
    $nom = basename((string) $nom);
    if ($nom === '' || $nom === '.') {
        return '';
    }
    if (is_file(__DIR__ . '/../uploads/' . $dossier . '/' . $nom)) {
        return 'uploads/' . $dossier . '/' . rawurlencode($nom);
    }
    if (is_file(__DIR__ . '/../assets/img/materiel/' . $nom)) {
        return 'assets/img/materiel/' . rawurlencode($nom);
    }
    return '';
}

/** Photo d'un équipement à louer (M4). */
function equipementPhotoUrl(?string $photo): string
{
    return photoMaterielUrl('equipements', $photo);
}

/** Libellé lisible du statut d'une commande. */
function commandeStatutLabel(string $statut): string
{
    return [
        'en_attente' => 'En attente',
        'confirmee'  => 'Confirmée',
        'annulee'    => 'Annulée',
    ][$statut] ?? ucfirst($statut);
}

/** Longueur d'un texte en caractères (accents compris), même si l'extension mbstring est désactivée. */
function textLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : (int) preg_match_all('/./us', $value);
}

// ---------------------------------------------------------------------
// MODULE 4 : Location d'équipements
// ---------------------------------------------------------------------

/** Date du jour au format SQL (AAAA-MM-JJ), utilisée pour les comparaisons de réservations. */
function todayDate(): string
{
    return date('Y-m-d');
}

/** Date AAAA-MM-JJ affichée à la française (JJ/MM/AAAA). */
function dateFr(string $date): string
{
    $ts = strtotime($date);
    return $ts === false ? $date : date('d/m/Y', $ts);
}

/** Étiquette HTML de l'état d'un équipement (déjà échappée). */
function equipementEtatBadge(string $etat): string
{
    $label = EquipementController::ETATS[$etat] ?? $etat;
    return '<span class="l-etat l-etat-' . e($etat) . '">' . e($label) . '</span>';
}

/** Étiquette HTML du statut d'une réservation (déjà échappée). */
function reservationBadge(string $statut): string
{
    $label = ReservationController::STATUTS[$statut] ?? $statut;
    return '<span class="l-status l-status-' . e($statut) . '">' . e($label) . '</span>';
}

/**
 * Lien vers un module depuis la page d'accueil et le pied de page : visiteur → inscription,
 * connecté → la page du module adaptée à son rôle (ou son espace si le module ne le concerne pas).
 */
function lienModule(string $module): string
{
    if (!AuthController::isAuthenticated()) {
        return 'index.php?action=register';
    }
    $role = AuthController::currentRole() ?? '';
    $cibles = [
        'agriculteur' => ['marketplace' => 'catalogue', 'location' => 'equipements', 'diagnostic' => 'diagnostic', 'formations' => 'formations', 'olivier' => 'mes_arbres', 'support' => 'mes_reclamations', 'espace' => 'dashboard'],
        'vendeur'     => ['marketplace' => 'catalogue', 'location' => 'mes_equipements', 'formations' => 'formations', 'support' => 'mes_reclamations', 'espace' => 'dashboard'],
        'parrain'     => ['olivier' => 'oliviers', 'support' => 'mes_reclamations', 'espace' => 'dashboard'],
        'admin'       => ['espace' => 'admin'],
    ];
    return 'index.php?action=' . ($cibles[$role][$module] ?? ($role === 'admin' ? 'admin' : 'dashboard'));
}

/** Adresse d'un fichier CSS/JS avec sa date de modification (?v=…) : le navigateur recharge le fichier dès qu'il change. */
function asset(string $chemin): string
{
    $fichier = __DIR__ . '/../' . $chemin;
    return $chemin . (is_file($fichier) ? '?v=' . filemtime($fichier) : '');
}

// ---------- Module 5 : réclamations ----------
if (!function_exists('dateHeureFr')) {
    /** Date française « 05/12/2026 à 14:30 » (ou sans l'heure) ; « — » si la date est vide. */
    function dateHeureFr(?string $date, bool $withTime = true): string
    {
        $t = $date !== null && $date !== '' ? strtotime($date) : false;
        return $t === false ? '—' : date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $t);
    }
}
if (!function_exists('stars')) {
    /** Note en étoiles : 4 → « ★★★★☆ ». */
    function stars(int $note, int $max = 5): string
    {
        $note = max(0, min($max, $note));
        return str_repeat('★', $note) . str_repeat('☆', $max - $note);
    }
}

// ---------- Module 2 : paiement (Eya) ----------
/** Libellé du mode de paiement d'une commande (ex : « Carte bancaire •••• 4242 »). */
function paiementLabel(string $mode, ?string $derniers4 = null): string
{
    if ($mode === 'carte') {
        return 'Carte bancaire' . ($derniers4 ? ' •••• ' . $derniers4 : '');
    }
    return 'Espèces à la livraison';
}

/** Libellé de l'état du paiement. */
function statutPaiementLabel(string $statut): string
{
    return [
        'a_payer'   => 'À payer',
        'paye'      => 'Payé',
        'rembourse' => 'Remboursé',
    ][$statut] ?? ucfirst($statut);
}

/** M3 : petite icône (emoji) d'une culture, pour les boutons de choix du diagnostic. */
if (!function_exists('diagEmojiCulture')) {
    function diagEmojiCulture(string $culture): string
    {
        $c = mb_strtolower($culture);
        return match (true) {
            str_contains($c, 'olivier') || str_contains($c, 'olive') => '🫒',
            str_contains($c, 'tomate') => '🍅',
            str_contains($c, 'vigne') || str_contains($c, 'raisin') => '🍇',
            str_contains($c, 'blé') || str_contains($c, 'ble') || str_contains($c, 'orge') || str_contains($c, 'céréale') => '🌾',
            str_contains($c, 'agrume') || str_contains($c, 'orange') || str_contains($c, 'citron') => '🍊',
            str_contains($c, 'pomme de terre') || str_contains($c, 'patate') => '🥔',
            str_contains($c, 'palmier') || str_contains($c, 'datte') => '🌴',
            str_contains($c, 'piment') || str_contains($c, 'poivron') => '🌶️',
            str_contains($c, 'amande') => '🌰',
            default => '🌱',
        };
    }
}
