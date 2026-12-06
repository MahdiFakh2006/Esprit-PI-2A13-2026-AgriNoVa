<?php
/**
 * views/admin_parrainages.php — BACK OFFICE M7 : arbres à valider, parrainages et revenus par région.
 * Attend : $parrainages (array), $statsRegions (array), $arbresAttente (array), $csrfToken
 */
$title = 'Parrainages';
$active = 'm7';
$subtitle = 'Module 7 · « Adopte un olivier » : arbres proposés, parrains et revenus reversés aux agriculteurs';
$topActions = '<a class="btn" href="index.php?action=admin_arbres">Tous les oliviers</a>';
$statuts = ['actif' => 'Actif', 'termine' => 'Terminé', 'annule' => 'Annulé'];
$actifs = array_filter($parrainages, fn ($p) => $p['statut'] === 'actif');
$revenus = array_sum(array_map(fn ($r) => (float) $r['total'], $statsRegions));
$maxRegion = max(1, ...array_map(fn ($r) => (float) $r['total'], $statsRegions ?: [['total' => 1]]));
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/oliviers.css') ?>">

<section class="kpis">
    <article class="kpi"><p>Parrainages actifs</p><strong><?= count($actifs) ?></strong></article>
    <article class="kpi"><p>Reversé aux agriculteurs · par an</p><strong class="kpi-small"><?= e(money($revenus)) ?></strong></article>
    <article class="kpi <?= $arbresAttente ? 'kpi-warn' : '' ?>"><p>Arbres à valider</p><strong><?= count($arbresAttente) ?></strong></article>
    <article class="kpi"><p>Régions couvertes</p><strong><?= count($statsRegions) ?></strong></article>
</section>

<?php if ($arbresAttente): ?>
    <h2 class="bo-h2">Arbres proposés par les agriculteurs</h2>
    <div class="ol-pending">
        <?php foreach ($arbresAttente as $a): ?>
            <article class="panel ol-pending-card">
                <div class="ol-pic" aria-hidden="true"><svg width="20" height="20" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"><ellipse cx="24" cy="17" rx="13" ry="10"/><path d="M24 27v15M17 42h14"/></svg></div>
                <h3>Olivier <?= e($a['variete']) ?></h3>
                <p class="muted"><?= e($a['region']) ?> · <?= (int) $a['age_ans'] ?> ans · <?= e(money($a['prix_annuel'])) ?> / an</p>
                <div class="ol-pending-actions">
                    <form method="post" action="index.php?action=admin_arbres">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="sub_action" value="statut">
                        <input type="hidden" name="id_arbre" value="<?= (int) $a['id_arbre'] ?>">
                        <input type="hidden" name="statut" value="valide">
                        <button type="submit" class="btn btn-small btn-primary btn-block">Valider</button>
                    </form>
                    <form method="post" action="index.php?action=admin_arbres">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="sub_action" value="statut">
                        <input type="hidden" name="id_arbre" value="<?= (int) $a['id_arbre'] ?>">
                        <input type="hidden" name="statut" value="refuse">
                        <button type="submit" class="btn btn-small btn-danger btn-block">Refuser</button>
                    </form>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="bo-split">
    <section class="panel">
        <div class="panel-title"><h2>Parrainages</h2><small><?= count($parrainages) ?> au total</small></div>
        <table class="table">
            <thead><tr><th>Olivier</th><th>Début</th><th>Durée écoulée</th><th>Statut</th><th class="right">Action</th></tr></thead>
            <tbody>
            <?php if (!$parrainages): ?>
                <tr><td colspan="5" class="empty">Aucun parrainage.</td></tr>
            <?php endif; ?>
            <?php foreach ($parrainages as $p):
                $mois = max(0, (int) floor((time() - strtotime($p['date_debut'])) / (30.44 * 86400)));
                $pct = (int) min(100, round($mois / max(1, (int) $p['duree_mois']) * 100)); ?>
                <tr>
                    <td><b><?= e($p['variete']) ?></b><br><small class="muted">n° <?= (int) $p['id_parrainage'] ?> · <?= e($p['region']) ?></small></td>
                    <td class="nowrap"><?= e(date('d/m/Y', strtotime($p['date_debut']))) ?></td>
                    <td class="ol-elapsed"><span><?= min($mois, (int) $p['duree_mois']) ?> / <?= (int) $p['duree_mois'] ?> mois</span><i><span style="width: <?= $pct ?>%"></span></i></td>
                    <td><span class="status status-<?= e($p['statut']) ?>"><?= e($statuts[$p['statut']] ?? $p['statut']) ?></span></td>
                    <td class="right">
                        <form method="post" action="index.php?action=admin_parrainages" class="ol-inline">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id_parrainage" value="<?= (int) $p['id_parrainage'] ?>">
                            <select name="statut" aria-label="Statut du parrainage">
                                <?php foreach ($statuts as $code => $label): ?>
                                    <option value="<?= e($code) ?>" <?= $p['statut'] === $code ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-small">OK</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <aside class="bo-side">
        <section class="panel">
            <div class="panel-title"><h2>Revenus reversés par région</h2><small>par an, parrainages actifs</small></div>
            <?php if (!$statsRegions): ?><p class="muted">Aucun parrainage actif.</p><?php endif; ?>
            <div class="ol-cols">
                <?php foreach ($statsRegions as $r): ?>
                    <div class="ol-col"><b><?= e(number_format((float) $r['total'], 0, ',', ' ')) ?></b><i style="height: <?= (int) round((float) $r['total'] / $maxRegion * 100) ?>%"></i><span><?= e($r['region']) ?></span></div>
                <?php endforeach; ?>
            </div>
        </section>
    </aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
