<?php
/**
 * index.php — point d'entrée unique de l'application AgriNoVa.
 * Chaque page est appelée par index.php?action=...
 */
declare(strict_types=1);

date_default_timezone_set('Africa/Tunis');
    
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
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; img-src 'self' data: https://tile.openstreetmap.org https://api.maptiler.com"); // limite le XSS
header('Cache-Control: no-store');                                 // pages protégées non rejouables avec « Précédent »

// --------------------------------------------------------------
// 4. Chargement des contrôleurs
// --------------------------------------------------------------
require_once __DIR__ . '/config/helpers.php';
require_once __DIR__ . '/controllers/AuthController.php';
require_once __DIR__ . '/controllers/UserController.php';
require_once __DIR__ . '/controllers/MaladieController.php';
require_once __DIR__ . '/controllers/AnalyseController.php';
require_once __DIR__ . '/controllers/DemandeMaladieController.php';
require_once __DIR__ . '/controllers/StatistiqueMaladieController.php'; // M3 : statistiques des maladies probables   // M3 : demandes d'ajout de maladie
require_once __DIR__ . '/controllers/BiometrieController.php';
require_once __DIR__ . '/controllers/CategorieController.php';  // Module 2 : Marketplace
require_once __DIR__ . '/controllers/ProduitController.php';
require_once __DIR__ . '/controllers/CommandeController.php';
require_once __DIR__ . '/controllers/StockController.php';      // M2 (Eya) : stock intelligent
require_once __DIR__ . '/controllers/SMSController.php';        // M2 (Eya) : notifications SMS (Twilio)
// M2 — fonctionnalités avancées d'Eya : favoris, promotions, avis, factures PDF, traduction IA
require_once __DIR__ . '/config/helpers_avance.php';
require_once __DIR__ . '/controllers/FavorisController.php';
require_once __DIR__ . '/controllers/PromotionController.php';
require_once __DIR__ . '/controllers/AvisController.php';
require_once __DIR__ . '/controllers/FactureController.php';
require_once __DIR__ . '/controllers/TraductionController.php';
require_once __DIR__ . '/controllers/FormationController.php';   // Module 6 : Formations
require_once __DIR__ . '/controllers/InscriptionController.php';
require_once __DIR__ . '/controllers/AttestationService.php'; // M6 : attestation de formation (PDF)
require_once __DIR__ . '/controllers/ChatbotFormationController.php'; // M6 : assistant IA des formations
require_once __DIR__ . '/controllers/ReclamationController.php'; // Module 5 : Réclamations
require_once __DIR__ . '/controllers/ReponseController.php';
require_once __DIR__ . '/controllers/EvaluationController.php';      // M5 : satisfaction
require_once __DIR__ . '/controllers/NotificationController.php';    // M5 : notifications
require_once __DIR__ . '/controllers/ReclamationStatsController.php'; // M5 : âge, SLA, classement
require_once __DIR__ . '/controllers/EquipementController.php';
require_once __DIR__ . '/controllers/RecommandationLocationController.php'; // M4 : outil IA de recommandation // Module 4 : Location d’équipements
require_once __DIR__ . '/controllers/ReservationController.php';
require_once __DIR__ . '/controllers/ArbreController.php';       // Module 7 : Adopte un olivier
require_once __DIR__ . '/controllers/ParrainageController.php';
require_once __DIR__ . '/controllers/DashboardController.php';    // Tableau de bord du Back Office

$authController = new AuthController();
$userController = new UserController($authController);
$maladieController = new MaladieController();
$analyseController = new AnalyseController($maladieController);
$demandeMaladieController = new DemandeMaladieController();
$statsMaladieController = new StatistiqueMaladieController();
$biometrieController = new BiometrieController($authController);
$categorieController = new CategorieController();
$produitController = new ProduitController();
$commandeController = new CommandeController();
$favorisController = new FavorisController();
$promotionController = new PromotionController();
$avisController = new AvisController();
$factureController = new FactureController();
$traductionController = new TraductionController();
$formationController = new FormationController();
$inscriptionController = new InscriptionController();
$chatbotController = new ChatbotFormationController();
$stockController = new StockController();
$smsController = new SMSController();
$reclamationController = new ReclamationController();
$reponseController = new ReponseController($reclamationController);
$evaluationController = new EvaluationController($reclamationController);
$notificationController = new NotificationController();
$reclamationStatsController = new ReclamationStatsController();
$equipementController = new EquipementController();
$recoLocationController = new RecommandationLocationController();
$reservationController = new ReservationController($equipementController);
$arbreController = new ArbreController(Database::getConnexion());
$parrainageController = new ParrainageController(Database::getConnexion());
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
        header('Location: index.php?action=' . (AuthController::currentRole() === 'admin' ? 'admin' : 'accueil'));
        exit;

    // ---------- Page d'accueil publique (visiteur) ----------
    case 'accueil':
        // Page d'accueil du site, pour les visiteurs comme pour les comptes connectés
        $prochaines = array_slice($formationController->calendrier([])['formations'], 0, 3);   // vraies formations (M6)
        require __DIR__ . '/views/accueil.php';
        break;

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
                AuthController::flash('success', 'Bienvenue ' . ($_SESSION['user_name'] ?? '') . ' : vous êtes connecté(e).');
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

    // ---------- M1 : mot de passe oublié (code par e-mail, puis nouveau mot de passe) ----------
    case 'mot_de_passe_oublie':
    case 'mot_de_passe_reinitialiser':
        if (AuthController::isAuthenticated()) {
            header('Location: index.php?action=' . AuthController::homeAction());
            exit;
        }
        $errors = [];
        $old = [];
        if ($action === 'mot_de_passe_oublie') {
            if ($isPost) {
                $errors = $authController->requestPasswordReset($_POST);
                if (!$errors) {
                    header('Location: index.php?action=mot_de_passe_reinitialiser');
                    exit;
                }
                $old = ['email' => (string) ($_POST['email'] ?? '')];
            }
            require __DIR__ . '/views/mot_de_passe_oublie.php';
            break;
        }
        $resetEmail = AuthController::pendingResetEmail();
        if ($resetEmail === null) {
            header('Location: index.php?action=mot_de_passe_oublie');
            exit;
        }
        if ($isPost) {
            $errors = $authController->resetPassword($_POST);
            if (!$errors) {
                AuthController::flash('success', 'Mot de passe modifié. Vous pouvez vous connecter avec le nouveau.');
                header('Location: index.php?action=login');
                exit;
            }
        }
        require __DIR__ . '/views/mot_de_passe_reinitialiser.php';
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
        $alertesStock = AuthController::hasRole('vendeur') ? $stockController->alertesVendeur(AuthController::currentUserId()) : []; // M2 : stock bas
        $bio = $biometrieController->find(AuthController::currentUserId()); // M1 : carte « Sécurité du compte »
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
        $dashboard = new DashboardController();
        $kpi = $dashboard->indicateurs();
        $activite = $dashboard->activite((string) ($_GET['periode'] ?? '30j'));
        $aTraiter = $dashboard->aTraiter();
        $etatModules = $dashboard->modules($kpi);
        $recents = $dashboard->recents();
        require __DIR__ . '/views/admin_space.php';
        break;

    // ---------- BACK OFFICE : liste des utilisateurs (Read) ----------
    case 'admin_users':
        AuthController::requireRole('admin');
        $result = $userController->search($_GET);
        $stats = $userController->stats();
        $fiche = isset($_GET['voir']) ? $userController->find((int) $_GET['voir']) : ($result['users'][0] ?? null);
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
        $recentes = $analyseController->mesAnalyses(AuthController::currentUserId());
        $derniere = $recentes[0] ?? null;
        $maladieDerniere = ($derniere && $derniere->getIdMaladie()) ? $maladieController->find($derniere->getIdMaladie()) : null;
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
        $cultures = $maladieController->cultures();
        require __DIR__ . '/views/resultat_analyse.php';
        break;

    // ---------- FRONT OFFICE : demandes d'ajout de maladie (agriculteur) ----------
    case 'mes_demandes_maladie':
        AuthController::requireRole('agriculteur');
        $demandes = $demandeMaladieController->mesDemandes(AuthController::currentUserId());
        require __DIR__ . '/views/mes_demandes_maladie.php';
        break;

    case 'demande_maladie_new':
    case 'demande_maladie_edit':
        AuthController::requireRole('agriculteur');
        $uid = AuthController::currentUserId();
        $editDemande = null;
        if ($action === 'demande_maladie_edit') {
            $editDemande = $demandeMaladieController->findForOwner((int) ($_GET['id'] ?? 0), $uid);
            if ($editDemande === null || !$editDemande->isModifiable()) {
                AuthController::flash('error', $editDemande ? 'Cette demande a déjà été traitée.' : 'Demande introuvable.');
                header('Location: index.php?action=mes_demandes_maladie');
                exit;
            }
        }
        $errors = [];
        // Proposition depuis une analyse : culture et photo reprises de l'analyse
        $analyseOrigine = null;
        if (!$editDemande && isset($_GET['analyse'])) {
            $analyseOrigine = $analyseController->findForOwner((int) $_GET['analyse'], $uid);
        }
        $old = $editDemande ? [
            'nom' => $editDemande->getNom(), 'culture' => $editDemande->getCulture(),
            'symptomes' => $editDemande->getSymptomes(), 'couleur_symptome' => (string) $editDemande->getCouleurSymptome(),
        ] : ['culture' => $analyseOrigine ? $analyseOrigine->getCulture() : '', 'id_analyse' => $analyseOrigine ? (string) $analyseOrigine->getId() : ''];
        if ($isPost) {
            $errors = $editDemande
                ? $demandeMaladieController->update($editDemande->getId(), $_POST, $uid)
                : $demandeMaladieController->create($_POST, $uid);
            if (!$errors) {
                AuthController::flash('success', $editDemande ? 'Demande modifiée.' : 'Demande envoyée : l’administrateur va l’examiner.');
                header('Location: index.php?action=mes_demandes_maladie');
                exit;
            }
            $old = $_POST;
        }
        $cultures = $maladieController->cultures();
        require __DIR__ . '/views/demande_maladie_form.php';
        break;

    case 'demande_maladie_delete':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $demandeMaladieController->delete((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Demande supprimée.');
        header('Location: index.php?action=mes_demandes_maladie');
        exit;

    case 'mes_analyses':
        AuthController::requireRole('agriculteur');
        $analyses = $analyseController->mesAnalyses(AuthController::currentUserId());
        require __DIR__ . '/views/mes_analyses.php';
        break;

    // Bouton « Analyser avec l'IA » (Front Office) : relance l'IA de vision sur la photo
    case 'analyse_ia':
        AuthController::requireRole('agriculteur');
        $idAnalyse = (int) ($_POST['id'] ?? 0);
        if ($isPost) {
            $errors = $analyseController->analyserAvecIA($idAnalyse, $_POST, AuthController::currentUserId());
            AuthController::flash($errors ? 'error' : 'success', $errors ? (string) reset($errors) : 'Analyse par l’IA terminée.');
        }
        header('Location: index.php?action=analyse_resultat&id=' . $idAnalyse);
        exit;

    // UPDATE (Front Office) : changer la culture → le serveur refait le diagnostic sur la même photo
    case 'analyse_culture':
        AuthController::requireRole('agriculteur');
        $idAnalyse = (int) ($_POST['id'] ?? 0);
        if ($isPost) {
            $errors = $analyseController->changerCulture($idAnalyse, $_POST, AuthController::currentUserId());
            AuthController::flash($errors ? 'error' : 'success', $errors ? (string) reset($errors) : 'Culture modifiée : le diagnostic a été refait.');
        }
        header('Location: index.php?action=analyse_resultat&id=' . $idAnalyse);
        exit;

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
    // ---------- BACK OFFICE : demandes d'ajout de maladie ----------
    case 'admin_demandes_maladie':
    case 'admin_demande_accepter':
    case 'admin_demande_refuser':
        AuthController::requireRole('admin');
        $errors = [];
        $old = [];
        if ($action !== 'admin_demandes_maladie') {
            if (!$isPost) {
                http_response_code(405);
                exit('Méthode non autorisée.');
            }
            $idDemande = (int) ($_POST['id'] ?? 0);
            $errors = $action === 'admin_demande_accepter'
                ? $demandeMaladieController->accepter($idDemande, $_POST)
                : $demandeMaladieController->refuser($idDemande, $_POST);
            if (!$errors) {
                AuthController::flash('success', $action === 'admin_demande_accepter'
                    ? 'Demande acceptée : la maladie est ajoutée au catalogue et reconnue par le diagnostic.'
                    : 'Demande refusée : l’agriculteur verra votre motif.');
                header('Location: index.php?action=admin_demandes_maladie');
                exit;
            }
            if (isset($errors['global'])) {
                AuthController::flash('error', $errors['global']);
            }
            $_GET['voir'] = $idDemande;
            $old = $_POST;
        }
        $result = $demandeMaladieController->search($_GET);
        $detail = isset($_GET['voir']) ? $demandeMaladieController->find((int) $_GET['voir']) : ($result['demandes'][0] ?? null);
        $nbEnAttente = $demandeMaladieController->countEnAttente();
        require __DIR__ . '/views/admin_demandes_maladie.php';
        break;

    case 'admin_demande_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $demandeMaladieController->delete((int) ($_POST['id'] ?? 0), $_POST, null);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Demande supprimée.');
        header('Location: index.php?action=admin_demandes_maladie');
        exit;

    // ---------- M3 métier avancé : statistiques des maladies probables ----------
    case 'admin_stats_maladies':
    case 'admin_stats_maladies_csv':
        AuthController::requireRole('admin');
        $f = $statsMaladieController->filtres($_GET);
        $tb = $statsMaladieController->tableauDeBord($f);
        if ($action === 'admin_stats_maladies_csv') {
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="statistiques-maladies-' . date('Y-m-d') . '.csv"');
            echo StatistiqueMaladieController::csv($tb['classement']);
            exit;
        }
        $culturesListe = $statsMaladieController->cultures();
        require __DIR__ . '/views/admin_stats_maladies.php';
        break;

    case 'stats_maladies':
        AuthController::requireRole('agriculteur');
        $uid = AuthController::currentUserId();
        $f = $statsMaladieController->filtres($_GET, $uid);
        $tb = $statsMaladieController->tableauDeBord($f, $uid);
        $culturesListe = $statsMaladieController->cultures($uid);
        $circulation = $statsMaladieController->enCirculation(3);
        require __DIR__ . '/views/stats_maladies.php';
        break;

    case 'admin_analyses':
        AuthController::requireRole('admin');
        $result = $analyseController->search($_GET);
        $stats = $analyseController->stats();
        $cultures = $maladieController->cultures();
        $detail = isset($_GET['voir']) ? $analyseController->find((int) $_GET['voir']) : ($result['analyses'][0] ?? null);
        $maladieDetail = ($detail && $detail->getIdMaladie()) ? $maladieController->find($detail->getIdMaladie()) : null;
        $maladiesCulture = $detail ? $analyseController->maladiesDeCulture($detail->getCulture()) : [];
        require __DIR__ . '/views/admin_analyses.php';
        break;

    // Bouton « Analyser avec l'IA » (Back Office)
    case 'admin_analyse_ia':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idAnalyse = (int) ($_POST['id'] ?? 0);
        $errors = $analyseController->analyserAvecIA($idAnalyse, $_POST, null);
        AuthController::flash($errors ? 'error' : 'success', $errors ? (string) reset($errors) : 'Analyse par l’IA terminée.');
        header('Location: index.php?action=admin_analyses&voir=' . $idAnalyse);
        exit;

    // UPDATE (Back Office) : l'expert corrige le diagnostic d'une analyse
    case 'admin_analyse_corriger':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idAnalyse = (int) ($_POST['id'] ?? 0);
        $errors = $analyseController->corriger($idAnalyse, $_POST);
        AuthController::flash($errors ? 'error' : 'success', $errors ? (string) reset($errors) : 'Diagnostic corrigé et validé par l’expert.');
        header('Location: index.php?action=admin_analyses&voir=' . $idAnalyse);
        exit;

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

    // =====================================================================
    // MODULE 4 : LOCATION D'EQUIPEMENTS
    // =====================================================================

    // ---------- FRONT OFFICE : catalogue et fiche équipement ----------
    case 'equipements':
        AuthController::requireRole('agriculteur', 'vendeur');
        $result = $equipementController->search($_GET);
        // M4 outil IA : recommandation selon les diagnostics, les cultures, la saison et l'historique
        $reco = AuthController::hasRole('agriculteur') ? $recoLocationController->recommander(AuthController::currentUserId()) : null;
        require __DIR__ . '/views/equipements.php';
        break;

    case 'equipement_detail':
        AuthController::requireRole('agriculteur', 'vendeur');
        $equipement = $equipementController->find((int) ($_GET['id'] ?? 0));
        if ($equipement === null) {
            AuthController::flash('error', 'Équipement introuvable.');
            header('Location: index.php?action=equipements');
            exit;
        }
        $periodes = $reservationController->periodesReservees($equipement->getId());
        $prochaineLibre = $reservationController->prochaineDateLibre($equipement->getId(), $periodes);
        require __DIR__ . '/views/equipement_detail.php';
        break;

    // ---------- FRONT OFFICE : gestion des équipements du vendeur ----------
    case 'mes_equipements':
        AuthController::requireRole('vendeur');
        $result = $equipementController->search($_GET, AuthController::currentUserId());
        $stats = $reservationController->stats(AuthController::currentUserId());
        require __DIR__ . '/views/mes_equipements.php';
        break;

    case 'mes_equipement_create':
        AuthController::requireRole('vendeur');
        $errors = [];
        $old = ['etat' => 'disponible', 'caution' => '0'];
        if ($isPost) {
            $errors = $equipementController->create($_POST, AuthController::currentUserId(), $_FILES);
            if (!$errors) {
                AuthController::flash('success', 'Équipement ajouté.');
                header('Location: index.php?action=mes_equipements');
                exit;
            }
            $old = $_POST;
        }
        $mode = 'vendeur';
        $editEquipement = null;
        $vendeurs = [];
        require __DIR__ . '/views/equipement_form.php';
        break;

    case 'mes_equipement_edit':
        AuthController::requireRole('vendeur');
        $id = (int) ($_GET['id'] ?? 0);
        $editEquipement = $equipementController->findForEdit($id, AuthController::currentUserId());
        if ($editEquipement === null) {
            AuthController::flash('error', 'Équipement introuvable.');
            header('Location: index.php?action=mes_equipements');
            exit;
        }
        $errors = [];
        $old = ['nom' => $editEquipement->getNom(), 'type' => $editEquipement->getType(),
            'tarif_jour' => (string) $editEquipement->getTarifJour(), 'caution' => (string) $editEquipement->getCaution(),
            'etat' => $editEquipement->getEtat()];
        if ($isPost) {
            $errors = $equipementController->update($id, $_POST, AuthController::currentUserId(), $_FILES);
            if (!$errors) {
                AuthController::flash('success', 'Équipement modifié.');
                header('Location: index.php?action=mes_equipements');
                exit;
            }
            $old = $_POST;
        }
        $mode = 'vendeur';
        $vendeurs = [];
        require __DIR__ . '/views/equipement_form.php';
        break;

    case 'mes_equipement_delete':
        AuthController::requireRole('vendeur');
        if (!$isPost) { http_response_code(405); exit('Méthode non autorisée.'); }
        $error = $equipementController->delete((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Équipement supprimé.');
        header('Location: index.php?action=mes_equipements');
        exit;

    // ---------- FRONT OFFICE : réservations de l'agriculteur ----------
    case 'reservation_create':
        AuthController::requireRole('agriculteur');
        $idEquipement = (int) ($_GET['id_equipement'] ?? $_POST['id_equipement'] ?? 0);
        $equipement = $equipementController->find($idEquipement);
        if ($equipement === null) {
            AuthController::flash('error', 'Équipement introuvable.');
            header('Location: index.php?action=equipements');
            exit;
        }
        $errors = [];
        $old = [];
        if ($isPost) {
            $errors = $reservationController->create($_POST, AuthController::currentUserId());
            if (!$errors) {
                AuthController::flash('success', 'Demande de réservation envoyée.');
                header('Location: index.php?action=mes_reservations');
                exit;
            }
            $old = $_POST;
        }
        $editReservation = null;
        $periodes = $reservationController->periodesReservees($equipement->getId());
        $prochaineLibre = $reservationController->prochaineDateLibre($equipement->getId(), $periodes);
        require __DIR__ . '/views/reservation_form.php';
        break;

    case 'reservation_edit':
        AuthController::requireRole('agriculteur');
        $id = (int) ($_GET['id'] ?? 0);
        $editReservation = $reservationController->findForUser($id, AuthController::currentUserId());
        if ($editReservation === null) {
            AuthController::flash('error', 'Réservation introuvable.');
            header('Location: index.php?action=mes_reservations');
            exit;
        }
        $equipement = $equipementController->find($editReservation->getIdEquipement());
        if ($equipement === null) {
            AuthController::flash('error', 'Équipement introuvable.');
            header('Location: index.php?action=mes_reservations');
            exit;
        }
        $errors = [];
        $old = ['date_debut' => $editReservation->getDateDebut(), 'date_fin' => $editReservation->getDateFin()];
        if ($isPost) {
            $errors = $reservationController->update($id, $_POST, AuthController::currentUserId());
            if (!$errors) {
                AuthController::flash('success', 'Demande de réservation modifiée.');
                header('Location: index.php?action=mes_reservations');
                exit;
            }
            $old = $_POST;
        }
        $periodes = $reservationController->periodesReservees($equipement->getId());
        $prochaineLibre = $reservationController->prochaineDateLibre($equipement->getId(), $periodes);
        require __DIR__ . '/views/reservation_form.php';
        break;

    case 'mes_reservations':
        AuthController::requireRole('agriculteur');
        $reservationController->syncStatuts();
        $result = $reservationController->listForAgriculteur(AuthController::currentUserId(), $_GET);
        require __DIR__ . '/views/mes_reservations.php';
        break;

    case 'reservation_cancel':
        AuthController::requireRole('agriculteur');
        if (!$isPost) { http_response_code(405); exit('Méthode non autorisée.'); }
        $error = $reservationController->cancel((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Réservation annulée.');
        header('Location: index.php?action=mes_reservations');
        exit;

    // ---------- FRONT OFFICE : demandes reçues par le vendeur ----------
    case 'reservations_recues':
        AuthController::requireRole('vendeur');
        $reservationController->syncStatuts();
        $result = $reservationController->listForVendeur(AuthController::currentUserId(), $_GET);
        $stats = $reservationController->stats(AuthController::currentUserId());
        require __DIR__ . '/views/reservations_recues.php';
        break;

    case 'reservation_decide':
        AuthController::requireRole('vendeur');
        if (!$isPost) { http_response_code(405); exit('Méthode non autorisée.'); }
        $decision = (string) ($_POST['decision'] ?? '');
        $error = $reservationController->decide((int) ($_POST['id'] ?? 0), $decision, $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? ($decision === 'acceptee' ? 'Réservation acceptée.' : 'Réservation refusée.'));
        header('Location: index.php?action=reservations_recues');
        exit;

    // ---------- BACK OFFICE : supervision M4 ----------
    case 'admin_equipements':
        AuthController::requireRole('admin');
        $result = $equipementController->search($_GET);
        $stats = $equipementController->stats();
        $demande = $recoLocationController->tableauDemande();      // M4 : prévision de la demande
        require __DIR__ . '/views/admin_equipements.php';
        break;

    case 'admin_equipement_create':
        AuthController::requireRole('admin');
        $errors = [];
        $old = ['etat' => 'disponible', 'caution' => '0'];
        if ($isPost) {
            $errors = $equipementController->create($_POST, null, $_FILES);
            if (!$errors) {
                AuthController::flash('success', 'Équipement ajouté.');
                header('Location: index.php?action=admin_equipements');
                exit;
            }
            $old = $_POST;
        }
        $mode = 'admin'; $editEquipement = null; $vendeurs = $equipementController->getVendeurs();
        require __DIR__ . '/views/equipement_form.php';
        break;

    case 'admin_equipement_edit':
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $editEquipement = $equipementController->findForEdit($id, null);
        if ($editEquipement === null) {
            AuthController::flash('error', 'Équipement introuvable.');
            header('Location: index.php?action=admin_equipements');
            exit;
        }
        $errors = [];
        $old = ['nom' => $editEquipement->getNom(), 'type' => $editEquipement->getType(),
            'tarif_jour' => (string) $editEquipement->getTarifJour(), 'caution' => (string) $editEquipement->getCaution(),
            'etat' => $editEquipement->getEtat(), 'id_vendeur' => (string) $editEquipement->getIdVendeur()];
        if ($isPost) {
            $errors = $equipementController->update($id, $_POST, null, $_FILES);
            if (!$errors) {
                AuthController::flash('success', 'Équipement modifié.');
                header('Location: index.php?action=admin_equipements');
                exit;
            }
            $old = $_POST;
        }
        $mode = 'admin'; $vendeurs = $equipementController->getVendeurs();
        require __DIR__ . '/views/equipement_form.php';
        break;

    case 'admin_equipement_delete':
        AuthController::requireRole('admin');
        if (!$isPost) { http_response_code(405); exit('Méthode non autorisée.'); }
        $error = $equipementController->delete((int) ($_POST['id'] ?? 0), $_POST, null);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Équipement supprimé.');
        header('Location: index.php?action=admin_equipements');
        exit;

    case 'admin_reservations':
        AuthController::requireRole('admin');
        $reservationController->syncStatuts();
        $result = $reservationController->listAll($_GET);
        $stats = $reservationController->stats();
        $parc = $equipementController->stats();
        $moisDebut = date('Y-m-01');
        $moisFin = date('Y-m-t');
        $planning = $reservationController->planning($moisDebut, $moisFin);
        require __DIR__ . '/views/admin_reservations.php';
        break;

    case 'admin_reservation_cancel':
        AuthController::requireRole('admin');
        if (!$isPost) { http_response_code(405); exit('Méthode non autorisée.'); }
        $error = $reservationController->cancel((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId(), true);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Réservation annulée par l’administration.');
        header('Location: index.php?action=admin_reservations');
        exit;

    case 'admin_reservation_delete':
        AuthController::requireRole('admin');
        if (!$isPost) { http_response_code(405); exit('Méthode non autorisée.'); }
        $error = $reservationController->delete((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Réservation supprimée.');
        header('Location: index.php?action=admin_reservations');
        exit;

    // =====================================================================
    // MODULE 2 : MARKETPLACE
    // =====================================================================

    // ---------- FRONT OFFICE : catalogue, fiche produit, comparaison (agriculteur, vendeur) ----------
    case 'catalogue':
        AuthController::requireRole('agriculteur', 'vendeur');
        // Recherche « Louer » de la page d'accueil : catalogue des équipements à louer
        if (($_GET['mode'] ?? '') === 'location') {
            header('Location: index.php?action=equipements&q=' . rawurlencode((string) ($_GET['q'] ?? '')));
            exit;
        }
        $result = $produitController->search($_GET, null, ProduitController::PER_PAGE_CATALOGUE);
        $categories = $categorieController->all();
        $canBuy = AuthController::hasRole('agriculteur');
        $favorisIds = $canBuy ? $favorisController->idsDe(AuthController::currentUserId()) : []; // [AgriNoVa+] ♥ / ♡
        $langueCatalogue = TraductionController::langueCourante();                    // [AgriNoVa+] FR / AR / EN
        $traductionController->appliquer($result['produits'], $langueCatalogue);       // affichage seulement (base inchangée)
        // Design V3 : la vitrine (slide) montre tous les produits du catalogue, sans filtre (60 au plus)
        $vitrineProduits = $produitController->search(['sort' => 'recent'], null, 60)['produits'];
        $traductionController->appliquer($vitrineProduits, $langueCatalogue);
        $langue = $langueCatalogue;
        require __DIR__ . '/views/catalogue.php';
        break;

    case 'produit_detail':
        AuthController::requireRole('agriculteur', 'vendeur');
        $produit = $produitController->find((int) ($_GET['id'] ?? 0));
        if ($produit === null) {
            AuthController::flash('error', 'Produit introuvable.');
            header('Location: index.php?action=catalogue');
            exit;
        }
        $canBuy = AuthController::hasRole('agriculteur');
        $langue = TraductionController::langueCourante();
        $traductionController->appliquer([$produit], $langue); // [AgriNoVa+] langue choisie
        $favorisIds = $canBuy ? $favorisController->idsDe(AuthController::currentUserId()) : [];
        // [AgriNoVa+] avis du produit + commandes reçues que le client peut encore noter
        $avisData = $avisController->forProduit($produit->getId());
        $commandesEligibles = $canBuy ? $avisController->commandesEligibles(AuthController::currentUserId(), $produit->getId()) : [];
        require __DIR__ . '/views/produit_detail.php';
        break;

    case 'produit_comparer':
        AuthController::requireRole('agriculteur', 'vendeur');
        $selA = (int) ($_GET['a'] ?? 0);
        $selB = (int) ($_GET['b'] ?? 0);
        $a = $selA > 0 ? $produitController->find($selA) : null;
        $b = $selB > 0 ? $produitController->find($selB) : null;
        $error = '';
        if ($selA > 0 && $selB > 0) {
            if ($selA === $selB) {
                $error = 'Choisissez deux produits différents.';
                $a = $b = null;
            } elseif ($a === null || $b === null) {
                $error = 'Un des deux produits est introuvable.';
                $a = $b = null;
            }
        }
        $options = $produitController->listForSelect();
        require __DIR__ . '/views/produit_comparer.php';
        break;

    // ---------- FRONT OFFICE : panier et commandes (agriculteur) — actions en POST + CSRF ----------
    case 'panier':
        AuthController::requireRole('agriculteur');
        $cart = $commandeController->cartDetails();
        require __DIR__ . '/views/panier.php';
        break;

    case 'panier_ajouter':
    case 'panier_modifier':
    case 'panier_retirer':
    case 'panier_vider':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = match ($action) {
            'panier_ajouter'  => $commandeController->addToCart($_POST),
            'panier_modifier' => $commandeController->updateCart($_POST),
            'panier_vider'    => $commandeController->clearCart($_POST),
            default           => $commandeController->removeFromCart($_POST),
        };
        if ($error !== null) {
            AuthController::flash('error', $error);
        } elseif ($action === 'panier_ajouter') {
            AuthController::flash('success', 'Produit ajouté au panier.');
        } elseif ($action === 'panier_vider') {
            AuthController::flash('success', 'Commande annulée : votre panier a été vidé.');
        }
        header('Location: index.php?action=' . ($error !== null && $action === 'panier_ajouter'
            ? 'produit_detail&id=' . (int) ($_POST['id'] ?? 0) : 'panier'));
        exit;

    // Formulaire de livraison + paiement (GET = affichage, POST = enregistrement de la commande)
    case 'commande_formulaire':
    case 'commande_valider':
        AuthController::requireRole('agriculteur');
        $errors = [];
        $old = [];
        if ($isPost) {
            [$errors, $idCommande] = $commandeController->placeOrder($_POST, AuthController::currentUserId());
            if (!$errors) {
                $smsController->notifierCommandeCreee((int) $idCommande); // [AgriNoVa+] SMS de confirmation automatique
                AuthController::flash('success', 'Commande n° ' . $idCommande . ' enregistrée. Merci pour votre achat !');
                header('Location: index.php?action=mes_commandes');
                exit;
            }
            $old = $_POST;
            unset($old['carte_numero'], $old['carte_cvv']); // on ne réaffiche jamais le numéro ni le CVV
        }
        $cart = $commandeController->cartDetails();
        if (!$cart['lignes']) {
            AuthController::flash('error', 'Votre panier est vide.');
            header('Location: index.php?action=panier');
            exit;
        }
        require __DIR__ . '/views/commande_form.php';
        break;

    case 'mes_commandes':
        AuthController::requireRole('agriculteur');
        $commandes = $commandeController->myOrders(AuthController::currentUserId());
        $avisDeposes = $avisController->pairesDeposees(AuthController::currentUserId()); // [AgriNoVa+]
        $idsCommandes = array_map(fn($c) => $c->getId(), $commandes);
        $livraisons = $commandeController->deliveryStatuses($idsCommandes);           // [AgriNoVa+] expédiée / livrée
        $facturesParCommande = $factureController->mapParCommande($idsCommandes);     // [AgriNoVa+] lien vers la facture
        require __DIR__ . '/views/mes_commandes.php';
        break;

    case 'commande_annuler':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $commandeController->changeStatus((int) ($_POST['id'] ?? 0), 'annulee', $_POST, AuthController::currentUserId());
        if ($error === null) {
            $smsController->notifierStatutCommande((int) ($_POST['id'] ?? 0), 'annulee'); // [AgriNoVa+]
        }
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Commande annulée.');
        header('Location: index.php?action=mes_commandes');
        exit;

    case 'commande_edit':
        AuthController::requireRole('agriculteur');
        $commande = $commandeController->findOrder((int) ($_GET['id'] ?? 0), AuthController::currentUserId());
        if ($commande === null || $commande->getStatut() !== 'en_attente') {
            AuthController::flash('error', $commande === null ? 'Commande introuvable.' : 'Seule une commande en attente peut être modifiée.');
            header('Location: index.php?action=mes_commandes');
            exit;
        }
        $errors = [];
        $old = [
            'adresse' => $commande->getAdresse(), 'ville' => $commande->getVille(), 'code_postal' => $commande->getCodePostal(),
            'telephone' => $commande->getTelephone(), 'mode_paiement' => $commande->getModePaiement(),
            'carte_titulaire' => $commande->getCarteTitulaire(),
        ];
        if ($isPost) {
            $errors = $commandeController->updateOrder($commande->getId(), $_POST, AuthController::currentUserId());
            if (!$errors) {
                AuthController::flash('success', 'Commande n° ' . $commande->getId() . ' modifiée.');
                header('Location: index.php?action=mes_commandes');
                exit;
            }
            $old = $_POST;
            unset($old['carte_numero'], $old['carte_cvv']);
        }
        $mode = 'agriculteur';
        require __DIR__ . '/views/commande_edit.php';
        break;

    case 'commande_supprimer':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $commandeController->deleteOrder((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Commande supprimée.');
        header('Location: index.php?action=mes_commandes');
        exit;

    // ---------- FRONT OFFICE : « Mes produits » du vendeur (CRUD de SES produits uniquement) ----------
    case 'mes_produits':
        AuthController::requireRole('vendeur');
        $result = $produitController->search($_GET, AuthController::currentUserId());
        $categories = $categorieController->all();
        $alertesStock = $stockController->alertesVendeur(AuthController::currentUserId()); // [AgriNoVa+] alerte stock <= 5
        require __DIR__ . '/views/mes_produits.php';
        break;

    case 'mes_produit_create':
        AuthController::requireRole('vendeur');
        $errors = [];
        $old = ['stock' => '0'];
        if ($isPost) {
            [$errors] = $traductionController->validerChamps($_POST); // [AgriNoVa+] traductions vérifiées AVANT d'enregistrer
            $errors = $errors ?: $produitController->create($_POST, $_FILES, AuthController::currentUserId());
            if (!$errors) {
                $traductionController->enregistrerDepuisFormulaireProduit((int) Database::getConnexion()->lastInsertId(), $_POST, AuthController::currentUserId());
                AuthController::flash('success', 'Produit ajouté.');
                header('Location: index.php?action=mes_produits');
                exit;
            }
            $old = $_POST;
        }
        $mode = 'vendeur';
        $editProduit = null;
        $categories = $categorieController->all();
        $vendeurs = [];
        require __DIR__ . '/views/produit_form.php';
        break;

    case 'mes_produit_edit':
        AuthController::requireRole('vendeur');
        $id = (int) ($_GET['id'] ?? 0);
        $editProduit = $produitController->findForEdit($id, AuthController::currentUserId()); // un vendeur ne voit que SES produits
        if ($editProduit === null) {
            AuthController::flash('error', 'Produit introuvable.');
            header('Location: index.php?action=mes_produits');
            exit;
        }
        $errors = [];
        $old = [
            'nom' => $editProduit->getNom(), 'description' => $editProduit->getDescription(), 'prix' => (string) $editProduit->getPrix(),
            'stock' => (string) $editProduit->getStock(), 'id_categorie' => (string) $editProduit->getIdCategorie(),
        ];
        if ($isPost) {
            [$errors] = $traductionController->validerChamps($_POST); // [AgriNoVa+]
            $errors = $errors ?: $produitController->update($id, $_POST, $_FILES, AuthController::currentUserId());
            if (!$errors) {
                $traductionController->enregistrerDepuisFormulaireProduit($id, $_POST, AuthController::currentUserId());
                AuthController::flash('success', 'Produit modifié.');
                header('Location: index.php?action=mes_produits');
                exit;
            }
            $old = $_POST;
        }
        $traductionsProduit = $traductionController->pourProduit($id); // [AgriNoVa+]
        $mode = 'vendeur';
        $categories = $categorieController->all();
        $vendeurs = [];
        require __DIR__ . '/views/produit_form.php';
        break;

    case 'mes_produit_delete':
        AuthController::requireRole('vendeur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $produitController->delete((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Produit supprimé.');
        header('Location: index.php?action=mes_produits');
        exit;

    // =====================================================================
    // [AgriNoVa+] MODULE 2 — FONCTIONNALITÉS AVANCÉES : promotions et avis
    // (le stock intelligent est branché dans CommandeController::placeOrder et dans les vues vendeur)
    // =====================================================================

    // ---------- Promotions automatiques : le vendeur gère les réductions de SES produits ----------
    case 'mes_promotions':
        AuthController::requireRole('vendeur');
        $errors = [];
        $old = [];
        if (isset($_GET['produit'])) {
            $old['id_produit'] = (string) (int) $_GET['produit']; // lien « Promotion » de « Mes produits »
        }
        if ($isPost) {
            $errors = $promotionController->create($_POST, AuthController::currentUserId());
            if (!$errors) {
                AuthController::flash('success', 'Promotion enregistrée : le prix réduit s’applique automatiquement pendant la période choisie.');
                header('Location: index.php?action=mes_promotions');
                exit;
            }
            $old = $_POST;
        }
        $promotions = $promotionController->mesPromotions(AuthController::currentUserId());
        $produitsVendeur = $promotionController->produitsDuVendeur(AuthController::currentUserId());
        require __DIR__ . '/views/mes_promotions.php';
        break;

    case 'mes_promotion_delete':
        AuthController::requireRole('vendeur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $promotionController->delete((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Promotion supprimée.');
        header('Location: index.php?action=mes_promotions');
        exit;

    // ---------- Avis et notation : l'agriculteur note un produit reçu ----------
    case 'avis_ajouter':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $errors = $avisController->create($_POST, AuthController::currentUserId());
        AuthController::flash($errors ? 'error' : 'success', $errors ? (string) reset($errors) : 'Merci ! Votre avis a été publié.');
        header('Location: index.php?action=produit_detail&id=' . (int) ($_POST['id_produit'] ?? 0) . '#avis');
        exit;

    // ---------- BACK OFFICE : modération des avis ----------
    case 'admin_avis':
        AuthController::requireRole('admin');
        $result = $avisController->adminSearch($_GET);
        require __DIR__ . '/views/admin_avis.php';
        break;

    case 'admin_avis_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $avisController->delete((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Avis supprimé.');
        header('Location: index.php?action=admin_avis&page=' . max(1, (int) ($_POST['page'] ?? 1)));
        exit;

    // ---------- BACK OFFICE : catégories (CRUD) ----------
    case 'admin_categories':
        AuthController::requireRole('admin');
        $result = $categorieController->search($_GET);
        require __DIR__ . '/views/admin_categories.php';
        break;

    case 'admin_categorie_create':
        AuthController::requireRole('admin');
        $errors = [];
        $old = [];
        if ($isPost) {
            $errors = $categorieController->create($_POST);
            if (!$errors) {
                AuthController::flash('success', 'Catégorie ajoutée.');
                header('Location: index.php?action=admin_categories');
                exit;
            }
            $old = $_POST;
        }
        $editCategorie = null;
        require __DIR__ . '/views/admin_categorie_form.php';
        break;

    case 'admin_categorie_edit':
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $editCategorie = $categorieController->find($id);
        if ($editCategorie === null) {
            AuthController::flash('error', 'Catégorie introuvable.');
            header('Location: index.php?action=admin_categories');
            exit;
        }
        $errors = [];
        $old = ['nom' => $editCategorie->getNom(), 'description' => $editCategorie->getDescription()];
        if ($isPost) {
            $errors = $categorieController->update($id, $_POST);
            if (!$errors) {
                AuthController::flash('success', 'Catégorie modifiée.');
                header('Location: index.php?action=admin_categories');
                exit;
            }
            $old = $_POST;
        }
        require __DIR__ . '/views/admin_categorie_form.php';
        break;

    case 'admin_categorie_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $categorieController->delete((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Catégorie supprimée.');
        header('Location: index.php?action=admin_categories');
        exit;

    // ---------- BACK OFFICE : produits (CRUD) + statistiques ----------
    case 'admin_produits':
        AuthController::requireRole('admin');
        $result = $produitController->search($_GET);
        $stats = $produitController->stats();
        $categories = $categorieController->all();
        require __DIR__ . '/views/admin_produits.php';
        break;

    case 'admin_produit_create':
        AuthController::requireRole('admin');
        $errors = [];
        $old = ['stock' => '0'];
        if ($isPost) {
            [$errors] = $traductionController->validerChamps($_POST); // [AgriNoVa+]
            $errors = $errors ?: $produitController->create($_POST, $_FILES, null);
            if (!$errors) {
                $traductionController->enregistrerDepuisFormulaireProduit((int) Database::getConnexion()->lastInsertId(), $_POST, null);
                AuthController::flash('success', 'Produit ajouté.');
                header('Location: index.php?action=admin_produits');
                exit;
            }
            $old = $_POST;
        }
        $mode = 'admin';
        $editProduit = null;
        $categories = $categorieController->all();
        $vendeurs = $produitController->getVendeurs();
        require __DIR__ . '/views/produit_form.php';
        break;

    case 'admin_produit_edit':
        AuthController::requireRole('admin');
        $id = (int) ($_GET['id'] ?? 0);
        $editProduit = $produitController->findForEdit($id, null);
        if ($editProduit === null) {
            AuthController::flash('error', 'Produit introuvable.');
            header('Location: index.php?action=admin_produits');
            exit;
        }
        $errors = [];
        $old = [
            'nom' => $editProduit->getNom(), 'description' => $editProduit->getDescription(), 'prix' => (string) $editProduit->getPrix(),
            'stock' => (string) $editProduit->getStock(), 'id_categorie' => (string) $editProduit->getIdCategorie(),
            'id_vendeur' => (string) $editProduit->getIdVendeur(),
        ];
        if ($isPost) {
            [$errors] = $traductionController->validerChamps($_POST); // [AgriNoVa+]
            $errors = $errors ?: $produitController->update($id, $_POST, $_FILES, null);
            if (!$errors) {
                $traductionController->enregistrerDepuisFormulaireProduit($id, $_POST, null);
                AuthController::flash('success', 'Produit modifié.');
                header('Location: index.php?action=admin_produits');
                exit;
            }
            $old = $_POST;
        }
        $traductionsProduit = $traductionController->pourProduit($id); // [AgriNoVa+]
        $mode = 'admin';
        $categories = $categorieController->all();
        $vendeurs = $produitController->getVendeurs();
        require __DIR__ . '/views/produit_form.php';
        break;

    case 'admin_produit_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $produitController->delete((int) ($_POST['id'] ?? 0), $_POST, null);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Produit supprimé.');
        header('Location: index.php?action=admin_produits');
        exit;

    // ---------- BACK OFFICE : commandes (suivi, confirmation, annulation) ----------
    case 'admin_commandes':
        AuthController::requireRole('admin');
        $result = $commandeController->search($_GET);
        $idsCommandes = array_map(fn($c) => $c->getId(), $result['commandes']);
        $livraisons = $commandeController->deliveryStatuses($idsCommandes);       // [AgriNoVa+]
        $facturesParCommande = $factureController->mapParCommande($idsCommandes); // [AgriNoVa+]
        $smsParCommande = $smsController->statutsParCommande($idsCommandes);      // [AgriNoVa+]
        require __DIR__ . '/views/admin_commandes.php';
        break;

    case 'admin_commande_statut':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $commandeController->changeStatus((int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? ''), $_POST, null);
        if ($error === null) { // [AgriNoVa+] facture automatique à la validation + SMS au client
            $idCmd = (int) ($_POST['id'] ?? 0);
            $nouveauStatut = (string) ($_POST['statut'] ?? '');
            if ($nouveauStatut === 'confirmee' && ($errFacture = $factureController->genererPourCommande($idCmd)) !== null) {
                AuthController::flash('error', $errFacture);
            }
            $smsController->notifierStatutCommande($idCmd, $nouveauStatut);
        }
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Statut de la commande modifié.');
        header('Location: index.php?action=admin_commandes');
        exit;

    case 'admin_commande_edit':
        AuthController::requireRole('admin');
        $commande = $commandeController->findOrder((int) ($_GET['id'] ?? 0), null);
        if ($commande === null || $commande->getStatut() !== 'en_attente') {
            AuthController::flash('error', $commande === null ? 'Commande introuvable.' : 'Seule une commande en attente peut être modifiée.');
            header('Location: index.php?action=admin_commandes');
            exit;
        }
        $errors = [];
        $old = [
            'adresse' => $commande->getAdresse(), 'ville' => $commande->getVille(), 'code_postal' => $commande->getCodePostal(),
            'telephone' => $commande->getTelephone(), 'mode_paiement' => $commande->getModePaiement(),
            'carte_titulaire' => $commande->getCarteTitulaire(),
        ];
        if ($isPost) {
            $errors = $commandeController->updateOrder($commande->getId(), $_POST, null);
            if (!$errors) {
                AuthController::flash('success', 'Commande n° ' . $commande->getId() . ' modifiée.');
                header('Location: index.php?action=admin_commandes');
                exit;
            }
            $old = $_POST;
            unset($old['carte_numero'], $old['carte_cvv']);
        }
        $mode = 'admin';
        require __DIR__ . '/views/commande_edit.php';
        break;

    case 'admin_commande_supprimer':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idFactureCmd = $factureController->idPourCommande((int) ($_POST['id'] ?? 0)); // [AgriNoVa+] avant la suppression
        $error = $commandeController->deleteOrder((int) ($_POST['id'] ?? 0), $_POST, null);
        if ($error === null) {
            $factureController->annulerSuiteSuppression($idFactureCmd, (int) ($_POST['id'] ?? 0)); // facture conservée mais annulée
        }
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Commande supprimée.');
        header('Location: index.php?action=admin_commandes');
        exit;

    // =====================================================================
    // [AgriNoVa+] MODULE 2 — FAVORIS (WISHLIST)
    // =====================================================================

    // ---------- Front Office : ma liste de favoris (chaque client ne voit que la sienne) ----------
    case 'favoris':
        AuthController::requireRole('agriculteur');
        $favoris = $favorisController->mesFavoris(AuthController::currentUserId());
        $favorisIds = array_map(fn(FavorisModel $f) => $f->getIdProduit(), $favoris);
        $canBuy = true;
        require __DIR__ . '/views/favoris.php';
        break;

    // ---------- Ajouter / retirer un favori (POST + CSRF) ----------
    case 'favori_ajouter':
    case 'favori_retirer':
        // Utilisateur non connecté : on l'invite à se connecter avant d'ajouter un favori
        if (!AuthController::isAuthenticated()) {
            AuthController::flash('error', 'Connectez-vous pour ajouter des produits à vos favoris.');
            header('Location: index.php?action=login');
            exit;
        }
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $resultat = $action === 'favori_ajouter'
            ? $favorisController->ajouter($_POST, AuthController::currentUserId())
            : $favorisController->retirer($_POST, AuthController::currentUserId());
        AuthController::flash($resultat['ok'] ? 'success' : 'error', $resultat['message']);
        header('Location: ' . FavorisController::urlRetour((string) ($_POST['retour'] ?? '')));
        exit;

    // ---------- Back Office : consulter, rechercher et supprimer les favoris des clients ----------
    case 'admin_favoris':
        AuthController::requireRole('admin');
        $result = $favorisController->search($_GET);
        $stats = $favorisController->stats();
        require __DIR__ . '/views/admin_favoris.php';
        break;

    case 'admin_favori_supprimer':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $favorisController->supprimerAdmin((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Favori supprimé.');
        header('Location: index.php?action=admin_favoris&page=' . max(1, (int) ($_POST['retour_page'] ?? 1)));
        exit;

    // =====================================================================
    // [AgriNoVa+] MODULE 2 — MÉTIERS AVANCÉS : livraison + SMS, factures PDF, traduction IA
    // =====================================================================

    // ---------- Suivi de livraison (admin) : expédiée → livrée, avec SMS au client ----------
    case 'admin_commande_livraison':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idCmd = (int) ($_POST['id'] ?? 0);
        $etape = (string) ($_POST['etape'] ?? '');
        $error = $commandeController->changeDeliveryStatus($idCmd, $etape, $_POST);
        if ($error === null) {
            if ($etape === 'livree') {
                $factureController->synchroniserPaiement($idCmd); // espèces encaissées à la livraison → facture payée
            }
            $smsController->notifierStatutCommande($idCmd, $etape);
        }
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Commande n° ' . $idCmd . ' : ' . mb_strtolower(CommandeController::livraisonLabel($etape)) . '. Le client a été prévenu par SMS.');
        header('Location: index.php?action=admin_commandes');
        exit;

    // ---------- SMS : préférences du client (consentement aux promotions) ----------
    case 'sms_preferences':
        AuthController::requireRole('agriculteur');
        if ($isPost) {
            $error = $smsController->changerConsentement(AuthController::currentUserId(), $_POST);
            AuthController::flash($error ? 'error' : 'success', $error ?? 'Préférences SMS enregistrées.');
            header('Location: index.php?action=sms_preferences');
            exit;
        }
        $user = $authController->findById(AuthController::currentUserId());
        $telCompte = $user ? SMSService::normaliserNumero($user->getTelephone()) : null;
        $telephoneMasque = $telCompte !== null ? SMSService::masquer($telCompte) : 'numéro non valide pour les SMS';
        $consentement = $smsController->consentement(AuthController::currentUserId());
        $historique = $smsController->historiqueClient(AuthController::currentUserId());
        require __DIR__ . '/views/sms_preferences.php';
        break;

    // ---------- SMS : Back Office ----------
    case 'admin_sms':
    case 'admin_sms_test':
    case 'admin_sms_campagne':
        AuthController::requireRole('admin');
        $errorsTest = $errorsPromo = $oldTest = $oldPromo = [];
        if ($isPost && $action === 'admin_sms_test') {
            $errorsTest = $smsController->envoyerTest($_POST);
            if (!$errorsTest) {
                AuthController::flash('success', 'SMS de test ' . ($smsController->getService()->isSimulation() ? 'simulé et enregistré.' : 'envoyé via Twilio.'));
                header('Location: index.php?action=admin_sms');
                exit;
            }
            $oldTest = $_POST;
        } elseif ($isPost && $action === 'admin_sms_campagne') {
            [$errorsPromo, $bilan] = $smsController->envoyerCampagne($_POST);
            if (!$errorsPromo) {
                AuthController::flash('success', sprintf('Campagne : %d envoyé(s), %d échec(s), %d déjà reçu(s) aujourd’hui.', $bilan['envoyes'], $bilan['echecs'], $bilan['ignores']));
                header('Location: index.php?action=admin_sms');
                exit;
            }
            $oldPromo = $_POST;
        }
        try {
            $result = $smsController->search($_GET);
            $stats = $smsController->stats();
        } catch (PDOException $e) {
            AuthController::flash('error', 'Tables SMS absentes : exécutez database/m2_sms_notifications.sql dans phpMyAdmin.');
            header('Location: index.php?action=admin');
            exit;
        }
        $modeSms = $smsController->getService()->getMode();
        $sidMasque = $smsController->getService()->sidMasque();
        $nbConsentements = $smsController->nbConsentements();
        require __DIR__ . '/views/admin_sms.php';
        break;

    case 'admin_sms_renvoyer':
    case 'admin_sms_actualiser':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $action === 'admin_sms_renvoyer'
            ? $smsController->renvoyer((int) ($_POST['id'] ?? 0), $_POST)
            : $smsController->actualiserStatut((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? ($action === 'admin_sms_renvoyer' ? 'SMS renvoyé.' : 'Statut Twilio actualisé.'));
        parse_str((string) ($_POST['retour'] ?? ''), $retour);
        $retour = array_intersect_key($retour, array_flip(['statut', 'type', 'q', 'page']));
        header('Location: index.php?' . http_build_query(['action' => 'admin_sms'] + $retour));
        exit;

    // ---------- Factures : Front Office (le client ne voit que les siennes) ----------
    case 'mes_factures':
        AuthController::requireRole('agriculteur');
        try {
            $factures = $factureController->mesFactures(AuthController::currentUserId());
        } catch (PDOException $e) {
            $factures = [];
        }
        require __DIR__ . '/views/mes_factures.php';
        break;

    case 'facture_detail':
    case 'facture_pdf':
        AuthController::requireRole('agriculteur', 'admin');
        $isAdmin = AuthController::hasRole('admin');
        // Autorisation : un agriculteur n'obtient QUE ses factures (sinon « introuvable », sans divulguer l'existence)
        $facture = $factureController->find((int) ($_GET['id'] ?? 0), $isAdmin ? null : AuthController::currentUserId());
        if ($facture === null) {
            AuthController::flash('error', 'Facture introuvable.');
            header('Location: index.php?action=' . ($isAdmin ? 'admin_factures' : 'mes_factures'));
            exit;
        }
        if ($action === 'facture_pdf') {
            $factureController->envoyerPdf($facture, !empty($_GET['voir']));
            exit;
        }
        $errors = [];
        require __DIR__ . '/views/facture_detail.php';
        break;

    // ---------- Factures : Back Office ----------
    case 'admin_factures':
        AuthController::requireRole('admin');
        try {
            $result = $factureController->search($_GET);
            $stats = $factureController->stats();
        } catch (PDOException $e) {
            AuthController::flash('error', 'Tables de facturation absentes : exécutez database/m2_factures.sql dans phpMyAdmin.');
            header('Location: index.php?action=admin');
            exit;
        }
        require __DIR__ . '/views/admin_factures.php';
        break;

    case 'admin_factures_generer':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        [$nb, $error] = $factureController->genererManquantes($_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? $nb . ' facture(s) générée(s).');
        header('Location: index.php?action=admin_factures');
        exit;

    case 'admin_facture_payer':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $factureController->marquerPayee((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Facture marquée comme payée.');
        header('Location: index.php?action=facture_detail&id=' . (int) ($_POST['id'] ?? 0));
        exit;

    case 'admin_facture_annuler':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $errors = $factureController->annuler((int) ($_POST['id'] ?? 0), $_POST);
        if (!$errors) {
            AuthController::flash('success', 'Facture annulée.');
            header('Location: index.php?action=facture_detail&id=' . (int) ($_POST['id'] ?? 0));
            exit;
        }
        $facture = $factureController->find((int) ($_POST['id'] ?? 0), null);
        if ($facture === null) {
            AuthController::flash('error', 'Facture introuvable.');
            header('Location: index.php?action=admin_factures');
            exit;
        }
        $isAdmin = true;
        require __DIR__ . '/views/facture_detail.php';
        break;

    // ---------- Traduction IA : génération (AJAX, réponse JSON) ----------
    case 'traduction_generer':
        AuthController::requireRole('vendeur', 'admin');
        header('Content-Type: application/json; charset=utf-8');
        if (!$isPost) {
            http_response_code(405);
            echo json_encode(['ok' => false, 'message' => 'Méthode non autorisée.']);
            exit;
        }
        $reponse = $traductionController->generer($_POST, AuthController::hasRole('admin') ? null : AuthController::currentUserId());
        echo json_encode($reponse, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;

    // ---------- Traduction IA : liste et gestion (vendeur : ses produits ; admin : tous) ----------
    case 'traductions':
    case 'traduction_produit':
        AuthController::requireRole('vendeur', 'admin');
        $isAdmin = AuthController::hasRole('admin');
        $ownerId = $isAdmin ? null : AuthController::currentUserId();
        $detail = null;
        $liste = null;
        $errors = [];
        $old = [];
        try {
            if ($action === 'traduction_produit') {
                $idProduit = (int) ($_GET['id'] ?? 0);
                if ($isPost) {
                    $errors = $traductionController->enregistrer($idProduit, $_POST, $ownerId);
                    if (!$errors) {
                        AuthController::flash('success', ($_POST['publier'] ?? '') === '1' ? 'Traductions validées et publiées dans le catalogue.' : 'Traductions enregistrées comme brouillon.');
                        header('Location: index.php?action=traduction_produit&id=' . $idProduit);
                        exit;
                    }
                    $old = $_POST;
                }
                $detail = $traductionController->detail($idProduit, $ownerId);
                if ($detail === null) {
                    AuthController::flash('error', 'Produit introuvable ou non autorisé.');
                    header('Location: index.php?action=traductions');
                    exit;
                }
            } else {
                $liste = $traductionController->liste($_GET, $ownerId);
            }
        } catch (PDOException $e) {
            error_log('Traductions : ' . $e->getMessage());
            AuthController::flash('error', 'Table des traductions absente : exécutez database/m2_traductions.sql dans phpMyAdmin.');
            header('Location: index.php?action=' . ($isAdmin ? 'admin' : 'dashboard'));
            exit;
        }
        require __DIR__ . '/views/traduction_produit.php';
        break;

    case 'traduction_supprimer':
        AuthController::requireRole('vendeur', 'admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idProduit = (int) ($_POST['id_produit'] ?? 0);
        $error = $traductionController->supprimer($idProduit, (string) ($_POST['langue'] ?? ''), $_POST,
            AuthController::hasRole('admin') ? null : AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Traduction supprimée : le catalogue affichera le texte original pour cette langue.');
        header('Location: index.php?action=traduction_produit&id=' . $idProduit);
        exit;

    // =====================================================================
    // MODULE 6 : FORMATIONS AGRICOLES (Formation 1 — N Inscription)
    // =====================================================================

    // ---------- FRONT OFFICE : calendrier et fiche (agriculteur, vendeur) ----------
    case 'formations':
        AuthController::requireRole('agriculteur', 'vendeur');
        $result = $formationController->calendrier($_GET, AuthController::currentUserId());
        require __DIR__ . '/views/formations.php';
        break;

    // ---------- M6 métier avancé : calendrier mensuel + ajout à l'agenda (.ics) ----------
    case 'formations_calendrier':
        AuthController::requireRole('agriculteur', 'vendeur');
        $cal = $formationController->calendrierMois((string) ($_GET['mois'] ?? date('Y-m')), AuthController::currentUserId());
        require __DIR__ . '/views/formations_calendrier.php';
        break;

    case 'formation_ics':
        AuthController::requireRole('agriculteur', 'vendeur', 'admin');
        $formation = $formationController->find((int) ($_GET['id'] ?? 0));
        if ($formation === null || $formation->getStatut() !== 'validee') {
            http_response_code(404);
            require __DIR__ . '/views/error_404.php';
            exit;
        }
        header('Content-Type: text/calendar; charset=utf-8');
        header('Content-Disposition: attachment; filename="formation-agrinova-' . $formation->getId() . '.ics"');
        echo FormationController::ics($formation);
        exit;

    // ---------- M6 outil IA : assistant des formations (réponse JSON au JavaScript) ----------
    case 'formation_chatbot':
        AuthController::requireRole('agriculteur');
        header('Content-Type: application/json; charset=utf-8');
        if (!$isPost) {
            http_response_code(405);
            echo json_encode(['erreur' => 'Méthode non autorisée.']);
            exit;
        }
        $reponse = $chatbotController->repondre(AuthController::currentUserId(), $_POST);
        if (isset($reponse['erreur'])) {
            http_response_code(422);
        }
        echo json_encode($reponse, JSON_UNESCAPED_UNICODE);
        exit;

    case 'formation_chatbot_effacer':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $chatbotController->effacer(AuthController::currentUserId(), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Conversation effacée.');
        header('Location: index.php?action=formations');
        exit;

    case 'formation_detail':
        AuthController::requireRole('agriculteur', 'vendeur');
        $formation = $formationController->find((int) ($_GET['id'] ?? 0), AuthController::currentUserId());
        // Une formation non validée n'est visible que par son formateur
        if ($formation === null || ($formation->getStatut() === 'en_attente' && $formation->getIdFormateur() !== AuthController::currentUserId())) {
            AuthController::flash('error', 'Formation introuvable.');
            header('Location: index.php?action=formations');
            exit;
        }
        require __DIR__ . '/views/formation_detail.php';
        break;

    // ---------- FRONT OFFICE : inscription, annulation, avis (agriculteur) — POST + CSRF ----------
    case 'formation_inscrire':
    case 'formation_annuler':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idFormation = (int) ($_POST['id'] ?? 0);
        $error = $action === 'formation_inscrire'
            ? $inscriptionController->inscrire($idFormation, AuthController::currentUserId(), $_POST)
            : $inscriptionController->annuler($idFormation, AuthController::currentUserId(), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error
            ?? ($action === 'formation_inscrire' ? 'Inscription enregistrée. À bientôt en formation !' : 'Inscription annulée.'));
        header('Location: index.php?action=' . (($_POST['retour'] ?? '') === 'mes_formations'
            ? 'mes_formations' : 'formation_detail&id=' . $idFormation));
        exit;

    case 'mes_formations':
        AuthController::requireRole('agriculteur');
        $inscriptions = $inscriptionController->mesInscriptions(AuthController::currentUserId());
        require __DIR__ . '/views/mes_formations.php';
        break;

    case 'formation_avis':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $inscriptionController->donnerAvis((int) ($_POST['id'] ?? 0), AuthController::currentUserId(), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Merci pour votre avis !');
        header('Location: index.php?action=mes_formations');
        exit;

    // ---------- Support de cours : PDF servi par PHP après contrôle des droits ----------
    case 'formation_support':
        AuthController::requireRole('agriculteur', 'vendeur', 'admin');
        $chemin = $formationController->cheminSupport((int) ($_GET['id'] ?? 0), AuthController::currentUserId(), (string) AuthController::currentRole());
        if ($chemin === null) {
            http_response_code(403);
            require __DIR__ . '/views/error_403.php';
            exit;
        }
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="support-formation.pdf"');
        header('Content-Length: ' . filesize($chemin));
        readfile($chemin);
        exit;

    // M6 : attestation PDF, seulement pour SA propre inscription avec présence validée par le formateur
    case 'formation_attestation':
        AuthController::requireRole('agriculteur');
        $inscription = $inscriptionController->find((int) ($_GET['id'] ?? 0));
        if ($inscription === null || $inscription->getIdAgriculteur() !== AuthController::currentUserId()
            || !AttestationService::estDisponible($inscription)) {
            AuthController::flash('error', 'Attestation indisponible : la présence doit d’abord être validée par le formateur.');
            header('Location: index.php?action=mes_formations');
            exit;
        }
        AttestationService::envoyer($inscription, $formationController->find($inscription->getIdFormation()), !empty($_GET['voir']));
        exit;

    // ---------- FRONT OFFICE : le vendeur propose et suit ses formations ----------
    case 'formation_proposer':
    case 'formation_modifier':
        AuthController::requireRole('vendeur');
        $editFormation = null;
        if ($action === 'formation_modifier') {
            $editFormation = $formationController->find((int) ($_GET['id'] ?? 0));
            if ($editFormation === null || $editFormation->getIdFormateur() !== AuthController::currentUserId()
                || $editFormation->getStatut() !== 'en_attente') {
                AuthController::flash('error', 'Seules vos formations encore en attente peuvent être modifiées.');
                header('Location: index.php?action=formation_proposer');
                exit;
            }
        }
        $errors = [];
        $old = $editFormation ? [
            'titre' => $editFormation->getTitre(), 'theme' => $editFormation->getTheme(),
            'date_formation' => date('Y-m-d\TH:i', strtotime($editFormation->getDateFormation())),
            'places_max' => (string) $editFormation->getPlacesMax(),
            'niveau' => $editFormation->getNiveau(), 'programme' => (string) $editFormation->getProgramme(),
        ] : [];
        if ($isPost) {
            $errors = $editFormation
                ? $formationController->update($editFormation->getId(), $_POST, $_FILES, AuthController::currentUserId())
                : $formationController->create($_POST, $_FILES, AuthController::currentUserId());
            if (!$errors) {
                AuthController::flash('success', $editFormation ? 'Formation modifiée.' : 'Formation proposée : elle sera visible après validation par l’administrateur.');
                header('Location: index.php?action=formation_proposer');
                exit;
            }
            $old = $_POST;
        }
        $mesFormations = $formationController->parFormateur(AuthController::currentUserId());
        require __DIR__ . '/views/formation_form.php';
        break;

    case 'formation_retirer':
        AuthController::requireRole('vendeur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $formationController->delete((int) ($_POST['id'] ?? 0), $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Formation retirée.');
        header('Location: index.php?action=formation_proposer');
        exit;

    case 'formation_inscrits':
    case 'admin_inscrits':
        $isAdmin = $action === 'admin_inscrits';
        AuthController::requireRole($isAdmin ? 'admin' : 'vendeur');
        $formation = $formationController->find((int) ($_GET['id'] ?? 0));
        // Le vendeur ne voit que les inscrits de ses propres formations
        if ($formation === null || (!$isAdmin && $formation->getIdFormateur() !== AuthController::currentUserId())) {
            AuthController::flash('error', 'Formation introuvable.');
            header('Location: index.php?action=' . ($isAdmin ? 'admin_formations' : 'formation_proposer'));
            exit;
        }
        $inscrits = $inscriptionController->inscritsDe($formation->getId());
        require __DIR__ . '/views/formation_inscrits.php';
        break;

    // ---------- BACK OFFICE : formations, validation, présences ----------
    case 'admin_formations':
        AuthController::requireRole('admin');
        $result = $formationController->search($_GET);
        $stats = $formationController->stats();
        $selection = isset($_GET['voir']) ? $formationController->find((int) $_GET['voir']) : ($result['formations'][0] ?? null);
        $inscritsSelection = $selection ? $inscriptionController->inscritsDe($selection->getId()) : [];
        require __DIR__ . '/views/admin_formations.php';
        break;

    case 'admin_formation_create':
    case 'admin_formation_edit':
        AuthController::requireRole('admin');
        $editFormation = null;
        if ($action === 'admin_formation_edit') {
            $editFormation = $formationController->find((int) ($_GET['id'] ?? 0));
            if ($editFormation === null) {
                AuthController::flash('error', 'Formation introuvable.');
                header('Location: index.php?action=admin_formations');
                exit;
            }
        }
        $errors = [];
        $old = $editFormation ? [
            'titre' => $editFormation->getTitre(), 'theme' => $editFormation->getTheme(),
            'date_formation' => date('Y-m-d\TH:i', strtotime($editFormation->getDateFormation())),
            'places_max' => (string) $editFormation->getPlacesMax(), 'id_formateur' => (string) $editFormation->getIdFormateur(),
            'niveau' => $editFormation->getNiveau(), 'programme' => (string) $editFormation->getProgramme(),
        ] : [];
        if ($isPost) {
            $errors = $editFormation
                ? $formationController->update($editFormation->getId(), $_POST, $_FILES, null)
                : $formationController->create($_POST, $_FILES, null);
            if (!$errors) {
                AuthController::flash('success', $editFormation ? 'Formation modifiée.' : 'Formation ajoutée et validée.');
                header('Location: index.php?action=admin_formations');
                exit;
            }
            $old = $_POST;
        }
        $formateurs = $formationController->formateurs();
        require __DIR__ . '/views/admin_formation_form.php';
        break;

    case 'admin_formation_statut':
    case 'admin_formation_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $id = (int) ($_POST['id'] ?? 0);
        $statut = (string) ($_POST['statut'] ?? '');
        $error = $action === 'admin_formation_delete'
            ? $formationController->delete($id, $_POST, null)
            : $formationController->changeStatut($id, $statut, $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? match (true) {
            $action === 'admin_formation_delete' => 'Formation supprimée.',
            $statut === 'validee' => 'Formation validée : elle apparaît dans le calendrier.',
            default => 'Formation annulée.',
        });
        header('Location: index.php?action=admin_formations');
        exit;

    case 'admin_inscription_statut':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $inscription = $inscriptionController->find((int) ($_POST['id'] ?? 0));
        $error = $inscriptionController->marquerPresence((int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? ''), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Présence enregistrée.');
        header('Location: index.php?action=' . ($inscription ? 'admin_inscrits&id=' . $inscription->getIdFormation() : 'admin_formations'));
        exit;

    // =====================================================================
    // MODULE 5 : RÉCLAMATIONS ET SUPPORT (Reclamation 1 — N Reponse)
    // =====================================================================

    // ---------- FRONT OFFICE : agriculteur, vendeur, parrain ----------
    case 'faq':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        require __DIR__ . '/views/faq.php';
        break;

    case 'mes_reclamations':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        $result = $reclamationController->listForUser(AuthController::currentUserId(), $_GET);
        $myPoints = $reclamationStatsController->pointsOf(AuthController::currentUserId());
        $myRank = $reclamationStatsController->rankOf(AuthController::currentUserId());
        $unreadIds = $notificationController->unreadReclamationIds(AuthController::currentUserId());
        require __DIR__ . '/views/mes_reclamations.php';
        break;

    case 'reclamation_detail':
    case 'reclamation_message':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        $errors = [];
        $old = [];
        if ($action === 'reclamation_message') {
            if (!$isPost) {
                http_response_code(405);
                exit('Méthode non autorisée.');
            }
            $idRec = (int) ($_POST['id_reclamation'] ?? 0);
            $errors = $reponseController->create($idRec, AuthController::currentUserId(), $_POST);
            if (!$errors || isset($errors['global'])) {
                AuthController::flash($errors ? 'error' : 'success', $errors['global'] ?? 'Message envoyé au support.');
                header('Location: index.php?action=reclamation_detail&id=' . $idRec);
                exit;
            }
            $old = $_POST;
        } else {
            $idRec = (int) ($_GET['id'] ?? 0);
        }
        // findForUser : un client ne peut ouvrir que SES réclamations
        $rec = $reclamationController->findForUser($idRec, AuthController::currentUserId());
        if ($rec === null) {
            AuthController::flash('error', 'Réclamation introuvable.');
            header('Location: index.php?action=mes_reclamations');
            exit;
        }
        $notificationController->markReadForReclamation(AuthController::currentUserId(), $rec->getId());
        $reponses = $reponseController->listByReclamation($rec->getId());
        $evaluation = $evaluationController->findByReclamation($rec->getId());
        $evalErrors = $_SESSION['eval_errors'] ?? [];
        $evalOld = $_SESSION['eval_old'] ?? [];
        unset($_SESSION['eval_errors'], $_SESSION['eval_old']);
        require __DIR__ . '/views/reclamation_detail.php';
        break;

    case 'reclamation_pdf':
    case 'admin_reclamation_pdf':
        $pdfAdmin = $action === 'admin_reclamation_pdf';
        $pdfAdmin ? AuthController::requireRole('admin') : AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        $rec = $pdfAdmin
            ? $reclamationController->find((int) ($_GET['id'] ?? 0))
            : $reclamationController->findForUser((int) ($_GET['id'] ?? 0), AuthController::currentUserId());
        if ($rec === null) {
            AuthController::flash('error', 'Réclamation introuvable.');
            header('Location: index.php?action=' . ($pdfAdmin ? 'admin_reclamations' : 'mes_reclamations'));
            exit;
        }
        $pdf = $reclamationController->buildPdf($rec, $reponseController->listByReclamation($rec->getId()),
            $evaluationController->findByReclamation($rec->getId()), $pdfAdmin);
        header_remove('Content-Security-Policy');
        header('Content-Type: application/pdf');
        header('Content-Disposition: inline; filename="reclamation-' . $rec->getId() . '.pdf"');
        header('Content-Length: ' . strlen($pdf));
        echo $pdf;
        exit;

    case 'evaluation_save':
    case 'evaluation_delete':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idRec = (int) ($_POST['id_reclamation'] ?? 0);
        if ($action === 'evaluation_delete') {
            $error = $evaluationController->delete($idRec, AuthController::currentUserId(), $_POST);
            AuthController::flash($error ? 'error' : 'success', $error ?? 'Évaluation supprimée.');
        } else {
            $evalErrors = $evaluationController->save($idRec, AuthController::currentUserId(), $_POST);
            if (isset($evalErrors['global'])) {
                AuthController::flash('error', $evalErrors['global']);
            } elseif ($evalErrors) {
                $_SESSION['eval_errors'] = $evalErrors;
                $_SESSION['eval_old'] = ['note' => (string) ($_POST['note'] ?? ''), 'commentaire' => (string) ($_POST['commentaire'] ?? '')];
            } else {
                AuthController::flash('success', 'Merci pour votre évaluation !');
            }
        }
        header('Location: index.php?action=reclamation_detail&id=' . $idRec . '#evaluation');
        exit;

    case 'classement':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        $ranking = $reclamationStatsController->ranking(10);
        $myPoints = $reclamationStatsController->pointsOf(AuthController::currentUserId());
        $myRank = $reclamationStatsController->rankOf(AuthController::currentUserId());
        require __DIR__ . '/views/classement.php';
        break;

    case 'notifications':
        AuthController::requireAuth();
        if ($isPost) {
            $error = $notificationController->markAllRead(AuthController::currentUserId(), $_POST);
            AuthController::flash($error ? 'error' : 'success', $error ?? 'Toutes les notifications sont marquées comme lues.');
            header('Location: index.php?action=notifications');
            exit;
        }
        if (isset($_GET['id'])) {
            // Ouvrir une notification : elle devient lue, puis on suit son lien (interne uniquement)
            $notif = $notificationController->find((int) $_GET['id'], AuthController::currentUserId());
            if ($notif !== null) {
                $notificationController->markRead($notif->getId(), AuthController::currentUserId());
                header('Location: ' . NotificationController::safeLink($notif->getLien()));
                exit;
            }
        }
        $notifications = $notificationController->listFor(AuthController::currentUserId());
        require __DIR__ . '/views/notifications.php';
        break;

    case 'notifications_poll':
        AuthController::requireAuth();
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $uid = AuthController::currentUserId();
        echo json_encode([
            'count' => NotificationController::unreadCount($uid),
            'items' => array_map(fn(NotificationModel $n) => [
                'message' => $n->getMessage(),
                'lien'    => 'index.php?action=notifications&id=' . $n->getId(),
            ], $notificationController->latestUnread($uid)),
        ], JSON_UNESCAPED_UNICODE);
        exit;

    case 'reclamation_new':
    case 'reclamation_edit':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        $editRec = null;
        if ($action === 'reclamation_edit') {
            $editRec = $reclamationController->findForUser((int) ($_GET['id'] ?? 0), AuthController::currentUserId());
            if ($editRec === null || !ReclamationController::isEditable($editRec)) {
                AuthController::flash('error', 'Cette réclamation ne peut plus être modifiée.');
                header('Location: index.php?action=mes_reclamations');
                exit;
            }
        }
        $errors = [];
        $old = $editRec ? [
            'sujet' => $editRec->getSujet(), 'categorie' => $editRec->getCategorie(), 'description' => $editRec->getDescription(),
        ] : ['categorie' => (string) ($_GET['categorie'] ?? '')];
        if ($isPost) {
            $errors = $editRec
                ? $reclamationController->update($editRec->getId(), AuthController::currentUserId(), $_POST)
                : $reclamationController->create(AuthController::currentUserId(), $_POST);
            if (!$errors) {
                AuthController::flash('success', $editRec ? 'Réclamation modifiée.' : 'Réclamation envoyée. Nous vous répondrons rapidement.');
                header('Location: index.php?action=mes_reclamations');
                exit;
            }
            $old = $_POST;
        }
        require __DIR__ . '/views/reclamation_form.php';
        break;

    case 'reclamation_delete':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $reclamationController->delete((int) ($_POST['id'] ?? 0), AuthController::currentUserId(), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Réclamation supprimée.');
        header('Location: index.php?action=mes_reclamations');
        exit;

    // ---------- BACK OFFICE : traitement des réclamations ----------
    case 'admin_reclamations':
        AuthController::requireRole('admin');
        $result = $reclamationController->search($_GET);
        $stats = $reclamationController->stats();
        $unreadIds = $notificationController->unreadReclamationIds(AuthController::currentUserId());
        require __DIR__ . '/views/admin_reclamations.php';
        break;

    case 'admin_reclamations_stats':
        AuthController::requireRole('admin');
        $ageStats = $reclamationStatsController->byAge();
        $slaStats = $reclamationStatsController->sla();
        $ranking = $reclamationStatsController->ranking(10);
        require __DIR__ . '/views/admin_reclamations_stats.php';
        break;

    case 'admin_evaluations':
        AuthController::requireRole('admin');
        $evalList = $evaluationController->listAll((int) ($_GET['page'] ?? 1));
        $evalSummary = $evaluationController->summary();
        require __DIR__ . '/views/admin_evaluations.php';
        break;

    case 'admin_reclamation_priority':
    case 'admin_reclamation_points':
    case 'admin_reclamation_analyse':
    case 'admin_reclamation_translate':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idRec = (int) ($_POST['id'] ?? 0);
        [$error, $okMsg] = match ($action) {
            'admin_reclamation_priority'  => [$reclamationController->changePriority($idRec, $_POST), 'Priorité mise à jour : le délai (SLA) est recalculé.'],
            'admin_reclamation_points'    => [$reclamationController->validatePoints($idRec, (string) ($_POST['op'] ?? ''), $_POST),
                                              ($_POST['op'] ?? '') === 'retirer' ? 'Points retirés.' : 'Réclamation validée : points attribués.'],
            'admin_reclamation_analyse'   => [$reclamationController->analyse($idRec, $_POST), 'Analyse IA terminée.'],
            default                       => [$reclamationController->translate($idRec, (string) ($_POST['langue'] ?? ''), $_POST), 'Traduction ajoutée.'],
        };
        AuthController::flash($error ? 'error' : 'success', $error ?? $okMsg);
        header('Location: index.php?action=admin_reclamation_detail&id=' . $idRec);
        exit;

    case 'admin_reclamation_detail':
    case 'admin_reclamation_reply':
        AuthController::requireRole('admin');
        $idRec = (int) ($action === 'admin_reclamation_reply' ? ($_POST['id_reclamation'] ?? 0) : ($_GET['id'] ?? 0));
        $errors = [];
        $old = [];
        if ($action === 'admin_reclamation_reply') {
            if (!$isPost) {
                http_response_code(405);
                exit('Méthode non autorisée.');
            }
            $errors = $reponseController->create($idRec, AuthController::currentUserId(), $_POST);
            // Erreur générale (clôturée, jeton…) : affichée en haut de page, car le formulaire peut être masqué
            if (!$errors || isset($errors['global'])) {
                AuthController::flash($errors ? 'error' : 'success', $errors['global'] ?? 'Réponse envoyée.');
                $retour = $reclamationController->find($idRec) !== null ? 'admin_reclamation_detail&id=' . $idRec : 'admin_reclamations';
                header('Location: index.php?action=' . $retour);
                exit;
            }
            $old = $_POST;
        }
        $rec = $reclamationController->find($idRec);
        if ($rec === null) {
            AuthController::flash('error', 'Réclamation introuvable.');
            header('Location: index.php?action=admin_reclamations');
            exit;
        }
        $notificationController->markReadForReclamation(AuthController::currentUserId(), $rec->getId());
        $reponses = $reponseController->listByReclamation($rec->getId());
        $tickets = $reclamationController->search(['sort' => 'statut'])['items'];
        $evaluation = $evaluationController->findByReclamation($rec->getId());
        $translations = $reclamationController->translations($rec->getId());
        $aiConfigured = AiService::isConfigured();
        require __DIR__ . '/views/admin_reclamation_detail.php';
        break;

    case 'admin_reclamation_status':
    case 'admin_reclamation_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $idRec = (int) ($_POST['id'] ?? 0);
        if ($action === 'admin_reclamation_delete') {
            $error = $reclamationController->delete($idRec, AuthController::currentUserId(), $_POST, true);
            AuthController::flash($error ? 'error' : 'success', $error ?? 'Réclamation supprimée.');
            header('Location: index.php?action=admin_reclamations');
            exit;
        }
        $error = $reclamationController->changeStatus($idRec, $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Statut mis à jour.');
        header('Location: index.php?action=admin_reclamation_detail&id=' . $idRec);
        exit;

    case 'admin_reponse_edit':
        AuthController::requireRole('admin');
        $reponse = $reponseController->find((int) ($_GET['id'] ?? 0));
        if ($reponse === null) {
            AuthController::flash('error', 'Réponse introuvable.');
            header('Location: index.php?action=admin_reclamations');
            exit;
        }
        $errors = [];
        $old = ['message' => $reponse->getMessage()];
        if ($isPost) {
            $errors = $reponseController->update($reponse->getId(), $_POST);
            if (!$errors) {
                AuthController::flash('success', 'Réponse modifiée.');
                header('Location: index.php?action=admin_reclamation_detail&id=' . $reponse->getIdReclamation());
                exit;
            }
            $old = $_POST;
        }
        require __DIR__ . '/views/admin_reponse_form.php';
        break;

    case 'admin_reponse_delete':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $reponseController->delete((int) ($_POST['id'] ?? 0), $_POST);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Réponse supprimée.');
        header('Location: index.php?action=admin_reclamation_detail&id=' . (int) ($_POST['id_reclamation'] ?? 0));
        exit;

    // =====================================================================
    // MODULE 7 : ADOPTE UN OLIVIER
    // =====================================================================
    // ---------- FRONT OFFICE ----------
    case 'oliviers':
        $arbreController->catalogue();
        break;
    case 'arbre_detail':
        $arbreController->detail();
        break;
    case 'mes_arbres':
        $arbreController->mesArbres();
        break;
    case 'parrainer':
        $parrainageController->parrainer();
        break;
    case 'mes_parrainages':
        $parrainageController->mesParrainages();
        break;
    // ---------- BACK OFFICE ----------
    case 'admin_arbres':
        $arbreController->adminArbres();
        break;
    case 'admin_parrainages':
        $parrainageController->adminParrainages();
        break;

    default:
        http_response_code(404);
        require __DIR__ . '/views/error_404.php';
        break;
}
