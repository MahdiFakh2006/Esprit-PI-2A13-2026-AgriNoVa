<?php
/**
 * views/error_404.php — page introuvable.
 */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Page introuvable · AgriNoVa</title>
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body class="front">
<main class="error-page">
    <p class="error-code">404</p>
    <h1>Page introuvable</h1>
    <p class="muted">La page demandée n’existe pas.</p>
    <a class="btn btn-primary" href="index.php">Retour à l’accueil</a>
</main>
</body>
</html>
