<?php
/**
 * views/classement.php — M5 (Front Office) : récompenses. Classement des utilisateurs dont les réclamations
 * ont été validées comme pertinentes (prénom + initiale du nom seulement, pour la vie privée).
 * Attend : $ranking, $myPoints, $myRank
 */
$title = 'Classement des contributeurs';
$monId = AuthController::currentUserId();
ob_start();
?>
<section class="hero"><h1>Classement des contributeurs</h1>
    <p>Une réclamation utile, validée par l’équipe, rapporte des points : 20 (urgente), 10 (moyenne) ou 5 (faible).</p></section>

<section class="panel points-banner">
    <span class="niveau <?= e($myPoints['niveau'][1]) ?>"><?= e($myPoints['niveau'][0]) ?></span>
    <b><?= e($myPoints['points']) ?> point(s)</b>
    <span class="muted"><?= $myRank !== null ? 'Vous êtes n°' . e($myRank) . ' du classement.' : 'Vous n’avez pas encore de points.' ?></span>
    <a class="btn btn-small btn-ghost" href="index.php?action=mes_reclamations">Mes réclamations</a>
</section>

<section class="panel">
    <table class="table">
        <thead><tr><th>Rang</th><th>Utilisateur</th><th>Niveau</th><th>Réclamations validées</th><th class="right">Points</th></tr></thead>
        <tbody>
        <?php if (!$ranking): ?>
            <tr><td colspan="5" class="empty">Aucune réclamation n’a encore été validée.</td></tr>
        <?php endif; ?>
        <?php foreach ($ranking as $u): ?>
            <tr class="<?= $u['id'] === $monId ? 'me' : '' ?>">
                <td><span class="podium-rang podium-<?= e($u['rang']) ?>"><?= e($u['rang']) ?></span></td>
                <td><b><?= e($u['nom']) ?></b><?= $u['id'] === $monId ? ' <small class="muted">(vous)</small>' : '' ?></td>
                <td><span class="niveau <?= e($u['niveau'][1]) ?>"><?= e($u['niveau'][0]) ?></span></td>
                <td><?= e($u['nb']) ?></td>
                <td class="right"><b><?= e($u['points']) ?></b></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted">Niveaux : Bronze dès 10 points, Argent dès 30, Or dès 60.</p>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
