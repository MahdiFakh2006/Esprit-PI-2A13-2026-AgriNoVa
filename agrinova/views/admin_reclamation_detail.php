<?php
/**
 * views/admin_reclamation_detail.php — BACK OFFICE : traiter une réclamation
 * (lire, répondre, changer le statut, modifier / supprimer une réponse).
 * Attend : $rec (ReclamationModel), $reponses (ReponseModel[]), $tickets (ReclamationModel[]), $errors, $old, $csrfToken
 */
$title = 'Réclamations';
$active = 'm5';
$subtitle = 'Module 5 · boîte de réception du support, réponses et suivi des statuts';
$topActions = '<a class="btn" href="index.php?action=admin_reclamations">← Toutes les réclamations</a>';
$next = ReclamationController::nextStatuts($rec->getStatut());
$isClosed = $rec->getStatut() === 'cloturee';
ob_start();
?>
<div class="inbox">
    <nav class="inbox-list" aria-label="Tickets">
        <?php foreach ($tickets as $t): ?>
            <a class="inbox-item <?= $t->getId() === $rec->getId() ? 'active' : '' ?>" href="index.php?action=admin_reclamation_detail&amp;id=<?= e($t->getId()) ?>">
                <span class="inbox-top"><b><?= e($t->getAuteurNom()) ?></b><small><?= e(date('d/m', strtotime($t->getDateCreation()) ?: time())) ?></small></span>
                <span class="inbox-subject"><?= e($t->getSujet()) ?></span>
                <span class="inbox-meta"><span class="status status-<?= e($t->getStatut()) ?>"><?= e(ReclamationController::statutLabel($t->getStatut())) ?></span><small>#<?= e($t->getId()) ?> · <?= e(ReclamationController::categorieLabel($t->getCategorie())) ?></small></span>
            </a>
        <?php endforeach; ?>
    </nav>

    <section class="inbox-conv" aria-label="Conversation">
        <header class="inbox-head">
            <div>
                <small>#<?= e($rec->getId()) ?> · <?= e(ReclamationController::categorieLabel($rec->getCategorie())) ?> · <?= e($rec->getAuteurNom()) ?> (<?= e($rec->getAuteurEmail()) ?>)</small>
                <h2><?= e($rec->getSujet()) ?></h2>
            </div>
            <?php if ($next): ?>
                <form method="post" action="index.php?action=admin_reclamation_status" class="inbox-status">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
                    <span class="status status-<?= e($rec->getStatut()) ?>"><?= e(ReclamationController::statutLabel($rec->getStatut())) ?></span>
                    <select name="statut" aria-label="Changer le statut">
                        <?php foreach ($next as $cle): ?>
                            <option value="<?= e($cle) ?>"><?= e(ReclamationController::statutLabel($cle)) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn btn-small btn-dark">Changer</button>
                </form>
            <?php else: ?>
                <span class="status status-<?= e($rec->getStatut()) ?>"><?= e(ReclamationController::statutLabel($rec->getStatut())) ?></span>
            <?php endif; ?>
        </header>

        <div class="inbox-thread">
            <article class="bubble bubble-client">
                <p class="msg-text"><?= nl2br(e($rec->getDescription())) ?></p>
                <small><?= e($rec->getAuteurNom()) ?> · <?= e(date('d/m/Y à H:i', strtotime($rec->getDateCreation()) ?: time())) ?></small>
            </article>
            <?php foreach ($reponses as $p): ?>
                <article class="bubble bubble-staff">
                    <p class="msg-text"><?= nl2br(e($p->getMessage())) ?></p>
                    <small><?= e($p->getAuteurNom()) ?> · <?= e(date('d/m/Y à H:i', strtotime($p->getDateReponse()) ?: time())) ?>
                        · <a href="index.php?action=admin_reponse_edit&amp;id=<?= e($p->getId()) ?>">Modifier</a></small>
                    <form method="post" action="index.php?action=admin_reponse_delete" class="bubble-del" data-confirm="Supprimer cette réponse ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($p->getId()) ?>">
                        <input type="hidden" name="id_reclamation" value="<?= e($rec->getId()) ?>">
                        <button type="submit" aria-label="Supprimer cette réponse">Supprimer</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>

        <footer class="inbox-reply">
            <?php if ($isClosed): ?>
                <p class="muted">Réclamation clôturée : il n’est plus possible de répondre.</p>
            <?php else: ?>
                <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
                <form method="post" action="index.php?action=admin_reclamation_reply" class="js-validate" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id_reclamation" value="<?= e($rec->getId()) ?>">
                    <div class="field">
                        <label for="message" class="sr-only">Votre réponse</label>
                        <textarea id="message" name="message" rows="3" placeholder="Écrire une réponse à l’utilisateur…" class="<?= invalid($errors, 'message') ?>"
                                  data-rules="required|minlen:<?= ReponseController::MSG_MIN ?>|maxlen:<?= ReponseController::MSG_MAX ?>"
                                  maxlength="<?= ReponseController::MSG_MAX ?>"><?= old($old, 'message') ?></textarea>
                        <?= fieldError($errors, 'message') ?>
                    </div>
                    <div class="inbox-reply-foot">
                        <small class="muted"><?= $rec->getStatut() === 'ouverte' ? 'En répondant, la réclamation passe automatiquement « en cours ».' : 'La réponse est visible dans l’espace de l’utilisateur.' ?></small>
                        <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                    </div>
                </form>
            <?php endif; ?>
        </footer>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
