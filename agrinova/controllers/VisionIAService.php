<?php
/**
 * controllers/VisionIAService.php
 * Module 3 – Diagnostic IA : analyse de la photo par une IA de vision (Google Gemini).
 *
 * L'IA reçoit la photo de la feuille + la liste des maladies CONNUES pour la culture choisie,
 * et doit répondre en JSON : feuille saine ou non, quelle maladie du catalogue, confiance, explication.
 * Le serveur CONTRÔLE ensuite la réponse : la maladie doit faire partie de la liste envoyée,
 * la confiance est ramenée entre 0 et 100. L'IA ne peut donc jamais inventer une maladie.
 *
 * Si l'IA n'est pas disponible (pas de clé, cURL désactivé, pas d'Internet, quota…),
 * analyser() renvoie null et AnalyseController utilise l'analyse des couleurs (mode hors ligne).
 * La clé vient de config/ai_config.php (GEMINI_API_KEY), fichier exclu de GitHub.
 */
if (is_file(__DIR__ . '/../config/ai_config.php')) {
    require_once __DIR__ . '/../config/ai_config.php';
} else {
    require_once __DIR__ . '/../config/ai_config.example.php';
}

class VisionIAService
{
    private const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';
    private const TIMEOUT = 45;   // secondes par essai
    private const COTE_MAX = 768; // la photo est réduite à 768 px maximum avant l'envoi (envoi rapide, assez de détails)
    /** Modèles essayés si le modèle principal est surchargé (erreur 503) ou indisponible. */
    private const MODELES_SECOURS = ['gemini-2.5-flash', 'gemini-flash-lite-latest', 'gemini-2.5-flash-lite'];

    /** Raison du dernier échec (message clair pour l'utilisateur), null si le dernier appel a réussi. */
    public static ?string $derniereErreur = null;

    private const CONSIGNE = <<<TXT
Tu es un agronome expert en maladies des plantes cultivées en Tunisie.
On te donne la photo d'UNE feuille, la culture déclarée par l'agriculteur et la liste des maladies connues pour cette culture.
Règles :
- Si la feuille est saine (pas de taches, pas de jaunissement anormal, pas de dépôt), réponds "saine": true et "id_maladie": null.
- Sinon, choisis la maladie la plus probable UNIQUEMENT parmi la liste fournie (son "id").
- Si les symptômes ne correspondent à aucune maladie de la liste, réponds "saine": false et "id_maladie": null.
- Si la photo ne montre pas une feuille de plante, réponds "feuille": false.
- "atteinte" : pourcentage estimé de la surface de la feuille qui est touchée (0 à 100).
- "confiance" est un nombre entre 0 et 100. Sois prudent : une photo floue ou ambiguë donne une confiance basse.
- "explication" : 1 à 3 phrases simples en français, pour un agriculteur (ce que tu vois sur la feuille).
Réponds UNIQUEMENT avec un objet JSON :
{"feuille": true, "saine": false, "id_maladie": 3, "atteinte": 25, "confiance": 80, "explication": "..."}
TXT;

    /** L'IA peut-elle être utilisée sur ce serveur ? */
    public static function disponible(): bool
    {
        if (defined('DIAGNOSTIC_IA') && DIAGNOSTIC_IA === false) {
            return false;   // désactivation volontaire dans config/ai_config.php
        }
        return function_exists('curl_init') && self::cle() !== '';
    }

    /** Pourquoi l'IA n'est pas utilisable (message pour l'utilisateur), ou null si tout est prêt. */
    public static function probleme(): ?string
    {
        if (defined('DIAGNOSTIC_IA') && DIAGNOSTIC_IA === false) {
            return 'Le diagnostic par IA est désactivé (DIAGNOSTIC_IA = false dans config/ai_config.php).';
        }
        if (!function_exists('curl_init')) {
            return 'L’extension cURL de PHP est désactivée : activez « extension=curl » dans php.ini puis redémarrez Apache.';
        }
        if (self::cle() === '') {
            return 'Clé Gemini absente : renseignez GEMINI_API_KEY dans config/ai_config.php.';
        }
        return null;
    }

    private static function cle(): string
    {
        $env = getenv('GEMINI_API_KEY');
        if ($env !== false && $env !== '') {
            return $env;
        }
        return defined('GEMINI_API_KEY') ? trim((string) GEMINI_API_KEY) : '';
    }

    /**
     * @param array $maladies lignes [id_maladie, nom, symptomes, couleur_symptome] de la culture
     * @return array|null ['feuille' => bool, 'id_maladie' => ?int, 'saine' => bool, 'atteinte' => ?float, 'confiance' => float, 'explication' => string]
     *                    ou null si l'IA n'a pas pu répondre (le serveur utilise alors l'analyse des couleurs)
     */
    public function analyser(string $cheminImage, string $culture, array $maladies): ?array
    {
        if (!self::disponible() || !is_file($cheminImage)) {
            return null;
        }
        @set_time_limit(180);   // plusieurs essais possibles : PHP ne doit pas s'arrêter avant
        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($cheminImage);
        if (!in_array($mime, ['image/jpeg', 'image/png'], true)) {
            return null;
        }
        $liste = array_map(static fn(array $m) => [
            'id' => (int) $m['id_maladie'],
            'nom' => (string) $m['nom'],
            'symptomes' => (string) ($m['symptomes'] ?? ''),
        ], $maladies);

        $texte = 'Culture déclarée : ' . $culture . "\nMaladies connues pour cette culture :\n"
            . json_encode($liste, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

        $corps = [
            'systemInstruction' => ['parts' => [['text' => self::CONSIGNE]]],
            'contents' => [[
                'role' => 'user',
                'parts' => [
                    ['inline_data' => self::imageReduite($cheminImage, $mime)],
                    ['text' => $texte],
                ],
            ]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.1],
        ];
        // Modèle de config/ai_config.php d'abord ; s'il est surchargé (503), indisponible ou introuvable,
        // on essaie automatiquement les modèles de secours.
        $principal = defined('GEMINI_MODEL') && GEMINI_MODEL !== '' ? (string) GEMINI_MODEL : 'gemini-flash-latest';
        $modeles = array_values(array_unique(array_merge([$principal], self::MODELES_SECOURS)));
        $delaisDepasses = 0;
        foreach ($modeles as $i => $modele) {
            $essai = $corps;
            if (str_contains($modele, '2.5-flash')) {
                // pas de « réflexion » préalable : réponse bien plus rapide pour une tâche simple
                $essai['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];
            }
            [$code, $data] = self::post(sprintf(self::URL, rawurlencode($modele)), $essai);
            $delaiDepasse = $code === 0 && stripos((string) self::$erreurCurl, 'timed out') !== false;
            if ($delaiDepasse && $delaisDepasses++ === 0) {
                // trop lent : on tente UNE fois le modèle suivant (plus léger) avant d'abandonner
                error_log('Diagnostic IA — ' . $modele . ' trop lent, essai du modèle suivant');
                continue;
            }
            if (!in_array($code, [404, 429, 500, 503], true)) {
                break;   // succès, ou erreur qui ne dépend pas du modèle (clé refusée, pas d'Internet…)
            }
            error_log('Diagnostic IA — ' . $modele . ' indisponible (HTTP ' . $code . '), essai du modèle suivant');
            if ($i < count($modeles) - 1) {
                usleep(400000);
            }
        }
        self::$derniereErreur = null;
        if ($code !== 200) {
            $msg = (string) ($data['error']['message'] ?? '');
            error_log('Diagnostic IA — Gemini HTTP ' . $code . ' : ' . mb_substr($msg, 0, 300));
            self::$derniereErreur = match (true) {
                $code === 0 && stripos((string) self::$erreurCurl, 'timed out') !== false =>
                    'Gemini met trop de temps à répondre (serveurs chargés ou connexion lente) : réessayez dans un instant.',
                $code === 0 => 'Impossible de joindre Gemini : ' . (self::$erreurCurl ?: 'pas de réponse')
                    . (stripos((string) self::$erreurCurl, 'SSL') !== false || stripos((string) self::$erreurCurl, 'certificate') !== false
                        ? ' → réglez curl.cainfo dans php.ini (C:\\xampp\\apache\\bin\\curl-ca-bundle.crt) puis redémarrez Apache.' : ''),
                stripos($msg, 'API key') !== false || $code === 401 || $code === 403 => 'Clé Gemini refusée : vérifiez GEMINI_API_KEY (clé supprimée, mal copiée ou espace en trop).',
                $code === 404 => 'Modèle Gemini introuvable : mettez GEMINI_MODEL = \'gemini-flash-latest\' (ou \'gemini-2.5-flash\').',
                $code === 429 => 'Quota Gemini atteint : attendez une minute puis réessayez.',
                $code === 503 || $code === 500 => 'Les serveurs Gemini sont surchargés en ce moment (tous les modèles ont été essayés) : réessayez dans une minute.',
                default => 'Gemini a refusé la demande (erreur ' . $code . ')' . ($msg !== '' ? ' : ' . mb_substr($msg, 0, 160) : '.'),
            };
            return null;
        }
        $brut = (string) ($data['candidates'][0]['content']['parts'][0]['text'] ?? '');
        $json = json_decode((string) preg_replace('/^```(?:json)?\s*|\s*```$/', '', trim($brut)), true);
        if (!is_array($json)) {
            $raison = (string) ($data['candidates'][0]['finishReason'] ?? ($data['promptFeedback']['blockReason'] ?? ''));
            self::$derniereErreur = 'Réponse de Gemini illisible' . ($raison !== '' ? ' (' . $raison . ')' : '') . ' : réessayez.';
            return null;
        }
        return self::verifier($json, $liste);
    }

    /**
     * Réduit la photo (768 px maximum, JPEG) avant l'envoi : quelques dizaines de Ko au lieu de plusieurs Mo.
     * Sans l'extension GD, la photo est envoyée telle quelle.
     */
    private static function imageReduite(string $chemin, string $mime): array
    {
        $brut = (string) file_get_contents($chemin);
        if (!function_exists('imagecreatefromstring') || ($src = @imagecreatefromstring($brut)) === false) {
            return ['mime_type' => $mime, 'data' => base64_encode($brut)];
        }
        $l = imagesx($src);
        $h = imagesy($src);
        $ratio = min(1, self::COTE_MAX / max($l, $h));
        $nl = max(1, (int) round($l * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        $dst = imagecreatetruecolor($nl, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));   // fond blanc pour les PNG transparents
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nl, $nh, $l, $h);
        ob_start();
        imagejpeg($dst, null, 82);
        $jpeg = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);
        return ['mime_type' => 'image/jpeg', 'data' => base64_encode($jpeg)];
    }

    /** Contrôle côté serveur de la réponse de l'IA (on ne lui fait jamais confiance aveuglément). */
    private static function verifier(array $json, array $liste): array
    {
        $ids = array_column($liste, 'id');
        $id = isset($json['id_maladie']) && is_numeric($json['id_maladie']) ? (int) $json['id_maladie'] : null;
        if ($id !== null && !in_array($id, $ids, true)) {
            $id = null;   // maladie hors catalogue : refusée
        }
        $saine = ($json['saine'] ?? false) === true && $id === null;
        $confiance = is_numeric($json['confiance'] ?? null) ? (float) $json['confiance'] : 50.0;
        if (!$saine && $id === null) {
            $confiance = min($confiance, 40.0);   // symptômes sans maladie du catalogue : on conseille un expert
        }
        $atteinte = is_numeric($json['atteinte'] ?? null) ? round(max(0, min(100, (float) $json['atteinte'])), 2) : null;
        $explication = trim(strip_tags((string) ($json['explication'] ?? '')));
        return [
            'feuille' => ($json['feuille'] ?? true) !== false,
            'id_maladie' => $id,
            'saine' => $saine,
            'atteinte' => $atteinte,
            'confiance' => round(max(0, min(99, $confiance)), 1),   // 100 % est réservé à la validation de l'expert
            'explication' => mb_substr($explication, 0, 400),
        ];
    }

    private static ?string $erreurCurl = null;

    /** @return array [code HTTP (0 = pas de réponse), réponse décodée] */
    private static function post(string $url, array $corps): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => self::TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($corps, JSON_UNESCAPED_UNICODE),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'x-goog-api-key: ' . self::cle()],
        ]);
        $reponse = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        self::$erreurCurl = null;
        if ($reponse === false) {
            self::$erreurCurl = curl_error($ch);
            error_log('Diagnostic IA — cURL : ' . self::$erreurCurl);
        }
        curl_close($ch);
        $data = is_string($reponse) ? json_decode($reponse, true) : null;
        return [$reponse === false ? 0 : $code, is_array($data) ? $data : []];
    }
}
