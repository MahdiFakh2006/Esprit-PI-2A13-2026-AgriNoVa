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

    /** Parrainer un olivier (POST depuis la fiche de l'arbre). */
    public function parrainer(): void
    {
        AuthController::requireRole('parrain', 'admin');
        $idUser = AuthController::currentUserId();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: index.php?action=oliviers');
            exit;
        }
        if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
            AuthController::flash('error', 'Jeton de sécurité invalide.');
            header('Location: index.php?action=oliviers');
            exit;
        }

        $idArbre = filter_input(INPUT_POST, 'id_arbre', FILTER_VALIDATE_INT) ?: 0;
        $dateDebut = trim((string) ($_POST['date_debut'] ?? ''));
        $dureeMois = filter_input(INPUT_POST, 'duree_mois', FILTER_VALIDATE_INT) ?: 0;

        $arbre = $idArbre > 0 ? $this->arbreModel->findById($idArbre) : null;
        if (!$arbre || $arbre['statut'] !== 'valide') {
            AuthController::flash('error', 'Cet olivier n\'est pas disponible.');
            header('Location: index.php?action=oliviers');
            exit;
        }

        // Contrôle de saisie PHP (champ par champ, réaffiché sous le formulaire)
        $errors = [];
        $d = DateTime::createFromFormat('Y-m-d', $dateDebut);
        if (!$d || $d->format('Y-m-d') !== $dateDebut) {
            $errors['date_debut'] = 'Date de début invalide.';
        } elseif ($dateDebut < date('Y-m-d')) {
            $errors['date_debut'] = 'La date de début ne peut pas être dans le passé.';
        }
        if ($dureeMois < 1 || $dureeMois > 36) {
            $errors['duree_mois'] = 'La durée doit être comprise entre 1 et 36 mois.';
        }
        // Règle métier : un seul parrainage actif par olivier
        if (!$errors && $this->parrainageModel->hasActiveParrainage($idArbre)) {
            $errors['global'] = 'Cet olivier possède déjà un parrainage actif.';
        }

        if ($errors) {
            if (isset($errors['global'])) {
                AuthController::flash('error', $errors['global']);
            }
            $_SESSION['m7_errors'] = $errors;
            $_SESSION['m7_old'] = ['date_debut' => $dateDebut, 'duree_mois' => (string) $dureeMois];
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
        AuthController::flash('success', 'Parrainage confirmé avec succès !');
        header('Location: index.php?action=mes_parrainages');
        exit;
    }

    /** FRONT OFFICE (parrain) : mes parrainages avec le journal de l'arbre (jointure). */
    public function mesParrainages(): void
    {
        AuthController::requireRole('parrain', 'admin');
        $parrainages = $this->parrainageModel->findByParrainWithArbre(AuthController::currentUserId());
        $csrfToken = AuthController::getCsrfToken();

        require __DIR__ . '/../views/mes_parrainages.php';
    }

    /** BACK OFFICE : suivi des parrainages + revenus par région. */
    public function adminParrainages(): void
    {
        AuthController::requireRole('admin');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!AuthController::verifyCsrfToken($_POST['csrf_token'] ?? null)) {
                AuthController::flash('error', 'Jeton de sécurité invalide.');
            } else {
                $idP = filter_input(INPUT_POST, 'id_parrainage', FILTER_VALIDATE_INT) ?: 0;
                $statut = trim((string) ($_POST['statut'] ?? ''));
                $ok = $idP > 0 && $this->parrainageModel->updateStatut($idP, $statut);
                AuthController::flash($ok ? 'success' : 'error', $ok ? 'Statut du parrainage mis à jour.' : 'Statut invalide.');
            }
            header('Location: index.php?action=admin_parrainages');
            exit;
        }

        $parrainages = $this->parrainageModel->findAllWithArbre();
        $statsRegions = $this->parrainageModel->getStatsParRegion();
        $arbresAttente = array_values(array_filter($this->arbreModel->findAll(), fn ($a) => $a['statut'] === 'en_attente'));
        $csrfToken = AuthController::getCsrfToken();

        require __DIR__ . '/../views/admin_parrainages.php';
    }
}
