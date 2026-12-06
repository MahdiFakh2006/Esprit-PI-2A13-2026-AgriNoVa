<?php
/**
 * views/formation_inscrits.php — liste des inscrits d'une formation.
 * Utilisée par le vendeur (Front Office, lecture seule) et par l'admin (Back Office, présences).
 * Attend : $formation (FormationModel), $inscrits (InscriptionModel[]), $csrfToken, $isAdmin
 */
$title = 'Inscrits · ' . $formation->getTitre();
$active = 'm6';
$jourPasse = date('Y-m-d', strtotime($formation->getDateFormation())) <= date('Y-m-d');
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<p><a href="index.php?action=<?= $isAdmin ? 'admin_formations' : 'formation_proposer' ?>">← Retour aux formations</a></p>

<section class="panel">
    <div class="panel-head">
        <div>
            <h2><?= e($formation->getTitre()) ?></h2>
            <p class="muted"><?= e(date('d/m/Y H\hi', strtotime($formation->getDateFormation()))) ?> · <?= e($formation->getNomFormateur()) ?>
                · <?= e($formation->getNbInscrits()) ?> / <?= e($formation->getPlacesMax()) ?> places occupées</p>
        </div>
        <span class="f-status f-status-<?= e($formation->getStatut()) ?>"><?= e(FormationController::STATUTS[$formation->getStatut()] ?? '') ?></span>
    </div>
    <?php if ($isAdmin && !$jourPasse): ?>
        <p class="f-hint">Les présences pourront être marquées le jour de la formation.</p>
    <?php endif; ?>

    <table class="table f-table">
        <thead><tr><th>Agriculteur</th><th>E-mail</th><th>Inscrit le</th><th>Statut</th><th>Avis</th><?php if ($isAdmin): ?><th class="right">Présence</th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (!$inscrits): ?>
            <tr><td colspan="<?= $isAdmin ? 6 : 5 ?>" class="empty">Aucun inscrit pour l’instant.</td></tr>
        <?php endif; ?>
        <?php foreach ($inscrits as $i): ?>
            <tr>
                <td><b><?= e($i->getNomAgriculteur()) ?></b></td>
                <td><?= $isAdmin ? e($i->getEmailAgriculteur()) : maskEmail($i->getEmailAgriculteur()) /* maskEmail() échappe déjà */ ?></td>
                <td><?= e(date('d/m/Y', strtotime($i->getDateInscription()) ?: time())) ?></td>
                <td><span class="f-status f-status-<?= e($i->getStatut()) ?>"><?= e(InscriptionController::STATUTS[$i->getStatut()] ?? '') ?></span></td>
                <td><?= $i->getNoteAvis() !== null ? '<span class="f-stars">' . str_repeat('★', $i->getNoteAvis()) . '</span>' : '—' ?></td>
                <?php if ($isAdmin): ?>
                    <td class="actions">
                        <?php if ($jourPasse && $i->getStatut() !== 'annule'): ?>
                            <?php foreach (['present' => 'Présent', 'absent' => 'Absent'] as $code => $label): ?>
                                <?php if ($i->getStatut() !== $code): ?>
                                    <form method="post" action="index.php?action=admin_inscription_statut" class="inline">
                                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                        <input type="hidden" name="id" value="<?= (int) $i->getId() ?>">
                                        <input type="hidden" name="statut" value="<?= e($code) ?>">
                                        <button type="submit" class="btn btn-small <?= $code === 'absent' ? 'btn-danger' : '' ?>"><?= e($label) ?></button>
                                    </form>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . ($isAdmin ? '/layout_admin.php' : '/layout.php');
