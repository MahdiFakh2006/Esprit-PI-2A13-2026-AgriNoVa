<?php
/**
 * index.php — point d'entrée unique de l'application AgriNoVa.
 * Chaque page est appelée par index.php?action=...
 */
declare(strict_types=1);

// --------------------------------------------------------------
// 1. Configuration sécurisée de la session (AVANT session_start)
// --------------------------------------------------------------
ini_set('session.use_strict_mode', '1');      // refuse les identifiants de session inventés
ini_set('session.use_only_cookies', '1');     // jamais d'identifiant de session dans l'URL
ini_set('session.cookie_httponly', '1');      // cookie invisible pour JavaScript (vol via XSS)
ini_set('session.cookie_samesite', 'Lax');    // limite le CSRF venant de sites tiers
// ini_set('session.cookie_secure', '1');     // à activer si le site est servi en HTTPS
session_start();

// --------------------------------------------------------------
// 2. Expiration de la session après 30 minutes d'inactivité
// --------------------------------------------------------------
const SESSION_TIMEOUT = 1800;
if (isset($_SESSION['LAST_ACTIVITY']) && time() - $_SESSION['LAST_ACTIVITY'] > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['flash'][] = ['type' => 'error', 'message' => 'Session expirée après 30 minutes d’inactivité. Reconnectez-vous.'];
}
$_SESSION['LAST_ACTIVITY'] = time();

// --------------------------------------------------------------
// 3. En-têtes HTTP de sécurité
// --------------------------------------------------------------
header('X-Frame-Options: DENY');                                   // anti clickjacking
header('X-Content-Type-Options: nosniff');                         // pas de devinette du type MIME
header('Referrer-Policy: strict-origin-when-cross-origin');
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data:"); // limite le XSS
header('Cache-Control: no-store');                                 // pages protégées non rejouables avec « Précédent »

// --------------------------------------------------------------
// 4. Chargement des contrôleurs
// --------------------------------------------------------------
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/MaladieController.php';
require_once __DIR__ . '/controllers/AnalyseController.php';
require_once __DIR__ . '/controllers/BiometrieController.php';

$authController = new AuthController();
$userController = new UserController($authController);
$maladieController = new MaladieController();
$analyseController = new AnalyseController($maladieController);
$biometrieController = new BiometrieController($authController);
$authController->syncSession(); // rôle et statut relus en base à chaque requête

$isPost = $_SERVER['REQUEST_METHOD'] === 'POST';
$csrfToken = AuthController::getCsrfToken();

// --------------------------------------------------------------
// 5. Routage
// --------------------------------------------------------------
$action = (string) ($_GET['action'] ?? 'home');

switch ($action) {

    // ---------- Accueil : redirection selon l'état de connexion ----------
    case 'home':
        header('Location: index.php?action=' . (AuthController::isAuthenticated() ? AuthController::homeAction() : 'login'));
        exit;

    // ---------- Inscription ----------
    case 'register':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . AuthController::homeAction());
            exit;
        }
        $errors = [];
        $old = [];
        if ($isPost) {
            $errors = $authController->register($_POST);
            if (!$errors) {
                // Compte créé mais pas encore actif : direction la saisie du code reçu par e-mail
                header('Location: index.php?action=verify');
                exit;
            }
            $old = $_POST;
        }
        require __DIR__ . '/views/register.php';
        break;

    // ---------- Connexion ----------
    case 'login':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . AuthController::homeAction());
            exit;
        }
        $errors = [];
        $oldEmail = '';
        if ($isPost) {
            $errors = $authController->login($_POST);
            if (!$errors) {
                header('Location: index.php?action=' . AuthController::homeAction());
                exit;
            }
            if (!empty($errors['mfa'])) {
                // Bon mot de passe + biométrie activée : 2e étape « visage + geste secret »
                header('Location: index.php?action=face_login');
                exit;
            }
            if (!empty($errors['unverified'])) {
                AuthController::flash('error', 'Votre adresse e-mail n’est pas encore vérifiée. Saisissez le code reçu.');
                header('Location: index.php?action=verify');
                exit;
            }
            $oldEmail = (string) ($_POST['email'] ?? '');
        }
        require __DIR__ . '/views/login.php';
        break;

    // ---------- Vérification de l'adresse e-mail (code à 6 chiffres) ----------
    case 'verify':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . AuthController::homeAction());
            exit;
        }
        $pendingEmail = AuthController::pendingVerificationEmail();
        if ($pendingEmail === null) {
            header('Location: index.php?action=login');
            exit;
        }
        $errors = [];
        if ($isPost) {
            $errors = $authController->verifyEmail($_POST);
            if (!$errors) {
                AuthController::flash('success', 'Adresse e-mail vérifiée : votre compte est activé. Vous pouvez vous connecter.');
                header('Location: index.php?action=login');
                exit;
            }
        }
        require __DIR__ . '/views/verify_email.php';
        break;

    // ---------- Nouveau code de vérification (POST + CSRF) ----------
    case 'verify_resend':
        if ($isPost) {
            $error = $authController->resendVerificationCode($_POST);
            if ($error) {
                AuthController::flash('error', $error);
            }
        }
        header('Location: index.php?action=verify');
        exit;

    // ---------- Déconnexion (POST + CSRF : un simple lien ne peut pas déconnecter) ----------
    case 'logout':
        if ($isPost && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $authController->logout();
            session_start();
            AuthController::flash('success', 'Vous êtes déconnecté.');
        }
        header('Location: index.php?action=login');
        exit;

    // ---------- FRONT OFFICE : espace personnel ----------
    case 'dashboard':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        $user = $authController->findById(AuthController::currentUserId());
        require __DIR__ . '/views/user_space.php';
        break;

    case 'profile':
        AuthController::requireAuth();
        $id = AuthController::currentUserId();
        $errors = [];
        $pwdErrors = [];
        if ($isPost && ($_POST['form'] ?? '') === 'profil') {
            $errors = $userController->updateProfile($id, $_POST);
            if (!$errors) {
                AuthController::flash('success', 'Profil mis à jour.');
                header('Location: index.php?action=profile');
                exit;
            }
        } elseif ($isPost && ($_POST['form'] ?? '') === 'motdepasse') {
            $pwdErrors = $userController->changePassword($id, $_POST);
            if (!$pwdErrors) {
                AuthController::flash('success', 'Mot de passe modifié.');
                header('Location: index.php?action=profile');
                exit;
            }
        }
        $user = $authController->findById($id);
        $old = $errors ? $_POST : [];
        $layout = AuthController::currentRole() === 'admin' ? 'layout_admin.php' : 'layout.php';
        $bio = $biometrieController->find($id);
        require __DIR__ . '/views/profile.php';
        break;

    // ---------- Connexion biométrique : activation (visage + geste secret) ----------
    case 'biometrie':
        AuthController::requireAuth();
        $id = AuthController::currentUserId();
        $errors = [];
        if ($isPost) {
            $errors = $biometrieController->enroll($id, $_POST);
            if (!$errors) {
                AuthController::flash('success', 'Connexion biométrique activée : visage + geste secret.');
                header('Location: index.php?action=profile');
                exit;
            }
        }
        $bio = $biometrieController->find($id);
        $gestes = BiometrieController::GESTES;
        $nbGestes = BiometrieController::NB_GESTES;
        $layout = AuthController::currentRole() === 'admin' ? 'layout_admin.php' : 'layout.php';
        require __DIR__ . '/views/biometrie_setup.php';
        break;

    case 'biometrie_desactiver':
        AuthController::requireAuth();
        if ($isPost) {
            $error = $biometrieController->disable(AuthController::currentUserId(), $_POST);
            AuthController::flash($error ? 'error' : 'success', $error ?? 'Connexion biométrique désactivée.');
        }
        header('Location: index.php?action=profile');
        exit;

    // ---------- Connexion biométrique : 2e étape après le mot de passe ----------
    case 'face_login':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . AuthController::homeAction());
            exit;
        }
        if (BiometrieController::pendingUserId() === null) {
            AuthController::flash('error', 'Session de connexion expirée. Reconnectez-vous.');
            header('Location: index.php?action=login');
            exit;
        }
        $errors = [];
        if ($isPost) {
            $errors = $biometrieController->verify($_POST);
            if (!$errors) {
                header('Location: index.php?action=' . AuthController::homeAction());
                exit;
            }
            if (!empty($errors['expired'])) {
                AuthController::flash('error', $errors['global']);
                header('Location: index.php?action=login');
                exit;
            }
        }
        $codeErrors = [];
        $attemptsLeft = BiometrieController::attemptsLeft();
        $gestes = BiometrieController::GESTES;
        $nbGestes = BiometrieController::NB_GESTES;
        require __DIR__ . '/views/face_login.php';
        break;

    // ---------- Secours : code par e-mail (envoi ou vérification) ----------
    case 'face_login_code':
        if (!$isPost || BiometrieController::pendingUserId() === null) {
            header('Location: index.php?action=login');
            exit;
        }
        if (($_POST['etape'] ?? '') === 'envoyer') {
            $error = $biometrieController->sendFallbackCode($_POST);
            if ($error) {
                AuthController::flash('error', $error);
            }
            header('Location: index.php?action=face_login');
            exit;
        }
        $codeErrors = $biometrieController->verifyFallbackCode($_POST);
        if (!$codeErrors) {
            header('Location: index.php?action=' . AuthController::homeAction());
            exit;
        }
        $errors = [];
        $attemptsLeft = BiometrieController::attemptsLeft();
        $gestes = BiometrieController::GESTES;
        $nbGestes = BiometrieController::NB_GESTES;
        require __DIR__ . '/views/face_login.php';
        break;

    case 'face_login_cancel':
        BiometrieController::cancel();
        header('Location: index.php?action=login');
        exit;

    // ---------- BACK OFFICE : tableau de bord ----------
    case 'admin':
        AuthController::requireRole('admin');
        $stats = $userController->stats();
        require __DIR__ . '/views/admin_space.php';
        break;

    // ---------- BACK OFFICE : liste des utilisateurs (Read) ----------
    case 'admin_users':
        AuthController::requireRole('admin');
        $result = $userController->search($_GET);
        require __DIR__ . '/views/admin_users.php';
        break;

    // ---------- BACK OFFICE : ajout (Create) ----------
    case 'admin_user_create':
        AuthController::requireRole('admin');
        $errors = [];
        $old = ['role' => 'agriculteur', 'statut' => 'actif'];
        if ($isPost) {
            $errors = $userController->create($_POST);
            if (!$errors) {
                AuthController::flash('success', 'Utilisateur ajouté.');
                header('Location: index.php?action=admin_users');
                exit;
            }
            $old = $_POST;
        }
        $roles = $authController->getRoles();
        $editUser = null;
        require __DIR__ . '/views/admin_user_form.php';
        break;

    // ---------- BACK OFFICE : modification (Update) ----------
    case 'admin_user_edit':
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $editUser = $userController->find($id);
        if ($editUser === null) {
            AuthController::flash('error', 'Utilisateur introuvable.');
            header('Location: index.php?action=admin_users');
            exit;
        }
        $errors = [];
        $old = [
            'nom' => $editUser->getNom(), 'prenom' => $editUser->getPrenom(), 'email' => $editUser->getEmail(),
            'telephone' => $editUser->getTelephone(), 'role' => $editUser->getRole(), 'statut' => $editUser->getStatut(),
        ];
        if ($isPost) {
            $errors = $userController->update($id, $_POST);
            if (!$errors) {
                AuthController::flash('success', 'Utilisateur modifié.');
                header('Location: index.php?action=admin_users');
                exit;
            }
            $old = $_POST;
        }
        $roles = $authController->getRoles();
        require __DIR__ . '/views/admin_user_form.php';
        break;

    // ---------- BACK OFFICE : suppression (Delete) et blocage — POST uniquement ----------
    case 'admin_user_delete':
    case 'admin_user_toggle':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $error = $action === 'admin_user_delete'
            ? $userController->delete($id, $_POST)
            : $userController->toggleStatus($id, $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? ($action === 'admin_user_delete' ? 'Utilisateur supprimé.' : 'Statut du compte modifié.'));
        header('Location: index.php?action=admin_users');
        exit;

    // ==============================================================
    // MODULE 3 — DIAGNOSTIC IA (Maladie 1 — N Analyse)
    // ==============================================================

    // ---------- FRONT OFFICE : envoyer la photo d'une feuille ----------
    case 'diagnostic':
        AuthController::requireRole('agriculteur');
        $errors = [];
        $old = [];
        if ($isPost) {
            [$errors, $newId] = $analyseController->create(AuthController::currentUserId(), $_POST, $_FILES);
            if (!$errors) {
                header('Location: index.php?action=analyse_resultat&id=' . $newId);
                exit;
            }
            $old = $_POST;
        }
        $cultures = $maladieController->cultures();
        require __DIR__ . '/views/diagnostic.php';
        break;

    case 'analyse_resultat':
        AuthController::requireRole('agriculteur');
        $analyse = $analyseController->findForOwner((int) ($_GET['id'] ?? 0), AuthController::currentUserId());
        if ($analyse === null) {
            AuthController::flash('error', 'Analyse introuvable.');
            header('Location: index.php?action=mes_analyses');
            exit;
        }
        $maladie = $analyse->getIdMaladie() ? $maladieController->find($analyse->getIdMaladie()) : null;
        require __DIR__ . '/views/resultat_analyse.php';
        break;

    case 'mes_analyses':
        AuthController::requireRole('agriculteur');
        $analyses = $analyseController->mesAnalyses(AuthController::currentUserId());
        require __DIR__ . '/views/mes_analyses.php';
        break;

    case 'analyse_supprimer':
        AuthController::requireRole('agriculteur');
        if ($isPost) {
            $error = $analyseController->delete((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
            AuthController::flash($error ? 'error' : 'success', $error ?? 'Analyse supprimée.');
        }
        header('Location: index.php?action=mes_analyses');
        exit;

    // ---------- BACK OFFICE : maladies (CRUD) ----------
    case 'admin_maladies':
        AuthController::requireRole('admin');
        $result = $maladieController->search($_GET);
        $cultures = $maladieController->cultures();
        require __DIR__ . '/views/admin_maladies.php';
        break;

    case 'admin_maladie_create':
    case 'admin_maladie_edit':
        AuthController::requireRole('admin');
        $editMaladie = null;
        if ($action === 'admin_maladie_edit') {
            $editMaladie = $maladieController->find((int) ($_GET['id'] ?? 0));
            if ($editMaladie === null) {
                AuthController::flash('error', 'Maladie introuvable.');
                header('Location: index.php?action=admin_maladies');
                exit;
            }
        }
        $errors = [];
        $old = $editMaladie ? [
            'nom' => $editMaladie->getNom(), 'culture' => $editMaladie->getCulture(),
            'symptomes' => $editMaladie->getSymptomes(), 'traitement' => $editMaladie->getTraitement(),
            'couleur_symptome' => (string) $editMaladie->getCouleurSymptome(), 'gravite' => $editMaladie->getGravite(),
        ] : ['gravite' => 'moyenne'];
        if ($isPost) {
            $errors = $editMaladie
                ? $maladieController->update($editMaladie->getId(), $_POST)
                : $maladieController->create($_POST);
            if (!$errors) {
                AuthController::flash('success', $editMaladie ? 'Maladie modifiée.' : 'Maladie ajoutée.');
                header('Location: index.php?action=admin_maladies');
                exit;
            }
            $old = $_POST;
        }
        $cultures = $maladieController->cultures();
        require __DIR__ . '/views/admin_maladie_form.php';
        break;

    case 'admin_maladie_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $maladieController->delete((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Maladie supprimée.');
        header('Location: index.php?action=admin_maladies');
        exit;

    // ---------- BACK OFFICE : analyses et statistiques ----------
    case 'admin_analyses':
        AuthController::requireRole('admin');
        $result = $analyseController->search($_GET);
        $stats = $analyseController->stats();
        $cultures = $maladieController->cultures();
        require __DIR__ . '/views/admin_analyses.php';
        break;

    case 'admin_analyse_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $analyseController->delete((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Analyse supprimée.');
        header('Location: index.php?action=admin_analyses');
        exit;

    default:
        http_response_code(404);
        require __DIR__ . '/views/error_404.php';
        break;
}