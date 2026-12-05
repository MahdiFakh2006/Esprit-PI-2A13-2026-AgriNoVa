<?php
/**
 * views/layout.php — habillage du FRONT OFFICE (charte « AgriNoVa Pro »).
 * Attend : $title (string), $content (HTML préparé par la vue) ; facultatif : $bodyClass.
 * Le menu dépend du rôle ; le lien de la page courante est souligné.
 */
$flashes = AuthController::takeFlashes();
$action = (string) ($_GET['action'] ?? '');
$role = AuthController::currentRole() ?? '';

// Menu par rôle : libellé => [action, actions qui l'allument]
$menus = [
    'agriculteur' => [
        'Mon espace'    => ['dashboard', ['dashboard']],
        'Marketplace'   => ['catalogue', ['catalogue', 'produit_detail', 'produit_comparer', 'panier', 'mes_commandes']],
        'Diagnostic IA' => ['diagnostic', ['diagnostic', 'analyse_resultat', 'mes_analyses']],
        'Location'      => ['equipements', ['equipements', 'equipement_detail', 'reservation_create', 'reservation_edit', 'mes_reservations']],
        'Formations'    => ['formations', ['formations', 'formation_detail', 'mes_formations']],
        'Mes oliviers'  => ['mes_arbres', ['mes_arbres', 'mes_arbre_edit', 'arbre_detail']],
        'Support'       => ['mes_reclamations', ['mes_reclamations', 'reclamation_new', 'reclamation_edit', 'reclamation_detail', 'faq']],
    ],
    'vendeur' => [
        'Mon espace'     => ['dashboard', ['dashboard']],
        'Mes produits'   => ['mes_produits', ['mes_produits', 'mes_produit_create', 'mes_produit_edit']],
        'Marketplace'    => ['catalogue', ['catalogue', 'produit_detail', 'produit_comparer']],
        'Location'       => ['mes_equipements', ['mes_equipements', 'mes_equipement_create', 'mes_equipement_edit', 'reservations_recues', 'equipements', 'equipement_detail']],
        'Mes formations' => ['formation_proposer', ['formation_proposer', 'formation_modifier', 'formation_inscrits', 'formations', 'formation_detail']],
        'Support'        => ['mes_reclamations', ['mes_reclamations', 'reclamation_new', 'reclamation_edit', 'reclamation_detail', 'faq']],
    ],
    'parrain' => [
        'Mon espace'         => ['dashboard', ['dashboard']],
        'Adopter un olivier' => ['oliviers', ['oliviers', 'arbre_detail']],
        'Mes parrainages'    => ['mes_parrainages', ['mes_parrainages']],
        'Support'            => ['mes_reclamations', ['mes_reclamations', 'reclamation_new', 'reclamation_edit', 'reclamation_detail', 'faq']],
    ],
];
$menu = $menus[$role] ?? [];
$nom = (string) ($_SESSION['user_name'] ?? '');
$initiales = '';
foreach (array_slice(preg_split('/\s+/', trim($nom)) ?: [], 0, 2) as $mot) {
    $initiales .= mb_strtoupper(mb_substr($mot, 0, 1));
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'AgriNoVa') ?> · AgriNoVa</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="assets/js/validation.js" defer></script>
</head>
<body class="front <?= e($bodyClass ?? '') ?>">
<header class="topbar">
    <div class="topbar-in">
        <a class="brand" href="index.php">
            <span class="brand-mark" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
            </span>AgriNoVa</a>

        <?php if (AuthController::isAuthenticated()): ?>
            <nav class="topnav" aria-label="Navigation principale">
                <?php foreach ($menu as $label => [$cible, $actives]): ?>
                    <a href="index.php?action=<?= e($cible) ?>" class="<?= in_array($action, $actives, true) ? 'current' : '' ?>"
                       <?= in_array($action, $actives, true) ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="top-actions">
                <?php if ($role === 'agriculteur'): ?>
                    <a class="btn cart-btn" href="index.php?action=panier" aria-label="Panier, <?= e(CommandeController::cartCount()) ?> article(s)">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.4a1.5 1.5 0 0 0 1.5-1.1L21 8H6.2"/></svg>
                        <?php if (CommandeController::cartCount() > 0): ?><span class="cart-count"><?= e(CommandeController::cartCount()) ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
                <a class="who <?= $action === 'profile' ? 'current' : '' ?>" href="index.php?action=profile" title="Mon profil">
                    <span class="avatar" aria-hidden="true"><?= e($initiales) ?></span>
                    <span><?= e($nom) ?><small><?= e(roleLabel($role)) ?></small></span>
                </a>
                <form method="post" action="index.php?action=logout" class="inline">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <button type="submit" class="btn icon-btn" aria-label="Se déconnecter" title="Se déconnecter">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    </button>
                </form>
            </div>
        <?php else: ?>
            <div class="top-actions">
                <a class="link" href="index.php?action=login">Connexion</a>
                <a class="btn btn-primary" href="index.php?action=register">Créer un compte</a>
            </div>
        <?php endif; ?>
    </div>
</header>

<main class="container">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<footer class="footer">
    <div class="footer-in">
        <span>© 2026 AgriNoVa · L’intelligence au service de la terre</span>
        <span>Projet Technologies Web · Esprit School of Engineering</span>
    </div>
</footer>
</body>
</html>
