<?php
/**
 * controllers/TraductionController.php  —  [AgriNoVa+] MODULE 2 : traduction multilingue des produits avec IA
 *
 * Règles métier appliquées :
 *  1. une traduction par produit et par langue (UNIQUE id_produit + langue, INSERT … ON DUPLICATE KEY UPDATE) ;
 *  2. toute traduction est liée à un produit existant (clé étrangère + contrôle de propriété) ;
 *  3. le nom et la description ORIGINAUX (table produit) ne sont jamais modifiés ;
 *  4. l'IA ne fait que proposer : rien n'est publié tant que le vendeur n'a pas vérifié et validé ;
 *  5. pas de nouvel appel IA si des traductions validées et à jour existent déjà (sauf « Régénérer ») ;
 *  6. seules les traductions « valide » sont affichées dans le catalogue ; sinon on affiche l'original.
 * Un vendeur ne gère que les traductions de SES produits ; l'administrateur gère tout.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/TraductionAIService.php';
require_once __DIR__ . '/../models/TraductionModel.php';

class TraductionController
{
    public const LANGUES = ['fr' => 'Français', 'ar' => 'العربية', 'en' => 'English'];
    public const DRAPEAUX = ['fr' => '🇫🇷', 'ar' => '🇹🇳', 'en' => '🇬🇧'];
    public const LANGUE_DEFAUT = 'fr';
    public const SOURCES = ['ia', 'ia_corrigee', 'manuel'];
    public const NOM_MAX = 200;
    public const DESCRIPTION_MAX = 4000;
    public const PER_PAGE = 10;

    private PDO $db;
    private ?TraductionAIService $ia = null;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    private function ia(): TraductionAIService
    {
        return $this->ia ??= new TraductionAIService();
    }

    private static function csrfOk(array $post): bool
    {
        return AuthController::verifyCsrfToken($post['csrf_token'] ?? null);
    }

    /** Empreinte du texte original : sert à repérer une traduction devenue obsolète. */
    public static function hashSource(string $nom, string $description): string
    {
        return hash('sha256', $nom . "\n" . $description);
    }

    public static function direction(string $langue): string
    {
        return $langue === 'ar' ? 'rtl' : 'ltr';
    }

    /** Langue du catalogue : ?lang=xx (mémorisée en session), sinon la session, sinon le français. */
    public static function langueCourante(): string
    {
        $demandee = (string) ($_GET['lang'] ?? '');
        if (array_key_exists($demandee, self::LANGUES)) {
            $_SESSION['lang'] = $demandee;
        }
        $lang = (string) ($_SESSION['lang'] ?? self::LANGUE_DEFAUT);
        return array_key_exists($lang, self::LANGUES) ? $lang : self::LANGUE_DEFAUT;
    }

    public static function sourceLabel(string $source): string
    {
        return ['ia' => 'IA', 'ia_corrigee' => 'IA corrigée', 'manuel' => 'Manuelle'][$source] ?? $source;
    }

    /** Produit (id, vendeur, nom, description) si l'utilisateur a le droit de le traduire. */
    private function produitAutorise(int $idProduit, ?int $ownerId): ?array
    {
        $stmt = $this->db->prepare('SELECT id_produit, id_vendeur, nom, COALESCE(description, \'\') AS description FROM produit WHERE id_produit = :id');
        $stmt->execute(['id' => $idProduit]);
        $p = $stmt->fetch();
        if (!$p || ($ownerId !== null && (int) $p['id_vendeur'] !== $ownerId)) {
            return null;
        }
        return $p;
    }

    // ==============================================================
    // GÉNÉRATION PAR L'IA (appel AJAX depuis le formulaire produit ou la page des traductions)
    // ==============================================================

    /**
     * @return array réponse JSON : ['ok' => bool, 'message' => string, 'langue_source', 'traductions', 'remarques', 'depuis_cache']
     */
    public function generer(array $post, ?int $ownerId): array
    {
        if (!self::csrfOk($post)) {
            return ['ok' => false, 'message' => 'Jeton de sécurité invalide : rechargez la page.'];
        }
        $idProduit = (int) ($post['id_produit'] ?? 0);
        $forcer = !empty($post['regenerer']);
        $nom = trim((string) ($post['nom'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));

        if ($idProduit > 0) {
            $p = $this->produitAutorise($idProduit, $ownerId);
            if ($p === null) {
                return ['ok' => false, 'message' => 'Produit introuvable ou non autorisé.'];
            }
            // Le texte envoyé est celui du formulaire (le vendeur a pu le corriger) ; à défaut celui enregistré
            if ($nom === '') {
                $nom = (string) $p['nom'];
                $description = (string) $p['description'];
            }
            // Règle 8 : traductions validées et à jour → on les réutilise sans rappeler l'IA
            if (!$forcer) {
                $existantes = $this->pourProduit($idProduit);
                $hash = self::hashSource($nom, $description);
                $ok = count($existantes) === 3;
                foreach ($existantes as $t) {
                    $ok = $ok && $t->isValide() && $t->getHashSource() !== '' && hash_equals($t->getHashSource(), $hash);
                }
                if ($ok) {
                    $trads = [];
                    foreach ($existantes as $lang => $t) {
                        $trads[$lang] = ['nom' => $t->getNom(), 'description' => $t->getDescription()];
                    }
                    return [
                        'ok' => true, 'depuis_cache' => true, 'langue_source' => reset($existantes)->getLangueSource() ?: null,
                        'traductions' => $trads, 'remarques' => [],
                        'message' => 'Des traductions validées et à jour existent déjà : elles ont été rechargées (utilisez « Régénérer » pour une nouvelle proposition).',
                    ];
                }
            }
        }

        if (textLength($nom) < 2 || textLength($nom) > 120) {
            return ['ok' => false, 'message' => 'Saisissez d’abord un nom de produit (2 à 120 caractères).'];
        }
        if (textLength($description) > 2000) {
            return ['ok' => false, 'message' => 'La description ne doit pas dépasser 2000 caractères.'];
        }
        if (($attente = $this->limiteAtteinte()) !== null) {
            return ['ok' => false, 'message' => 'Limite de traductions atteinte : réessayez dans ' . $attente . ' minute(s).'];
        }

        set_time_limit(120); // un appel IA peut prendre plusieurs secondes
        try {
            $r = $this->ia()->traduire($nom, $description);
        } catch (TraductionException $e) {
            return ['ok' => false, 'message' => $e->getMessage()];
        }
        return [
            'ok' => true, 'depuis_cache' => false, 'langue_source' => $r['langue_source'], 'traductions' => $r['traductions'],
            'remarques' => $r['remarques'],
            'message' => 'Traductions générées (langue détectée : ' . self::LANGUES[$r['langue_source']] . '). Vérifiez-les avant de les publier.',
            'hash' => self::hashSource($nom, $description),
        ];
    }

    /** Limite le nombre d'appels IA par session (protège le quota et la facture de l'API). */
    private function limiteAtteinte(): ?int
    {
        $max = defined('AI_MAX_APPELS') ? (int) AI_MAX_APPELS : 10;
        $fenetre = defined('AI_FENETRE_SEC') ? (int) AI_FENETRE_SEC : 600;
        $now = time();
        $appels = array_values(array_filter($_SESSION['ia_appels'] ?? [], fn($t) => is_int($t) && $t > $now - $fenetre));
        if (count($appels) >= $max) {
            return (int) ceil(($appels[0] + $fenetre - $now) / 60);
        }
        $appels[] = $now;
        $_SESSION['ia_appels'] = $appels;
        return null;
    }

    // ==============================================================
    // VALIDATION + ENREGISTREMENT des traductions vérifiées par le vendeur
    // ==============================================================

    /**
     * Contrôle les champs traductions[fr|ar|en][nom|description|source] (formulaire produit ou page des traductions).
     * Une langue laissée entièrement vide est ignorée.
     * @return array{0: array, 1: array} [erreurs par champ, données propres par langue]
     */
    public function validerChamps(array $post): array
    {
        $saisies = is_array($post['traductions'] ?? null) ? $post['traductions'] : [];
        $errors = [];
        $data = [];
        foreach (self::LANGUES as $lang => $label) {
            $t = is_array($saisies[$lang] ?? null) ? $saisies[$lang] : [];
            $nom = trim((string) ($t['nom'] ?? ''));
            $desc = trim((string) ($t['description'] ?? ''));
            if ($nom === '' && $desc === '') {
                continue;
            }
            if ($nom === '') {
                $errors['tr_' . $lang . '_nom'] = 'Nom ' . $label . ' obligatoire si la description est renseignée.';
            } elseif (textLength($nom) < 2 || textLength($nom) > self::NOM_MAX) {
                $errors['tr_' . $lang . '_nom'] = 'Nom ' . $label . ' : 2 à ' . self::NOM_MAX . ' caractères.';
            }
            if (textLength($desc) > self::DESCRIPTION_MAX) {
                $errors['tr_' . $lang . '_description'] = 'Description ' . $label . ' : ' . self::DESCRIPTION_MAX . ' caractères maximum.';
            }
            if ($lang === 'ar' && $nom !== '' && !preg_match('/\p{Arabic}/u', $nom)) {
                $errors['tr_ar_nom'] = 'La version arabe doit être écrite en caractères arabes.';
            }
            $source = (string) ($t['source'] ?? 'manuel');
            $data[$lang] = [
                'nom' => $nom, 'description' => $desc,
                'source' => in_array($source, self::SOURCES, true) ? $source : 'manuel',
            ];
        }
        $ls = (string) ($post['traduction_langue_source'] ?? '');
        $data['_langue_source'] = array_key_exists($ls, self::LANGUES) ? $ls : null;
        return [$errors, $data];
    }

    /** Enregistre les traductions saisies dans le formulaire produit, juste après la création / modification. */
    public function enregistrerDepuisFormulaireProduit(int $idProduit, array $post, ?int $ownerId): void
    {
        try {
            [$errors, $data] = $this->validerChamps($post);
            $publier = !empty($post['traductions_publier']);
            // Langues inchangées (même texte, même statut) : on n'y touche pas, pour conserver la date et
            // l'empreinte d'origine (une traduction devenue « à revoir » le reste tant qu'elle n'est pas corrigée)
            foreach ($this->pourProduit($idProduit) as $lang => $t) {
                if (isset($data[$lang]) && $data[$lang]['nom'] === $t->getNom() && $data[$lang]['description'] === $t->getDescription()
                    && $t->isValide() === $publier) {
                    unset($data[$lang]);
                }
            }
            if (!$errors && count($data) > 1) {
                $this->sauver($idProduit, $data, $publier, $ownerId);
            }
        } catch (Throwable $e) {
            error_log('Traductions du produit ' . $idProduit . ' non enregistrées : ' . $e->getMessage());
        }
    }

    /** Page des traductions : bouton « Enregistrer (brouillon) » ou « Valider et publier ». @return array erreurs */
    public function enregistrer(int $idProduit, array $post, ?int $ownerId): array
    {
        if (!self::csrfOk($post)) {
            return ['global' => 'Jeton de sécurité invalide.'];
        }
        [$errors, $data] = $this->validerChamps($post);
        if ($errors) {
            return $errors;
        }
        if (count($data) === 1) {
            return ['global' => 'Aucune traduction à enregistrer : remplissez au moins une langue.'];
        }
        if (!$this->sauver($idProduit, $data, ($post['publier'] ?? '') === '1', $ownerId)) {
            return ['global' => 'Produit introuvable ou non autorisé.'];
        }
        return [];
    }

    private function sauver(int $idProduit, array $data, bool $publier, ?int $ownerId): bool
    {
        $p = $this->produitAutorise($idProduit, $ownerId);
        if ($p === null) {
            return false;
        }
        $hash = self::hashSource((string) $p['nom'], (string) $p['description']);
        $langueSource = $data['_langue_source'];
        unset($data['_langue_source']);
        $stmt = $this->db->prepare(
            'INSERT INTO traduction_produit (id_produit, langue, nom_traduit, description_traduite, statut, source, langue_source, hash_source)
             VALUES (:p, :l, :n, :d, :s, :src, :ls, :h)
             ON DUPLICATE KEY UPDATE nom_traduit = VALUES(nom_traduit), description_traduite = VALUES(description_traduite),
                 statut = VALUES(statut), source = VALUES(source), langue_source = COALESCE(VALUES(langue_source), langue_source),
                 hash_source = VALUES(hash_source), date_traduction = NOW()'
        );
        $this->db->beginTransaction();
        try {
            foreach ($data as $lang => $t) {
                $stmt->execute([
                    'p' => $idProduit, 'l' => $lang, 'n' => $t['nom'], 'd' => $t['description'] !== '' ? $t['description'] : null,
                    's' => $publier ? 'valide' : 'brouillon', 'src' => $t['source'], 'ls' => $langueSource, 'h' => $hash,
                ]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return true;
    }

    public function supprimer(int $idProduit, string $langue, array $post, ?int $ownerId): ?string
    {
        if (!self::csrfOk($post)) {
            return 'Jeton de sécurité invalide.';
        }
        if (!array_key_exists($langue, self::LANGUES)) {
            return 'Langue inconnue.';
        }
        if ($this->produitAutorise($idProduit, $ownerId) === null) {
            return 'Produit introuvable ou non autorisé.';
        }
        $stmt = $this->db->prepare('DELETE FROM traduction_produit WHERE id_produit = :p AND langue = :l');
        $stmt->execute(['p' => $idProduit, 'l' => $langue]);
        return $stmt->rowCount() > 0 ? null : 'Aucune traduction à supprimer pour cette langue.';
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    /** @return array<string, TraductionModel> traductions d'un produit, indexées par langue */
    public function pourProduit(int $idProduit): array
    {
        try {
            $stmt = $this->db->prepare("SELECT * FROM traduction_produit WHERE id_produit = :id ORDER BY FIELD(langue, 'fr', 'ar', 'en')");
            $stmt->execute(['id' => $idProduit]);
            $list = [];
            foreach ($stmt->fetchAll() as $row) {
                $list[(string) $row['langue']] = TraductionModel::fromArray($row);
            }
            return $list;
        } catch (Throwable $e) {
            return []; // table absente : le formulaire produit fonctionne quand même
        }
    }

    /** Produit + traductions pour la page de gestion (null si non autorisé). */
    public function detail(int $idProduit, ?int $ownerId): ?array
    {
        $p = $this->produitAutorise($idProduit, $ownerId);
        if ($p === null) {
            return null;
        }
        return ['produit' => $p, 'traductions' => $this->pourProduit($idProduit), 'hash' => self::hashSource((string) $p['nom'], (string) $p['description'])];
    }

    /**
     * Liste des produits avec l'état de leurs traductions (Back Office / vendeur).
     * etat : '' (tous), non_traduits (moins de 3 langues validées), complets, a_revoir (original modifié depuis).
     */
    public function liste(array $query, ?int $ownerId): array
    {
        $etat = (string) ($query['etat'] ?? '');
        $q = trim((string) ($query['q'] ?? ''));
        $page = max(1, (int) ($query['page'] ?? 1));
        $where = [];
        $params = [];
        if ($ownerId !== null) {
            $where[] = 'p.id_vendeur = :v';
            $params['v'] = $ownerId;
        }
        if ($q !== '') {
            $where[] = 'p.nom LIKE :q';
            $params['q'] = '%' . $q . '%';
        }
        $having = match ($etat) {
            'non_traduits' => ' HAVING nb_valides < 3',
            'complets'     => ' HAVING nb_valides = 3',
            'a_revoir'     => ' HAVING nb_a_revoir > 0',
            default        => '',
        };
        if ($having === '') {
            $etat = '';
        }
        $base = "SELECT p.id_produit, p.nom, CONCAT(u.prenom, ' ', u.nom) AS vendeur_nom,
                        COALESCE(SUM(t.statut = 'valide'), 0) AS nb_valides,
                        COALESCE(SUM(t.hash_source IS NOT NULL
                                     AND t.hash_source <> SHA2(CONCAT(p.nom, CHAR(10), COALESCE(p.description, '')), 256)), 0) AS nb_a_revoir,
                        GROUP_CONCAT(CONCAT(t.langue, ':', t.statut)) AS etats
                 FROM produit p
                 JOIN utilisateur u ON u.id_utilisateur = p.id_vendeur
                 LEFT JOIN traduction_produit t ON t.id_produit = p.id_produit"
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' GROUP BY p.id_produit, p.nom, u.prenom, u.nom' . $having;

        $count = $this->db->prepare('SELECT COUNT(*) FROM (' . $base . ') x');
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PER_PAGE));
        $page = min($page, $pages);
        $stmt = $this->db->prepare($base . ' ORDER BY p.id_produit DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE));
        $stmt->execute($params);
        $produits = [];
        foreach ($stmt->fetchAll() as $r) {
            $etats = [];
            foreach (array_filter(explode(',', (string) $r['etats'])) as $e) {
                [$l, $s] = array_pad(explode(':', $e, 2), 2, '');
                $etats[$l] = $s;
            }
            $r['etats'] = $etats;
            $produits[] = $r;
        }
        $nonTraduits = (int) $this->db->query(
            "SELECT COUNT(*) FROM produit p WHERE (SELECT COUNT(*) FROM traduction_produit t WHERE t.id_produit = p.id_produit AND t.statut = 'valide') < 3"
            . ($ownerId !== null ? ' AND p.id_vendeur = ' . (int) $ownerId : '')
        )->fetchColumn();
        return compact('produits', 'total', 'page', 'pages', 'etat', 'q', 'nonTraduits');
    }

    // ==============================================================
    // FRONT OFFICE : affichage dans la langue choisie
    // ==============================================================

    /**
     * Remplace (en mémoire uniquement) le nom et la description des produits par leur traduction validée.
     * Les objets ProduitModel ne sont jamais réenregistrés : la base n'est pas modifiée.
     * Sans traduction validée dans la langue demandée, l'original est conservé (langue par défaut).
     * @param ProduitModel[] $produits
     */
    public function appliquer(array $produits, string $langue): void
    {
        $ids = array_map(fn($p) => $p->getId(), $produits);
        if (!$ids || !array_key_exists($langue, self::LANGUES)) {
            return;
        }
        try {
            $in = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->db->prepare(
                "SELECT id_produit, nom_traduit, description_traduite FROM traduction_produit
                 WHERE statut = 'valide' AND langue = ? AND id_produit IN ($in)"
            );
            $stmt->execute(array_merge([$langue], $ids));
            $map = [];
            foreach ($stmt->fetchAll() as $r) {
                $map[(int) $r['id_produit']] = $r;
            }
            foreach ($produits as $p) {
                if (isset($map[$p->getId()])) {
                    $p->setNom((string) $map[$p->getId()]['nom_traduit']);
                    if ((string) $map[$p->getId()]['description_traduite'] !== '' || $p->getDescription() === '') {
                        $p->setDescription((string) $map[$p->getId()]['description_traduite']);
                    }
                }
            }
        } catch (Throwable $e) {
            // table absente : le catalogue s'affiche dans la langue d'origine
        }
    }
}
