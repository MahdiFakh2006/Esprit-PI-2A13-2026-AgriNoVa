<?php
/**
 * controllers/BiometrieController.php
 * Connexion biométrique « Visage + geste secret » (2e étape après le mot de passe) :
 *   - enrôlement : l'utilisateur enregistre son visage et choisit 3 gestes de la main ;
 *   - connexion  : visage reconnu + sourire (preuve de vie) + les 3 gestes dans le bon ordre ;
 *   - secours    : code à 6 chiffres par e-mail si la caméra ne fonctionne pas.
 *
 * L'IA (bibliothèque Human, dans le navigateur) transforme le visage en 1024 nombres.
 * Aucune photo n'est envoyée ni stockée : la comparaison se fait ici, en PHP.
 */
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/Mailer.php';
require_once __DIR__ . '/../models/BiometrieModel.php';

class BiometrieController
{
    /** Gestes reconnus : code => [émoji, libellé]. */
    public const GESTES = [
        'main_ouverte' => ['✋', 'Main ouverte'],
        'poing'        => ['✊', 'Poing fermé'],
        'victoire'     => ['✌️', 'Victoire'],
        'pouce'        => ['👍', 'Pouce levé'],
        'index'        => ['☝️', 'Index levé'],
    ];
    public const NB_GESTES = 3;

    private const DESCRIPTOR_SIZE = 1024;   // taille de l'empreinte produite par le modèle « faceres »
    private const SIMILARITY_MIN  = 0.55;   // en dessous : ce n'est pas le même visage
    private const MAX_ATTEMPTS    = 3;      // essais biométriques avant de devoir passer par l'e-mail
    private const MFA_TIMEOUT     = 300;    // 5 minutes pour terminer la 2e étape
    private const CODE_MINUTES    = 10;

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    // ==============================================================
    // LECTURE
    // ==============================================================

    public function find(int $userId): ?BiometrieModel
    {
        $stmt = $this->db->prepare('SELECT * FROM biometrie WHERE id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $userId]);
        $row = $stmt->fetch();
        return $row ? BiometrieModel::fromArray($row) : null;
    }

    // ==============================================================
    // ENRÔLEMENT (activer / modifier) et DÉSACTIVATION
    // ==============================================================

    /** @return array erreurs par champ (tableau vide = biométrie activée) */
    public function enroll(int $userId, array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $errors = [];

        // On redemande le mot de passe : personne ne peut activer la biométrie sur une session laissée ouverte
        $user = $this->auth->findById($userId);
        if ($user === null || !password_verify((string) ($post['mot_de_passe'] ?? ''), $user->getMotDePasse())) {
            $errors['mot_de_passe'] = 'Mot de passe incorrect.';
        }

        $descripteur = self::parseDescriptor($post['descripteur'] ?? '');
        if ($descripteur === null) {
            $errors['visage'] = 'Visage non enregistré : regardez la caméra jusqu’à la coche verte.';
        }
        $gestes = self::parseGestures($post['gestes'] ?? '');
        if ($gestes === null) {
            $errors['gestes'] = 'Choisissez exactement ' . self::NB_GESTES . ' gestes dans la liste.';
        }
        if ($errors) {
            return $errors;
        }

        // Une seule configuration par utilisateur : on remplace l'ancienne (transaction)
        $this->db->beginTransaction();
        $this->db->prepare('DELETE FROM biometrie WHERE id_utilisateur = :id')->execute(['id' => $userId]);
        $this->db->prepare(
            'INSERT INTO biometrie (id_utilisateur, descripteur_visage, gestes_hash, date_activation)
             VALUES (:id, :visage, :gestes, :date)'
        )->execute([
            'id'     => $userId,
            'visage' => json_encode($descripteur),
            'gestes' => password_hash(implode('-', $gestes), PASSWORD_DEFAULT), // jamais en clair
            'date'   => date('Y-m-d H:i:s'),
        ]);
        $this->db->commit();
        return [];
    }

    public function disable(int $userId, array $post): ?string
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return 'Jeton de sécurité invalide.';
        }
        $this->db->prepare('DELETE FROM biometrie WHERE id_utilisateur = :id')->execute(['id' => $userId]);
        return null;
    }

    // ==============================================================
    // CONNEXION — 2e ÉTAPE
    // ==============================================================

    /** Utilisateur qui a donné le bon mot de passe et doit maintenant passer la biométrie. */
    public static function pendingUserId(): ?int
    {
        $id = $_SESSION['mfa_user_id'] ?? null;
        if ($id === null) {
            return null;
        }
        if (time() - (int) ($_SESSION['mfa_started'] ?? 0) > self::MFA_TIMEOUT) {
            self::cancel();
            return null;
        }
        return (int) $id;
    }

    public static function cancel(): void
    {
        unset($_SESSION['mfa_user_id'], $_SESSION['mfa_started'], $_SESSION['mfa_attempts'], $_SESSION['mfa_code']);
    }

    public static function attemptsLeft(): int
    {
        return max(0, self::MAX_ATTEMPTS - (int) ($_SESSION['mfa_attempts'] ?? 0));
    }

    /** Vérifie visage + gestes. @return array erreurs (tableau vide = connecté) */
    public function verify(array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $userId = self::pendingUserId();
        $user   = $userId ? $this->auth->findById($userId) : null;
        $bio    = $userId ? $this->find($userId) : null;
        if ($user === null || $bio === null || $user->isBloque()) {
            self::cancel();
            return ['global' => 'Session de connexion expirée. Reconnectez-vous.', 'expired' => true];
        }
        if (self::attemptsLeft() === 0) {
            return ['global' => 'Trop d’essais. Utilisez le code reçu par e-mail.'];
        }

        $descripteur = self::parseDescriptor($post['descripteur'] ?? '');
        $gestes      = self::parseGestures($post['gestes'] ?? '');
        $visageOk = $descripteur !== null
            && self::similarity($descripteur, $bio->getDescripteurVisage()) >= self::SIMILARITY_MIN;
        $gestesOk = $gestes !== null && password_verify(implode('-', $gestes), $bio->getGestesHash());

        if (!$visageOk || !$gestesOk) {
            $_SESSION['mfa_attempts'] = (int) ($_SESSION['mfa_attempts'] ?? 0) + 1;
            $left = self::attemptsLeft();
            // Message volontairement général : on ne dit pas si c'est le visage ou le geste qui est faux
            return ['global' => $left > 0
                ? "Visage ou geste secret non reconnu. Il vous reste $left essai(s)."
                : 'Visage ou geste secret non reconnu. Utilisez le code reçu par e-mail.'];
        }

        $this->db->prepare('UPDATE biometrie SET derniere_utilisation = :d WHERE id_utilisateur = :id')
            ->execute(['d' => date('Y-m-d H:i:s'), 'id' => $userId]);
        $this->auth->completeLogin($user);
        return [];
    }

    // ==============================================================
    // SECOURS : code par e-mail (pas de caméra, mauvaise lumière…)
    // ==============================================================

    public function sendFallbackCode(array $post): ?string
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return 'Jeton de sécurité invalide.';
        }
        $userId = self::pendingUserId();
        $user   = $userId ? $this->auth->findById($userId) : null;
        if ($user === null) {
            return 'Session de connexion expirée. Reconnectez-vous.';
        }
        $wait = (int) ($_SESSION['mfa_code']['sent'] ?? 0) + 60 - time();
        if ($wait > 0) {
            return "Patientez $wait seconde(s) avant de demander un nouveau code.";
        }
        $code = (string) random_int(100000, 999999);
        $_SESSION['mfa_code'] = [
            'hash'  => password_hash($code, PASSWORD_DEFAULT),
            'exp'   => time() + self::CODE_MINUTES * 60,
            'tries' => 0,
            'sent'  => time(),
        ];
        if (Mailer::sendVerificationCode($user->getEmail(), $user->getPrenom(), $code, self::CODE_MINUTES)) {
            AuthController::flash('success', 'Un code de connexion a été envoyé à ' . $user->getEmail() . '.');
        } elseif (!Mailer::isEnabled()) {
            AuthController::flash('success', "Mode démo (envoi d'e-mails non configuré) : votre code est $code");
        } else {
            return "L'e-mail n'a pas pu être envoyé. Réessayez dans une minute.";
        }
        return null;
    }

    public function verifyFallbackCode(array $post): array
    {
        if (!AuthController::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['code' => 'Jeton de sécurité invalide.'];
        }
        $userId = self::pendingUserId();
        $user   = $userId ? $this->auth->findById($userId) : null;
        $data   = $_SESSION['mfa_code'] ?? null;
        if ($user === null) {
            return ['code' => 'Session de connexion expirée. Reconnectez-vous.'];
        }
        if ($data === null) {
            return ['code' => 'Demandez d’abord un code.'];
        }
        $code = preg_replace('/\s+/', '', (string) ($post['code'] ?? ''));
        if (!preg_match('/^\d{6}$/', $code)) {
            return ['code' => 'Le code contient exactement 6 chiffres.'];
        }
        if ($data['tries'] >= 5 || $data['exp'] < time()) {
            unset($_SESSION['mfa_code']);
            return ['code' => 'Code expiré ou trop d’essais. Demandez un nouveau code.'];
        }
        if (!password_verify($code, $data['hash'])) {
            $_SESSION['mfa_code']['tries']++;
            return ['code' => 'Code incorrect.'];
        }
        $this->auth->completeLogin($user);
        return [];
    }

    // ==============================================================
    // OUTILS
    // ==============================================================

    /** Décode l'empreinte envoyée par le navigateur : 1024 nombres finis, sinon null. */
    private static function parseDescriptor(string $json): ?array
    {
        $values = json_decode($json, true);
        if (!is_array($values) || count($values) !== self::DESCRIPTOR_SIZE) {
            return null;
        }
        $out = [];
        foreach ($values as $v) {
            if (!is_int($v) && !is_float($v)) {
                return null;
            }
            $f = (float) $v;
            if (!is_finite($f) || abs($f) > 10) {
                return null;
            }
            $out[] = round($f, 6);
        }
        return $out;
    }

    /** Décode « victoire,pouce,index » : exactement NB_GESTES codes autorisés (liste blanche), sinon null. */
    private static function parseGestures(string $value): ?array
    {
        $gestes = array_values(array_filter(array_map('trim', explode(',', $value))));
        if (count($gestes) !== self::NB_GESTES) {
            return null;
        }
        foreach ($gestes as $g) {
            if (!array_key_exists($g, self::GESTES)) {
                return null;
            }
        }
        return $gestes;
    }

    /**
     * Ressemblance entre deux visages, de 0 (différents) à 1 (identiques).
     * Même calcul que la bibliothèque Human : distance euclidienne normalisée.
     */
    public static function similarity(array $a, array $b): float
    {
        if (count($a) !== count($b) || count($a) === 0) {
            return 0.0;
        }
        $sum = 0.0;
        foreach ($a as $i => $v) {
            $d = $v - $b[$i];
            $sum += $d * $d;
        }
        $dist = round(100 * 25 * $sum) / 100;   // multiplier = 25
        if ($dist == 0) {
            return 1.0;
        }
        $norm = (1 - sqrt($dist) / 100 - 0.2) / (0.8 - 0.2); // min = 0.2, max = 0.8
        return round(100 * max(min($norm, 1), 0)) / 100;
    }
}
