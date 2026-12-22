<?php
/**
 * views/_site_header.php — en-tête du site (maquette « FO · Accueil ») : même barre sur la page d'accueil
 * et dans toutes les pages des modules. Visiteur : liens vers l'inscription ; connecté : liens vers les modules
 * de son rôle, panier, son nom et la déconnexion. Facultatif : $siteHeadClass ('site-head-solid').
 */
$siteAction = (string) ($_GET['action'] ?? '');
$siteRole = AuthController::currentRole() ?? '';
$siteConnecte = AuthController::isAuthenticated();
// libellé => [action, actions qui allument le lien]
$siteMenus = [
    'agriculteur' => [
        'Mon espace'    => ['dashboard', ['dashboard', 'profile', 'sms_preferences']],
        'Marketplace'   => ['catalogue', ['catalogue', 'produit_detail', 'produit_comparer', 'panier', 'mes_commandes', 'commande_formulaire', 'commande_edit', 'favoris', 'mes_factures', 'facture_detail']],
        'Location'      => ['equipements', ['equipements', 'equipement_detail', 'reservation_create', 'reservation_edit', 'mes_reservations']],
        'Diagnostic IA' => ['diagnostic', ['diagnostic', 'analyse_resultat', 'mes_analyses', 'mes_demandes_maladie', 'demande_maladie_new', 'demande_maladie_edit', 'stats_maladies']],
        'Formations'    => ['formations', ['formations', 'formation_detail', 'mes_formations', 'formations_calendrier']],
        'Mes oliviers'  => ['mes_arbres', ['mes_arbres', 'arbre_detail']],
        'Support'       => ['mes_reclamations', ['mes_reclamations', 'reclamation_new', 'reclamation_edit', 'reclamation_detail', 'faq']],
    ],
    'vendeur' => [
        'Mon espace'     => ['dashboard', ['dashboard', 'profile', 'sms_preferences']],
        'Mes produits'   => ['mes_produits', ['mes_produits', 'mes_produit_create', 'mes_produit_edit', 'mes_promotions', 'traductions', 'traduction_produit']],
        'Marketplace'    => ['catalogue', ['catalogue', 'produit_detail', 'produit_comparer']],
        'Location'       => ['mes_equipements', ['mes_equipements', 'mes_equipement_create', 'mes_equipement_edit', 'reservations_recues', 'equipements', 'equipement_detail']],
        'Formations'     => ['formations', ['formation_proposer', 'formation_modifier', 'formation_inscrits', 'formations', 'formation_detail', 'formations_calendrier']],
        'Support'        => ['mes_reclamations', ['mes_reclamations', 'reclamation_new', 'reclamation_edit', 'reclamation_detail', 'faq']],
    ],
    'parrain' => [
        'Mon espace'         => ['dashboard', ['dashboard', 'profile', 'sms_preferences']],
        'Adopte un olivier'  => ['oliviers', ['oliviers', 'arbre_detail']],
        'Mes parrainages'    => ['mes_parrainages', ['mes_parrainages']],
        'Support'            => ['mes_reclamations', ['mes_reclamations', 'reclamation_new', 'reclamation_edit', 'reclamation_detail', 'faq']],
    ],
    'admin' => [
        'Back Office' => ['admin', ['admin']],
        'Mon profil'  => ['profile', ['profile']],
    ],
    '' => [
        'Marketplace'       => ['register', []],
        'Location'          => ['register', []],
        'Diagnostic IA'     => ['register', []],
        'Formations'        => ['register', []],
        'Adopte un olivier' => ['register', []],
    ],
];
$siteMenu = $siteMenus[$siteConnecte ? $siteRole : ''] ?? [];
$siteNom = (string) ($_SESSION['user_name'] ?? '');
$siteInitiales = '';
foreach (array_slice(preg_split('/\s+/', trim($siteNom)) ?: [], 0, 2) as $mot) {
    $siteInitiales .= mb_strtoupper(mb_substr($mot, 0, 1));
}
?>
<header class="site-head <?= e($siteHeadClass ?? '') ?>">
    <div class="site-head-in">
        <a class="site-brand" href="index.php?action=accueil">
            <span class="site-brand-mark" aria-hidden="true"><svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg></span>
            <span>AgriNoVa</span>
        </a>
        <nav class="site-nav" aria-label="Navigation principale">
            <?php foreach ($siteMenu as $label => [$cible, $actives]): $courant = in_array($siteAction, $actives, true); ?>
                <a href="index.php?action=<?= e($cible) ?>" class="<?= $courant ? 'current' : '' ?>" <?= $courant ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
            <?php endforeach; ?>
        </nav>
        <div class="site-actions">
            <?php if ($siteConnecte): ?>
                <?php if ($siteRole === 'agriculteur'): $nbPanier = CommandeController::cartCount(); ?>
                    <a class="site-icon" href="index.php?action=panier" aria-label="Panier, <?= e($nbPanier) ?> article(s)">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="20" r="1.4"/><circle cx="18" cy="20" r="1.4"/><path d="M3 4h2l2.4 11.2a1.5 1.5 0 0 0 1.5 1.2h8.4a1.5 1.5 0 0 0 1.5-1.1L21 8H6.2"/></svg>
                        <?php if ($nbPanier > 0): ?><span class="site-badge"><?= e($nbPanier) ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
                <?php if (in_array($siteRole, ['agriculteur', 'vendeur', 'parrain'], true)): $nbMessages = NotificationController::unreadConversationCount(AuthController::currentUserId()); ?>
                    <a class="site-icon <?= in_array($siteAction, ['mes_reclamations', 'reclamation_detail', 'reclamation_new', 'reclamation_edit'], true) ? 'current' : '' ?>"
                       href="index.php?action=mes_reclamations" title="Messagerie — mes conversations avec le support"
                       aria-label="Messagerie, <?= e($nbMessages) ?> conversation(s) avec une nouvelle réponse">
                        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a8 8 0 0 1-11.6 7.1L4 20.5l1.4-4.6A8 8 0 1 1 21 12Z"/><path d="M8.5 11h.01M12 11h.01M15.5 11h.01"/></svg>
                        <?php if ($nbMessages > 0): ?><span class="site-badge"><?= e($nbMessages) ?></span><?php endif; ?>
                    </a>
                <?php endif; ?>
                <?php $notifNbHeader = NotificationController::unreadCount(AuthController::currentUserId()); ?>
                <a class="site-icon notif-bell" href="index.php?action=notifications" aria-label="Notifications, <?= e($notifNbHeader) ?> non lue(s)" title="Notifications">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/></svg>
                    <span class="notif-count<?= $notifNbHeader ? '' : ' is-hidden' ?>" data-notif-count><?= e($notifNbHeader) ?></span>
                </a>
                <a class="site-who <?= $siteAction === 'profile' ? 'current' : '' ?>" href="index.php?action=profile" title="Connecté en tant que <?= e($siteNom) ?> — mon profil">
                    <span class="site-avatar" aria-hidden="true"><?= e($siteInitiales) ?></span>
                    <span><?= e($siteNom) ?><small>Connecté · <?= e(roleLabel($siteRole)) ?></small></span>
                </a>
                <form method="post" action="index.php?action=logout">
                    <input type="hidden" name="csrf_token" value="<?= e(AuthController::getCsrfToken()) ?>">
                    <button type="submit" class="site-icon" aria-label="Se déconnecter" title="Se déconnecter">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5"/><path d="M21 12H9"/></svg>
                    </button>
                </form>
            <?php else: ?>
                <a class="site-link" href="index.php?action=login">Connexion</a>
                <a class="site-cta" href="index.php?action=register">Créer un compte</a>
            <?php endif; ?>
        </div>
    </div>
</header>
