<?php
/**
 * views/notifications.php — M5 : notifications de l'utilisateur connecté (Front Office ou Back Office).
 * Attend : $notifications (NotificationModel[]), $csrfToken
 */
$title = 'Notifications';
$active = 'm5';
$estAdmin = AuthController::hasRole('admin');
$nonLues = count(array_filter($notifications, fn(NotificationModel $n) => !$n->isLu()));
ob_start();
?>
<?php if (!$estAdmin): ?><section class="hero"><h1>Notifications</h1></section><?php endif; ?>
<section class="panel">
    <div class="panel-title">
        <h2><?= e($nonLues) ?> non lue(s)</h2>
        <?php if ($nonLues > 0): ?>
            <form method="post" action="index.php?action=notifications" class="inline">
                <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                <button type="submit" class="btn btn-small">Tout marquer comme lu</button>
            </form>
        <?php endif; ?>
    </div>
    <?php if (!$notifications): ?><p class="empty">Aucune notification pour le moment.</p><?php endif; ?>
    <ul class="notif-list">
        <?php foreach ($notifications as $n): ?>
            <li class="<?= $n->isLu() ? '' : 'unread' ?>">
                <span>
                    <?php if (!$n->isLu()): ?><span class="dot-green" aria-label="Non lue"></span><?php endif; ?>
                    <a href="index.php?action=notifications&amp;id=<?= e($n->getId()) ?>"><?= e($n->getMessage()) ?></a>
                    <br><small class="muted"><?= e(NotificationController::TYPES[$n->getType()] ?? 'Information') ?></small>
                </span>
                <small class="muted"><?= e(dateHeureFr($n->getDateCreation())) ?></small>
            </li>
        <?php endforeach; ?>
    </ul>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . ($estAdmin ? '/layout_admin.php' : '/layout.php');
