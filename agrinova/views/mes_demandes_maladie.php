<?php
/**
 * views/mes_demandes_maladie.php — FRONT OFFICE (agriculteur) : ses demandes d'ajout de maladie (Read, Update, Delete).
 * Attend : $demandes (DemandeMaladieModel[]), $csrfToken
 */
$title = 'Mes demandes de maladie';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">

<p class="fo-crumb"><a href="index.php?action=diagnostic">Diagnostic IA</a> / Mes demandes</p>
<div class="fo-section-head dm-head">
    <h1 class="fo-title diag-title">Mes demandes de maladie</h1>
    <a class="btn btn-primary" href="index.php?action=demande_maladie_new">+ Proposer une maladie</a>
</div>

<section class="panel">
    <?php if (!$demandes): ?>
        <p class="muted">Vous n’avez proposé aucune maladie. Si le diagnostic ne reconnaît pas une maladie, proposez-la depuis le résultat de l’analyse.</p>
    <?php else: ?>
        <table class="table">
            <thead><tr><th>Maladie</th><th>Culture</th><th>Envoyée le</th><th>Statut</th><th>Réponse de l’administrateur</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($demandes as $d): ?>
                <tr>
                    <td><b><?= e($d->getNom()) ?></b><br><small class="muted"><?= e(mb_strimwidth($d->getSymptomes(), 0, 70, '…')) ?></small></td>
                    <td><?= e($d->getCulture()) ?></td>
                    <td class="nowrap"><?= e(date('d/m/Y', strtotime($d->getDateDemande()) ?: time())) ?></td>
                    <td><span class="badge dm-<?= e($d->getStatut()) ?>"><?= e($d->getStatutLabel()) ?></span></td>
                    <td><?= $d->getCommentaireAdmin() !== null ? e($d->getCommentaireAdmin()) : '<span class="muted">—</span>' ?>
                        <?php if ($d->getStatut() === 'acceptee'): ?><br><small class="muted">La maladie est maintenant reconnue par le diagnostic.</small><?php endif; ?></td>
                    <td class="actions">
                        <?php if ($d->isModifiable()): ?>
                            <a class="btn btn-small" href="index.php?action=demande_maladie_edit&amp;id=<?= (int) $d->getId() ?>">Modifier</a>
                            <form method="post" action="index.php?action=demande_maladie_delete" class="inline" data-confirm="Supprimer la demande « <?= e($d->getNom()) ?> » ?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                                <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                            </form>
                        <?php else: ?>
                            <small class="muted">Traitée le <?= e(date('d/m/Y', strtotime((string) $d->getDateTraitement()) ?: time())) ?></small>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
