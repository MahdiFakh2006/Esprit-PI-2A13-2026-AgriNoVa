<?php
/**
 * controllers/AiService.php
 * MODULE 5 — Intelligence artificielle de la plateforme :
 *   1. traduction automatique des réclamations (français ↔ arabe) ;
 *   2. bouton « Analyser avec l'IA » du Back Office : résumé, sentiment, priorité suggérée, brouillon de réponse.
 *
 * L'appel à l'IA se fait côté serveur (cURL) : la clé d'API n'est JAMAIS envoyée au navigateur.
 * Fournisseur d'IA :
 *   - Google Gemini, avec la MÊME clé que le diagnostic (M3) et la traduction des produits (M2) :
 *     GEMINI_API_KEY dans config/ai_config.php ;
 *   - ou Anthropic / OpenAI avec une clé propre au M5 dans config/ai.php (prioritaire si elle est remplie).
 * Si aucune clé n'est configurée, ou si l'IA ne répond pas, un mode « local » (mots-clés) prend le relais
 * pour l'analyse, et le service gratuit MyMemory assure la traduction.
 */
// Clé Gemini commune à tout le site (chargée AVANT config/ai.php pour éviter les constantes en double)
if (is_file(__DIR__ . '/../config/ai_config.php')) {
    require_once __DIR__ . '/../config/ai_config.php';
} else {
    require_once __DIR__ . '/../config/ai_config.example.php';
}
if (is_file(__DIR__ . '/../config/ai.php')) {
    require_once __DIR__ . '/../config/ai.php';
} else {
    require_once __DIR__ . '/../config/ai.example.php';
}

class AiService
{
    public const LANGUES = ['fr' => 'Français', 'ar' => 'Arabe'];

    // ==============================================================
    // OUTILS
    // ==============================================================

    /** Modèles Gemini essayés si le modèle principal est surchargé (503), indisponible ou trop lent. */
    private const MODELES_GEMINI_SECOURS = ['gemini-2.5-flash', 'gemini-flash-lite-latest', 'gemini-2.5-flash-lite'];

    /** Vrai si une vraie IA est utilisable (Gemini, ou clé Anthropic / OpenAI propre au M5). */
    public static function isConfigured(): bool
    {
        return self::cleM5() || self::cleGemini() !== '';
    }

    /** Nom du fournisseur affiché dans le Back Office. */
    public static function fournisseur(): string
    {
        if (self::cleM5()) {
            return AI_PROVIDER === 'openai' ? 'OpenAI' : 'Anthropic Claude';
        }
        return self::cleGemini() !== '' ? 'Google Gemini' : 'mode démo';
    }

    /** Clé Anthropic / OpenAI propre au M5 (config/ai.php) : prioritaire si elle est remplie. */
    private static function cleM5(): bool
    {
        return function_exists('curl_init') && defined('AI_API_KEY') && AI_API_KEY !== '' && AI_API_KEY !== 'COLLEZ_VOTRE_CLE_ICI'
            && in_array(AI_PROVIDER, ['anthropic', 'openai'], true);
    }

    /** Clé Gemini commune (config/ai_config.php ou variable d'environnement), vide si absente ou si cURL manque. */
    private static function cleGemini(): string
    {
        if (!function_exists('curl_init')) {
            return '';
        }
        $env = getenv('GEMINI_API_KEY');
        if ($env !== false && $env !== '') {
            return $env;
        }
        return defined('GEMINI_API_KEY') ? trim((string) GEMINI_API_KEY) : '';
    }

    /** Détecte la langue d'un texte : « ar » si les lettres arabes dominent, sinon « fr ». */
    public static function detectLanguage(string $text): string
    {
        $arabic = (int) preg_match_all('/\p{Arabic}/u', $text);
        $letters = (int) preg_match_all('/\p{L}/u', $text);
        return ($letters > 0 && $arabic / $letters > 0.3) ? 'ar' : 'fr';
    }

    // ==============================================================
    // 1. TRADUCTION AUTOMATIQUE
    // ==============================================================

    /**
     * Traduit le sujet et la description vers $cible ('fr' ou 'ar').
     * Renvoie ['sujet' => …, 'description' => …, 'mode' => 'ia'|'mymemory'] ou null en cas d'échec.
     */
    public static function translate(string $sujet, string $description, string $source, string $cible): ?array
    {
        if (!isset(self::LANGUES[$cible])) {
            return null;
        }
        if (self::isConfigured()) {
            $langue = $cible === 'ar' ? 'arabe standard' : 'français';
            $system = "Tu es un traducteur professionnel pour une plateforme agricole tunisienne. "
                . "Traduis fidèlement en $langue, sans rien ajouter ni commenter. "
                . "Réponds UNIQUEMENT avec un objet JSON de la forme {\"sujet\":\"...\",\"description\":\"...\"}.";
            $user = json_encode(['sujet' => $sujet, 'description' => $description], JSON_UNESCAPED_UNICODE);
            $data = self::extractJson(self::complete($system, (string) $user, 1500));
            if (isset($data['sujet'], $data['description']) && is_string($data['sujet']) && is_string($data['description'])
                && trim($data['sujet']) !== '' && trim($data['description']) !== '') {
                return ['sujet' => trim($data['sujet']), 'description' => trim($data['description']), 'mode' => 'ia'];
            }
            // L'IA n'a pas répondu : on se rabat sur MyMemory plutôt que d'afficher une erreur
        }

        // Mode démo (ou secours) : service gratuit MyMemory
        $s = self::myMemory($sujet, $source, $cible);
        $d = self::myMemory($description, $source, $cible);
        return ($s !== null && $d !== null) ? ['sujet' => $s, 'description' => $d, 'mode' => 'mymemory'] : null;
    }

    /** MyMemory limite chaque requête à ~500 caractères : on découpe le texte par phrases. */
    private static function myMemory(string $text, string $source, string $cible): ?string
    {
        if (!function_exists('curl_init')) {
            return null;
        }
        $parts = [];
        $current = '';
        foreach (preg_split('/(?<=[\.\!\?؟\n])\s*/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [$text] as $sentence) {
            if (mb_strlen($current . ' ' . $sentence) > 450 && $current !== '') {
                $parts[] = $current;
                $current = '';
            }
            while (mb_strlen($sentence) > 450) {          // phrase trop longue : on la coupe
                $parts[] = mb_substr($sentence, 0, 450);
                $sentence = mb_substr($sentence, 450);
            }
            $current = trim($current . ' ' . $sentence);
        }
        if ($current !== '') {
            $parts[] = $current;
        }

        $out = [];
        foreach ($parts as $part) {
            $url = 'https://api.mymemory.translated.net/get?q=' . rawurlencode($part) . '&langpair=' . rawurlencode($source . '|' . $cible);
            $ch = curl_init($url);
            curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 15, CURLOPT_CONNECTTIMEOUT => 8]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            $json = is_string($body) ? json_decode($body, true) : null;
            $txt = $json['responseData']['translatedText'] ?? null;
            if ($code !== 200 || !is_string($txt) || $txt === '') {
                return null;
            }
            $out[] = html_entity_decode($txt, ENT_QUOTES, 'UTF-8');
        }
        return $out ? implode(' ', $out) : null;
    }

    // ==============================================================
    // 2. « ANALYSER AVEC L'IA »
    // ==============================================================

    /**
     * Analyse une réclamation. Renvoie TOUJOURS un tableau :
     * ['resume','sentiment' (positif|neutre|negatif),'priorite' (urgente|moyenne|faible),'reponse','mode' (ia|local)]
     */
    public static function analyse(string $sujet, string $description, string $auteur, string $langue): array
    {
        if (self::isConfigured()) {
            $langueReponse = $langue === 'ar' ? 'arabe' : 'français';
            $system = "Tu es l'assistant du support de la plateforme agricole AgriNoVa (Tunisie). "
                . "Analyse la réclamation d'un utilisateur pour aider l'administrateur. "
                . "Réponds UNIQUEMENT avec un objet JSON : "
                . '{"resume":"2 phrases maximum, en français","sentiment":"positif|neutre|negatif",'
                . '"priorite":"urgente|moyenne|faible","reponse":"brouillon de réponse courtois et concret, en ' . $langueReponse . ', 5 phrases maximum"}. '
                . "Priorité urgente = perte financière, culture en danger, panne bloquante ou délai critique ; "
                . "faible = simple question ou suggestion ; sinon moyenne.";
            $user = "Auteur : $auteur\nSujet : $sujet\nDescription : $description";
            $data = self::extractJson(self::complete($system, $user, 900));
            if (is_array($data) && isset($data['resume'], $data['sentiment'], $data['priorite'], $data['reponse'])) {
                $sentiment = in_array($data['sentiment'], ['positif', 'neutre', 'negatif'], true) ? $data['sentiment'] : 'neutre';
                $priorite = in_array($data['priorite'], ['urgente', 'moyenne', 'faible'], true) ? $data['priorite'] : 'moyenne';
                return [
                    'resume'    => mb_substr(trim((string) $data['resume']), 0, 600),
                    'sentiment' => $sentiment,
                    'priorite'  => $priorite,
                    'reponse'   => mb_substr(trim((string) $data['reponse']), 0, 1800),
                    'mode'      => 'ia',
                ];
            }
            // L'IA n'a pas répondu correctement : on retombe sur l'analyse locale plutôt que d'afficher une erreur
        }
        return self::analyseLocale($sujet, $description, $auteur, $langue);
    }

    /** Analyse locale (mode démo, sans Internet) : mots-clés en français et en arabe. */
    private static function analyseLocale(string $sujet, string $description, string $auteur, string $langue): array
    {
        $texte = mb_strtolower($sujet . ' ' . $description);
        $has = static function (array $mots) use ($texte): int {
            $n = 0;
            foreach ($mots as $mot) {
                if (mb_strpos($texte, $mot) !== false) {
                    $n++;
                }
            }
            return $n;
        };

        $urgent = $has(['urgent', 'urgence', 'immédiat', 'immediat', 'danger', 'panne', 'bloqué', 'bloque', 'perdu', 'perte',
                        'sécheresse', 'avant demain', 'impossible', 'grave', 'عاجل', 'مستعجل', 'خطير', 'ضروري']);
        $faible = $has(['suggestion', 'question', 'information', 'renseignement', 'amélioration', 'amelioration', 'conseil', 'اقتراح', 'استفسار']);
        $negatif = $has(['pas', 'jamais', 'défectueux', 'defectueux', 'problème', 'probleme', 'erreur', 'incorrect', 'déçu', 'decu',
                         'mauvais', 'aucun', 'manque', 'incomplet', 'annulé', 'annule', 'مشكلة', 'خطأ', 'غير صحيح', 'لم']);
        $positif = $has(['merci', 'satisfait', 'excellent', 'bravo', 'parfait', 'شكرا']);

        $priorite = $urgent >= 2 || ($urgent >= 1 && $negatif >= 2) ? 'urgente' : ($faible >= 1 && $negatif === 0 ? 'faible' : 'moyenne');
        $sentiment = $negatif > $positif ? 'negatif' : ($positif > $negatif ? 'positif' : 'neutre');

        $premiere = trim((string) (preg_split('/(?<=[\.\!\?؟])\s+/u', trim($description), 2)[0] ?? ''));
        $resume = 'Réclamation « ' . $sujet . ' » : ' . mb_substr($premiere, 0, 220) . (mb_strlen($premiere) > 220 ? '…' : '');

        if ($langue === 'ar') {
            $reponse = "مرحباً {$auteur}،\nشكراً على تواصلكم معنا بخصوص « {$sujet} ». لقد تم استلام طلبكم وسيقوم فريق الدعم بمعالجته في أقرب وقت. "
                . "يرجى تزويدنا بأي تفاصيل إضافية قد تساعدنا على حل المشكلة.\nفريق AgriNoVa";
        } else {
            $reponse = "Bonjour $auteur,\nMerci de nous avoir contactés au sujet de « $sujet ». Votre demande est bien prise en charge par notre équipe"
                . ($priorite === 'urgente' ? ' en priorité' : '') . '. '
                . "Pouvez-vous nous communiquer les détails complémentaires utiles (référence, date, photo) afin que nous puissions la traiter rapidement ?\n"
                . "Cordialement,\nL’équipe AgriNoVa";
        }

        return ['resume' => $resume, 'sentiment' => $sentiment, 'priorite' => $priorite, 'reponse' => $reponse, 'mode' => 'local'];
    }

    // ==============================================================
    // APPEL HTTP AU FOURNISSEUR (cURL) — la clé reste côté serveur
    // ==============================================================

    private static function complete(string $system, string $user, int $maxTokens): ?string
    {
        if (!self::cleM5()) {
            return self::completeGemini($system, $user);
        }
        if (AI_PROVIDER === 'openai') {
            $url = 'https://api.openai.com/v1/chat/completions';
            $headers = ['Content-Type: application/json', 'Authorization: Bearer ' . AI_API_KEY];
            $payload = [
                'model'      => AI_MODEL,
                'max_tokens' => $maxTokens,
                'messages'   => [['role' => 'system', 'content' => $system], ['role' => 'user', 'content' => $user]],
            ];
        } else {
            $url = 'https://api.anthropic.com/v1/messages';
            $headers = ['Content-Type: application/json', 'x-api-key: ' . AI_API_KEY, 'anthropic-version: 2023-06-01'];
            $payload = [
                'model'      => AI_MODEL,
                'max_tokens' => $maxTokens,
                'system'     => $system,
                'messages'   => [['role' => 'user', 'content' => $user]],
            ];
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => AI_TIMEOUT,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);
        $body = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        if ($body === false) {
            error_log('Appel IA impossible : ' . curl_error($ch));
        }
        curl_close($ch);

        if (!is_string($body) || $code < 200 || $code >= 300) {
            error_log('Réponse IA inattendue (HTTP ' . $code . ')');  // jamais le détail à l'écran
            return null;
        }
        $json = json_decode($body, true);
        $text = AI_PROVIDER === 'openai'
            ? ($json['choices'][0]['message']['content'] ?? null)
            : ($json['content'][0]['text'] ?? null);
        return is_string($text) ? $text : null;
    }

    /** Appel à Google Gemini, avec modèles de secours si le modèle principal est surchargé ou trop lent. */
    private static function completeGemini(string $system, string $user): ?string
    {
        $cle = self::cleGemini();
        if ($cle === '') {
            return null;
        }
        @set_time_limit(180);
        $corps = [
            'systemInstruction' => ['parts' => [['text' => $system]]],
            'contents' => [['role' => 'user', 'parts' => [['text' => $user]]]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'temperature' => 0.3],
        ];
        $principal = defined('GEMINI_MODEL') && GEMINI_MODEL !== '' ? (string) GEMINI_MODEL : 'gemini-flash-latest';
        $modeles = array_values(array_unique(array_merge([$principal], self::MODELES_GEMINI_SECOURS)));
        $lents = 0;
        foreach ($modeles as $modele) {
            $essai = $corps;
            if (str_contains($modele, '2.5-flash')) {
                $essai['generationConfig']['thinkingConfig'] = ['thinkingBudget' => 0];   // réponse plus rapide
            }
            $ch = curl_init('https://generativelanguage.googleapis.com/v1beta/models/' . rawurlencode($modele) . ':generateContent');
            curl_setopt_array($ch, [
                CURLOPT_POST           => true,
                CURLOPT_HTTPHEADER     => ['Content-Type: application/json', 'x-goog-api-key: ' . $cle],
                CURLOPT_POSTFIELDS     => json_encode($essai, JSON_UNESCAPED_UNICODE),
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT        => 45,
                CURLOPT_CONNECTTIMEOUT => 10,
            ]);
            $body = curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $erreur = $body === false ? curl_error($ch) : '';
            curl_close($ch);
            if ($code === 200 && is_string($body)) {
                $json = json_decode($body, true);
                $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
                return is_string($text) ? $text : null;
            }
            error_log('M5 IA — Gemini ' . $modele . ' : HTTP ' . $code . ($erreur !== '' ? ' (' . $erreur . ')' : ''));
            if ($body === false && stripos($erreur, 'timed out') !== false && $lents++ === 0) {
                continue;   // trop lent : un seul essai de plus
            }
            if (!in_array($code, [404, 429, 500, 503], true)) {
                return null;   // clé refusée, pas d'Internet… : inutile d'essayer un autre modèle
            }
            usleep(400000);
        }
        return null;
    }

    /** Extrait l'objet JSON d'une réponse de l'IA (même entourée de ```json ... ```). */
    private static function extractJson(?string $text): ?array
    {
        if ($text === null) {
            return null;
        }
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start === false || $end === false || $end < $start) {
            return null;
        }
        $data = json_decode(substr($text, $start, $end - $start + 1), true);
        return is_array($data) ? $data : null;
    }
}
