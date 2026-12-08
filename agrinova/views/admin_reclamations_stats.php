<?php
/**
 * views/admin_reclamations_stats.php — BACK OFFICE : fonctionnalités avancées métier.
 *  1. statistique par tranche d'âge ; 2. délais de traitement (SLA) ; 3. classement des utilisateurs (récompenses).
 * Attend : $ageStats, $slaStats, $ranking
 */
$title = 'Statistiques avancées des réclamations';
$active = 'm5';
$subtitle = 'Module 5 · fonctionnalités avancées : âge, délais SLA, satisfaction et récompenses';
$m5Tab = 'stats';
$maxAge = max(1, ...array_column($ageStats, 'nb'));
$g = $slaStats['global'];
ob_start();
require __DIR__ . '/_m5_tabs.php';
?>
<div class="admin-grid">
    <section class="panel">
        <h2>Réclamations selon l’âge des utilisateurs</h2>
        <?php foreach ($ageStats as $t): ?>
            <div class="bar-row bar-row-wide">
                <span class="bar-label"><?= e($t['label']) ?></span>
                <span class="bar-track"><span class="bar-fill bar-cat" style="width: <?= (int) round($t['nb'] / $maxAge * 100) ?>%"></span></span>
                <span class="bar-value"><?= e($t['nb']) ?></span>
            </div>
        <?php endforeach; ?>
        <small class="hint">L’âge est calculé à partir de la date de naissance saisie (facultative) dans le formulaire de réclamation.</small>
    </section>

    <section class="panel">
        <h2>Détail par tranche d’âge</h2>
        <table class="table">
            <thead><tr><th>Tranche</th><th>Utilisateurs</th><th>Récl.</th><th>%</th><th>En cours / Résolues</th><th>Catégorie principale</th></tr></thead>
            <tbody>
            <?php foreach ($ageStats as $t): ?>
                <tr>
                    <td><?= e($t['label']) ?></td>
                    <td><?= e($t['nb_users']) ?></td>
                    <td><b><?= e($t['nb']) ?></b></td>
                    <td><?= e($t['pourcentage']) ?> %</td>
                    <td><?= e($t['en_cours']) ?> / <?= e($t['resolue']) ?></td>
                    <td><?= e($t['top_categorie'] ?? '—') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<h2 class="section-title">Délais de traitement (SLA)</h2>
<section class="kpis">
    <article class="kpi"><p>Taux de respect des délais</p><strong><?= $g['taux'] === null ? '—' : e($g['taux']) . ' %' ?></strong></article>
    <article class="kpi"><p>Résolues dans les délais</p><strong><?= e($g['resolues_ok']) ?></strong></article>
    <article class="kpi"><p>Résolues en retard</p><strong><?= e($g['resolues_tard']) ?></strong></article>
    <article class="kpi kpi-alert"><p>En cours hors délai</p><strong><?= e($g['hors_delai']) ?></strong></article>
    <article class="kpi"><p>En cours dans les délais</p><strong><?= e($g['dans_delai']) ?></strong></article>
</section>

<div class="admin-grid">
    <section class="panel">
        <h2>Délai maximum par priorité</h2>
        <table class="table">
            <thead><tr><th>Priorité</th><th>Délai max.</th><th>Taux de respect</th><th>Hors délai</th></tr></thead>
            <tbody>
            <?php foreach ($slaStats['parPriorite'] as $cle => $p): ?>
                <tr>
                    <td><span class="prio prio-<?= e($cle) ?>"><?= e(ReclamationController::prioriteLabel($cle)) ?></span></td>
                    <td><?= e($p['delai_heures']) ?> h</td>
                    <td><?= $p['taux'] === null ? '—' : e($p['taux']) . ' %' ?></td>
                    <td><?= e($p['hors_delai']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <small class="hint">Taux = traitées à temps ÷ (traitées à temps + traitées en retard + en cours hors délai).</small>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Réclamations hors délai</h2>
            <a class="btn btn-ghost" href="index.php?action=admin_reclamations&amp;sla=depasse&amp;sort=delai">Tout voir</a>
        </div>
        <table class="table">
            <thead><tr><th>Sujet</th><th>Priorité</th><th>Retard</th></tr></thead>
            <tbody>
            <?php if (!$slaStats['retards']): ?>
                <tr><td colspan="3" class="empty">Aucune réclamation hors délai 🎉</td></tr>
            <?php endif; ?>
            <?php foreach ($slaStats['retards'] as $r): ?>
                <tr>
                    <td><a href="index.php?action=admin_reclamation_detail&amp;id=<?= e($r['id_reclamation']) ?>"><?= e($r['sujet']) ?></a><br><small class="muted"><?= e($r['auteur_nom']) ?></small></td>
                    <td><span class="prio prio-<?= e($r['priorite']) ?>"><?= e(ReclamationController::prioriteLabel($r['priorite'])) ?></span></td>
                    <td><span class="sla sla-late">+ <?= e(ReclamationController::formatDelay((float) $r['retard_minutes'])) ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>

<h2 class="section-title">Récompenses : classement des utilisateurs</h2>
<section class="panel">
    <table class="table">
        <thead><tr><th>Rang</th><th>Utilisateur</th><th>Réclamations validées</th><th>Points</th><th>Niveau</th></tr></thead>
        <tbody>
        <?php if (!$ranking): ?>
            <tr><td colspan="5" class="empty">Aucun point attribué pour le moment : validez des réclamations pertinentes.</td></tr>
        <?php endif; ?>
        <?php foreach ($ranking as $row): ?>
            <tr>
                <td><b><?= e($row['rang']) ?></b></td>
                <td><?= e($row['nom']) ?></td>
                <td><?= e($row['nb']) ?></td>
                <td><b><?= e($row['points']) ?></b></td>
                <td><span class="niveau <?= e($row['niveau'][1]) ?>"><?= e($row['niveau'][0]) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
