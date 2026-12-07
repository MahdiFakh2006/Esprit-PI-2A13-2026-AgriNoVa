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
require_once __DIR__ . '/controllers/FormationController.php';   // Module 6 : Formations
require_once __DIR__ . '/controllers/InscriptionController.php';
require_once __DIR__ . '/controllers/ChatbotFormationController.php'; // M6 : assistant IA des formations
require_once __DIR__ . '/controllers/ReclamationController.php'; // Module 5 : Réclamations
require_once __DIR__ . '/controllers/ReponseController.php';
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
$formationController = new FormationController();
$inscriptionController = new InscriptionController();
$chatbotController = new ChatbotFormationController();
$reclamationController = new ReclamationController();
$reponseController = new ReponseController($reclamationController);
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

    case 'commande_valider':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        [$error, $idCommande] = $commandeController->placeOrder($_POST, AuthController::currentUserId());
        if ($error !== null) {
            AuthController::flash('error', $error);
            header('Location: index.php?action=panier');
        } else {
            AuthController::flash('success', 'Commande n° ' . $idCommande . ' enregistrée. Merci pour votre achat !');
            header('Location: index.php?action=mes_commandes');
        }
        exit;

    case 'mes_commandes':
        AuthController::requireRole('agriculteur');
        $commandes = $commandeController->myOrders(AuthController::currentUserId());
        require __DIR__ . '/views/mes_commandes.php';
        break;

    case 'commande_annuler':
        AuthController::requireRole('agriculteur');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $commandeController->changeStatus((int) ($_POST['id'] ?? 0), 'annulee', $_POST, AuthController::currentUserId());
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Commande annulée.');
        header('Location: index.php?action=mes_commandes');
        exit;

    // ---------- FRONT OFFICE : « Mes produits » du vendeur (CRUD de SES produits uniquement) ----------
    case 'mes_produits':
        AuthController::requireRole('vendeur');
        $result = $produitController->search($_GET, AuthController::currentUserId());
        $categories = $categorieController->all();
        require __DIR__ . '/views/mes_produits.php';
        break;

    case 'mes_produit_create':
        AuthController::requireRole('vendeur');
        $errors = [];
        $old = ['stock' => '0'];
        if ($isPost) {
            $errors = $produitController->create($_POST, $_FILES, AuthController::currentUserId());
            if (!$errors) {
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
            $errors = $produitController->update($id, $_POST, $_FILES, AuthController::currentUserId());
            if (!$errors) {
                AuthController::flash('success', 'Produit modifié.');
                header('Location: index.php?action=mes_produits');
                exit;
            }
            $old = $_POST;
        }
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
            $errors = $produitController->create($_POST, $_FILES, null);
            if (!$errors) {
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
            $errors = $produitController->update($id, $_POST, $_FILES, null);
            if (!$errors) {
                AuthController::flash('success', 'Produit modifié.');
                header('Location: index.php?action=admin_produits');
                exit;
            }
            $old = $_POST;
        }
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
        require __DIR__ . '/views/admin_commandes.php';
        break;

    case 'admin_commande_statut':
        AuthController::requireRole('admin');
        if (!$isPost) {
            http_response_code(405);
            exit('Méthode non autorisée.');
        }
        $error = $commandeController->changeStatus((int) ($_POST['id'] ?? 0), (string) ($_POST['statut'] ?? ''), $_POST, null);
        AuthController::flash($error ? 'error' : 'success', $error ?? 'Statut de la commande modifié.');
        header('Location: index.php?action=admin_commandes');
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
        require __DIR__ . '/views/mes_reclamations.php';
        break;

    case 'reclamation_detail':
        AuthController::requireRole('agriculteur', 'vendeur', 'parrain');
        // findForUser : un client ne peut ouvrir que SES réclamations
        $rec = $reclamationController->findForUser((int) ($_GET['id'] ?? 0), AuthController::currentUserId());
        if ($rec === null) {
            AuthController::flash('error', 'Réclamation introuvable.');
            header('Location: index.php?action=mes_reclamations');
            exit;
        }
        $reponses = $reponseController->listByReclamation($rec->getId());
        require __DIR__ . '/views/reclamation_detail.php';
        break;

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
        require __DIR__ . '/views/admin_reclamations.php';
        break;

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
        $reponses = $reponseController->listByReclamation($rec->getId());
        $tickets = $reclamationController->search(['sort' => 'statut'])['items'];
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
