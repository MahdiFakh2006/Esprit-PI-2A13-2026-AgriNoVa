<?php
/**
 * views/admin_reclamation_detail.php — BACK OFFICE : traiter une réclamation (boîte de réception) :
 * conversation avec le client, priorité, état, points, analyse IA, traduction FR/AR, évaluation, PDF.
 * Attend : $rec, $reponses, $tickets, $evaluation, $translations, $aiConfigured, $errors, $old, $csrfToken
 */
$title = 'Réclamations';
$active = 'm5';
$subtitle = 'Module 5 · boîte de réception du support, priorités, délais (SLA) et suivi des états';
$topActions = '<a class="btn" href="index.php?action=admin_reclamations">← Toutes les réclamations</a> <a class="btn" href="index.php?action=admin_reclamation_pdf&amp;id=' . (int) $rec->getId() . '">📄 PDF</a>';
$next = ReclamationController::nextStatuts($rec->getStatut());
$isResolved = $rec->isResolue();
$sla = ReclamationController::slaInfo($rec);
$origine = $rec->getLangueOrigine();
$cibleLangue = $origine === 'ar' ? 'fr' : 'ar';
$dirOf = static fn (string $l): string => $l === 'ar' ? 'rtl' : 'ltr';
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
                <p class="msg-text" dir="<?= e($dirOf($origine)) ?>"><?= nl2br(e($rec->getDescription())) ?></p>
                <small><?= e($rec->getAuteurNom()) ?> · <?= e(dateHeureFr($rec->getDateCreation())) ?> · langue : <?= e(AiService::LANGUES[$origine] ?? $origine) ?></small>
            </article>
            <?php foreach ($reponses as $p): $fromAdmin = $p->getAuteurRole() === 'admin'; ?>
                <article class="bubble <?= $fromAdmin ? 'bubble-staff' : 'bubble-client' ?>">
                    <p class="msg-text"><?= nl2br(e($p->getMessage())) ?></p>
                    <small><?= e($p->getAuteurNom()) ?> · <?= e(dateHeureFr($p->getDateReponse())) ?>
                        · <a href="index.php?action=admin_reponse_edit&amp;id=<?= e($p->getId()) ?>">Modifier</a></small>
                    <form method="post" action="index.php?action=admin_reponse_delete" class="bubble-del" data-confirm="Supprimer ce message ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($p->getId()) ?>">
                        <input type="hidden" name="id_reclamation" value="<?= e($rec->getId()) ?>">
                        <button type="submit" aria-label="Supprimer ce message">Supprimer</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </div>

        <footer class="inbox-reply">
            <?php if ($isResolved): ?>
                <p class="muted">Réclamation résolue : la conversation est terminée.</p>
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
                        <small class="muted">Le client est prévenu par notification (point vert) et par e-mail.</small>
                        <button type="submit" class="btn btn-primary">Envoyer la réponse</button>
                    </div>
                </form>
            <?php endif; ?>
        </footer>
    </section>
</div>

<div class="admin-grid">
    <section class="panel">
        <h2>Suivi de la réclamation</h2>
        <table class="info">
            <tr><th>Client</th><td><?= e($rec->getAuteurNom()) ?><br><small class="muted"><?= e($rec->getAuteurEmail()) ?></small></td></tr>
            <tr><th>Priorité</th><td><span class="prio prio-<?= e($rec->getPriorite()) ?>"><?= e(ReclamationController::prioriteLabel($rec->getPriorite())) ?></span></td></tr>
            <tr><th>Date limite (SLA)</th><td><?= e(dateHeureFr($rec->getDateLimite())) ?><br><span class="sla <?= e($sla['class']) ?>"><?= e($sla['label']) ?></span></td></tr>
            <?php if ($isResolved): ?>
                <tr><th>Résolue le</th><td><?= e(dateHeureFr($rec->getDateResolution())) ?></td></tr>
            <?php endif; ?>
            <tr><th>Points</th><td><?= $rec->getPointsAttribues() > 0 ? '<b>+' . e($rec->getPointsAttribues()) . ' points</b> attribués' : '<span class="muted">Non validée</span>' ?></td></tr>
        </table>

        <?php if (!$isResolved): ?>
            <form method="post" action="index.php?action=admin_reclamation_priority" class="status-form">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
                <label for="priorite">Priorité</label>
                <select id="priorite" name="priorite">
                    <?php foreach (ReclamationController::PRIORITES as $cle => $libelle): ?>
                        <option value="<?= e($cle) ?>" <?= $rec->getPriorite() === $cle ? 'selected' : '' ?>><?= e($libelle) ?> (délai <?= e(ReclamationController::SLA_HEURES[$cle]) ?> h)</option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-dark">Changer la priorité</button>
            </form>
        <?php endif; ?>

        <form method="post" action="index.php?action=admin_reclamation_points" class="status-form">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
            <?php if ($rec->getPointsAttribues() > 0): ?>
                <input type="hidden" name="op" value="retirer">
                <span>Réclamation validée (+<?= e($rec->getPointsAttribues()) ?> pts)</span>
                <button type="submit" class="btn btn-small btn-danger">Retirer la validation</button>
            <?php else: ?>
                <input type="hidden" name="op" value="valider">
                <span>Réclamation pertinente ?</span>
                <button type="submit" class="btn btn-primary">Valider (+<?= e(ReclamationController::POINTS[$rec->getPriorite()] ?? 10) ?> points)</button>
            <?php endif; ?>
        </form>

        <h3 class="sub-title">Satisfaction du client</h3>
        <?php if ($evaluation): ?>
            <p class="stars-static" aria-label="Note : <?= e($evaluation->getNote()) ?> sur 5"><?= e(stars($evaluation->getNote())) ?> <b><?= e($evaluation->getNote()) ?>/5</b></p>
            <?php if ($evaluation->getCommentaire() !== ''): ?><p class="msg-text">« <?= e($evaluation->getCommentaire()) ?> »</p><?php endif; ?>
            <small class="muted">Évalué le <?= e(dateHeureFr($evaluation->getDateEvaluation())) ?></small>
        <?php else: ?>
            <p class="muted">Le client n’a pas encore évalué cette réclamation.</p>
        <?php endif; ?>
    </section>

    <section class="panel">
        <h2>🤖 Intelligence artificielle</h2>
        <p class="muted"><?= $aiConfigured ? 'IA connectée (' . e(AiService::fournisseur()) . '). Si elle ne répond pas, l’analyse locale prend le relais.' : 'Mode démo : analyse locale et traduction MyMemory (mettez GEMINI_API_KEY dans config/ai_config.php pour une vraie IA).' ?></p>
        <div class="actions-row">
            <form method="post" action="index.php?action=admin_reclamation_analyse" class="inline">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
                <button type="submit" class="btn btn-primary">✨ Analyser avec l’IA</button>
            </form>
            <form method="post" action="index.php?action=admin_reclamation_translate" class="inline">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
                <input type="hidden" name="langue" value="<?= e($cibleLangue) ?>">
                <button type="submit" class="btn btn-dark">🌐 Traduire en <?= $cibleLangue === 'ar' ? 'arabe' : 'français' ?></button>
            </form>
        </div>

        <?php foreach ($translations as $lang => $tr): ?>
            <div class="translation" dir="<?= e($dirOf($lang)) ?>">
                <small class="muted">Traduction en <?= e(strtolower(AiService::LANGUES[$lang] ?? $lang)) ?> (<?= $tr['mode'] === 'ia' ? 'IA · ' . e(AiService::fournisseur()) : 'MyMemory' ?>)</small>
                <p><b><?= e($tr['sujet']) ?></b></p>
                <p class="msg-text"><?= nl2br(e($tr['description'])) ?></p>
            </div>
        <?php endforeach; ?>

        <?php if ($rec->getIaDate() !== null): ?>
            <table class="info">
                <tr><th>Résumé</th><td><?= e($rec->getIaResume()) ?></td></tr>
                <tr><th>Sentiment</th><td><span class="sentiment sentiment-<?= e($rec->getIaSentiment()) ?>"><?= e(ReclamationController::sentimentLabel($rec->getIaSentiment())) ?></span></td></tr>
                <tr><th>Priorité suggérée</th><td>
                    <span class="prio prio-<?= e($rec->getIaPriorite()) ?>"><?= e(ReclamationController::prioriteLabel((string) $rec->getIaPriorite())) ?></span>
                    <?php if (!$isResolved && $rec->getIaPriorite() !== $rec->getPriorite()): ?>
                        <form method="post" action="index.php?action=admin_reclamation_priority" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($rec->getId()) ?>">
                            <input type="hidden" name="priorite" value="<?= e($rec->getIaPriorite()) ?>">
                            <button type="submit" class="btn btn-small">Appliquer</button>
                        </form>
                    <?php endif; ?>
                </td></tr>
                <tr><th>Brouillon de réponse</th><td>
                    <p class="msg-text" dir="<?= e($dirOf($origine)) ?>"><?= nl2br(e($rec->getIaReponse())) ?></p>
                    <?php if (!$isResolved): ?>
                        <button type="button" class="btn btn-small" data-fill-target="message" data-fill-text="<?= e($rec->getIaReponse()) ?>">Utiliser comme réponse</button>
                    <?php endif; ?>
                </td></tr>
            </table>
            <small class="hint">Analyse du <?= e(dateHeureFr($rec->getIaDate())) ?> · <?= $rec->getIaMode() === 'ia' ? 'générée par l’IA' : 'analyse locale (mots-clés)' ?>. Vérifiez toujours avant d’envoyer.</small>
        <?php else: ?>
            <p class="muted">Aucune analyse pour le moment. Cliquez sur « Analyser avec l’IA ».</p>
        <?php endif; ?>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
