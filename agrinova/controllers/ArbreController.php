<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ArbreModel.php';
require_once __DIR__ . '/../models/ParrainageModel.php';
require_once __DIR__ . '/OlivierIAController.php';   // M7 : outil IA (prévision de récolte, recommandation)
require_once __DIR__ . '/CarteOlivierController.php'; // M7 : carte intelligente

class ArbreController
{
    private ArbreModel $arbreModel;
    private ParrainageModel $parrainageModel;

    public function __construct(PDO $db)
    {
        $this->arbreModel = new ArbreModel($db);
        $this->parrainageModel = new ParrainageModel($db);
    }

    /** FRONT OFFICE : oliviers validés, filtrables par région et variété. */
    public function catalogue(): void
    {
        AuthController::requireAuth();
        $region = trim((string) ($_GET['region'] ?? ''));
        $variete = trim((string) ($_GET['variete'] ?? ''));
        $arbres = $this->arbreModel->findValides($region, $variete);
        $csrfToken = AuthController::getCsrfToken();

        // M7 outil IA : prévision de récolte de chaque olivier + recommandation pour le parrain
        $previsions = [];
        foreach ($arbres as $a) {
            $previsions[(int) $a['id_arbre']] = OlivierIAController::prevoirRecolte($a);
        }
        // Carte intelligente : oliviers déjà parrainés marqués, gouvernorat de départ du parrain (mémorisé en session)
        $parraines = $this->parrainageModel->arbresParraines();
        foreach ($arbres as &$a) {
            $a['est_parraine'] = in_array((int) $a['id_arbre'], $parraines, true) ? 1 : 0;
        }
        unset($a);
        $depart = (string) ($_GET['depart'] ?? ($_SESSION['m7_depart'] ?? ''));
        if (!array_key_exists($depart, CarteOlivierController::GOUVERNORATS)) {
            $depart = '';
        }
        $_SESSION['m7_depart'] = $depart;
        $carte = CarteOlivierController::carte($arbres, $previsions, $depart);

        $criteres = OlivierIAController::criteres($_GET);
        $recommandations = null;
        if (AuthController::hasRole('parrain') && isset($_GET['objectif'])) {
            $recommandations = OlivierIAController::recommander(
                $this->arbreModel->findValides(),
                $criteres,
                $this->parrainageModel->arbresParraines(),
                $this->parrainageModel->regionsDuParrain(AuthController::currentUserId())
            );
        }

        require __DIR__ . '/../views/oliviers.php';
    }

    /** FRONT OFFICE : fiche d'un olivier validé + formulaire de parrainage. */
    public function detail(): void
    {
        AuthController::requireAuth();
        $idArbre = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $arbre = $idArbre > 0 ? $this->arbreModel->findById($idArbre) : null;

        if (!$arbre || $arbre['statut'] !== 'valide') {
            AuthController::flash('error', 'Cet olivier n\'est pas disponible.');
            header('Location: index.php?action=oliviers');
            exit;
        }

        $old = $_SESSION['m7_old'] ?? [];
        $errors = $_SESSION['m7_errors'] ?? [];
        unset($_SESSION['m7_old'], $_SESSION['m7_errors']);
        $csrfToken = AuthController::getCsrfToken();

        // M7 : prévision IA de la récolte + simulation du parrainage (remise et impact écologique)
        $prevision = OlivierIAController::prevoirRecolte($arbre);
        $dureeSimu = max(1, min(36, (int) ($old['duree_mois'] ?? 12)));
        $montant = Parrainage::calculerMontantTotal((float) $arbre['prix_annuel'], $dureeSimu);
        $impact = Parrainage::calculerImpactEcologique((int) $arbre['age_ans'], $dureeSimu, $prevision['huile']);
        $invest = Parrainage::calculerInvestissement((float) $arbre['prix_annuel'], $dureeSimu, $prevision['huile']);
        $dejaParraine = $this->parrainageModel->hasActiveParrainage((int) $arbre['id_arbre']);
        require __DIR__ . '/../views/arbre_detail.php';
    }

    /** FRONT OFFICE (agriculteur) : proposer un olivier et publier son journal de récolte. */
    public function mesArbres(): void
    {
        AuthController::requireRole('agriculteur', 'admin');
        $idUser = AuthController::currentUserId();
        $errors = [];
        $old = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                AuthController::flash('error', 'Jeton de sécurité invalide.');
                header('Location: index.php?action=mes_arbres');
                exit;
            }
            $subAction = $_POST['sub_action'] ?? 'create';

            if ($subAction === 'create') {
                $variete = trim((string) ($_POST['variete'] ?? ''));
                $region = trim((string) ($_POST['region'] ?? ''));
                $age = filter_input(INPUT_POST, 'age_ans', FILTER_VALIDATE_INT);
                $prix = filter_input(INPUT_POST, 'prix_annuel', FILTER_VALIDATE_FLOAT);
                $description = trim((string) ($_POST['description'] ?? ''));
                // Position sur la carte (facultative) : les deux coordonnées, et dans les limites de la Tunisie
                $latTxt = trim((string) ($_POST['latitude'] ?? ''));
                $lonTxt = trim((string) ($_POST['longitude'] ?? ''));
                $latitude = $latTxt === '' ? null : filter_var($latTxt, FILTER_VALIDATE_FLOAT);
                $longitude = $lonTxt === '' ? null : filter_var($lonTxt, FILTER_VALIDATE_FLOAT);
                if (($latitude === null) !== ($longitude === null) || $latitude === false || $longitude === false
                    || ($latitude !== null && !CarteOlivierController::dansLaTunisie((float) $latitude, (float) $longitude))) {
                    $errors['position'] = 'Cliquez sur la carte, à l’intérieur de la Tunisie, pour placer votre olivier.';
                }

                if (mb_strlen($variete) < 2 || mb_strlen($variete) > 80) {
                    $errors['variete'] = 'La variété doit contenir entre 2 et 80 caractères.';
                }
                if (mb_strlen($region) < 2 || mb_strlen($region) > 80) {
                    $errors['region'] = 'La région doit contenir entre 2 et 80 caractères.';
                }
                if ($age === false || $age === null || $age < 0 || $age > 2000) {
                    $errors['age_ans'] = 'L\'âge doit être un nombre entier entre 0 et 2000.';
                }
                if ($prix === false || $prix === null || $prix <= 0) {
                    $errors['prix_annuel'] = 'Le prix annuel doit être strictement positif.';
                }
                if (mb_strlen($description) > 500) {
                    $errors['description'] = 'La description ne doit pas dépasser 500 caractères.';
                }

                if (empty($errors)) {
                    $arbre = Arbre::fromArray([
                        'id_agriculteur' => $idUser,
                        'variete' => $variete,
                        'age_ans' => $age,
                        'region' => $region,
                        'prix_annuel' => $prix,
                        'statut' => 'en_attente',
                        'description' => $description,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                    ]);
                    $this->arbreModel->create($arbre);
                    AuthController::flash('success', 'Olivier proposé avec succès (en attente de validation).');
                    header('Location: index.php?action=mes_arbres');
                    exit;
                }
                $old = $_POST;
                if (isset($errors['position'])) {
                    unset($old['latitude'], $old['longitude']);   // position refusée : l'agriculteur la replace
                }
            } elseif ($subAction === 'journal') {
                $idArbre = filter_input(INPUT_POST, 'id_arbre', FILTER_VALIDATE_INT) ?: 0;
                $journal = trim((string) ($_POST['journal_recolte'] ?? ''));
                $arbreRow = $idArbre > 0 ? $this->arbreModel->findById($idArbre) : null;

                if (!$arbreRow || (int) $arbreRow['id_agriculteur'] !== $idUser) {
                    AuthController::flash('error', 'Action non autorisée.');
                } elseif ($journal === '' || mb_strlen($journal) > 500) {
                    AuthController::flash('error', 'Le journal doit contenir entre 1 et 500 caractères.');
                } else {
                    $this->arbreModel->updateJournal($idArbre, $journal);
                    AuthController::flash('success', 'Journal et récolte mis à jour.');
                }
                header('Location: index.php?action=mes_arbres');
                exit;
            }
        }

        $mesArbres = $this->arbreModel->findByAgriculteur($idUser);
        $csrfToken = AuthController::getCsrfToken();
        require __DIR__ . '/../views/mes_arbres.php';
    }

    /** BACK OFFICE : validation / refus / suppression des oliviers proposés. */
    public function adminArbres(): void
    {
        AuthController::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                AuthController::flash('error', 'Jeton de sécurité invalide.');
            } else {
                $idArbre = filter_input(INPUT_POST, 'id_arbre', FILTER_VALIDATE_INT) ?: 0;
                $subAction = $_POST['sub_action'] ?? '';

                if ($idArbre > 0 && $subAction === 'statut') {
                    $statut = trim((string) ($_POST['statut'] ?? ''));
                    $ok = $this->arbreModel->updateStatut($idArbre, $statut);
                    AuthController::flash($ok ? 'success' : 'error', $ok ? 'Statut de l\'olivier mis à jour.' : 'Statut invalide.');
                } elseif ($idArbre > 0 && $subAction === 'delete') {
                    $ok = $this->arbreModel->delete($idArbre);
                    AuthController::flash($ok ? 'success' : 'error', $ok ? 'Olivier supprimé.' : 'Suppression impossible.');
                }
            }
            header('Location: index.php?action=admin_arbres');
            exit;
        }

        $arbres = $this->arbreModel->findAll();
        $csrfToken = AuthController::getCsrfToken();
        require __DIR__ . '/../views/admin_arbres.php';
    }
}
