<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ArbreModel.php';
require_once __DIR__ . '/../models/ParrainageModel.php';

class ArbreController
{
    private ArbreModel $arbreModel;
    private ParrainageModel $parrainageModel;

    public function __construct(PDO $db)
    {
        $this->arbreModel = new ArbreModel($db);
        $this->parrainageModel = new ParrainageModel($db);
    }

    public function catalogue(): void
    {
        $region = trim($_GET['region'] ?? '');
        $variete = trim($_GET['variete'] ?? '');
        $tri = trim($_GET['tri'] ?? 'recent');
        $arbres = $this->arbreModel->findValides($region, $variete, $tri);
        $csrfToken = AuthController::getCsrfToken();

        require __DIR__ . '/../views/oliviers.php';
    }

    public function detail(): void
    {
        $idArbre = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT) ?: 0;
        $arbre = $idArbre > 0 ? $this->arbreModel->findById($idArbre) : null;

        if (!$arbre || $arbre['statut'] !== 'valide') {
            header('Location: index.php?action=oliviers');
            exit;
        }

        $dejaParraine = $this->parrainageModel->hasActiveParrainage($idArbre);
        $csrfToken = AuthController::getCsrfToken();
        require __DIR__ . '/../views/arbre_detail.php';
    }

    public function mesArbres(): void
    {
        AuthController::requireRole('agriculteur', 'admin');
        $idUser = (int)($_SESSION['user']['id_utilisateur'] ?? 0);
        $errors = [];
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['general'] = 'Jeton de sécurité invalide.';
            } else {
                $subAction = $_POST['sub_action'] ?? 'create';

                if ($subAction === 'create') {
                    $variete = trim($_POST['variete'] ?? '');
                    $region = trim($_POST['region'] ?? '');
                    $age = filter_input(INPUT_POST, 'age_ans', FILTER_VALIDATE_INT);
                    $prix = filter_input(INPUT_POST, 'prix_annuel', FILTER_VALIDATE_FLOAT);
                    $description = trim($_POST['description'] ?? '');

                    if (mb_strlen($variete) < 2 || mb_strlen($variete) > 100) {
                        $errors['variete'] = 'La variété doit contenir entre 2 et 100 caractères.';
                    }
                    if (mb_strlen($region) < 2 || mb_strlen($region) > 100) {
                        $errors['region'] = 'La région doit contenir entre 2 et 100 caractères.';
                    }
                    if ($age === false || $age === null || $age < 0 || $age > 1000) {
                        $errors['age_ans'] = 'L'âge doit être compris entre 0 et 1000 ans.';
                    }
                    if ($prix === false || $prix === null || $prix < 10) {
                        $errors['prix_annuel'] = 'Le prix annuel doit être d'au moins 10 DT.';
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
                        ]);
                        $this->arbreModel->create($arbre);
                        $success = 'Olivier proposé avec succès (en attente de validation).';
                    }
                } elseif ($subAction === 'journal') {
                    $idArbre = filter_input(INPUT_POST, 'id_arbre', FILTER_VALIDATE_INT) ?: 0;
                    $journal = trim($_POST['journal_recolte'] ?? '');
                    $arbreRow = $idArbre > 0 ? $this->arbreModel->findById($idArbre) : null;

                    if ($arbreRow && (int)$arbreRow['id_agriculteur'] === $idUser && mb_strlen($journal) >= 3) {
                        $this->arbreModel->updateJournal($idArbre, $journal);
                        $success = 'Journal et récolte mis à jour.';
                    } else {
                        $errors['general'] = 'Action non autorisée ou texte du journal trop court (min 3 caractères).';
                    }
                }
            }
        }

        $mesArbres = $this->arbreModel->findByAgriculteur($idUser);
        $csrfToken = AuthController::getCsrfToken();
        require __DIR__ . '/../views/mes_arbres.php';
    }

    public function adminArbres(): void
    {
        AuthController::requireRole('admin');
        $errors = [];
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $errors['general'] = 'Jeton de sécurité invalide.';
            } else {
                $idArbre = filter_input(INPUT_POST, 'id_arbre', FILTER_VALIDATE_INT) ?: 0;
                $subAction = $_POST['sub_action'] ?? '';

                if ($idArbre > 0 && $subAction === 'statut') {
                    $statut = trim($_POST['statut'] ?? '');
                    if ($this->arbreModel->updateStatut($idArbre, $statut)) {
                        $success = 'Statut de l'olivier mis à jour.';
                    }
                } elseif ($idArbre > 0 && $subAction === 'delete') {
                    if ($this->parrainageModel->hasActiveParrainage($idArbre)) {
                        $errors['general'] = 'Suppression impossible : cet olivier a un parrainage actif.';
                    } elseif ($this->arbreModel->delete($idArbre)) {
                        $success = 'Olivier supprimé.';
                    }
                }
            }
        }

        $arbres = $this->arbreModel->findAll();
        $csrfToken = AuthController::getCsrfToken();
        require __DIR__ . '/../views/admin_arbres.php';
    }
}
