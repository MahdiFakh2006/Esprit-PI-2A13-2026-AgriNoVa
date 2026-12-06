<?php
/**
 * views/admin_reservations.php — BACK OFFICE : supervision de toutes les réservations (jointure equipement ⨝ utilisateur).
 * Attend : $result (reservations, total, page, pages, q, statut), $stats, $parc (stats du parc), $planning, $moisDebut, $moisFin, $csrfToken
 */
$title = 'Locations';
$active = 'reservations';
$subtitle = 'Module 4 · planning des équipements et demandes de réservation';
$topActions = '<a class="btn btn-primary" href="index.php?action=admin_equipement_create">+ Ajouter un équipement</a>';
$moisNoms = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$nbJoursMois = (int) date('t', strtotime($moisDebut));
$tauxMoyen = $parc['occupation'] ? (int) round(array_sum(array_column($parc['occupation'], 'taux')) / count($parc['occupation'])) : 0;
$revenuMois = 0.0;
$lignes = [];
foreach ($planning as $r) {
    $lignes[$r->getEquipementNom()][] = $r;
    if ($r->getStatut() !== 'en_attente') {
        $revenuMois += $r->getMontant();
    }
}
$query = ['action' => 'admin_reservations', 'q' => $result['q'], 'statut' => $result['statut']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<section class="kpis">
    <article class="kpi"><p>Taux d’occupation · <?= (int) $parc['fenetre'] ?> derniers jours</p><strong><?= e($tauxMoyen) ?> %</strong></article>
    <article class="kpi"><p>Revenu prévu · <?= e($moisNoms[(int) date('n')]) ?></p><strong class="kpi-small"><?= e(money($revenuMois)) ?></strong></article>
    <article class="kpi <?= $stats['en_attente'] ? 'kpi-warn' : '' ?>"><p>Demandes en attente</p><strong><?= e($stats['en_attente']) ?></strong></article>
    <article class="kpi"><p>Chiffre d’affaires total</p><strong class="kpi-small"><?= e(money($stats['ca'])) ?></strong></article>
</section>

<section class="panel pl">
    <div class="panel-title">
        <h2>Planning · <?= e($moisNoms[(int) date('n')] . ' ' . date('Y')) ?></h2>
        <span class="pl-legend"><i class="pl-acceptee"></i>Acceptée <i class="pl-terminee"></i>Terminée <i class="pl-en_attente"></i>En attente</span>
    </div>
    <?php if (!$lignes): ?>
        <p class="muted">Aucune réservation ce mois-ci.</p>
    <?php else: ?>
        <div class="pl-grid" style="--jours: <?= $nbJoursMois ?>">
            <span class="pl-name"></span>
            <?php for ($j = 1; $j <= $nbJoursMois; $j++): ?>
                <span class="pl-day <?= (int) date('j') === $j ? 'pl-today' : '' ?>"><?= $j ?></span>
            <?php endfor; ?>
            <?php foreach ($lignes as $nom => $resas): ?>
                <span class="pl-name"><?= e($nom) ?></span>
                <span class="pl-track">
                    <?php foreach ($resas as $r):
                        $d = max(1, (int) date('j', strtotime(max($r->getDateDebut(), $moisDebut))));
                        $f = min($nbJoursMois, (int) date('j', strtotime(min($r->getDateFin(), $moisFin)))); ?>
                        <span class="pl-bar pl-<?= e($r->getStatut()) ?>" style="grid-column: <?= $d ?> / <?= $f + 1 ?>" title="<?= e($r->getAgriculteurNom() . ' · ' . dateFr($r->getDateDebut()) . ' → ' . dateFr($r->getDateFin())) ?>"><?= e($r->getAgriculteurNom()) ?></span>
                    <?php endforeach; ?>
                </span>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<div class="bo-split">
<div>
<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_reservations">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Équipement ou agriculteur" maxlength="100">
        <select name="statut">
            <option value="">Tous les statuts</option>
            <?php foreach (ReservationController::STATUTS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $result['statut'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <div class="panel-title"><h2>Demandes de réservation</h2><small><?= e($result['total']) ?> réservation(s) · <?= e($stats['en_attente']) ?> en attente</small></div>
    <table class="table l-table">
        <thead><tr><th>Équipement</th><th>Agriculteur</th><th>Période</th><th>Montant</th><th>Statut</th><th class="right"></th></tr></thead>
        <tbody>
        <?php if (!$result['reservations']): ?>
            <tr><td colspan="6" class="empty">Aucune réservation ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['reservations'] as $r): ?>
            <tr>
                <td><b><?= e($r->getEquipementNom()) ?></b><br><small class="muted">n° <?= e($r->getId()) ?> · <?= e($r->getEquipementType()) ?></small></td>
                <td><?= e($r->getAgriculteurNom()) ?></td>
                <td class="nowrap"><?= e(date('d/m', strtotime($r->getDateDebut()))) ?> → <?= e(dateFr($r->getDateFin())) ?><br><small class="muted"><?= e($r->getNbJours()) ?> jour(s)</small></td>
                <td class="nowrap"><?= e(money($r->getMontant())) ?></td>
                <td><?= reservationBadge($r->getStatut()) ?></td>
                <td class="right">
                    <?php if ($r->isOuverte()): ?>
                        <form method="post" action="index.php?action=admin_reservation_cancel" class="inline"
                              data-confirm="Annuler la réservation n° <?= e($r->getId()) ?> ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                            <button type="submit" class="btn btn-small">Annuler</button>
                        </form>
                    <?php else: ?>
                        <form method="post" action="index.php?action=admin_reservation_delete" class="inline"
                              data-confirm="Supprimer définitivement la réservation n° <?= e($r->getId()) ?> ?">
                            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                            <input type="hidden" name="id" value="<?= e($r->getId()) ?>">
                            <button type="submit" class="btn btn-small btn-danger">Supprimer</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php if ($result['pages'] > 1): ?>
        <nav class="pagination">
            <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
                <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
            <?php endfor; ?>
        </nav>
    <?php endif; ?>
</section>
</div>

<aside class="bo-side">
    <section class="panel">
        <div class="panel-title"><h2>Occupation par équipement</h2><small><?= (int) $parc['fenetre'] ?> derniers jours</small></div>
        <?php foreach ($parc['occupation'] as $o): ?>
            <div class="hbar"><span><?= e($o['nom']) ?></span><i><span style="width: <?= (int) $o['taux'] ?>%"></span></i><b><?= (int) $o['taux'] ?> %</b></div>
        <?php endforeach; ?>
        <p class="muted pl-note">Une demande acceptée par le vendeur apparaît dans le planning et bloque ces dates côté Front Office.</p>
    </section>
    <section class="panel">
        <div class="panel-title"><h2>Parc d’équipements</h2><a href="index.php?action=admin_equipements">Gérer →</a></div>
        <ul class="rank">
            <li><span>Disponibles</span><b><?= (int) $parc['parc']['disponibles'] ?></b></li>
            <li><span>En maintenance</span><b><?= (int) $parc['parc']['maintenance'] ?></b></li>
            <li><span>Hors service</span><b><?= (int) $parc['parc']['hors_service'] ?></b></li>
        </ul>
    </section>
</aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';
