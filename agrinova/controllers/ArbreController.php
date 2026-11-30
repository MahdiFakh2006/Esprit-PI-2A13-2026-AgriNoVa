<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ArbreModel.php';

class ArbreController
{
    private ArbreModel $arbreModel;

    public function __construct(PDO $db)
    {
        $this->arbreModel = new ArbreModel($db);
    }

    public function catalogue(): void
    {
        $region = trim($_GET['region'] ?? '');
        $variete = trim($_GET['variete'] ?? '');
        $arbres = $this->arbreModel->findValides($region, $variete);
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
                        $errors['region'] = 'La région est obligatoire.';
                    }
                    if ($age === false || $age < 0) {
                        $errors['age_ans'] = 'L\'âge doit être supérieur ou égal à 0.';
                    }
                    if ($prix === false || $prix <= 0) {
                        $errors['prix_annuel'] = 'Le prix annuel doit être strictement positif.';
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

                    if ($arbreRow && (int)$arbreRow['id_agriculteur'] === $idUser && $journal !== '') {
                        $this->arbreModel->updateJournal($idArbre, $journal);
                        $success = 'Journal et récolte mis à jour.';
                    } else {
                        $errors['general'] = 'Action non autorisée ou journal vide.';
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
                        $success = 'Statut de l\'olivier mis à jour.';
                    }
                } elseif ($idArbre > 0 && $subAction === 'delete') {
                    if ($this->arbreModel->delete($idArbre)) {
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
