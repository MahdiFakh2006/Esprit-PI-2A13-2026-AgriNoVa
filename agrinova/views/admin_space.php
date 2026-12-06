<?php
/**
 * views/admin_space.php — tableau de bord du BACK OFFICE : vue d'ensemble des 7 modules.
 * Attend : $stats (M1 : total, byRole, blocked, latest), $kpi, $activite, $aTraiter, $etatModules, $recents
 * Le graphique est dessiné en SVG côté serveur (aucun JavaScript : la CSP l'interdit en ligne).
 */
$title = 'Tableau de bord';
$active = 'dashboard';
$max = max(1, ...array_values($stats['byRole']));
$jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
$moisNoms = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$aujourdhui = $jours[(int) date('w')] . ' ' . date('j') . ' ' . $moisNoms[(int) date('n')] . ' ' . date('Y');
$fmt = static fn(?float $v, int $dec = 0): string => $v === null ? '—' : number_format($v, $dec, ',', ' ');

// ---- Graphique d'activité : 3 courbes dans un repère 640 × 220 ----
$series = [
    'commandes'    => ['Commandes (M2)', '#0F5132'],
    'analyses'     => ['Analyses IA (M3)', '#3FB68B'],
    'inscriptions' => ['Inscriptions aux formations (M6)', '#9B5DB5'],
];
$n = count($activite['labels']);
$maxY = max(4, ...array_merge(...array_values($activite['series'])));
$maxY = (int) (ceil($maxY * 1.1 / 4) * 4);          // multiple de 4 : graduations entières et régulières
$x = static fn(int $i): float => $n > 1 ? round(56 + $i * 548 / ($n - 1), 1) : 330.0;
$y = static fn(int $v): float => round(196 - $v / $maxY * 176, 1);
ob_start();
?>
<p class="muted dash-sub">Vue d’ensemble des 7 modules · <?= e($aujourdhui) ?></p>

<section class="kpis">
    <article class="kpi"><p>Comptes actifs · M1</p><strong><?= e($fmt($kpi['utilisateurs'])) ?></strong></article>
    <article class="kpi"><p>Ventes · M2</p><strong><?= e($fmt($kpi['ventes'])) ?><small> DT</small></strong>
        <span class="kpi-foot"><?= e($fmt($kpi['commandes'])) ?> commande(s)</span></article>
    <article class="kpi"><p>Analyses IA · M3</p><strong><?= e($fmt($kpi['analyses'])) ?></strong>
        <span class="kpi-foot">confiance moyenne <?= e($fmt($kpi['confiance'])) ?> %</span></article>
    <article class="kpi"><p>Inscriptions · M6</p><strong><?= e($fmt($kpi['inscriptions'])) ?></strong></article>
    <article class="kpi"><p>Parrainages actifs · M7</p><strong><?= e($fmt($kpi['parrainages'])) ?></strong>
        <span class="kpi-foot"><?= e($fmt($kpi['revenus'])) ?> DT reversés</span></article>
</section>

<div class="dash-grid">
    <section class="panel">
        <div class="panel-head">
            <div>
                <h2>Activité de la plateforme</h2>
                <p class="muted dash-sub"><?= e($activite['libelle']) ?></p>
            </div>
            <nav class="dash-periodes" aria-label="Période">
                <?php foreach (DashboardController::PERIODES as $code => [$lib]): ?>
                    <a href="index.php?action=admin&amp;periode=<?= e($code) ?>" class="<?= $activite['periode'] === $code ? 'active' : '' ?>"
                       <?= $activite['periode'] === $code ? 'aria-current="true"' : '' ?>><?= e($code === '12m' ? '12 mois' : str_replace('j', ' jours', $code)) ?></a>
                <?php endforeach; ?>
            </nav>
        </div>
        <svg class="dash-chart" viewBox="0 0 640 230" role="img"
             aria-label="Activité : <?= e(implode(', ', array_map(fn($k) => $series[$k][0] . ' ' . array_sum($activite['series'][$k]), array_keys($series)))) ?>">
            <?php for ($g = 0; $g <= 4; $g++): $gy = round(20 + $g * 44, 1); ?>
                <line x1="40" x2="630" y1="<?= $gy ?>" y2="<?= $gy ?>" class="grid"/>
                <text x="32" y="<?= $gy + 4 ?>" class="axis" text-anchor="end"><?= intdiv($maxY * (4 - $g), 4) ?></text>
            <?php endfor; ?>
            <?php foreach ($activite['labels'] as $i => $lab): ?>
                <text x="<?= $x($i) ?>" y="222" class="axis" text-anchor="middle"><?= e($lab) ?></text>
            <?php endforeach; ?>
            <?php foreach ($series as $cle => [$nom, $couleur]): $pts = []; foreach ($activite['series'][$cle] as $i => $v) { $pts[] = $x($i) . ',' . $y($v); } ?>
                <polyline points="<?= implode(' ', $pts) ?>" fill="none" stroke="<?= $couleur ?>" stroke-width="2.5" stroke-linejoin="round" stroke-linecap="round" class="dash-line"/>
                <?php foreach ($activite['series'][$cle] as $i => $v): ?>
                    <circle cx="<?= $x($i) ?>" cy="<?= $y($v) ?>" r="3.5" fill="#fff" stroke="<?= $couleur ?>" stroke-width="2"><title><?= e($nom . ' · ' . $activite['labels'][$i] . ' : ' . $v) ?></title></circle>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </svg>
        <ul class="dash-legend">
            <?php foreach ($series as $cle => [$nom, $couleur]): ?>
                <li><span style="background: <?= $couleur ?>"></span><?= e($nom) ?> · <b><?= array_sum($activite['series'][$cle]) ?></b></li>
            <?php endforeach; ?>
        </ul>
    </section>

    <section class="panel">
        <h2>À traiter aujourd’hui</h2>
        <ul class="dash-todo">
            <?php foreach ($aTraiter as $t): ?>
                <li>
                    <a href="index.php?action=<?= e($t['action']) ?>" class="<?= $t['nb'] > 0 ? 'has' : '' ?>">
                        <b><?= e($t['nb']) ?></b>
                        <span><?= e($t['titre']) ?><small><?= e($t['detail']) ?></small></span>
                        <span aria-hidden="true">→</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<div class="dash-grid">
    <section class="panel">
        <h2>État des modules</h2>
        <table class="table">
            <thead><tr><th>Module</th><th>Indicateur clé</th><th>Responsable</th><th class="right"></th></tr></thead>
            <tbody>
            <?php foreach ($etatModules as [$code, $nom, $indicateur, $lien]): ?>
                <tr>
                    <td><span class="card-code"><?= e($code) ?></span> <b><?= e($nom) ?></b></td>
                    <td><?= e($indicateur) ?></td>
                    <td class="muted"><?= e(DashboardController::RESPONSABLES[$code]) ?></td>
                    <td class="actions"><?php if ($lien): ?><a class="btn btn-small" href="index.php?action=<?= e($lien) ?>">Ouvrir</a><?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section class="panel">
        <h2>Activité récente</h2>
        <?php if (!$recents): ?><p class="muted">Aucune activité pour l’instant.</p><?php endif; ?>
        <ul class="dash-feed">
            <?php foreach ($recents as $r): ?>
                <li>
                    <span class="card-code"><?= e($r['module']) ?></span>
                    <p><b><?= e($r['qui']) ?></b> <?= e($r['quoi']) ?><small><?= e(date('d/m/Y', strtotime($r['quand']) ?: time())) ?></small></p>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>

<div class="admin-grid">
    <section class="panel">
        <h2>Utilisateurs par rôle</h2>
        <?php foreach ($stats['byRole'] as $role => $nb): ?>
            <div class="bar-row">
                <span class="bar-label"><?= e(roleLabel($role)) ?></span>
                <span class="bar-track"><span class="bar-fill bar-<?= e($role) ?>" style="width: <?= (int) round($nb / $max * 100) ?>%"></span></span>
                <span class="bar-value"><?= e($nb) ?></span>
            </div>
        <?php endforeach; ?>
        <p class="muted">Comptes bloqués : <b><?= e($stats['blocked']) ?></b></p>
    </section>

    <section class="panel">
        <div class="panel-head">
            <h2>Derniers inscrits</h2>
            <a class="btn btn-ghost btn-small" href="index.php?action=admin_users">Tout voir</a>
        </div>
        <table class="table">
            <thead><tr><th>Nom</th><th>Rôle</th><th>Inscription</th></tr></thead>
            <tbody>
            <?php foreach ($stats['latest'] as $u): ?>
                <tr>
                    <td><?= e($u->getNomComplet()) ?><br><small class="muted"><?= e($u->getEmail()) ?></small></td>
                    <td><span class="badge badge-<?= e($u->getRole()) ?>"><?= e(roleLabel($u->getRole())) ?></span></td>
                    <td><?= e(date('d/m/Y', strtotime($u->getDateCreation()) ?: time())) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
