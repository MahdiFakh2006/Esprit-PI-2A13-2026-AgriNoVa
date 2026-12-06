<?php
/**
 * views/admin_demandes_maladie.php — BACK OFFICE : demandes d'ajout de maladie (accepter → crée la maladie, refuser, supprimer).
 * Attend : $result (demandes, total, page, pages, statut), $detail (DemandeMaladieModel|null), $nbEnAttente, $errors, $old, $csrfToken
 */
$title = 'Demandes de maladie';
$active = 'm3';
$m3Tab = 'demandes';
$subtitle = 'Module 3 · maladies proposées par les agriculteurs après un diagnostic non reconnu';
$topActions = '<a class="btn" href="index.php?action=admin_maladies">Catalogue des maladies</a>';
$query = ['action' => 'admin_demandes_maladie', 'statut' => $result['statut']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">
<?php require __DIR__ . '/_m3_tabs.php'; ?>

<nav class="bo-chips" aria-label="Statut">
    <a class="<?= $result['statut'] === '' ? 'active' : '' ?>" href="index.php?action=admin_demandes_maladie">Toutes</a>
    <?php foreach (DemandeMaladieModel::STATUTS as $code => $label): ?>
        <a class="<?= $result['statut'] === $code ? 'active' : '' ?>" href="index.php?action=admin_demandes_maladie&amp;statut=<?= e($code) ?>"><?= e($label) ?><?= $code === 'en_attente' ? ' <small>' . (int) $nbEnAttente . '</small>' : '' ?></a>
    <?php endforeach; ?>
</nav>

<div class="bo-split">
    <section class="panel">
        <div class="panel-title"><h2>Demandes</h2><small><?= (int) $result['total'] ?> demande(s)</small></div>
        <table class="table">
            <thead><tr><th>Maladie proposée</th><th>Agriculteur</th><th>Date</th><th>Statut</th><th class="right"></th></tr></thead>
            <tbody>
            <?php if (!$result['demandes']): ?>
                <tr><td colspan="5" class="empty">Aucune demande.</td></tr>
            <?php endif; ?>
            <?php foreach ($result['demandes'] as $d): $courant = $detail && $detail->getId() === $d->getId(); ?>
                <tr>
                    <td class="<?= $courant ? 'is-current' : '' ?>"><b><?= e($d->getNom()) ?></b><br><small class="muted"><?= e($d->getCulture()) ?></small></td>
                    <td><?= e($d->getNomAgriculteur()) ?></td>
                    <td class="nowrap"><?= e(date('d/m/Y', strtotime($d->getDateDemande()) ?: time())) ?></td>
                    <td><span class="badge dm-<?= e($d->getStatut()) ?>"><?= e($d->getStatutLabel()) ?></span></td>
                    <td class="right"><a class="btn btn-small <?= $courant ? 'btn-dark' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $result['page'], 'voir' => $d->getId()])) ?>">Traiter</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php if ($result['pages'] > 1): ?>
            <nav class="pagination">
                <?php for ($p = 1; $p <= $result['pages']; $p++): ?>
                    <a class="<?= $p === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $p])) ?>"><?= $p ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>

    <aside class="bo-side">
        <?php if ($detail): $d = $detail; ?>
            <section class="panel">
                <div class="panel-title"><h2><?= e($d->getNom()) ?> · <?= e($d->getCulture()) ?></h2><small>n° <?= (int) $d->getId() ?></small></div>
                <?php if ($d->getImageAnalyse()): ?>
                    <img class="an-photo" src="uploads/analyses/<?= e(rawurlencode(basename($d->getImageAnalyse()))) ?>" alt="Photo de l’analyse d’origine">
                <?php endif; ?>
                <dl class="an-info">
                    <dt>Agriculteur</dt><dd><?= e($d->getNomAgriculteur()) ?></dd>
                    <dt>Envoyée le</dt><dd><?= e(date('d/m/Y H:i', strtotime($d->getDateDemande()) ?: time())) ?></dd>
                    <dt>Couleur vue</dt><dd><?= e(MaladieController::COULEURS[$d->getCouleurSymptome() ?? ''] ?? 'Non précisée') ?></dd>
                    <dt>Statut</dt><dd><span class="badge dm-<?= e($d->getStatut()) ?>"><?= e($d->getStatutLabel()) ?></span></dd>
                </dl>
                <p class="an-treat"><small>Symptômes décrits</small><?= e($d->getSymptomes()) ?></p>

                <?php if ($d->isModifiable()): ?>
                    <form method="post" action="index.php?action=admin_demande_accepter" class="js-validate dm-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                        <h3>Accepter et ajouter au catalogue</h3>
                        <div class="field">
                            <label for="traitement">Traitement conseillé</label>
                            <textarea id="traitement" name="traitement" rows="3" class="<?= invalid($errors, 'traitement') ?>" data-rules="required|minlen:10|maxlen:1000" maxlength="1000"><?= old($old, 'traitement') ?></textarea>
                            <?= fieldError($errors, 'traitement') ?>
                        </div>
                        <div class="grid-2">
                            <div class="field">
                                <label for="couleur_symptome">Couleur</label>
                                <select id="couleur_symptome" name="couleur_symptome" class="<?= invalid($errors, 'couleur_symptome') ?>" data-rules="required">
                                    <option value="">—</option>
                                    <?php $couleurChoisie = $old['couleur_symptome'] ?? (string) $d->getCouleurSymptome(); ?>
                                    <?php foreach (MaladieController::COULEURS as $code => $label): ?>
                                        <option value="<?= e($code) ?>" <?= $couleurChoisie === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= fieldError($errors, 'couleur_symptome') ?>
                            </div>
                            <div class="field">
                                <label for="gravite">Gravité</label>
                                <select id="gravite" name="gravite" class="<?= invalid($errors, 'gravite') ?>" data-rules="required">
                                    <option value="">—</option>
                                    <?php foreach (MaladieController::GRAVITES as $code => $label): ?>
                                        <option value="<?= e($code) ?>" <?= ($old['gravite'] ?? '') === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <?= fieldError($errors, 'gravite') ?>
                            </div>
                        </div>
                        <div class="field">
                            <label for="commentaire_admin">Mot pour l’agriculteur (facultatif)</label>
                            <input type="text" id="commentaire_admin" name="commentaire_admin" maxlength="255" value="<?= old($old, 'commentaire_admin') ?>" data-rules="maxlen:255">
                            <?= fieldError($errors, 'commentaire_admin') ?>
                        </div>
                        <button type="submit" class="btn btn-primary btn-block">Accepter la demande</button>
                    </form>

                    <form method="post" action="index.php?action=admin_demande_refuser" class="js-validate dm-form" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                        <h3>Refuser</h3>
                        <div class="field">
                            <label for="motif">Motif (visible par l’agriculteur)</label>
                            <input type="text" id="motif" name="motif" maxlength="255" value="<?= old($old, 'motif') ?>" class="<?= invalid($errors, 'motif') ?>" data-rules="required|minlen:5|maxlen:255">
                            <?= fieldError($errors, 'motif') ?>
                        </div>
                        <button type="submit" class="btn btn-danger btn-block">Refuser la demande</button>
                    </form>
                <?php else: ?>
                    <div class="an-box <?= $d->getStatut() === 'acceptee' ? 'an-box-ok' : 'an-box-warn' ?>">
                        <b><?= $d->getStatut() === 'acceptee' ? 'Acceptée : la maladie est dans le catalogue' : 'Refusée' ?></b>
                        <?= e((string) $d->getCommentaireAdmin()) ?>
                    </div>
                <?php endif; ?>

                <form method="post" action="index.php?action=admin_demande_delete" data-confirm="Supprimer cette demande ?">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                    <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                    <button type="submit" class="btn btn-small btn-block">Supprimer la demande</button>
                </form>
            </section>
        <?php endif; ?>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
