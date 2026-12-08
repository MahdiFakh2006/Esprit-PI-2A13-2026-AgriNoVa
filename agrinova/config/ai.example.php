<?php
/**
 * config/ai.example.php — M5 : modèle de configuration de l'IA des réclamations (analyse et traduction).
 * Pour utiliser une vraie IA : copiez ce fichier en config/ai.php (ignoré par git), mettez AI_ENABLED à true
 * et votre clé. NE COMMITEZ JAMAIS config/ai.php.
 * Sans clé : l'analyse se fait en mode local (mots-clés) et la traduction passe par le service gratuit MyMemory.
 */
if (!defined('AI_ENABLED')) {
    define('AI_ENABLED', false);
}
if (!defined('AI_PROVIDER')) {
    define('AI_PROVIDER', 'anthropic'); // 'anthropic' ou 'openai'
}
if (!defined('AI_API_KEY')) {
    define('AI_API_KEY', '');
}
if (!defined('AI_MODEL')) {
    define('AI_MODEL', 'claude-haiku-5-5');
}
if (!defined('AI_TIMEOUT')) {
    define('AI_TIMEOUT', 20);
}
