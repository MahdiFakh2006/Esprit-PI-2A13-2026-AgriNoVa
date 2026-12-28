<?php
/**
 * views/layout_admin.php — habillage du BACK OFFICE (barre latérale vert forêt, charte « AgriNoVa Pro »).
 * Attend : $title, $content, et optionnellement $active (menu actif : dashboard, users, profile,
 *          categories, produits, commandes, m3, m4, m5, m6, m7).
 */
$flashes = AuthController::takeFlashes();
$active = $active ?? '';
// Menus des autres modules : chaque membre remplace « # » par son action quand son module est intégré
$modules = [
    ['M3', 'Diagnostic IA', 'index.php?action=admin_maladies'], ['M4', 'Équipements', 'index.php?action=admin_equipements'], ['M4', 'Réservations', 'index.php?action=admin_reservations'],
    ['M5', 'Réclamations', 'index.php?action=admin_reclamations'], ['M6', 'Formations', 'index.php?action=admin_formations'], ['M7', 'Oliviers', 'index.php?action=admin_arbres'], ['M7', 'Parrainages', 'index.php?action=admin_parrainages'],
];
// Icônes (traits SVG, aucune ressource externe)
$icones = [
    'dashboard'  => '<rect x="3" y="3" width="7" height="9" rx="1.5"/><rect x="14" y="3" width="7" height="5" rx="1.5"/><rect x="14" y="12" width="7" height="9" rx="1.5"/><rect x="3" y="16" width="7" height="5" rx="1.5"/>',
    'users'      => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    'profile'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
    'categories' => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/>',
    'produits'   => '<path d="M21 8 12 3 3 8v8l9 5 9-5z"/><path d="m3 8 9 5 9-5M12 13v8"/>',
    'commandes'  => '<circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.4a1.5 1.5 0 0 0 1.5-1.1L21 8H6.2"/>',
    'sms'        => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/><path d="M8 9h8M8 13h5"/>',
    'avis'       => '<path d="m12 2 3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01z"/>',
    'favoris'    => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
    'factures'   => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/>',
    'traductions'=> '<path d="m5 8 6 6M4 14l6-6 2-3M2 5h12M7 2h1M22 22l-5-10-5 10M14 18h6"/>',
    'm3'         => '<path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/>',
    'm4'         => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
    'm5'         => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
    'm6'         => '<path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/>',
    'm7'         => '<path d="M12 22v-8"/><path d="M12 14c-4 0-7-2.5-7-6a7 7 0 0 1 14 0c0 3.5-3 6-7 6Z"/>',
];
$icone = static fn(string $cle): string => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $icones[$cle] . '</svg>';
$lien = static function (string $cle, string $href, string $label, ?string $icon = null, ?bool $estActif = null) use ($active, $icone): string {
    $actif = $estActif ?? ($active === $cle);
    $classe = $href === '#' ? 'soon' : ($actif ? 'active' : '');
    $courant = $actif ? ' aria-current="page"' : '';
    return '<a class="' . $classe . '" href="' . e($href) . '"' . $courant . '>' . $icone($icon ?? $cle) . '<span>' . e($label) . '</span></a>';
};
$nom = (string) ($_SESSION['user_name'] ?? '');
$initiales = '';
foreach (array_slice(preg_split('/\s+/', trim($nom)) ?: [], 0, 2) as $mot) {
    $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
}
?>
<?php require_once __DIR__ . '/_logo.php'; ?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Back Office') ?> · Back Office AgriNoVa</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/logo-agrinova.svg') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/reclamations.css') ?>">
    <script src="<?= asset('assets/js/validation.js') ?>" defer></script>
    <script src="<?= asset('assets/js/notifications.js') ?>" defer></script>
    <script src="<?= asset('assets/js/reclamations.js') ?>" defer></script>
</head>
<?php $notifNb = NotificationController::unreadCount(AuthController::currentUserId()); ?>
<body class="admin" data-notif-poll="1" data-notif-initial="<?= e($notifNb) ?>">
<aside class="sidebar">
    <a class="brand brand-light" href="index.php?action=admin">
        <span class="brand-mark" aria-hidden="true"><?= agrinovaMark('vert', 20) ?></span>Agri<span class="brand-nova">NoVa</span>
        <span class="bo-tag">ADMIN</span>
    </a>
    <nav class="sidenav" aria-label="Administration">
        <p class="sidenav-title">Pilotage · Module 1</p>
        <?= $lien('dashboard', 'index.php?action=admin', 'Tableau de bord') ?>
        <?= $lien('users', 'index.php?action=admin_users', 'Utilisateurs') ?>
        <?= $lien('profile', 'index.php?action=profile', 'Mon profil') ?>
        <p class="sidenav-title">Module 2 · Marketplace</p>
        <?= $lien('categories', 'index.php?action=admin_categories', 'Catégories') ?>
        <?= $lien('produits', 'index.php?action=admin_produits', 'Produits') ?>
        <?= $lien('commandes', 'index.php?action=admin_commandes', 'Commandes') ?>
        <?= $lien('factures', 'index.php?action=admin_factures', 'Factures', null, in_array($_GET['action'] ?? '', ['admin_factures', 'facture_detail'], true)) ?>
        <?= $lien('favoris', 'index.php?action=admin_favoris', 'Favoris') ?>
        <?= $lien('avis', 'index.php?action=admin_avis', 'Avis') ?>
        <?= $lien('sms', 'index.php?action=admin_sms', 'Notifications SMS') ?>
        <?= $lien('traductions', 'index.php?action=traductions', 'Traductions', null, in_array($_GET['action'] ?? '', ['traductions', 'traduction_produit'], true)) ?>
        <p class="sidenav-title">Autres modules</p>
        <?php
        // Lien actif : celui dont l'action correspond à la page ouverte, sinon le premier du module courant
        $actionCourante = (string) ($_GET['action'] ?? '');
        $actifTrouve = false;
        foreach ($modules as [$code, $label, $href]) {
            if ($actionCourante !== '' && str_ends_with($href, 'action=' . $actionCourante)) { $actifTrouve = $href; }
        }
        ?>
        <?php foreach ($modules as [$code, $label, $href]):
            $estActif = $actifTrouve ? $href === $actifTrouve : $active === strtolower($code); ?>
            <?= $lien(strtolower($code), $href, $code . ' · ' . $label, strtolower($code), $estActif) ?>
        <?php endforeach; ?>
    </nav>
    <div class="sidebar-foot">
        <span class="avatar" aria-hidden="true"><?= e($initiales) ?></span>
        <p><?= e($nom) ?><small>Administrateur</small></p>
        <form method="post" action="index.php?action=logout">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <button type="submit" class="btn" aria-label="Se déconnecter" title="Se déconnecter">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
            </button>
        </form>
    </div>
</aside>

<main class="admin-main">
    <div class="admin-top">
        <span>Administration / <b><?= e($title ?? '') ?></b></span>
        <span class="admin-top-actions"><?= $topActions ?? e(date('d/m/Y')) ?>
            <a class="admin-bell" href="index.php?action=notifications" title="Notifications">🔔<span class="notif-count<?= $notifNb ? '' : ' is-hidden' ?>" data-notif-count><?= e($notifNb) ?></span></a></span>
    </div>
    <div class="admin-content">
        <h1 class="admin-title<?= isset($subtitle) ? ' with-sub' : '' ?>"><?= e($title ?? '') ?></h1>
        <?php if (isset($subtitle)): ?><p class="admin-sub"><?= e($subtitle) ?></p><?php endif; ?>
        <?php foreach ($flashes as $flash): ?>
            <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
        <?php endforeach; ?>
        <?= $content ?>
    </div>
</main>
<div id="toast-zone" aria-live="polite"></div>
</body>
</html>
