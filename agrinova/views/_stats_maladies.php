<?php
/**
 * views/_stats_maladies.php — contenu commun des statistiques des maladies probables (M3, métier avancé).
 * Inclus par admin_stats_maladies.php (Back Office) et stats_maladies.php (Front Office).
 * Attend : $tb (tableauDeBord), $f (periode, culture), $culturesListe, $smAction (action de la page),
 *          $smPerso (bool : statistiques personnelles de l'agriculteur)
 */
$moisCourts = ['', 'janv.', 'févr.', 'mars', 'avr.', 'mai', 'juin', 'juil.', 'août', 'sept.', 'oct.', 'nov.', 'déc.'];
$k = $tb['kpis'];
$fmt = static fn (?float $n): string => $n === null ? '—' : number_format($n, 1, ',', ' ') . ' %';
$badgeTendance = static function (array $t): string {
    return match ($t['sens']) {
        'nouveau' => '<span class="sm-tend sm-tend-new">Nouveau</span>',
        'hausse'  => '<span class="sm-tend sm-tend-up">▲ +' . (int) $t['pct'] . ' %</span>',
        'baisse'  => '<span class="sm-tend sm-tend-down">▼ ' . (int) $t['pct'] . ' %</span>',
        'stable'  => '<span class="sm-tend">= stable</span>',
        default   => '<span class="sm-tend muted">—</span>',
    };
};
?>
<form method="get" action="index.php" class="filters sm-filtres">
    <input type="hidden" name="action" value="<?= e($smAction) ?>">
    <label for="sm-periode" class="sr-only">Période</label>
    <select id="sm-periode" name="periode">
        <?php foreach (StatistiqueMaladieController::PERIODES as $jours => $libelle): ?>
            <option value="<?= (int) $jours ?>" <?= $f['periode'] === $jours ? 'selected' : '' ?>><?= e($libelle) ?></option>
        <?php endforeach; ?>
    </select>
    <label for="sm-culture" class="sr-only">Culture</label>
    <select id="sm-culture" name="culture">
        <option value="">Toutes les cultures</option>
        <?php foreach ($culturesListe as $c): ?>
            <option value="<?= e($c) ?>" <?= $f['culture'] === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-dark">Afficher</button>
</form>

<section class="kpis">
    <article class="kpi"><p><?= $smPerso ? 'Vos analyses' : 'Analyses' ?></p><strong><?= (int) $k['total'] ?></strong></article>
    <article class="kpi"><p>Maladie probable détectée</p><strong><?= (int) $k['taux_malades'] ?> %</strong></article>
    <article class="kpi"><p>Confiance moyenne</p><strong><?= e($fmt($k['confiance'])) ?></strong></article>
    <article class="kpi"><p>Atteinte moyenne des feuilles malades</p><strong><?= e($fmt($k['atteinte'])) ?></strong></article>
    <article class="kpi <?= $k['graves'] ? 'kpi-warn' : '' ?>"><p>Cas de gravité élevée</p><strong><?= (int) $k['graves'] ?></strong></article>
</section>

<?php if ($tb['alertes']): ?>
    <section class="sm-alertes" aria-label="Alertes">
        <?php foreach ($tb['alertes'] as $a): ?>
            <article class="sm-alerte sm-alerte-<?= e($a['niveau']) ?>">
                <b><?= e($a['titre']) ?></b>
                <p><?= e($a['texte']) ?></p>
                <?php if ($a['conseil'] !== ''): ?><p class="sm-conseil">Conseil : <?= e($a['conseil']) ?></p><?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<section class="panel">
    <div class="panel-title">
        <h2>Classement des maladies probables</h2>
        <small>tendance : 30 derniers jours comparés aux 30 jours d’avant</small>
    </div>
    <?php if (!$tb['classement']): ?>
        <p class="empty">Aucune maladie détectée sur cette période<?= $f['culture'] !== '' ? ' pour ' . e($f['culture']) : '' ?>.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table sm-table">
                <thead><tr>
                    <th>#</th><th>Maladie</th><th>Gravité</th><th class="right">Cas</th><th>Part des cas</th>
                    <th class="right">Confiance moy.</th><th class="right">Atteinte moy.</th><th>Tendance</th><th>Dernière détection</th>
                </tr></thead>
                <tbody>
                <?php foreach ($tb['classement'] as $i => $m): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><b><?= e($m['nom']) ?></b><br><small class="muted"><?= e($m['culture']) ?></small></td>
                        <td><span class="sm-grav sm-grav-<?= e($m['gravite']) ?>"><?= e(StatistiqueMaladieController::GRAVITES[$m['gravite']] ?? $m['gravite']) ?></span></td>
                        <td class="right"><b><?= (int) $m['nb'] ?></b></td>
                        <td><span class="sm-part"><span class="bar-track"><span class="bar-fill diag-fill-bad" style="width: <?= (int) $m['part'] ?>%"></span></span><small><?= (int) $m['part'] ?> %</small></span></td>
                        <td class="right"><?= e($fmt($m['confiance'])) ?></td>
                        <td class="right"><?= e($fmt($m['atteinte'])) ?></td>
                        <td><?= $badgeTendance($m['tendance']) ?></td>
                        <td><?= e(dateFr($m['derniere'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="sm-grille">
    <section class="panel">
        <div class="panel-title"><h2>Évolution sur 6 mois</h2><small>analyses par mois</small></div>
        <?php
        $maxMois = max(1, ...array_map(static fn ($m) => $m['saines'] + $m['malades'], array_values($tb['evolution'])));
        $largeur = 520; $hauteur = 200; $pas = $largeur / 6; $barre = $pas * 0.5;
        ?>
        <svg class="sm-chart" viewBox="0 0 <?= $largeur ?> <?= $hauteur + 40 ?>" role="img"
             aria-label="Nombre d’analyses saines et malades pour chacun des 6 derniers mois">
            <?php foreach ([0, 0.5, 1] as $g): $y = $hauteur - $g * $hauteur; ?>
                <line x1="0" x2="<?= $largeur ?>" y1="<?= $y ?>" y2="<?= $y ?>" class="sm-grid"/>
            <?php endforeach; ?>
            <?php $i = 0; foreach ($tb['evolution'] as $cle => $m):
                $x = $i * $pas + ($pas - $barre) / 2;
                $hM = $m['malades'] / $maxMois * $hauteur;
                $hS = $m['saines'] / $maxMois * $hauteur;
                $total = $m['saines'] + $m['malades']; ?>
                <g>
                    <title><?= e($moisCourts[(int) substr($cle, 5, 2)] . ' ' . substr($cle, 0, 4) . ' : ' . $m['malades'] . ' malade(s), ' . $m['saines'] . ' saine(s)') ?></title>
                    <rect x="<?= round($x, 1) ?>" y="<?= round($hauteur - $hM - $hS, 1) ?>" width="<?= round($barre, 1) ?>" height="<?= round($hS, 1) ?>" class="sm-saine" rx="3"/>
                    <rect x="<?= round($x, 1) ?>" y="<?= round($hauteur - $hM, 1) ?>" width="<?= round($barre, 1) ?>" height="<?= round($hM, 1) ?>" class="sm-malade" rx="3"/>
                    <?php if ($total): ?><text x="<?= round($x + $barre / 2, 1) ?>" y="<?= round($hauteur - $hM - $hS - 6, 1) ?>" class="sm-val"><?= $total ?></text><?php endif; ?>
                    <text x="<?= round($x + $barre / 2, 1) ?>" y="<?= $hauteur + 22 ?>" class="sm-mois"><?= e($moisCourts[(int) substr($cle, 5, 2)]) ?></text>
                </g>
            <?php $i++; endforeach; ?>
        </svg>
        <p class="sm-legende"><span class="l-malade">Maladie probable</span><span class="l-saine">Saine ou non reconnue</span></p>
    </section>

    <section class="panel">
        <div class="panel-title"><h2>Risque par culture</h2><small>part des cas malades × gravité</small></div>
        <?php if (!$tb['risques']): ?><p class="muted">Aucune analyse sur cette période.</p><?php endif; ?>
        <?php foreach ($tb['risques'] as $r): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($r['culture']) ?> <small class="muted">(<?= (int) $r['malades'] ?>/<?= (int) $r['total'] ?>)</small></span>
                <span class="bar-track"><span class="bar-fill sm-risque-<?= e($r['niveau']) ?>" style="width: <?= max(2, (int) $r['indice']) ?>%"></span></span>
                <span class="bar-value"><?= (int) $r['indice'] ?></span>
            </div>
        <?php endforeach; ?>
        <p class="muted sm-note">Indice sur 100 : élevé à partir de 50, moyen à partir de 25.</p>

        <div class="panel-title sm-sous-titre"><h2>Niveau d’atteinte des feuilles malades</h2></div>
        <?php $maxT = max(1, ...array_values($tb['tranches'])); ?>
        <?php foreach ($tb['tranches'] as $libelle => $nb): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e($libelle) ?></span>
                <span class="bar-track"><span class="bar-fill diag-fill-warn" style="width: <?= (int) round($nb / $maxT * 100) ?>%"></span></span>
                <span class="bar-value"><?= (int) $nb ?></span>
            </div>
        <?php endforeach; ?>
    </section>
</div>

<?php if (count($tb['croise']) > 0): $toutesMaladies = array_unique(array_merge(...array_map('array_keys', array_values($tb['croise'])))); ?>
    <section class="panel">
        <div class="panel-title"><h2>Cas par culture et par maladie</h2><small>tableau croisé</small></div>
        <div class="table-wrap">
            <table class="table sm-croise">
                <thead><tr><th>Culture</th><?php foreach ($toutesMaladies as $nom): ?><th><?= e($nom) ?></th><?php endforeach; ?><th>Total</th></tr></thead>
                <tbody>
                <?php foreach ($tb['croise'] as $culture => $cas): ?>
                    <tr>
                        <td><b><?= e($culture) ?></b></td>
                        <?php foreach ($toutesMaladies as $nom): $n = $cas[$nom] ?? 0; ?>
                            <td class="<?= $n ? 'sm-cellule' : 'muted' ?>"><?= $n ?: '·' ?></td>
                        <?php endforeach; ?>
                        <td><b><?= array_sum($cas) ?></b></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>
