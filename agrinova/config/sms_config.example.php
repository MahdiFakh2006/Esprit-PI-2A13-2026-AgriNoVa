<?php
/**
 * config/sms_config.example.php — MODÈLE de configuration des SMS (API Twilio).  [AgriNoVa+] M2
 *
 * 1. Copiez ce fichier en config/sms_config.php
 * 2. Remplissez vos identifiants Twilio (console.twilio.com → Account Info).
 * 3. config/sms_config.php est dans .gitignore : vos secrets ne partent JAMAIS sur GitHub.
 *
 * Les variables d'environnement (TWILIO_ACCOUNT_SID, TWILIO_AUTH_TOKEN, TWILIO_FROM,
 * TWILIO_MESSAGING_SERVICE_SID, SMS_MODE) sont prioritaires sur ce fichier.
 *
 * SMS_MODE :
 *   'simulation' → aucun SMS réel n'est envoyé ; tout est enregistré dans l'historique (statut « envoyé », mode « simulation »).
 *                  Astuce démo : un numéro qui finit par 0000 (ex. +216 20 000 000) simule un échec Twilio.
 *   'reel'       → envoi réel via l'API officielle Twilio (Programmable Messaging).
 */
const SMS_MODE = 'simulation';

const TWILIO_ACCOUNT_SID           = 'ACxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx';
const TWILIO_AUTH_TOKEN            = 'votre_auth_token';
// Expéditeur : un numéro Twilio au format E.164 (ex. +15005550006) OU un Messaging Service (MG...).
// Si TWILIO_MESSAGING_SERVICE_SID est renseigné, il est utilisé à la place de TWILIO_FROM.
const TWILIO_FROM                  = '+1XXXXXXXXXX';
const TWILIO_MESSAGING_SERVICE_SID = '';

// Accepter d'autres pays que la Tunisie (+216) ? false = numéros tunisiens uniquement.
const SMS_ALLOW_INTERNATIONAL = false;

// Translittère les accents (é → e…) pour rester en alphabet GSM-7 : 160 caractères par SMS au lieu de 70.
const SMS_ASCII_ONLY = true;

// Fichier de certificats racine pour cURL (Windows/XAMPP : souvent nécessaire pour HTTPS).
// Exemple XAMPP : 'C:/xampp/apache/bin/curl-ca-bundle.crt'  — laisser '' pour utiliser la configuration de PHP.
const SMS_CA_BUNDLE = '';

const SMS_TIMEOUT = 15; // secondes
