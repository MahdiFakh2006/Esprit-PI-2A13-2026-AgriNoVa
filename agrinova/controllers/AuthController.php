<?php
/**
 * controllers/AuthController.php
 * Logique d'authentification : inscription, connexion, déconnexion, sessions,
 * rôles (autorisation) et jeton CSRF.
 */
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/RoleModel.php';
require_once __DIR__ . '/Validator.php';
require_once __DIR__ . '/Mailer.php';

class AuthController
{
    /** Rôles qu'un visiteur peut choisir à l'inscription (jamais "admin"). */
    public const PUBLIC_ROLES = ['agriculteur', 'vendeur', 'parrain'];

    /** Tous les rôles de l'application. */
    public const ALL_ROLES = ['admin', 'agriculteur', 'vendeur', 'parrain'];

    /** Anti force brute : nombre d'échecs autorisés et durée du blocage (secondes). */
    private const MAX_ATTEMPTS = 5;
    private const LOCK_SECONDS = 300;

    /** Vérification de l'e-mail : durée de validité du code, essais autorisés, délai entre deux envois. */
    public const CODE_MINUTES = 15;
    private const CODE_MAX_ATTEMPTS = 5;
    private const CODE_RESEND_SECONDS = 60;

    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnexion();
    }

    // ==============================================================
    // ÉTAT DE LA SESSION ET AUTORISATION
    // ==============================================================

    public static function isAuthenticated(): bool
    {
        return !empty($_SESSION['user_id']);
    }

    public static function currentRole(): ?string
    {
        return $_SESSION['role'] ?? null;
    }

    public static function currentUserId(): int
    {
        return (int) ($_SESSION['user_id'] ?? 0);
    }

    public static function hasRole(string ...$roles): bool
    {
        return self::isAuthenticated() && in_array(self::currentRole(), $roles, true);
    }

    /** Redirige vers la connexion si l'utilisateur n'est pas connecté. */
    public static function requireAuth(): void
    {
        if (!self::isAuthenticated()) {
            self::flash('error', 'Veuillez vous connecter pour accéder à cette page.');
            header('Location: index.php?action=login');
            exit;
        }
    }

    /**
     * Bloque l'accès (erreur 403) si l'utilisateur n'a aucun des rôles demandés.
     * À appeler en haut de CHAQUE page sensible, pas seulement à la connexion.
     * Exemple : AuthController::requireRole('vendeur', 'admin');
     */
    public static function requireRole(string ...$roles): void
    {
        self::requireAuth();
        if (!in_array(self::currentRole(), $roles, true)) {
            http_response_code(403);
            require __DIR__ . '/../views/error_403.php';
            exit;
        }
    }

    /** Espace d'arrivée selon le rôle : Back Office pour l'admin, Front Office pour les autres. */
    public static function homeAction(): string
    {
        // Admin : Back Office ; autres comptes : page d'accueil du site (en-tête « connecté »)
        return self::currentRole() === 'admin' ? 'admin' : 'accueil';
    }

    /**
     * Relit le compte en base à chaque requête : si l'utilisateur a été supprimé ou bloqué,
     * ou si son rôle a changé, la session est mise à jour ou fermée immédiatement.
     */
    public function syncSession(): void
    {
        if (!self::isAuthenticated()) {
            return;
        }
        $user = $this->findById(self::currentUserId());
        if ($user === null || $user->isBloque()) {
            $this->logout();
            session_start();
            self::flash('error', 'Votre session a été fermée : compte introuvable ou bloqué.');
            header('Location: index.php?action=login');
            exit;
        }
        $_SESSION['role'] = $user->getRole();
        $_SESSION['user_name'] = $user->getNomComplet();
    }

    // ==============================================================
    // MESSAGES FLASH (affichés une seule fois après une redirection)
    // ==============================================================

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
    }

    public static function takeFlashes(): array
    {
        $messages = $_SESSION['flash'] ?? [];
        unset($_SESSION['flash']);
        return $messages;
    }

    // ==============================================================
    // CSRF
    // ==============================================================

    public static function getCsrfToken(): string
    {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    public static function verifyCsrfToken(?string $token): bool
    {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals($_SESSION['csrf_token'], $token);
    }

    // ==============================================================
    // ACCÈS AUX DONNÉES (requêtes préparées uniquement)
    // ==============================================================

    private const SELECT_USER = 'SELECT u.*, r.libelle AS role
                                 FROM utilisateur u
                                 JOIN role r ON u.id_role = r.id_role';

    public function findByEmail(string $email): ?UserModel
    {
        $stmt = $this->db->prepare(self::SELECT_USER . ' WHERE u.email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function findById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare(self::SELECT_USER . ' WHERE u.id_utilisateur = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    public function emailExists(string $email, int $exceptId = 0): bool
    {
        $stmt = $this->db->prepare(
            'SELECT id_utilisateur FROM utilisateur WHERE email = :email AND id_utilisateur <> :id LIMIT 1'
        );
        $stmt->execute(['email' => $email, 'id' => $exceptId]);
        return (bool) $stmt->fetch();
    }

    public function findRoleId(string $libelle): ?int
    {
        $stmt = $this->db->prepare('SELECT id_role FROM role WHERE libelle = :libelle LIMIT 1');
        $stmt->execute(['libelle' => $libelle]);
        $id = $stmt->fetchColumn();
        return $id === false ? null : (int) $id;
    }

    /** @return RoleModel[] */
    public function getRoles(): array
    {
        $rows = $this->db->query('SELECT * FROM role ORDER BY id_role')->fetchAll();
        return array_map([RoleModel::class, 'fromArray'], $rows);
    }

    public function insertUser(UserModel $user): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, telephone, id_role, statut, email_verifie)
             VALUES (:nom, :prenom, :email, :mdp, :tel, :role, :statut, :verifie)'
        );
        $stmt->execute([
            'nom'    => $user->getNom(),
            'prenom' => $user->getPrenom(),
            'email'  => $user->getEmail(),
            'mdp'    => $user->getMotDePasse(),
            'tel'    => $user->getTelephone(),
            'role'   => $user->getIdRole(),
            'statut' => $user->getStatut(),
            'verifie' => $user->isEmailVerifie() ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    // ==============================================================
    // VALIDATION COMMUNE (inscription + création par l'admin)
    // ==============================================================

    /**
     * Valide les champs d'identité d'un formulaire utilisateur.
     * Renvoie [erreurs par champ, valeurs nettoyées].
     */
    public function validateIdentity(array $post, int $exceptId = 0): array
    {
        $data = [
            'nom'       => trim($post['nom'] ?? ''),
            'prenom'    => trim($post['prenom'] ?? ''),
            'email'     => strtolower(trim($post['email'] ?? '')),
            'telephone' => Validator::normalizePhone($post['telephone'] ?? ''),
        ];
        $errors = array_filter([
            'nom'       => Validator::name($data['nom'], 'Nom'),
            'prenom'    => Validator::name($data['prenom'], 'Prénom'),
            'email'     => Validator::email($data['email']),
            'telephone' => Validator::phone($data['telephone']),
        ]);
        if (!isset($errors['email']) && $this->emailExists($data['email'], $exceptId)) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }
        return [$errors, $data];
    }

    // ==============================================================
    // INSCRIPTION
    // ==============================================================

    /** @return array erreurs par champ (tableau vide = succès) */
    public function register(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }

        [$errors, $data] = $this->validateIdentity($post);
        $password = (string) ($post['mot_de_passe'] ?? '');
        $confirm  = (string) ($post['confirmation'] ?? '');
        $role     = (string) ($post['role'] ?? '');

        $errors += array_filter([
            'mot_de_passe' => Validator::password($password),
            'confirmation' => Validator::matches($password, $confirm),
            // Liste blanche : impossible de s'inscrire comme administrateur
            'role'         => Validator::inList($role, self::PUBLIC_ROLES, 'Type de compte'),
        ]);
        if (empty($post['cgu'])) {
            $errors['cgu'] = 'Vous devez accepter les conditions d’utilisation.';
        }
        if ($errors) {
            return $errors;
        }

        $user = new UserModel();
        $user->setNom($data['nom']);
        $user->setPrenom($data['prenom']);
        $user->setEmail($data['email']);
        $user->setTelephone($data['telephone']);
        $user->setMotDePasse(password_hash($password, PASSWORD_DEFAULT)); // hachage bcrypt + sel automatique
        $user->setIdRole((int) $this->findRoleId($role));
        $user->setStatut('actif');
        $user->setEmailVerifie(false);                // le compte doit d'abord être vérifié par e-mail
        $user->setId($this->insertUser($user));

        $this->issueVerificationCode($user);
        $_SESSION['verify_email'] = $user->getEmail(); // la page de vérification sait quel compte activer
        return [];
    }

    // ==============================================================
    // VÉRIFICATION DE L'ADRESSE E-MAIL (code à 6 chiffres)
    // ==============================================================

    /**
     * Génère un nouveau code, l'enregistre HACHÉ en base avec sa date d'expiration,
     * puis l'envoie par e-mail (ou l'affiche en mode démo).
     */
    private function issueVerificationCode(UserModel $user, string $but = 'verification'): void
    {
        $code = (string) random_int(100000, 999999);   // générateur aléatoire sûr
        $this->db->prepare(
            'UPDATE utilisateur
             SET code_verification = :code, code_expiration = :exp, code_tentatives = 0
             WHERE id_utilisateur = :id'
        )->execute([
            'code' => password_hash($code, PASSWORD_DEFAULT), // comme un mot de passe : jamais en clair en base
            'exp'  => date('Y-m-d H:i:s', time() + self::CODE_MINUTES * 60),
            'id'   => $user->getId(),
        ]);
        $_SESSION['code_sent_at'] = time();

        if (Mailer::sendVerificationCode($user->getEmail(), $user->getPrenom(), $code, self::CODE_MINUTES)) {
            self::flash('success', $but === 'reset'
                ? 'Si cette adresse correspond à un compte, un code vient de lui être envoyé.'
                : 'Un code de vérification a été envoyé à ' . $user->getEmail() . '.');
        } elseif (!Mailer::isEnabled()) {
            // Mode démo : aucun serveur d'e-mail configuré (config/mail.php absent)
            self::flash('success', "Mode démo (envoi d'e-mails non configuré) : votre code est $code");
        } else {
            self::flash('error', "L'e-mail n'a pas pu être envoyé. Cliquez sur « Renvoyer un code ».");
        }
    }

    /** Adresse en attente de vérification (mémorisée après l'inscription ou une connexion refusée). */
    public static function pendingVerificationEmail(): ?string
    {
        return $_SESSION['verify_email'] ?? null;
    }

    /** Vérifie le code saisi. @return array erreurs (tableau vide = compte activé) */
    public function verifyEmail(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $email = self::pendingVerificationEmail();
        $user  = $email ? $this->findByEmail($email) : null;
        if ($user === null) {
            return ['global' => 'Aucune inscription en attente de vérification.'];
        }
        if ($user->isEmailVerifie()) {
            unset($_SESSION['verify_email']);
            return [];
        }

        $code = preg_replace('/\s+/', '', (string) ($post['code'] ?? ''));
        if (!preg_match('/^\d{6}$/', $code)) {
            return ['code' => 'Le code contient exactement 6 chiffres.'];
        }
        if ($user->getCodeTentatives() >= self::CODE_MAX_ATTEMPTS) {
            return ['code' => 'Trop de codes incorrects. Demandez un nouveau code.'];
        }
        if ($user->getCodeExpiration() === null || strtotime($user->getCodeExpiration()) < time()) {
            return ['code' => 'Ce code a expiré. Demandez un nouveau code.'];
        }
        if (!password_verify($code, (string) $user->getCodeVerification())) {
            $this->db->prepare('UPDATE utilisateur SET code_tentatives = code_tentatives + 1 WHERE id_utilisateur = :id')
                ->execute(['id' => $user->getId()]);
            $left = self::CODE_MAX_ATTEMPTS - $user->getCodeTentatives() - 1;
            return ['code' => $left > 0
                ? "Code incorrect. Il vous reste $left essai(s)."
                : 'Code incorrect. Demandez un nouveau code.'];
        }

        // Code correct : le compte est activé et le code est effacé (il ne peut pas resservir)
        $this->db->prepare(
            'UPDATE utilisateur
             SET email_verifie = 1, code_verification = NULL, code_expiration = NULL, code_tentatives = 0
             WHERE id_utilisateur = :id'
        )->execute(['id' => $user->getId()]);
        unset($_SESSION['verify_email'], $_SESSION['code_sent_at']);
        return [];
    }

    /** Envoie un nouveau code. @return string|null message d'erreur, null si le code est parti */
    public function resendVerificationCode(array $post): ?string
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return 'Jeton de sécurité invalide.';
        }
        $wait = ($_SESSION['code_sent_at'] ?? 0) + self::CODE_RESEND_SECONDS - time();
        if ($wait > 0) {
            return "Patientez $wait seconde(s) avant de demander un nouveau code.";
        }
        $email = self::pendingVerificationEmail();
        $user  = $email ? $this->findByEmail($email) : null;
        if ($user === null || $user->isEmailVerifie()) {
            return 'Aucune inscription en attente de vérification.';
        }
        $this->issueVerificationCode($user);
        return null;
    }

    // ==============================================================
    // MOT DE PASSE OUBLIÉ : code à 6 chiffres envoyé par e-mail, puis nouveau mot de passe
    // ==============================================================

    /** Adresse pour laquelle une réinitialisation est en cours. */
    public static function pendingResetEmail(): ?string
    {
        return $_SESSION['reset_email'] ?? null;
    }

    /**
     * Étape 1 : envoie un code si l'adresse correspond à un compte actif.
     * Le message est le même que le compte existe ou non (on ne révèle pas quelles adresses sont inscrites).
     * @return array erreurs (vide = étape suivante)
     */
    public function requestPasswordReset(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $email = mb_strtolower(trim((string) ($post['email'] ?? '')));
        if (($e = Validator::email($email)) !== null) {
            return ['email' => $e];
        }
        $wait = ($_SESSION['code_sent_at'] ?? 0) + self::CODE_RESEND_SECONDS - time();
        if ($wait > 0 && self::pendingResetEmail() === $email) {
            return ['global' => "Patientez $wait seconde(s) avant de demander un nouveau code."];
        }
        $_SESSION['reset_email'] = $email;
        $user = $this->findByEmail($email);
        if ($user !== null && $user->getStatut() === 'actif') {
            $this->issueVerificationCode($user, 'reset');
        } else {
            $_SESSION['code_sent_at'] = time();
            self::flash('success', 'Si cette adresse correspond à un compte, un code vient de lui être envoyé.');
        }
        return [];
    }

    /** Étape 2 : vérifie le code puis enregistre le nouveau mot de passe. @return array erreurs (vide = mot de passe changé) */
    public function resetPassword(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }
        $email = self::pendingResetEmail();
        $user = $email ? $this->findByEmail($email) : null;
        $errors = [];
        $code = preg_replace('/\s+/', '', (string) ($post['code'] ?? ''));
        if (!preg_match('/^\d{6}$/', $code)) {
            $errors['code'] = 'Le code contient exactement 6 chiffres.';
        }
        $password = (string) ($post['mot_de_passe'] ?? '');
        if (($e = Validator::password($password)) !== null) {
            $errors['mot_de_passe'] = $e;
        } elseif (($e = Validator::matches($password, (string) ($post['confirmation'] ?? ''))) !== null) {
            $errors['confirmation'] = $e;
        }
        if ($errors) {
            return $errors;
        }
        if ($user === null || $user->getStatut() !== 'actif' || $user->getCodeVerification() === null) {
            return ['code' => 'Code incorrect ou expiré. Demandez un nouveau code.'];
        }
        if ($user->getCodeTentatives() >= self::CODE_MAX_ATTEMPTS) {
            return ['code' => 'Trop de codes incorrects. Demandez un nouveau code.'];
        }
        if ($user->getCodeExpiration() === null || strtotime($user->getCodeExpiration()) < time()) {
            return ['code' => 'Ce code a expiré. Demandez un nouveau code.'];
        }
        if (!password_verify($code, (string) $user->getCodeVerification())) {
            $this->db->prepare('UPDATE utilisateur SET code_tentatives = code_tentatives + 1 WHERE id_utilisateur = :id')
                ->execute(['id' => $user->getId()]);
            $left = self::CODE_MAX_ATTEMPTS - $user->getCodeTentatives() - 1;
            return ['code' => $left > 0 ? "Code incorrect. Il vous reste $left essai(s)." : 'Code incorrect. Demandez un nouveau code.'];
        }
        // Code correct : nouveau mot de passe haché, code effacé, adresse prouvée donc vérifiée
        $this->db->prepare(
            'UPDATE utilisateur
             SET mot_de_passe = :mdp, email_verifie = 1, code_verification = NULL, code_expiration = NULL, code_tentatives = 0
             WHERE id_utilisateur = :id'
        )->execute(['mdp' => password_hash($password, PASSWORD_DEFAULT), 'id' => $user->getId()]);
        unset($_SESSION['reset_email'], $_SESSION['code_sent_at']);
        return [];
    }

    // ==============================================================
    // CONNEXION / DÉCONNEXION
    // ==============================================================

    public function login(array $post): array
    {
        if (!self::verifyCsrfToken($post['csrf_token'] ?? null)) {
            return ['global' => 'Jeton de sécurité invalide. Rechargez la page et réessayez.'];
        }

        // Anti force brute : 5 échecs => 5 minutes d'attente
        $lockedUntil = $_SESSION['login_locked_until'] ?? 0;
        if ($lockedUntil > time()) {
            $minutes = (int) ceil(($lockedUntil - time()) / 60);
            return ['global' => "Trop de tentatives. Réessayez dans $minutes minute(s)."];
        }

        $email    = strtolower(trim($post['email'] ?? ''));
        $password = (string) ($post['mot_de_passe'] ?? '');
        if ($email === '' || $password === '') {
            return ['global' => 'Veuillez saisir votre e-mail et votre mot de passe.'];
        }

        $user = $this->findByEmail($email);
        if ($user === null || !password_verify($password, $user->getMotDePasse())) {
            $_SESSION['login_attempts'] = ($_SESSION['login_attempts'] ?? 0) + 1;
            if ($_SESSION['login_attempts'] >= self::MAX_ATTEMPTS) {
                $_SESSION['login_locked_until'] = time() + self::LOCK_SECONDS;
                $_SESSION['login_attempts'] = 0;
            }
            // Message volontairement générique : on ne dit pas si c'est l'e-mail ou le mot de passe
            return ['global' => 'E-mail ou mot de passe incorrect.'];
        }
        if ($user->isBloque()) {
            return ['global' => 'Ce compte est bloqué. Contactez l’administrateur.'];
        }
        if (!$user->isEmailVerifie()) {
            // Bon mot de passe mais e-mail jamais confirmé : on renvoie vers la page de vérification
            $_SESSION['verify_email'] = $user->getEmail();
            return ['unverified' => true, 'global' => 'Votre adresse e-mail n’est pas encore vérifiée.'];
        }

        unset($_SESSION['login_attempts'], $_SESSION['login_locked_until']);

        // Connexion biométrique activée : le mot de passe ne suffit pas,
        // il faut encore le visage + le geste secret (2e étape, voir BiometrieController)
        if ($this->hasBiometrie($user->getId())) {
            session_regenerate_id(true);
            $_SESSION['mfa_user_id'] = $user->getId();
            $_SESSION['mfa_started'] = time();
            return ['mfa' => true];
        }

        $this->completeLogin($user);
        return [];
    }

    /** Ouvre la session de l'utilisateur (après le mot de passe, ou après la biométrie). */
    public function completeLogin(UserModel $user): void
    {
        // Anti fixation de session : nouvel identifiant après la connexion
        session_regenerate_id(true);
        unset($_SESSION['mfa_user_id'], $_SESSION['mfa_started'], $_SESSION['mfa_attempts'], $_SESSION['mfa_code']);
        $_SESSION['user_id']   = $user->getId();
        $_SESSION['role']      = $user->getRole(); // le rôle vient de la base, jamais du formulaire
        $_SESSION['user_name'] = $user->getNomComplet();
        $_SESSION['LAST_ACTIVITY'] = time();
    }

    /** Vrai si l'utilisateur a activé la connexion « visage + geste secret ». */
    public function hasBiometrie(int $userId): bool
    {
        try {
            $stmt = $this->db->prepare('SELECT 1 FROM biometrie WHERE id_utilisateur = :id LIMIT 1');
            $stmt->execute(['id' => $userId]);
            return (bool) $stmt->fetchColumn();
        } catch (PDOException $e) {
            return false; // table pas encore créée : la connexion classique continue de fonctionner
        }
    }

    public function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
