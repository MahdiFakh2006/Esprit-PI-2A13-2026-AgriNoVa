<?php
/**
 * config/ai_config.example.php — MODÈLE de configuration de l'IA de traduction (API Claude d'Anthropic).  [AgriNoVa+] M2
 *
 * 1. Installez le SDK officiel :   composer install      (à la racine du projet, crée le dossier vendor/)
 * 2. Copiez ce fichier en config/ai_config.php et collez votre clé API (console.anthropic.com → API Keys),
 *    OU définissez la variable d'environnement ANTHROPIC_API_KEY (prioritaire),
 *    OU, en local, connectez-vous une fois avec « ant auth login » (le SDK lit ce profil automatiquement
 *    si Apache tourne sous votre compte Windows).
 * 3. config/ai_config.php et vendor/ sont dans .gitignore : la clé ne part JAMAIS sur GitHub.
 */
// Fournisseur de traduction :
//   'mymemory'  → GRATUIT, sans clé ni compte (conseillé pour la démo) ;
//   'gemini'    → Google Gemini : clé gratuite sur aistudio.google.com (API Keys) → GEMINI_API_KEY ci-dessous ;
//   'anthropic' → API Claude (payante) : « composer install » + ANTHROPIC_API_KEY ci-dessous.
const AI_PROVIDER       = 'mymemory';
const MYMEMORY_EMAIL    = '';                 // facultatif : votre e-mail augmente le quota gratuit quotidien de MyMemory
const GEMINI_API_KEY    = '';                 // ex. 'AIza...' : traduction (si AI_PROVIDER = 'gemini') ET diagnostic IA des feuilles (M3)
const GEMINI_MODEL      = 'gemini-flash-latest';
const DIAGNOSTIC_IA     = true;               // M3 : analyse des photos de feuilles par Gemini (si GEMINI_API_KEY est remplie) ; false = analyse des couleurs seule
const AI_ENABLED        = true;
const ANTHROPIC_API_KEY = '';                 // ex. 'sk-ant-...'  (laisser vide si variable d'environnement ou « ant auth login »)
const AI_MODEL          = 'claude-opus-5-5';  // modèle Claude utilisé pour les traductions
const AI_EFFORT         = 'medium';           // low | medium | high : profondeur de réflexion (medium = bon compromis qualité / délai)
const AI_MAX_APPELS     = 10;                 // nombre maximal de demandes de traduction par utilisateur…
const AI_FENETRE_SEC    = 600;                // …sur cette fenêtre de temps (10 minutes) : protège votre facture API
