<?php
/**
 * views/admin_analyses.php — BACK OFFICE : toutes les analyses + statistiques.
 * Attend : $result (analyses, total, page, pages, culture, etat), $stats, $cultures, $detail, $maladieDetail, $maladiesCulture, $csrfToken
 */
$title = 'Analyses IA';
$subtitle = 'Module 3 · diagnostics envoyés par les agriculteurs et validation des résultats douteux';
$topActions = '<a class="btn" href="index.php?action=admin_maladies">Gérer les maladies</a>';
$active = 'm3';
$m3Tab = 'analyses';
$query = ['action' => 'admin_analyses', 'culture' => $result['culture'], 'etat' => $result['etat']];
$tauxSaines = $stats['total'] ? round(100 * $stats['saines'] / $stats['total']) : 0;
$maxTop = max(1, ...array_map(fn($r) => (int) $r['nb'], $stats['top'] ?: [['nb' => 1]]));
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/diagnostic.css') ?>">
<?php require __DIR__ . '/_m3_tabs.php'; ?>

<section class="kpis">
    <article class="kpi"><p>Analyses</p><strong><?= (int) $stats['total'] ?></strong></article>
    <article class="kpi"><p>Feuilles saines</p><strong><?= (int) $tauxSaines ?> %</strong></article>
    <article class="kpi"><p>Maladies détectées</p><strong><?= (int) array_sum(array_column($stats['top'], 'nb')) ?></strong></article>
    <article class="kpi kpi-warn"><p>À vérifier (confiance &lt; <?= (int) AnalyseController::SEUIL_CONFIANCE ?> %)</p><strong><?= (int) $stats['douteux'] ?></strong></article>
</section>

<div class="bo-split">
<div>
    <section class="panel">
        <div class="panel-title"><h2>Maladies les plus détectées</h2><small>nombre d’analyses</small></div>
        <?php if (!$stats['top']): ?><p class="muted">Aucune maladie détectée pour l’instant.</p><?php endif; ?>
        <?php foreach ($stats['top'] as $row): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($row['nom']) ?> <small class="muted">(<?= e($row['culture']) ?>)</small></span>
                <span class="bar-track"><span class="bar-fill diag-fill-bad" style="width: <?= (int) round($row['nb'] / $maxTop * 100) ?>%"></span></span>
                <span class="bar-value"><?= (int) $row['nb'] ?></span>
            </div>
        <?php endforeach; ?>
    </section>


<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_analyses">
        <select name="culture">
            <option value="">Toutes les cultures</option>
            <?php foreach ($cultures as $c): ?>
                <option value="<?= e($c) ?>" <?= $result['culture'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="etat">
            <option value="">Tous les résultats</option>
            <option value="malade" <?= $result['etat'] === 'malade' ? 'selected' : '' ?>>Maladie détectée</option>
            <option value="saine" <?= $result['etat'] === 'saine' ? 'selected' : '' ?>>Feuille saine</option>
            <option value="douteux" <?= $result['etat'] === 'douteux' ? 'selected' : '' ?>>Confiance faible (&lt; <?= (int) AnalyseController::SEUIL_CONFIANCE ?> %)</option>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <div class="panel-title"><h2>Analyses récentes</h2><small><?= (int) $result['total'] ?> analyse(s)</small></div>
    <table class="table">
        <thead><tr><th>Photo</th><th>Date</th><th>Agriculteur</th><th>Culture</th><th>Résultat</th><th>Atteinte</th><th>Confiance</th><th class="right"></th></tr></thead>
        <tbody>
        <?php if (!$result['analyses']): ?>
            <tr><td colspan="8" class="empty">Aucune analyse ne correspond aux filtres.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['analyses'] as $a): ?>
            <tr>
                <td><img class="diag-thumb" src="uploads/analyses/<?= e(rawurlencode(basename($a->getImage()))) ?>" alt=""></td>
                <td><?= e(date('d/m/Y H:i', strtotime($a->getDateAnalyse()) ?: time())) ?></td>
                <td><?= e($a->getNomAgriculteur()) ?></td>
                <td><?= e($a->getCulture()) ?></td>
                <td>
                    <?php if ($a->isSaine()): ?><span class="badge diag-ok">Saine</span>
                    <?php elseif ($a->isInconnue()): ?><span class="badge diag-warn">Non identifiée</span>
                    <?php else: ?><b><?= e($a->getNomMaladie()) ?></b><?php endif; ?>
                </td>
                <td><?= e(number_format((float) $a->getTauxAtteinte(), 1, ',', ' ')) ?> %</td>
                <td class="<?= (float) $a->getConfiance() < AnalyseController::SEUIL_CONFIANCE ? 'diag-low' : '' ?>"><?= e(number_format((float) $a->getConfiance(), 0)) ?> %</td>
                <td class="right"><a class="btn btn-small <?= $detail && $detail->getId() === $a->getId() ? 'btn-dark' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $result['page'], 'voir' => $a->getId()])) ?>">Détail</a></td>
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
    <?php if ($detail): $d = $detail; $conf = (float) $d->getConfiance(); ?>
        <section class="panel">
            <div class="panel-title"><h2>Détail de l’analyse</h2><small>n° <?= (int) $d->getId() ?></small></div>
            <img class="an-photo" src="uploads/analyses/<?= e(rawurlencode(basename($d->getImage()))) ?>" alt="Photo de la feuille analysée">
            <dl class="an-info">
                <dt>Agriculteur</dt><dd><?= e($d->getNomAgriculteur()) ?></dd>
                <dt>Culture</dt><dd><?= e($d->getCulture()) ?></dd>
                <dt>Résultat IA</dt><dd><?= e($d->isSaine() ? 'Feuille saine' : ($d->isInconnue() ? 'Non identifiée' : $d->getNomMaladie())) ?></dd>
                <dt>Confiance</dt><dd><?= e(number_format($conf, 0)) ?> %</dd>
                <dt>Feuille atteinte</dt><dd><?= e(number_format((float) $d->getTauxAtteinte(), 1, ',', ' ')) ?> %</dd>
                <dt>Date</dt><dd><?= e(date('d/m/Y H:i', strtotime($d->getDateAnalyse()) ?: time())) ?></dd>
            </dl>
            <?php if ($conf < AnalyseController::SEUIL_CONFIANCE): ?>
                <div class="an-box an-box-warn"><b>Confiance faible : vérification par un expert</b>L’agriculteur est invité à contacter le support (M5) pour confirmer le diagnostic.</div>
            <?php else: ?>
                <div class="an-box an-box-ok"><b>Résultat fiable</b>L’agriculteur a reçu le traitement conseillé.</div>
            <?php endif; ?>
            <?php if ($maladieDetail): ?>
                <p class="an-treat"><small>Traitement conseillé</small><?= e($maladieDetail->getTraitement()) ?></p>
            <?php endif; ?>
            <form method="post" action="index.php?action=admin_analyse_ia" class="js-ia-form an-edit">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                <button type="submit" class="btn btn-small btn-dark btn-block btn-ia">🤖 Analyser avec l’IA</button>
            </form>
            <form method="post" action="index.php?action=admin_analyse_corriger" class="js-validate an-edit" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                <div class="field">
                    <label for="id_maladie">Corriger le diagnostic (expert)</label>
                    <?php if ($maladiesCulture): ?>
                        <select id="id_maladie" name="id_maladie" data-rules="required">
                            <option value="">— Choisir la bonne maladie —</option>
                            <?php foreach ($maladiesCulture as $m): ?>
                                <option value="<?= (int) $m['id_maladie'] ?>" <?= (int) $m['id_maladie'] === $d->getIdMaladie() ? 'selected' : '' ?>><?= e($m['nom']) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error"></small>
                    <?php else: ?>
                        <p class="muted"><small>Aucune maladie connue pour « <?= e($d->getCulture()) ?> » : ajoutez-la dans « Gérer les maladies ».</small></p>
                    <?php endif; ?>
                </div>
                <?php if ($maladiesCulture): ?>
                    <button type="submit" class="btn btn-small btn-dark btn-block">Valider la correction</button>
                <?php endif; ?>
            </form>
            <form method="post" action="index.php?action=admin_analyse_delete" data-confirm="Supprimer cette analyse ?">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <input type="hidden" name="id" value="<?= (int) $d->getId() ?>">
                <button type="submit" class="btn btn-small btn-danger btn-block">Supprimer l’analyse</button>
            </form>
        </section>
    <?php endif; ?>
    <section class="panel">
        <div class="panel-title"><h2>Analyses par culture</h2></div>
        <?php if (!$stats['parCulture']): ?><p class="muted">Aucune analyse pour l’instant.</p><?php endif; ?>
        <?php foreach ($stats['parCulture'] as $row): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($row['culture'] ?: '—') ?></span>
                <span class="bar-track"><span class="bar-fill diag-fill-ok" style="width: <?= (int) round($row['nb'] / max(1, $stats['total']) * 100) ?>%"></span></span>
                <span class="bar-value"><?= (int) $row['nb'] ?></span>
            </div>
        <?php endforeach; ?>
    </section>
</aside>
</div>
<script src="<?= asset('assets/js/ia-bouton.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
