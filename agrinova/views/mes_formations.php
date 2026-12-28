<?php
/**
 * views/mes_formations.php — FRONT OFFICE : inscriptions de l'agriculteur connecté
 * (historique, support de cours, attestation PDF si présence validée, annulation avant la date, avis de 1 à 5 après la formation).
 * Attend : $inscriptions (InscriptionModel[]), $csrfToken
 */
$title = 'Mes formations';
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<section class="panel">
    <div class="panel-head">
        <h2>Mes formations (<?= count($inscriptions) ?>)</h2>
        <a class="btn btn-primary" href="index.php?action=formations">Voir le calendrier</a>
    </div>

    <?php if (!$inscriptions): ?>
        <p class="muted">Vous n’êtes inscrit à aucune formation pour l’instant.</p>
    <?php else: ?>
        <table class="table f-table">
            <thead><tr><th>Formation</th><th>Date</th><th>Statut</th><th>Support</th><th>Attestation</th><th>Mon avis</th><th class="right">Actions</th></tr></thead>
            <tbody>
            <?php foreach ($inscriptions as $i): $ts = strtotime($i->getDateFormation()); ?>
                <tr>
                    <td>
                        <b><a href="index.php?action=formation_detail&amp;id=<?= (int) $i->getIdFormation() ?>"><?= e($i->getTitreFormation()) ?></a></b><br>
                        <span class="f-theme"><?= e($i->getThemeFormation()) ?></span>
                        <?php if ($i->getStatutFormation() === 'annulee'): ?><span class="f-status f-status-annulee">Formation annulée</span><?php endif; ?>
                    </td>
                    <td><?= e(date('d/m/Y H\hi', $ts)) ?></td>
                    <td><span class="f-status f-status-<?= e($i->getStatut()) ?>"><?= e(InscriptionController::STATUTS[$i->getStatut()] ?? '') ?></span></td>
                    <td>
                        <?php if ($i->getSupportCours() !== null && $i->getStatut() !== 'annule'): ?>
                            <a href="index.php?action=formation_support&amp;id=<?= (int) $i->getIdFormation() ?>">PDF</a>
                        <?php else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if (AttestationService::estDisponible($i)): /* M6 : présence validée par le formateur */ ?>
                            <span class="f-attest-links">
                                <a class="btn btn-small btn-primary" href="index.php?action=formation_attestation&amp;id=<?= (int) $i->getId() ?>">Télécharger</a>
                                <a href="index.php?action=formation_attestation&amp;id=<?= (int) $i->getId() ?>&amp;voir=1" target="_blank" rel="noopener">Voir</a>
                            </span>
                        <?php elseif ($i->getStatut() === 'inscrit' && $i->isFormationPassee() && $i->getStatutFormation() !== 'annulee'): ?>
                            <span class="muted">En attente de la présence</span>
                        <?php elseif ($i->getStatut() === 'inscrit'): ?>
                            <span class="muted">Après la formation</span>
                        <?php else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                    <td>
                        <?php if ($i->getNoteAvis() !== null): ?>
                            <span class="f-stars"><?= str_repeat('★', $i->getNoteAvis()) . str_repeat('☆', 5 - $i->getNoteAvis()) ?></span>
                        <?php elseif ($i->peutDonnerAvis()): ?>
                            <form method="post" action="index.php?action=formation_avis" class="f-avis js-validate" novalidate>
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $i->getId() ?>">
                                <select name="note_avis" data-rules="required|integer|min:1|max:5" aria-label="Note de 1 à 5">
                                    <option value="">Note</option>
                                    <?php for ($n = 5; $n >= 1; $n--): ?><option value="<?= $n ?>"><?= $n ?> ★</option><?php endfor; ?>
                                </select>
                                <button type="submit" class="btn btn-small">Noter</button>
                            </form>
                        <?php elseif (!$i->isFormationPassee() && $i->getStatut() === 'inscrit'): ?>
                            <span class="muted">Après la formation</span>
                        <?php else: ?><span class="muted">—</span><?php endif; ?>
                    </td>
                    <td class="actions">
                        <?php if ($i->isAnnulable()): ?>
                            <form method="post" action="index.php?action=formation_annuler" class="inline"
                                  data-confirm="Annuler votre inscription à « <?= e($i->getTitreFormation()) ?> » ?">
                                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                <input type="hidden" name="id" value="<?= (int) $i->getIdFormation() ?>">
                                <input type="hidden" name="retour" value="mes_formations">
                                <button type="submit" class="btn btn-small btn-danger">Annuler</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/_chatbot_formations.php'; ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
