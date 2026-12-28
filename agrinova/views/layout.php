<?php
/**
 * views/layout.php — habillage du FRONT OFFICE : même en-tête et même pied de page que la page d'accueil
 * (maquette « FO · Accueil »), le menu dépend du rôle et indique le compte connecté.
 * Attend : $title (string), $content (HTML préparé par la vue) ; facultatif : $bodyClass.
 */
$flashes = AuthController::takeFlashes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'AgriNoVa') ?> · AgriNoVa</title>
    <link rel="icon" type="image/svg+xml" href="<?= asset('assets/img/logo-agrinova.svg') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/reclamations.css') ?>">
    <script src="<?= asset('assets/js/validation.js') ?>" defer></script>
    <script src="<?= asset('assets/js/notifications.js') ?>" defer></script>
    <script src="<?= asset('assets/js/reclamations.js') ?>" defer></script>
</head>
<?php $notifNb = AuthController::isAuthenticated() ? NotificationController::unreadCount(AuthController::currentUserId()) : 0; ?>
<body class="front <?= e($bodyClass ?? '') ?>"<?php if (AuthController::isAuthenticated()): ?> data-notif-poll="1" data-notif-initial="<?= e($notifNb) ?>"<?php endif; ?>>
<?php $siteHeadClass = 'site-head-solid'; require __DIR__ . '/_site_header.php'; ?>

<main class="container">
    <?php foreach ($flashes as $flash): ?>
        <div class="alert alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div>
    <?php endforeach; ?>
    <?= $content ?>
</main>

<?php require __DIR__ . '/_site_footer.php'; ?>
<div id="toast-zone" aria-live="polite"></div>
</body>
</html>
