<?php
/**
 * views/reclamation_detail.php — FRONT OFFICE : détail d'une de mes réclamations,
 * messagerie avec le support, évaluation de satisfaction et téléchargement PDF.
 * Attend : $rec, $reponses, $evaluation, $errors, $old, $evalErrors, $evalOld, $csrfToken
 */
$title = 'Réclamation #' . $rec->getId();
$isResolved = $rec->isResolue();
$canRate = $rec->getNbReponsesAdmin() >= 1;
$noteActuelle = (string) ($evalOld['note'] ?? ($evaluation ? $evaluation->getNote() : ''));
$comActuel = (string) ($evalOld['commentaire'] ?? ($evaluation ? $evaluation->getCommentaire() : ''));
ob_start();
?>
<section class="hero">
    <p><a href="index.php?action=mes_reclamations">← Mes réclamations</a></p>
    <h1><?= e($rec->getSujet()) ?></h1>
    <p>
        <span class="status status-<?= e($rec->getStatut()) ?>"><?= e(ReclamationController::statutLabel($rec->getStatut())) ?></span>
        <span class="muted"> · <?= e(ReclamationController::categorieLabel($rec->getCategorie())) ?> · déposée le <?= e(dateHeureFr($rec->getDateCreation())) ?></span>
    </p>
    <p><a class="btn btn-dark" href="index.php?action=reclamation_pdf&amp;id=<?= e($rec->getId()) ?>">📄 Télécharger ma réclamation en PDF</a></p>
</section>

<section class="panel">
    <div class="panel-head">
        <h2>Ma demande</h2>
        <?php if (ReclamationController::isEditable($rec)): ?>
            <span class="actions">
                <a class="btn btn-small" href="index.php?action=reclamation_edit&amp;id=<?= e($rec->getId()) ?>">Modifier</a>
                <form method="post" action="index.php?action=reclamation_delete" class="inline"
                      data-confirm="Supprimer définitivement cette réclamation ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
                    <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                </form>
            </span>
        <?php endif; ?>
    </div>
    <p class="msg-text" dir="<?= $rec->getLangueOrigine() === 'ar' ? 'rtl' : 'ltr' ?>"><?= nl2br(e($rec->getDescription())) ?></p>
</section>

<section class="panel">
    <h2>Messagerie avec le support (<?= count($reponses) ?>)</h2>
    <?php if (!$reponses): ?>
        <p class="muted">Aucune réponse pour le moment. Vous serez notifié (point vert) et prévenu par e-mail dès que l’équipe AgriNoVa aura répondu.</p>
    <?php endif; ?>
    <div class="thread">
        <?php foreach ($reponses as $p): $fromAdmin = $p->getAuteurRole() === 'admin'; ?>
            <article class="msg <?= $fromAdmin ? 'msg-staff' : 'msg-client' ?>">
                <header>
                    <b><?= $fromAdmin ? e($p->getAuteurNom()) : 'Moi' ?></b>
                    <?php if ($fromAdmin): ?><span class="badge badge-admin">Support</span><?php endif; ?>
                    <small class="muted"><?= e(dateHeureFr($p->getDateReponse())) ?></small>
                </header>
                <p class="msg-text"><?= nl2br(e($p->getMessage())) ?></p>
            </article>
        <?php endforeach; ?>
    </div>

    <?php if ($isResolved): ?>
        <p class="muted">Cette réclamation est résolue. Pour un nouveau problème, <a href="index.php?action=reclamation_new">déposez une nouvelle réclamation</a>.</p>
    <?php else: ?>
        <?php if (!empty($errors['global'])): ?><div class="alert alert-error"><?= e($errors['global']) ?></div><?php endif; ?>
        <form method="post" action="index.php?action=reclamation_message" class="js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_reclamation" value="<?= e($rec->getId()) ?>">
            <div class="field">
                <label for="message">Écrire au support</label>
                <textarea id="message" name="message" rows="4" class="<?= invalid($errors, 'message') ?>"
                          data-rules="required|minlen:<?= ReponseController::MSG_MIN ?>|maxlen:<?= ReponseController::MSG_MAX ?>"
                          maxlength="<?= ReponseController::MSG_MAX ?>"><?= old($old, 'message') ?></textarea>
                <?= fieldError($errors, 'message') ?>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Envoyer le message</button>
            </div>
        </form>
    <?php endif; ?>
</section>

<section class="panel">
    <h2>Votre avis sur le traitement</h2>
    <?php if (!$canRate): ?>
        <p class="muted">Vous pourrez noter le support (1 à 5 étoiles) dès que l’administrateur aura répondu.</p>
    <?php else: ?>
        <?php if (!empty($evalErrors['global'])): ?><div class="alert alert-error"><?= e($evalErrors['global']) ?></div><?php endif; ?>
        <form method="post" action="index.php?action=evaluation_save" class="js-validate js-rating" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_reclamation" value="<?= e($rec->getId()) ?>">
            <div class="field">
                <span class="label-like">Votre note</span>
                <div class="stars" role="radiogroup" aria-label="Note de 1 à 5 étoiles">
                    <?php for ($v = 5; $v >= 1; $v--): ?>
                        <input type="radio" id="note<?= $v ?>" name="note" value="<?= $v ?>" <?= $noteActuelle === (string) $v ? 'checked' : '' ?>>
                        <label for="note<?= $v ?>" title="<?= $v ?> étoile(s)">★</label>
                    <?php endfor; ?>
                </div>
                <small class="field-error" data-for="note"><?= e($evalErrors['note'] ?? '') ?></small>
            </div>
            <div class="field">
                <label for="commentaire">Commentaire <small class="muted">(facultatif)</small></label>
                <textarea id="commentaire" name="commentaire" rows="3" class="<?= invalid($evalErrors, 'commentaire') ?>"
                          data-rules="minlen:<?= EvaluationController::COMMENT_MIN ?>|maxlen:<?= EvaluationController::COMMENT_MAX ?>"
                          maxlength="<?= EvaluationController::COMMENT_MAX ?>"><?= e($comActuel) ?></textarea>
                <?= fieldError($evalErrors, 'commentaire') ?>
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary"><?= $evaluation ? 'Modifier mon évaluation' : 'Envoyer mon évaluation' ?></button>
            </div>
        </form>
        <?php if ($evaluation): ?>
            <form method="post" action="index.php?action=evaluation_delete" class="inline" data-confirm="Supprimer votre évaluation ?">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id_reclamation" value="<?= e($rec->getId()) ?>">
                <button type="submit" class="btn btn-small btn-danger">Supprimer mon évaluation</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
