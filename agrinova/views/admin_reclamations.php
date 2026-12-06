<?php
/**
 * views/admin_reclamations.php — BACK OFFICE : statistiques + liste des réclamations
 * filtrée par état, priorité, catégorie et délai SLA (recherche, tri, pagination).
 * Attend : $stats, $result, $unreadIds, $csrfToken
 */
$title = 'Réclamations';
$active = 'm5';
$m5Tab = 'reclamations';
$subtitle = 'Module 5 · boîte de réception du support, priorités, délais (SLA) et suivi des états';
$topActions = 'Délai moyen de première réponse : <b>' . e(ReclamationController::formatDelay($stats['avgMinutes'])) . '</b>';
$query = [
    'action' => 'admin_reclamations', 'q' => $result['q'], 'statut' => $result['statut'],
    'categorie' => $result['categorie'], 'priorite' => $result['priorite'], 'sla' => $result['sla'], 'sort' => $result['sort'],
];
$maxCat = max(1, ...array_values($stats['byCategorie']));
ob_start();
require __DIR__ . '/_m5_tabs.php';
?>
<section class="kpis">
    <article class="kpi"><p>Réclamations</p><strong><?= e($stats['total']) ?></strong></article>
    <article class="kpi"><p>En cours</p><strong><?= e($stats['byStatut']['en_cours']) ?></strong></article>
    <article class="kpi"><p>Résolues</p><strong><?= e($stats['byStatut']['resolue']) ?></strong></article>
    <article class="kpi <?= $stats['horsDelai'] ? 'kpi-danger' : '' ?>"><p>Hors délai (SLA)</p><strong><?= e($stats['horsDelai']) ?></strong></article>
</section>

<div class="bo-split">
<div>
<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_reclamations">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Rechercher un sujet, un nom ou un e-mail" maxlength="100">
        <select name="statut" aria-label="Statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ReclamationController::STATUTS as $cle => $libelle): ?>
                <option value="<?= e($cle) ?>" <?= $result['statut'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="priorite" aria-label="Priorité">
            <option value="">Toutes les priorités</option>
            <?php foreach (ReclamationController::PRIORITES as $cle => $libelle): ?>
                <option value="<?= e($cle) ?>" <?= $result['priorite'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="categorie" aria-label="Catégorie">
            <option value="">Toutes les catégories</option>
            <?php foreach (ReclamationController::CATEGORIES as $cle => $libelle): ?>
                <option value="<?= e($cle) ?>" <?= $result['categorie'] === $cle ? 'selected' : '' ?>><?= e($libelle) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sla" aria-label="Délai">
            <option value="">Tous les délais</option>
            <option value="depasse" <?= $result['sla'] === 'depasse' ? 'selected' : '' ?>>Hors délai uniquement</option>
        </select>
        <select name="sort" aria-label="Tri">
            <option value="recent" <?= $result['sort'] === 'recent' ? 'selected' : '' ?>>Plus récentes</option>
            <option value="ancien" <?= $result['sort'] === 'ancien' ? 'selected' : '' ?>>Plus anciennes</option>
            <option value="priorite" <?= $result['sort'] === 'priorite' ? 'selected' : '' ?>>Urgentes d’abord</option>
            <option value="delai" <?= $result['sort'] === 'delai' ? 'selected' : '' ?>>Par date limite</option>
            <option value="statut" <?= $result['sort'] === 'statut' ? 'selected' : '' ?>>Par statut</option>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <div class="panel-title"><h2>Tickets</h2><small><?= e($result['total']) ?> réclamation(s)</small></div>
    <table class="table">
        <thead>
        <tr><th>Ticket</th><th>Catégorie</th><th>Priorité</th><th>Statut</th><th>Délai (SLA)</th><th>Déposée le</th><th class="right"></th></tr>
        </thead>
        <tbody>
        <?php if (!$result['items']): ?>
            <tr><td colspan="7" class="empty">Aucune réclamation ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['items'] as $r): $sla = ReclamationController::slaInfo($r); ?>
            <tr>
                <td>
                    <?php if (in_array($r->getId(), $unreadIds, true)): ?><span class="dot-green" title="Nouveauté non lue"></span><?php endif; ?>
                    <b><?= e($r->getSujet()) ?></b><br><small class="muted">#<?= e($r->getId()) ?> · <?= e($r->getAuteurNom()) ?> · <?= e($r->getNbReponses()) ?> message(s)</small>
                </td>
                <td><?= e(ReclamationController::categorieLabel($r->getCategorie())) ?></td>
                <td><span class="prio prio-<?= e($r->getPriorite()) ?>"><?= e(ReclamationController::prioriteLabel($r->getPriorite())) ?></span></td>
                <td class="nowrap"><span class="status status-<?= e($r->getStatut()) ?>"><?= e(ReclamationController::statutLabel($r->getStatut())) ?></span></td>
                <td><span class="sla <?= e($sla['class']) ?>"><?= e($sla['label']) ?></span></td>
                <td><?= e(dateHeureFr($r->getDateCreation(), false)) ?></td>
                <td class="actions">
                    <a class="btn btn-small" href="index.php?action=admin_reclamation_detail&amp;id=<?= e($r->getId()) ?>">Traiter</a>
                    <form method="post" action="index.php?action=admin_reclamation_delete" class="inline"
                          data-confirm="Supprimer définitivement cette réclamation et ses réponses ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                        <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                    </form>
                </td>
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
</div>
<aside class="bo-side">
    <section class="panel">
        <div class="panel-title"><h2>Par catégorie</h2></div>
        <?php foreach ($stats['byCategorie'] as $cle => $nb): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e(ReclamationController::categorieLabel($cle)) ?></span>
                <span class="bar-track"><span class="bar-fill bar-cat" style="width: <?= (int) round($nb / $maxCat * 100) ?>%"></span></span>
                <span class="bar-value"><?= e($nb) ?></span>
            </div>
        <?php endforeach; ?>
        <h3 class="sub-title">En cours, par priorité</h3>
        <p>
            <?php foreach ($stats['byPriorite'] as $cle => $nb): ?>
                <a class="prio prio-<?= e($cle) ?>" href="index.php?action=admin_reclamations&amp;statut=en_cours&amp;priorite=<?= e($cle) ?>"><?= e(ReclamationController::prioriteLabel($cle)) ?> : <?= e($nb) ?></a>
            <?php endforeach; ?>
        </p>
    </section>

    <section class="panel">
        <div class="panel-title"><h2>À traiter en priorité</h2><a href="index.php?action=admin_reclamations&amp;statut=en_cours&amp;sort=priorite">Tout voir →</a></div>
        <?php if (!$stats['pending']): ?><p class="muted">Aucune réclamation en cours.</p><?php endif; ?>
        <ul class="rank">
            <?php foreach ($stats['pending'] as $r): $sla = ReclamationController::slaInfo($r); ?>
                <li><a href="index.php?action=admin_reclamation_detail&amp;id=<?= e($r->getId()) ?>"><?= e($r->getSujet()) ?><br><small class="muted"><span class="prio prio-<?= e($r->getPriorite()) ?>"><?= e(ReclamationController::prioriteLabel($r->getPriorite())) ?></span> <?= e($r->getAuteurNom()) ?></small></a>
                    <b class="sla <?= e($sla['class']) ?>"><?= e($sla['label']) ?></b></li>
            <?php endforeach; ?>
        </ul>
    </section>
</aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
