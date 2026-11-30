<?php
declare(strict_types=1);

require_once __DIR__ . '/../models/ArbreModel.php';
require_once __DIR__ . '/../models/ParrainageModel.php';

class ParrainageController
{
    private ArbreModel $arbreModel;
    private ParrainageModel $parrainageModel;

    public function __construct(PDO $db)
    {
        $this->arbreModel = new ArbreModel($db);
        $this->parrainageModel = new ParrainageModel($db);
    }

    public function parrainer(): void
    {
        AuthController::requireRole('parrain', 'admin');
        $idUser = (int)($_SESSION['user']['id_utilisateur'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                $_SESSION['flash_error'] = 'Jeton de sécurité invalide.';
                header('Location: index.php?action=oliviers');
                exit;
            }

            $idArbre = filter_input(INPUT_POST, 'id_arbre', FILTER_VALIDATE_INT) ?: 0;
            $dateDebut = trim($_POST['date_debut'] ?? '');
            $dureeMois = filter_input(INPUT_POST, 'duree_mois', FILTER_VALIDATE_INT) ?: 0;

            $arbre = $idArbre > 0 ? $this->arbreModel->findById($idArbre) : null;

            if (!$arbre || $arbre['statut'] !== 'valide') {
                $_SESSION['flash_error'] = 'Cet olivier n\'est pas disponible.';
                header('Location: index.php?action=oliviers');
                exit;
            }

            if ($this->parrainageModel->hasActiveParrainage($idArbre)) {
                $_SESSION['flash_error'] = 'Cet olivier possède déjà un parrainage actif.';
                header('Location: index.php?action=arbre_detail&id=' . $idArbre);
                exit;
            }

            if ($dureeMois < 1 || $dureeMois > 36 || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateDebut)) {
                $_SESSION['flash_error'] = 'Durée (1 à 36 mois) ou date de début invalide.';
                header('Location: index.php?action=arbre_detail&id=' . $idArbre);
                exit;
            }

            $parrainage = Parrainage::fromArray([
                'id_arbre' => $idArbre,
                'id_parrain' => $idUser,
                'date_debut' => $dateDebut,
                'duree_mois' => $dureeMois,
                'statut' => 'actif',
            ]);

            $this->parrainageModel->create($parrainage);
            $_SESSION['flash_success'] = 'Parrainage confirmé avec succès !';
            header('Location: index.php?action=mes_parrainages');
            exit;
        }

        header('Location: index.php?action=oliviers');
        exit;
    }

    public function mesParrainages(): void
    {
        AuthController::requireRole('parrain', 'admin');
        $idUser = (int)($_SESSION['user']['id_utilisateur'] ?? 0);
        $parrainages = $this->parrainageModel->findByParrainWithArbre($idUser);
        $csrfToken = AuthController::getCsrfToken();

        require __DIR__ . '/../views/mes_parrainages.php';
    }

    public function adminParrainages(): void
    {
        AuthController::requireRole('admin');
        $success = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            $idP = filter_input(INPUT_POST, 'id_parrainage', FILTER_VALIDATE_INT) ?: 0;
            $statut = trim($_POST['statut'] ?? '');
            if ($idP > 0 && $this->parrainageModel->updateStatut($idP, $statut)) {
                $success = 'Statut du parrainage mis à jour.';
            }
        }

        $parrainages = $this->parrainageModel->findAllWithArbre();
        $statsRegions = $this->parrainageModel->getStatsParRegion();
        $csrfToken = AuthController::getCsrfToken();

        require __DIR__ . '/../views/admin_parrainages.php';
    }
}
