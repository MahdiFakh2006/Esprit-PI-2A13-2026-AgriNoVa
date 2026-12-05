<?php
/**
 * views/formations_calendrier.php — FRONT OFFICE M6 (métier avancé) : calendrier mensuel des formations.
 * Attend : $cal (debut, parJour, total, precedent, suivant), $csrfToken
 */
$title = 'Calendrier des formations';
$isAgriculteur = AuthController::hasRole('agriculteur');
$nomsMois = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
$debut = $cal['debut'];
$premierJour = (int) $debut->format('N');          // 1 = lundi
$nbJours = (int) $debut->format('t');
$aujourdhui = date('Y-m-d');
$cases = (int) ceil(($premierJour - 1 + $nbJours) / 7) * 7;
$slug = static fn (string $theme): string => trim(preg_replace('/[^a-z]+/', '-', strtr(mb_strtolower($theme, 'UTF-8'),
    ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'à' => 'a', '’' => '-', 'ç' => 'c'])), '-');

/** Une formation dans une case du calendrier. */
$evenement = static function (FormationModel $f) use ($slug): void {
    $classes = ['cal-evt', 't-' . $slug($f->getTheme())];
    if ($f->isPassee()) {
        $classes[] = 'passee';
    } elseif ($f->isDejaInscrit()) {
        $classes[] = 'inscrit';
    } elseif ($f->isComplete()) {
        $classes[] = 'complet';
    } ?>
    <a class="<?= e(implode(' ', $classes)) ?>" href="index.php?action=formation_detail&amp;id=<?= (int) $f->getId() ?>"
       title="<?= e($f->getTitre() . ' — ' . $f->getTheme()) ?>">
        <b><?= e(date('H\hi', strtotime($f->getDateFormation()))) ?> · <?= e($f->getTitre()) ?></b>
        <small><?= e(FormationController::NIVEAUX[$f->getNiveau()] ?? '') ?> ·
            <?= $f->isDejaInscrit() ? 'inscrit' : ($f->isComplete() ? 'complet' : e($f->getPlacesRestantes()) . ' place(s)') ?></small>
    </a>
<?php };
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/formations.css') ?>">

<p class="fo-crumb"><a href="index.php?action=formations">Formations</a> / Calendrier</p>

<div class="fo-section-head">
    <div>
        <h1 class="fo-title diag-title">Calendrier des formations</h1>
        <nav class="f-vues" aria-label="Affichage">
            <a class="f-vue" href="index.php?action=formations#calendrier">Liste</a>
            <a class="f-vue actif" href="index.php?action=formations_calendrier">Mois</a>
        </nav>
    </div>
</div>

<div class="cal-head">
    <h2><?= e($nomsMois[(int) $debut->format('n')] . ' ' . $debut->format('Y')) ?></h2>
    <nav class="cal-nav" aria-label="Changer de mois">
        <a href="index.php?action=formations_calendrier&amp;mois=<?= e($cal['precedent']) ?>">← Mois précédent</a>
        <a class="cal-today" href="index.php?action=formations_calendrier">Aujourd’hui</a>
        <a href="index.php?action=formations_calendrier&amp;mois=<?= e($cal['suivant']) ?>">Mois suivant →</a>
    </nav>
</div>
<p class="muted"><?= (int) $cal['total'] ?> formation(s) ce mois-ci<?= $isAgriculteur ? ' · cliquez sur une formation pour vous inscrire ou l’ajouter à votre agenda' : '' ?></p>

<div class="cal-grid" role="grid" aria-label="Formations du mois">
    <?php foreach (['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'] as $j): ?>
        <div class="cal-dow" role="columnheader"><?= $j ?></div>
    <?php endforeach; ?>
    <?php for ($i = 0; $i < $cases; $i++):
        $jour = (clone $debut)->modify(($i - ($premierJour - 1)) . ' day');
        $cle = $jour->format('Y-m-d');
        $classes = ['cal-day'];
        if ($jour->format('m') !== $debut->format('m')) { $classes[] = 'hors'; }
        if ($cle === $aujourdhui) { $classes[] = 'aujourdhui'; }
        elseif ($cle < $aujourdhui) { $classes[] = 'passe'; } ?>
        <div class="<?= implode(' ', $classes) ?>" role="gridcell">
            <span class="cal-num"><?= (int) $jour->format('j') ?></span>
            <?php foreach ($cal['parJour'][$cle] ?? [] as $f) { $evenement($f); } ?>
        </div>
    <?php endfor; ?>
</div>

<!-- Petit écran : la même information en liste -->
<div class="cal-liste">
    <?php if (!$cal['parJour']): ?><p class="empty">Aucune formation ce mois-ci.</p><?php endif; ?>
    <?php foreach ($cal['parJour'] as $cle => $formations): ?>
        <p class="cal-num"><?= e(dateFr($cle)) ?></p>
        <?php foreach ($formations as $f) { $evenement($f); } ?>
    <?php endforeach; ?>
</div>

<p class="cal-legende">
    <span>À venir</span>
    <?php if ($isAgriculteur): ?><span class="l-inscrit">Vous êtes inscrit</span><?php endif; ?>
    <span class="l-passee">Passée</span>
</p>

<?php if ($isAgriculteur) { require __DIR__ . '/_chatbot_formations.php'; } ?>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
