<?php
/**
 * controllers/ChatbotFormationController.php
 * Module 6 – Formations : assistant conversationnel (outil IA) relié à la base de données.
 *
 *  1. Compréhension du message (traitement du langage) : le texte est normalisé (minuscules, sans accents),
 *     puis chaque intention reçoit un score selon les mots-clés trouvés. On détecte aussi le niveau
 *     (débutant / intermédiaire / avancé) et les thèmes demandés (drones, irrigation…).
 *  2. Recommandation : chaque formation à venir reçoit un score (niveau, thème demandé, historique de
 *     l'agriculteur, usage du Diagnostic IA, places, date) ; les 3 meilleures sont proposées avec leurs raisons.
 *  3. Résumé d'une formation passée : résumé automatique par extraction (les phrases du programme les plus
 *     représentatives selon la fréquence des mots) + chiffres tirés de la base (présents, note moyenne…).
 *
 * Jointures : formation ⨝ utilisateur (formateur), inscription ⨝ formation, analyse (M3) pour le profil.
 * La conversation est enregistrée dans la table chatbot_message (Utilisateur 1 — N Message).
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/FormationController.php';
require_once __DIR__ . '/../models/ChatbotMessageModel.php';
require_once __DIR__ . '/../models/FormationModel.php';

class ChatbotFormationController
{
    public const MESSAGE_MAX = 300;          // caractères par message
    public const MESSAGES_PAR_MINUTE = 8;    // anti-abus
    public const HISTORIQUE = 40;            // messages réaffichés à l'ouverture
    private const NB_RECOMMANDATIONS = 3;

    private const ORDRE_NIVEAUX = ['debutant' => 1, 'intermediaire' => 2, 'avance' => 3];

    /** Mots-clés (normalisés, sans accents) → intention. */
    private const INTENTIONS = [
        'resume'      => ['resum', 'synthese', 'recap', 'rappel', 'retenir', 'j\'ai suivi', 'deja suivi', 'deja passe',
                          'derniere formation', 'formation passee', 'formations passees', 'ce que j\'ai appris'],
        'mes'         => ['mes inscriptions', 'mes formations', 'je suis inscrit', 'suis-je inscrit', 'mes sessions'],
        'recommander' => ['recommand', 'conseil', 'propos', 'sugger', 'quelle formation', 'quoi suivre', 'que suivre',
                          'apprendre', 'niveau', 'debutant', 'intermediaire', 'avance', 'expert', 'je veux', 'cherche',
                          'adapte', 'pour moi', 'novice'],
        'calendrier'  => ['calendrier', 'agenda', 'planning', 'quand', 'date', 'prochaine', 'a venir', 'ce mois', 'semaine'],
        'aide'        => ['aide', 'help', 'que peux', 'tu fais quoi', 'comment ca marche', 'tu sais faire'],
        'saluer'      => ['bonjour', 'salut', 'bonsoir', 'salam', 'aslema', 'hello', 'coucou'],
        'merci'       => ['merci', 'parfait', 'super', 'genial'],
    ];

    /** Mots-clés → niveau déclaré par l'agriculteur. */
    private const MOTS_NIVEAU = [
        'debutant'      => ['debutant', 'novice', 'je commence', 'je debute', 'nouveau', 'zero', 'pas d\'experience', 'peu d\'experience'],
        'intermediaire' => ['intermediaire', 'moyen', 'quelques annees', 'un peu d\'experience'],
        'avance'        => ['avance', 'expert', 'confirme', 'professionnel', 'experimente', 'maitrise'],
    ];

    /** Mots-clés → thème de formation (FormationController::THEMES). */
    private const MOTS_THEME = [
        'Irrigation'                => ['irrigation', 'goutte', 'arros', 'electrovanne'],
        'Gestion de l’eau'          => [' eau', '\'eau', 'secheresse', 'pluie', 'hydrique'],
        'Drones'                    => ['drone', 'pulveris', 'cartograph', 'ndvi', 'vol'],
        'Capteurs'                  => ['capteur', 'humidite', 'sonde', 'iot', 'mesure'],
        'Intelligence artificielle' => ['intelligence', ' ia ', 'diagnostic', 'maladie', 'photo'],
        'Agriculture biologique'    => ['bio', 'compost', 'engrais', 'naturel', 'certification'],
    ];

    /** Mots vides ignorés par le résumé et la recherche de titre. */
    private const MOTS_VIDES = ['les', 'des', 'une', 'pour', 'avec', 'dans', 'sur', 'par', 'est', 'sont', 'leur', 'leurs',
        'qui', 'que', 'aux', 'du', 'de', 'la', 'le', 'et', 'en', 'un', 'au', 'ce', 'cette', 'ces', 'son', 'ses', 'mon',
        'mes', 'ma', 'nous', 'vous', 'ils', 'elle', 'elles', 'plus', 'tout', 'tous', 'comment', 'enfin', 'chaque',
        'formation', 'formations', 'participants', 'resume', 'resumer', 'moi', 'derniere', 'fais', 'faire', 'peux',
        'donne', 'donner', 'stp', 'svp', 'suivi', 'suivie', 'deja', 'passee', 'avoir', 'sera', 'leurs', 'seance'];

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // CONVERSATION (lecture, envoi, effacement)
    // ==============================================================

    /** @return ChatbotMessageModel[] les derniers messages, du plus ancien au plus récent */
    public function historique(int $userId): array
    {
        $stmt = $this->db->prepare('SELECT * FROM chatbot_message WHERE id_utilisateur = :u
                                    ORDER BY date_message DESC, id_message DESC LIMIT ' . self::HISTORIQUE);
        $stmt->execute(['u' => $userId]);
        return array_reverse(array_map([ChatbotMessageModel::class, 'fromArray'], $stmt->fetchAll()));
    }

    /** Vrai si le script database/m6_chatbot_calendrier.sql a été importé (table et colonnes présentes). */
    public function estInstalle(): bool
    {
        try {
            $this->db->query('SELECT niveau, programme FROM formation LIMIT 1');
            $this->db->query('SELECT id_message FROM chatbot_message LIMIT 1');
            return true;
        } catch (PDOException $e) {
            return false;
        }
    }

    /**
     * Reçoit un message, l'enregistre, calcule la réponse et l'enregistre.
     * @return array ['erreur' => string] ou ['messages' => [utilisateur, assistant]]
     */
    public function repondre(int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['erreur' => 'Jeton de sécurité invalide. Rechargez la page.'];
        }
        $texte = trim(preg_replace('/\s+/u', ' ', (string) ($post['message'] ?? '')));
        $longueur = textLength($texte);
        if ($longueur === 0) {
            return ['erreur' => 'Écrivez une question.'];
        }
        if ($longueur > self::MESSAGE_MAX) {
            return ['erreur' => 'Votre message dépasse ' . self::MESSAGE_MAX . ' caractères.'];
        }
        $recent = $this->db->prepare("SELECT COUNT(*) FROM chatbot_message
                                      WHERE id_utilisateur = :u AND auteur = 'utilisateur' AND date_message >= :depuis");
        $recent->execute(['u' => $userId, 'depuis' => date('Y-m-d H:i:s', time() - 60)]);
        if ((int) $recent->fetchColumn() >= self::MESSAGES_PAR_MINUTE) {
            return ['erreur' => 'Trop de messages en une minute : patientez un instant.'];
        }

        $question = $this->enregistrer($userId, 'utilisateur', $texte, []);
        [$reponse, $formations] = $this->analyser($userId, $texte);
        $answer = $this->enregistrer($userId, 'assistant', $reponse, $formations);
        return ['messages' => [$question->toArray(), $answer->toArray()]];
    }

    public function effacer(int $userId, array $post): ?string
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return 'Jeton de sécurité invalide. Rechargez la page.';
        }
        $this->db->prepare('DELETE FROM chatbot_message WHERE id_utilisateur = :u')->execute(['u' => $userId]);
        unset($_SESSION['chatbot_niveau']);
        return null;
    }

    private function enregistrer(int $userId, string $auteur, string $texte, array $formations): ChatbotMessageModel
    {
        $maintenant = date('Y-m-d H:i:s');
        $this->db->prepare('INSERT INTO chatbot_message (id_utilisateur, auteur, texte, donnees, date_message)
                            VALUES (:u, :a, :t, :d, :date)')
            ->execute(['u' => $userId, 'a' => $auteur, 't' => $texte,
                       'd' => $formations ? json_encode($formations, JSON_UNESCAPED_UNICODE) : null, 'date' => $maintenant]);
        return ChatbotMessageModel::fromArray([
            'id_message' => (int) $this->db->lastInsertId(), 'id_utilisateur' => $userId, 'auteur' => $auteur,
            'texte' => $texte, 'donnees' => $formations ? json_encode($formations) : null, 'date_message' => $maintenant,
        ]);
    }

    // ==============================================================
    // 1. COMPRÉHENSION DU MESSAGE
    // ==============================================================

    /** Minuscules, sans accents, apostrophes droites, espaces autour : « Débutant’s » → « debutant's ». */
    public static function normaliser(string $texte): string
    {
        $texte = function_exists('mb_strtolower') ? mb_strtolower($texte, 'UTF-8') : strtolower($texte);
        $texte = strtr($texte, [
            'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
            'î' => 'i', 'ï' => 'i', 'í' => 'i', 'ô' => 'o', 'ö' => 'o', 'ó' => 'o', 'ù' => 'u', 'û' => 'u',
            'ü' => 'u', 'ú' => 'u', 'ç' => 'c', 'œ' => 'oe', 'æ' => 'ae', '’' => '\'', '‘' => '\'', 'ÿ' => 'y',
        ]);
        return ' ' . preg_replace('/\s+/', ' ', $texte) . ' ';
    }

    /** Intention principale : celle qui a le plus de mots-clés (ordre de priorité en cas d'égalité). */
    public static function detecterIntention(string $normalise): string
    {
        $meilleure = '';
        $meilleurScore = 0;
        foreach (self::INTENTIONS as $intention => $mots) {
            $score = 0;
            foreach ($mots as $mot) {
                if (str_contains($normalise, $mot)) {
                    $score++;
                }
            }
            if ($score > $meilleurScore) {
                $meilleure = $intention;
                $meilleurScore = $score;
            }
        }
        // Un niveau ou un thème seul (« je suis débutant », « les drones ») = demande de recommandation
        if (in_array($meilleure, ['', 'saluer', 'merci'], true)
            && (self::detecterNiveau($normalise) !== null || self::detecterThemes($normalise))) {
            return 'recommander';
        }
        return $meilleure !== '' ? $meilleure : 'inconnu';
    }

    public static function detecterNiveau(string $normalise): ?string
    {
        foreach (array_reverse(self::MOTS_NIVEAU, true) as $niveau => $mots) {   // « avancé » avant « débutant »
            foreach ($mots as $mot) {
                if (str_contains($normalise, $mot)) {
                    return $niveau;
                }
            }
        }
        return null;
    }

    /** @return string[] thèmes cités dans le message */
    public static function detecterThemes(string $normalise): array
    {
        $themes = [];
        foreach (self::MOTS_THEME as $theme => $mots) {
            foreach ($mots as $mot) {
                if (str_contains($normalise, $mot)) {
                    $themes[] = $theme;
                    break;
                }
            }
        }
        return $themes;
    }

    /** @return array [texte de la réponse, formations proposées] */
    private function analyser(int $userId, string $texte): array
    {
        $n = self::normaliser($texte);
        $niveauDit = self::detecterNiveau($n);
        if ($niveauDit !== null) {
            $_SESSION['chatbot_niveau'] = $niveauDit;     // l'assistant s'en souvient pour la suite
        }
        return match (self::detecterIntention($n)) {
            'recommander' => $this->recommander($userId, self::detecterThemes($n)),
            'resume'      => $this->resumerFormationPassee($userId, $n),
            'calendrier'  => $this->calendrier($userId),
            'mes'         => $this->mesInscriptions($userId),
            'saluer'      => [$this->bonjour($userId), []],
            'merci'       => ['Avec plaisir ! Demandez-moi une formation adaptée à votre niveau ou le résumé d’une formation déjà suivie.', []],
            'aide'        => [self::aide(), []],
            default       => ["Je n’ai pas bien compris.\n" . self::aide(), []],
        };
    }

    private static function aide(): string
    {
        return "Je peux vous aider à :\n"
            . "• trouver une formation adaptée à votre niveau — « Je suis débutant, que me conseilles-tu ? »\n"
            . "• résumer une formation déjà suivie — « Résume ma dernière formation »\n"
            . "• voir les prochaines dates — « Quelles sont les prochaines formations ? »\n"
            . "• retrouver vos inscriptions — « Mes formations »";
    }

    private function bonjour(int $userId): string
    {
        $stmt = $this->db->prepare('SELECT prenom FROM utilisateur WHERE id_utilisateur = :u');
        $stmt->execute(['u' => $userId]);
        $prenom = (string) ($stmt->fetchColumn() ?: '');
        return 'Bonjour ' . $prenom . " ! Je suis l’assistant des formations AgriNoVa.\n" . self::aide();
    }

    // ==============================================================
    // 2. RECOMMANDATION SELON LE NIVEAU
    // ==============================================================

    /**
     * Niveau estimé à partir de la base : nombre de formations suivies et niveau le plus haut déjà suivi.
     * @return array [niveau, nombre de formations suivies, thèmes déjà suivis]
     */
    public function profil(int $userId): array
    {
        $stmt = $this->db->prepare("SELECT f.theme, f.niveau FROM inscription i JOIN formation f ON f.id_formation = i.id_formation
                                    WHERE i.id_agriculteur = :u AND f.date_formation < :now
                                      AND (i.statut = 'present' OR i.statut = 'inscrit')");
        $stmt->execute(['u' => $userId, 'now' => date('Y-m-d H:i:s')]);
        $suivies = $stmt->fetchAll();
        $rang = count($suivies) >= 3 ? 3 : (count($suivies) >= 1 ? 2 : 1);
        foreach ($suivies as $s) {
            $rang = max($rang, self::ORDRE_NIVEAUX[$s['niveau']] ?? 1);
        }
        $niveau = array_search($rang, self::ORDRE_NIVEAUX, true) ?: 'debutant';
        return [$niveau, count($suivies), array_values(array_unique(array_column($suivies, 'theme')))];
    }

    private function utiliseDiagnostic(int $userId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM analyse WHERE id_agriculteur = :u');
        $stmt->execute(['u' => $userId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** Score de chaque formation à venir ; les meilleures sont proposées avec leurs raisons. */
    public function recommander(int $userId, array $themesDemandes): array
    {
        [$niveauEstime, $nbSuivies, $themesSuivis] = $this->profil($userId);
        $niveau = $_SESSION['chatbot_niveau'] ?? $niveauEstime;
        $diagnostic = $this->utiliseDiagnostic($userId);

        $candidates = array_filter(
            (new FormationController())->prochaines(50, $userId),
            static fn (FormationModel $f) => !$f->isDejaInscrit() && !$f->isComplete()
        );
        $notes = [];
        foreach ($candidates as $f) {
            $score = 0.0;
            $raisons = [];
            $ecart = abs((self::ORDRE_NIVEAUX[$f->getNiveau()] ?? 1) - self::ORDRE_NIVEAUX[$niveau]);
            if ($ecart === 0) {
                $score += 3;
                $raisons[] = 'adaptée à votre niveau';
            } elseif ($ecart === 1) {
                $score += 1;
                $raisons[] = (self::ORDRE_NIVEAUX[$f->getNiveau()] ?? 1) > self::ORDRE_NIVEAUX[$niveau] ? 'pour progresser d’un niveau' : 'pour revoir les bases';
            } else {
                $raisons[] = 'attention : niveau ' . FormationController::NIVEAUX[$f->getNiveau()] . ', loin du vôtre';
            }
            if (in_array($f->getTheme(), $themesDemandes, true)) {
                $score += 4;
                $raisons[] = 'thème demandé';
            } elseif (in_array($f->getTheme(), $themesSuivis, true)) {
                $score += 1;
                $raisons[] = 'dans la suite de vos formations';
            }
            if ($diagnostic && $f->getTheme() === 'Intelligence artificielle') {
                $score += 1;
                $raisons[] = 'vous utilisez le Diagnostic IA';
            }
            $jours = (strtotime($f->getDateFormation()) - time()) / 86400;
            if ($jours <= 30) {
                $score += 0.5;
                $raisons[] = 'bientôt';
            }
            if ($f->getPlacesRestantes() <= 3) {
                $score += 0.5;
                $raisons[] = 'plus que ' . $f->getPlacesRestantes() . ' place(s)';
            }
            $notes[] = ['score' => $score, 'formation' => $f, 'raisons' => $raisons];
        }
        // Un thème demandé filtre la liste s'il existe des formations sur ce thème
        if ($themesDemandes) {
            $surTheme = array_filter($notes, static fn ($x) => in_array($x['formation']->getTheme(), $themesDemandes, true));
            if ($surTheme) {
                $notes = $surTheme;
            }
        }
        usort($notes, static fn ($a, $b) => [$b['score'], $a['formation']->getDateFormation()] <=> [$a['score'], $b['formation']->getDateFormation()]);
        $choix = array_slice($notes, 0, self::NB_RECOMMANDATIONS);

        $libelle = FormationController::NIVEAUX[$niveau];
        $intro = isset($_SESSION['chatbot_niveau'])
            ? 'Niveau retenu : ' . $libelle . '.'
            : 'D’après vos ' . $nbSuivies . ' formation(s) suivie(s), je vous estime au niveau ' . $libelle
              . ' (dites « je suis avancé » pour le changer).';
        if (!$choix) {
            return [$intro . "\nAucune formation à venir ne correspond pour l’instant (déjà inscrit ou complet). "
                . 'Consultez le calendrier : de nouvelles sessions sont ajoutées chaque mois.', []];
        }
        $texte = $intro . "\nVoici " . (count($choix) > 1 ? 'les formations que je vous recommande' : 'la formation que je vous recommande')
            . ($themesDemandes ? ' (' . implode(', ', $themesDemandes) . ')' : '') . ' :';
        return [$texte, array_map(static fn ($x) => self::carte($x['formation'], ucfirst(implode(' · ', $x['raisons']))), $choix)];
    }

    // ==============================================================
    // 3. RÉSUMÉ D'UNE FORMATION DÉJÀ PASSÉE
    // ==============================================================

    private function resumerFormationPassee(int $userId, string $normalise): array
    {
        $stmt = $this->db->prepare("SELECT f.*, i.statut AS statut_inscription, i.note_avis AS ma_note,
                    CONCAT(u.prenom, ' ', u.nom) AS nom_formateur,
                    (SELECT COUNT(*) FROM inscription p WHERE p.id_formation = f.id_formation AND p.statut = 'present') AS nb_presents,
                    (SELECT ROUND(AVG(a.note_avis), 1) FROM inscription a WHERE a.id_formation = f.id_formation AND a.note_avis IS NOT NULL) AS note_moyenne
                FROM inscription i
                JOIN formation f ON f.id_formation = i.id_formation
                JOIN utilisateur u ON u.id_utilisateur = f.id_formateur
                WHERE i.id_agriculteur = :u AND f.date_formation < :now AND i.statut IN ('present', 'inscrit')
                ORDER BY f.date_formation DESC");
        $stmt->execute(['u' => $userId, 'now' => date('Y-m-d H:i:s')]);
        $passees = $stmt->fetchAll();
        if (!$passees) {
            return ["Vous n’avez pas encore suivi de formation : je n’ai rien à résumer pour l’instant.\n"
                . 'Demandez-moi « une formation pour débutant » pour commencer.', []];
        }

        // Le message cite-t-il une formation ? (mots du titre en commun) — sinon la plus récente
        $motsMessage = self::motsUtiles($normalise);
        $choisie = $passees[0];
        $meilleur = 0;
        foreach ($passees as $p) {
            $communs = count(array_intersect($motsMessage, self::motsUtiles(self::normaliser($p['titre']))));
            if ($communs > $meilleur) {
                $meilleur = $communs;
                $choisie = $p;
            }
        }

        $f = FormationModel::fromArray($choisie);
        $lignes = ['Résumé de « ' . $f->getTitre() . ' » — ' . dateFr($f->getDateFormation()) . ', avec ' . $f->getNomFormateur()
            . ' (' . $f->getTheme() . ', niveau ' . (FormationController::NIVEAUX[$f->getNiveau()] ?? '') . ').'];
        if ($f->getProgramme()) {
            foreach (self::resumer($f->getProgramme(), 2) as $phrase) {
                $lignes[] = '• ' . $phrase;
            }
            $lignes[] = 'Mots-clés : ' . implode(', ', self::motsCles($f->getProgramme(), 4)) . '.';
        } else {
            $lignes[] = 'Le formateur n’a pas encore publié le programme détaillé de cette formation.';
        }
        $lignes[] = (int) $choisie['nb_presents'] . ' participant(s) présent(s)'
            . ($choisie['note_moyenne'] !== null ? ', note moyenne ' . number_format((float) $choisie['note_moyenne'], 1, ',', '') . '/5' : '')
            . '. ' . ($choisie['ma_note'] !== null ? 'Votre note : ' . (int) $choisie['ma_note'] . '/5.'
                : 'Vous ne l’avez pas encore notée : donnez votre avis dans « Mes formations ».');
        if (count($passees) > 1) {
            $autres = array_slice(array_column(array_filter($passees, static fn ($p) => $p['id_formation'] !== $choisie['id_formation']), 'titre'), 0, 3);
            $lignes[] = 'Vous avez aussi suivi : ' . implode(' ; ', $autres) . '. Citez-en une pour son résumé.';
        }

        // Pour aller plus loin : même thème, niveau supérieur ou égal, à venir
        $suite = array_values(array_filter(
            (new FormationController())->prochaines(50, $userId),
            static fn (FormationModel $x) => $x->getTheme() === $f->getTheme() && !$x->isDejaInscrit()
                && (self::ORDRE_NIVEAUX[$x->getNiveau()] ?? 1) >= (self::ORDRE_NIVEAUX[$f->getNiveau()] ?? 1)
        ));
        $cartes = [self::carte($f, 'Formation résumée', true)];
        if ($suite) {
            $lignes[] = 'Ci-dessous : la formation résumée, puis la suite logique pour aller plus loin sur ce thème.';
            $cartes[] = self::carte($suite[0], 'Suite logique de cette formation');
        }
        return [implode("\n", $lignes), $cartes];
    }

    /** Mots significatifs d'un texte normalisé (plus de 3 lettres, hors mots vides). */
    private static function motsUtiles(string $normalise): array
    {
        preg_match_all('/[a-z0-9]+/', $normalise, $m);
        return array_values(array_filter(array_unique($m[0]),
            static fn ($w) => strlen($w) > 3 && !in_array($w, self::MOTS_VIDES, true)));
    }

    /**
     * Résumé automatique par extraction : chaque phrase reçoit la moyenne de la fréquence de ses mots
     * dans tout le programme (+ bonus pour la première phrase, qui présente souvent le sujet).
     * Les $nb meilleures phrases sont gardées, dans leur ordre d'origine.
     */
    public static function resumer(string $texte, int $nb = 2): array
    {
        $phrases = array_values(array_filter(array_map('trim', preg_split('/(?<=[.!?])\s+/u', trim($texte)))));
        if (count($phrases) <= $nb) {
            return $phrases;
        }
        $frequences = array_count_values(self::motsListe($texte));
        $max = max($frequences ?: [1]);
        $scores = [];
        foreach ($phrases as $i => $phrase) {
            $mots = self::motsListe($phrase);
            $somme = 0;
            foreach ($mots as $mot) {
                $somme += ($frequences[$mot] ?? 0) / $max;
            }
            $scores[$i] = ($mots ? $somme / count($mots) : 0) + ($i === 0 ? 0.25 : 0);
        }
        arsort($scores);
        $garder = array_slice(array_keys($scores), 0, $nb);
        sort($garder);
        return array_map(static fn ($i) => $phrases[$i], $garder);
    }

    /** Les mots les plus fréquents du programme (hors mots vides), dans leur écriture d'origine (accents). */
    public static function motsCles(string $texte, int $nb = 4): array
    {
        preg_match_all('/[\p{L}0-9]+/u', function_exists('mb_strtolower') ? mb_strtolower($texte, 'UTF-8') : strtolower($texte), $m);
        $frequences = [];
        $ecriture = [];
        foreach ($m[0] as $mot) {
            $cle = trim(self::normaliser($mot));
            if (strlen($cle) > 3 && !in_array($cle, self::MOTS_VIDES, true)) {
                $frequences[$cle] = ($frequences[$cle] ?? 0) + 1;
                $ecriture[$cle] ??= $mot;
            }
        }
        arsort($frequences);
        return array_map(static fn ($cle) => $ecriture[$cle], array_slice(array_keys($frequences), 0, $nb));
    }

    private static function motsListe(string $texte): array
    {
        preg_match_all('/[a-z0-9]+/', self::normaliser($texte), $m);
        return array_values(array_filter($m[0], static fn ($w) => strlen($w) > 3 && !in_array($w, self::MOTS_VIDES, true)));
    }

    // ==============================================================
    // CALENDRIER ET INSCRIPTIONS
    // ==============================================================

    private function calendrier(int $userId): array
    {
        $prochaines = (new FormationController())->prochaines(4, $userId);
        if (!$prochaines) {
            return ['Aucune formation n’est programmée pour le moment.', []];
        }
        return ["Voici les prochaines formations. Le calendrier complet est dans l’onglet « Calendrier ».",
            array_map(static fn (FormationModel $f) => self::carte($f, $f->isDejaInscrit() ? 'Vous êtes inscrit' : ''), $prochaines)];
    }

    private function mesInscriptions(int $userId): array
    {
        $aVenir = array_values(array_filter((new FormationController())->prochaines(50, $userId),
            static fn (FormationModel $f) => $f->isDejaInscrit()));
        [, $nbSuivies] = $this->profil($userId);
        if (!$aVenir) {
            return ['Vous n’avez aucune formation à venir. Vous en avez déjà suivi ' . $nbSuivies
                . '. Voulez-vous une recommandation ? Dites « que me conseilles-tu ? ».', []];
        }
        return ['Vous êtes inscrit à ' . count($aVenir) . ' formation(s) à venir (et vous en avez suivi ' . $nbSuivies . ') :',
            array_map(static fn (FormationModel $f) => self::carte($f, 'Inscrit'), $aVenir)];
    }

    /** Données d'une carte de formation affichée sous la réponse. */
    private static function carte(FormationModel $f, string $raison, bool $passee = false): array
    {
        $jours = ['dim.', 'lun.', 'mar.', 'mer.', 'jeu.', 'ven.', 'sam.'];
        $ts = strtotime($f->getDateFormation());
        return [
            'id' => $f->getId(),
            'titre' => $f->getTitre(),
            'theme' => $f->getTheme(),
            'niveau' => FormationController::NIVEAUX[$f->getNiveau()] ?? '',
            'date' => $jours[(int) date('w', $ts)] . ' ' . date('d/m/Y · H:i', $ts),
            'places' => $passee ? null : $f->getPlacesRestantes(),
            'raison' => $raison,
        ];
    }
}
