<?php
/**
 * config/maps.example.php — modèle de configuration de la carte réelle (M7).
 * 1. Créez un compte gratuit sur https://cloud.maptiler.com et copiez votre clé API.
 * 2. Copiez ce fichier en config/maps.php (ignoré par git) et collez la clé ci-dessous.
 * 3. Dans MapTiler Cloud, limitez la clé à votre site (Allowed HTTP origins : http://localhost).
 * Sans clé, la carte utilise le plan OpenStreetMap (pas de vue satellite).
 */
if (!defined('MAPTILER_KEY')) {
    define('MAPTILER_KEY', '');
}
