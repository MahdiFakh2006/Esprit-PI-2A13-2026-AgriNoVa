<?php
/**
 * controllers/SMSService.php  —  [AgriNoVa+] MODULE 2 : notifications SMS
 * Communication avec l'API REST officielle de Twilio (Programmable Messaging), sans dépendance externe (cURL).
 *   POST https://api.twilio.com/2010-04-01/Accounts/{AccountSid}/Messages.json   → envoi
 *   GET  https://api.twilio.com/2010-04-01/Accounts/{AccountSid}/Messages/{Sid}.json → statut de livraison
 *
 * Ce service ne touche JAMAIS à la base de données (c'est le rôle de SMSController) :
 * il valide/normalise les numéros, prépare le texte, appelle Twilio et traduit les erreurs en français.
 * Les identifiants viennent des variables d'environnement ou de config/sms_config.php (hors GitHub).
 */
if (is_file(__DIR__ . '/../config/sms_config.php')) {
    require_once __DIR__ . '/../config/sms_config.php';
} else {
    require_once __DIR__ . '/../config/sms_config.example.php'; // modèle sans secret → mode simulation
}

class SMSService
{
    private const API_BASE = 'https://api.twilio.com/2010-04-01/Accounts/';

    /** Messages compréhensibles pour les codes d'erreur Twilio les plus fréquents. */
    private const ERREURS_TWILIO = [
        '20003' => 'Authentification Twilio refusée : vérifiez TWILIO_ACCOUNT_SID et TWILIO_AUTH_TOKEN.',
        '20404' => 'Ressource Twilio introuvable (SID du compte ou du message incorrect).',
        '20429' => 'Trop de requêtes envoyées à Twilio : réessayez dans quelques instants.',
        '21211' => 'Numéro de destinataire invalide.',
        '21408' => 'Envoi vers ce pays non autorisé : activez la Tunisie dans Twilio → Messaging → Settings → Geo permissions.',
        '21606' => 'Le numéro expéditeur (TWILIO_FROM) ne peut pas envoyer de SMS.',
        '21608' => 'Compte d’essai Twilio : ce numéro doit d’abord être vérifié dans la console (Verified Caller IDs).',
        '21610' => 'Le destinataire a refusé les SMS (STOP) : envoi bloqué.',
        '21612' => 'Twilio ne peut pas acheminer un SMS vers ce numéro depuis cet expéditeur.',
        '21614' => 'Ce numéro n’est pas un mobile capable de recevoir des SMS.',
        '21617' => 'Le message est trop long.',
        '21659' => 'L’expéditeur n’est pas un numéro Twilio valide pour ce compte.',
        '30003' => 'Téléphone du destinataire injoignable (éteint ou hors réseau).',
        '30005' => 'Numéro de destinataire inconnu ou inactif chez l’opérateur.',
        '30006' => 'Numéro fixe ou opérateur ne prenant pas en charge les SMS.',
        '30007' => 'Message filtré par l’opérateur (contenu ou expéditeur).',
        '30008' => 'Échec de livraison inconnu côté opérateur.',
    ];

    private string $mode;
    private string $accountSid;
    private string $authToken;
    private string $from;
    private string $messagingServiceSid;

    public function __construct()
    {
        $this->accountSid          = self::conf('TWILIO_ACCOUNT_SID');
        $this->authToken           = self::conf('TWILIO_AUTH_TOKEN');
        $this->from                = self::conf('TWILIO_FROM');
        $this->messagingServiceSid = self::conf('TWILIO_MESSAGING_SERVICE_SID');
        $mode = strtolower(self::conf('SMS_MODE', 'simulation'));
        // Sécurité : sans identifiants exploitables, on reste en simulation quoi qu'indique la configuration
        $this->mode = ($mode === 'reel' && $this->identifiantsValides()) ? 'reel' : 'simulation';
    }

    /** Variable d'environnement prioritaire, sinon constante de config/sms_config.php. */
    private static function conf(string $name, string $default = ''): string
    {
        $env = getenv($name);
        if ($env !== false && $env !== '') {
            return (string) $env;
        }
        return defined($name) ? (string) constant($name) : $default;
    }

    private function identifiantsValides(): bool
    {
        return preg_match('/^AC[0-9a-fA-F]{32}$/', $this->accountSid) === 1
            && $this->authToken !== '' && $this->authToken !== 'votre_auth_token'
            && (preg_match('/^MG[0-9a-fA-F]{32}$/', $this->messagingServiceSid) === 1
                || preg_match('/^\+[1-9]\d{6,14}$/', $this->from) === 1);
    }

    public function isSimulation(): bool
    {
        return $this->mode === 'simulation';
    }

    public function getMode(): string
    {
        return $this->mode;
    }

    /** SID masqué pour l'affichage dans le Back Office (jamais le jeton). */
    public function sidMasque(): string
    {
        return $this->accountSid === '' ? '—' : substr($this->accountSid, 0, 6) . str_repeat('•', 8) . substr($this->accountSid, -4);
    }

    // ==============================================================
    // NUMÉROS DE TÉLÉPHONE
    // ==============================================================

    /**
     * Normalise un numéro au format international E.164.
     * Tunisie : « 22 123 456 », « 0021622123456 », « 21622123456 », « +216 22-123-456 » → +21622123456
     * @return string|null null si le numéro est inutilisable pour un SMS
     */
    public static function normaliserNumero(string $brut): ?string
    {
        $n = preg_replace('/[\s.\-()\/]/', '', trim($brut)) ?? '';
        if (str_starts_with($n, '00')) {
            $n = '+' . substr($n, 2);
        }
        if (preg_match('/^\d{8}$/', $n)) {          // numéro tunisien national
            $n = '+216' . $n;
        } elseif (preg_match('/^216\d{8}$/', $n)) { // indicatif sans « + »
            $n = '+' . $n;
        }
        if (str_starts_with($n, '+216')) {
            // Mobiles tunisiens : 2x (Ooredoo), 4x (Tunisie Télécom / MVNO), 5x (Orange), 9x (Tunisie Télécom).
            // Les fixes (3x, 7x) et les numéros spéciaux (8x) ne reçoivent pas de SMS.
            return preg_match('/^\+216[2459]\d{7}$/', $n) ? $n : null;
        }
        if (self::internationalAutorise() && preg_match('/^\+[1-9]\d{7,14}$/', $n)) {
            return $n;
        }
        return null;
    }

    /** Message d'erreur si le numéro est refusé, null s'il est valide. */
    public static function erreurNumero(string $brut): ?string
    {
        if (trim($brut) === '') {
            return 'Numéro de téléphone manquant.';
        }
        if (self::normaliserNumero($brut) !== null) {
            return null;
        }
        $n = preg_replace('/\D/', '', $brut) ?? '';
        if (preg_match('/^(216)?[378]\d{7}$/', $n)) {
            return 'Numéro fixe ou spécial tunisien : il ne peut pas recevoir de SMS (mobile 2x, 4x, 5x ou 9x attendu).';
        }
        return self::internationalAutorise()
            ? 'Numéro invalide : format international attendu (ex. +216 22 123 456).'
            : 'Numéro invalide : mobile tunisien attendu (8 chiffres commençant par 2, 4, 5 ou 9, éventuellement précédés de +216).';
    }

    private static function internationalAutorise(): bool
    {
        return defined('SMS_ALLOW_INTERNATIONAL') && SMS_ALLOW_INTERNATIONAL === true;
    }

    /** +21622123456 → +216 22 ••• 456 (affichage côté client). */
    public static function masquer(string $e164): string
    {
        if (preg_match('/^\+216(\d{2})\d{3}(\d{3})$/', $e164, $m)) {
            return '+216 ' . $m[1] . ' ••• ' . $m[2];
        }
        return strlen($e164) > 6 ? substr($e164, 0, 4) . '•••' . substr($e164, -3) : $e164;
    }

    // ==============================================================
    // TEXTE DU SMS
    // ==============================================================

    /** Translittère les caractères hors alphabet GSM-7 (é → e, ’ → ', « » → "…). */
    public static function versGsm(string $texte): string
    {
        $map = [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'ã' => 'a', 'ç' => 'c', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ì' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ò' => 'o', 'õ' => 'o',
            'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ú' => 'u', 'ÿ' => 'y', 'ñ' => 'n', 'œ' => 'oe', 'æ' => 'ae',
            'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Ç' => 'C', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E', 'Î' => 'I', 'Ï' => 'I',
            'Ô' => 'O', 'Ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Œ' => 'OE', 'Æ' => 'AE',
            '’' => "'", '‘' => "'", '«' => '"', '»' => '"', '“' => '"', '”' => '"', '–' => '-', '—' => '-', '…' => '...',
            "\u{00A0}" => ' ', "\u{202F}" => ' ', '°' => 'o', '€' => 'EUR', '•' => '-',
        ];
        return strtr($texte, $map);
    }

    /** Nombre de segments facturés par Twilio (GSM-7 : 160 / 153 ; Unicode : 70 / 67). */
    public static function segments(string $texte): int
    {
        $gsm = preg_match('/^[\x0A\x0D\x20-\x7E£¥èéùìòÇØøÅåΔ_ΦΓΛΩΠΨΣΘΞÆæßÉÄÖÑÜ§¿äöñüà¡]*$/u', $texte) === 1;
        $len = function_exists('mb_strlen') ? mb_strlen($texte) : strlen($texte);
        if ($gsm) {
            $len += preg_match_all('/[\^{}\\\\\[\]~|]/', $texte); // caractères « étendus » comptés double
            return $len <= 160 ? 1 : (int) ceil($len / 153);
        }
        return $len <= 70 ? 1 : (int) ceil($len / 67);
    }

    /** Prépare le texte final : espaces nettoyés, translittération GSM si activée. */
    public static function preparerTexte(string $texte): string
    {
        $texte = trim(preg_replace('/[ \t]+/', ' ', $texte) ?? '');
        if (!defined('SMS_ASCII_ONLY') || SMS_ASCII_ONLY === true) {
            $texte = self::versGsm($texte);
        }
        return $texte;
    }

    // ==============================================================
    // ENVOI
    // ==============================================================

    /**
     * Envoie un SMS (ou le simule).
     * @return array{ok: bool, simulation: bool, sid: ?string, statut_twilio: ?string, code: ?string, erreur: ?string}
     */
    public function envoyer(string $e164, string $texte): array
    {
        if ($this->isSimulation()) {
            // Démo des erreurs : un numéro qui se termine par 0000 se comporte comme un mobile refusé par Twilio
            if (str_ends_with($e164, '0000')) {
                return $this->resultat(false, null, 'failed', '21614', self::ERREURS_TWILIO['21614'] . ' (simulation)');
            }
            return $this->resultat(true, 'SIM' . strtoupper(bin2hex(random_bytes(15))), 'simulated', null, null);
        }

        $champs = ['To' => $e164, 'Body' => $texte];
        if ($this->messagingServiceSid !== '') {
            $champs['MessagingServiceSid'] = $this->messagingServiceSid;
        } else {
            $champs['From'] = $this->from;
        }
        [$http, $json, $curlErreur] = $this->requete('POST', self::API_BASE . rawurlencode($this->accountSid) . '/Messages.json', $champs);

        if ($curlErreur !== null) {
            return $this->resultat(false, null, null, 'CURL', $curlErreur);
        }
        if ($http >= 200 && $http < 300 && isset($json['sid'])) {
            // queued / accepted / sending : Twilio a accepté le message, la livraison se fait ensuite
            return $this->resultat(true, (string) $json['sid'], (string) ($json['status'] ?? 'queued'), null, null);
        }
        return $this->resultat(false, null, null, (string) ($json['code'] ?? 'HTTP' . $http), $this->messageErreur($json, $http));
    }

    /**
     * Interroge Twilio pour connaître l'état de livraison d'un message déjà envoyé.
     * @return array{ok: bool, statut_twilio: ?string, code: ?string, erreur: ?string}
     */
    public function consulterStatut(string $sid): array
    {
        if ($this->isSimulation() || !preg_match('/^(SM|MM)[0-9a-fA-F]{32}$/', $sid)) {
            return ['ok' => false, 'statut_twilio' => null, 'code' => null, 'erreur' => 'Statut consultable uniquement pour un SMS réel envoyé par Twilio.'];
        }
        [$http, $json, $curlErreur] = $this->requete('GET', self::API_BASE . rawurlencode($this->accountSid) . '/Messages/' . rawurlencode($sid) . '.json');
        if ($curlErreur !== null) {
            return ['ok' => false, 'statut_twilio' => null, 'code' => 'CURL', 'erreur' => $curlErreur];
        }
        if ($http !== 200) {
            return ['ok' => false, 'statut_twilio' => null, 'code' => (string) ($json['code'] ?? 'HTTP' . $http), 'erreur' => $this->messageErreur($json, $http)];
        }
        $code = isset($json['error_code']) && $json['error_code'] !== null ? (string) $json['error_code'] : null;
        return [
            'ok' => true,
            'statut_twilio' => (string) ($json['status'] ?? ''),
            'code' => $code,
            'erreur' => $code !== null ? (self::ERREURS_TWILIO[$code] ?? (string) ($json['error_message'] ?? 'Erreur de livraison ' . $code)) : null,
        ];
    }

    /** @return array{0: int, 1: array, 2: ?string} [code HTTP, réponse JSON décodée, erreur réseau] */
    private function requete(string $methode, string $url, array $champs = []): array
    {
        if (!function_exists('curl_init')) {
            return [0, [], 'Extension PHP cURL désactivée : activez « extension=curl » dans php.ini.'];
        }
        $ch = curl_init($url);
        $options = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD        => $this->accountSid . ':' . $this->authToken, // Basic Auth Twilio
            CURLOPT_TIMEOUT        => defined('SMS_TIMEOUT') ? (int) SMS_TIMEOUT : 15,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_SSL_VERIFYPEER => true,   // on ne désactive JAMAIS la vérification du certificat
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
            CURLOPT_USERAGENT      => 'AgriNoVa-SMS/1.0',
        ];
        $ca = self::conf('SMS_CA_BUNDLE');
        if ($ca !== '' && is_file($ca)) {
            $options[CURLOPT_CAINFO] = $ca;
        }
        if ($methode === 'POST') {
            $options[CURLOPT_POST] = true;
            $options[CURLOPT_POSTFIELDS] = http_build_query($champs, '', '&', PHP_QUERY_RFC3986);
        }
        curl_setopt_array($ch, $options);
        $body = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $err = curl_error($ch);
        curl_close($ch);

        if ($body === false || $errno !== 0) {
            error_log('Twilio cURL #' . $errno . ' : ' . $err);
            $msg = in_array($errno, [60, 77], true)
                ? 'Certificat SSL non vérifiable : renseignez SMS_CA_BUNDLE (ex. C:/xampp/apache/bin/curl-ca-bundle.crt) ou curl.cainfo dans php.ini.'
                : ($errno === 28 ? 'Twilio n’a pas répondu à temps (délai dépassé).' : 'Connexion à Twilio impossible (réseau).');
            return [$http, [], $msg];
        }
        $json = json_decode((string) $body, true);
        return [$http, is_array($json) ? $json : [], null];
    }

    private function messageErreur(array $json, int $http): string
    {
        $code = (string) ($json['code'] ?? '');
        if ($code !== '' && isset(self::ERREURS_TWILIO[$code])) {
            return self::ERREURS_TWILIO[$code];
        }
        if (!empty($json['message'])) {
            return mb_substr('Twilio : ' . (string) $json['message'], 0, 250);
        }
        return 'Réponse inattendue de Twilio (HTTP ' . $http . ').';
    }

    private function resultat(bool $ok, ?string $sid, ?string $statutTwilio, ?string $code, ?string $erreur): array
    {
        return [
            'ok' => $ok, 'simulation' => $this->isSimulation(), 'sid' => $sid,
            'statut_twilio' => $statutTwilio, 'code' => $code, 'erreur' => $erreur,
        ];
    }
}
