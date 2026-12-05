<?php
/** views/_site_footer.php — pied de page du site (maquette « FO · Accueil »), liens selon le rôle. */
$pied = static fn (string $module): string => lienModule($module);
?>
<footer class="site-foot">
    <div class="site-foot-in">
        <div class="site-foot-cols">
            <div class="site-foot-about">
                <span class="site-foot-brand">AgriNoVa</span>
                <p>L’intelligence au service de la terre. Une plateforme pour une agriculture tunisienne plus moderne et plus durable.</p>
            </div>
            <nav aria-label="Plateforme">
                <span>Plateforme</span>
                <a href="<?= e($pied('marketplace')) ?>">Marketplace</a>
                <a href="<?= e($pied('location')) ?>">Location</a>
                <a href="<?= e($pied('diagnostic')) ?>">Diagnostic IA</a>
                <a href="<?= e($pied('formations')) ?>">Formations</a>
            </nav>
            <nav aria-label="Communauté">
                <span>Communauté</span>
                <a href="<?= e($pied('olivier')) ?>">Adopte un olivier</a>
                <a href="<?= e(AuthController::isAuthenticated() ? $pied('support') : 'index.php?action=register') ?>">Devenir vendeur</a>
                <a href="<?= e($pied('support')) ?>">Support</a>
            </nav>
            <nav aria-label="Informations">
                <span>Informations</span>
                <a href="<?= e(AuthController::isAuthenticated() && AuthController::currentRole() !== 'admin' ? 'index.php?action=faq' : 'index.php?action=login') ?>">Questions fréquentes</a>
                <a href="index.php?action=accueil">Accueil</a>
                <a href="<?= e(AuthController::isAuthenticated() ? 'index.php?action=profile' : 'index.php?action=login') ?>"><?= AuthController::isAuthenticated() ? 'Mon profil' : 'Connexion' ?></a>
            </nav>
        </div>
        <p class="site-foot-giant" aria-hidden="true">AgriNoVa</p>
        <div class="site-foot-bottom">
            <span>© 2026 AgriNoVa · Projet développé à Esprit School of Engineering</span>
            <span>Fait en Tunisie</span>
        </div>
    </div>
</footer>
