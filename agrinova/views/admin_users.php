<?php
/**
 * views/admin_users.php — liste des utilisateurs (Read) avec recherche, filtres, tri et pagination.
 * Attend : $result (users, total, page, pages, q, role, statut, sort), $stats, $fiche (UserModel|null), $csrfToken
 */
$title = 'Utilisateurs';
$active = 'users';
$subtitle = 'Module 1 · comptes, rôles et accès à la plateforme';
$topActions = '<a class="btn btn-primary" href="index.php?action=admin_user_create">+ Ajouter un utilisateur</a>';
$query = ['action' => 'admin_users', 'q' => $result['q'], 'role' => $result['role'], 'statut' => $result['statut'], 'sort' => $result['sort']];
$pageCourante = $result['page'] ?? 1;
ob_start();
?>
<section class="kpis">
    <article class="kpi"><p>Comptes</p><strong><?= e($stats['total']) ?></strong></article>
    <article class="kpi"><p>Actifs</p><strong><?= e($stats['total'] - $stats['blocked']) ?></strong></article>
    <article class="kpi"><p>Nouveaux (30 j)</p><strong>+<?= e($stats['nouveaux']) ?></strong></article>
    <article class="kpi <?= $stats['blocked'] ? 'kpi-danger' : '' ?>"><p>Bloqués</p><strong><?= e($stats['blocked']) ?></strong></article>
</section>

<nav class="bo-chips" aria-label="Filtrer par rôle">
    <a class="<?= $result['role'] === '' ? 'active' : '' ?>" href="index.php?<?= e(http_build_query(['role' => ''] + $query)) ?>">Tous <small><?= e($stats['total']) ?></small></a>
    <?php foreach (AuthController::ALL_ROLES as $r): ?>
        <a class="<?= $result['role'] === $r ? 'active' : '' ?>" href="index.php?<?= e(http_build_query(['role' => $r] + $query)) ?>"><?= e(roleLabel($r)) ?> <small><?= e($stats['byRole'][$r] ?? 0) ?></small></a>
    <?php endforeach; ?>
</nav>

<div class="bo-split">
<div>
<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="admin_users">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Rechercher un nom ou un e-mail" maxlength="100">
        <select name="role">
            <option value="">Tous les rôles</option>
            <?php foreach (AuthController::ALL_ROLES as $r): ?>
                <option value="<?= e($r) ?>" <?= $result['role'] === $r ? 'selected' : '' ?>><?= e(roleLabel($r)) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="statut">
            <option value="">Tous les statuts</option>
            <option value="actif" <?= $result['statut'] === 'actif' ? 'selected' : '' ?>>Actifs</option>
            <option value="bloque" <?= $result['statut'] === 'bloque' ? 'selected' : '' ?>>Bloqués</option>
        </select>
        <select name="sort">
            <option value="recent" <?= $result['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="ancien" <?= $result['sort'] === 'ancien' ? 'selected' : '' ?>>Plus anciens</option>
            <option value="nom" <?= $result['sort'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<section class="panel">
    <p class="muted"><?= e($result['total']) ?> utilisateur(s) trouvé(s)</p>
    <table class="table">
        <thead>
        <tr><th>#</th><th>Utilisateur</th><th>Téléphone</th><th>Rôle</th><th>Statut</th><th>Inscription</th><th class="right">Fiche</th></tr>
        </thead>
        <tbody>
        <?php if (!$result['users']): ?>
            <tr><td colspan="7" class="empty">Aucun utilisateur ne correspond à la recherche.</td></tr>
        <?php endif; ?>
        <?php foreach ($result['users'] as $u): ?>
            <tr>
                <td><?= e($u->getId()) ?></td>
                <td class="<?= $fiche && $fiche->getId() === $u->getId() ? 'is-current' : '' ?>"><b><?= e($u->getNomComplet()) ?></b><br><small class="muted"><?= e($u->getEmail()) ?></small></td>
                <td><?= e($u->getTelephone()) ?></td>
                <td><span class="badge badge-<?= e($u->getRole()) ?>"><?= e(roleLabel($u->getRole())) ?></span></td>
                <td><span class="status status-<?= e($u->getStatut()) ?>"><?= $u->isBloque() ? 'Bloqué' : 'Actif' ?></span></td>
                <td><?= e(date('d/m/Y', strtotime($u->getDateCreation()) ?: time())) ?></td>
                <td class="right"><a class="btn btn-small <?= $fiche && $fiche->getId() === $u->getId() ? 'btn-dark' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $pageCourante, 'voir' => $u->getId()])) ?>">Ouvrir</a></td>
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
    <?php if ($fiche): $f = $fiche; ?>
        <section class="panel user-card" aria-label="Fiche utilisateur">
            <div class="user-card-head">
                <span class="avatar"><?= e(mb_strtoupper(mb_substr($f->getPrenom(), 0, 1) . mb_substr($f->getNom(), 0, 1))) ?></span>
                <div><b><?= e($f->getNomComplet()) ?></b><small><?= e($f->getEmail()) ?></small></div>
            </div>
            <dl class="user-card-info">
                <div><dt>Téléphone</dt><dd><?= e($f->getTelephone()) ?></dd></div>
                <div><dt>Inscrit le</dt><dd><?= e(date('d/m/Y', strtotime($f->getDateCreation()) ?: time())) ?></dd></div>
                <div><dt>Rôle</dt><dd><span class="badge badge-<?= e($f->getRole()) ?>"><?= e(roleLabel($f->getRole())) ?></span></dd></div>
                <div><dt>Statut</dt><dd><span class="status status-<?= e($f->getStatut()) ?>"><?= $f->isBloque() ? 'Bloqué' : 'Actif' ?></span></dd></div>
            </dl>
            <div class="user-card-actions">
                <a class="btn btn-small" href="index.php?action=admin_user_edit&amp;id=<?= e($f->getId()) ?>">Modifier la fiche</a>
                <?php if ($f->getId() !== AuthController::currentUserId()): ?>
                    <form method="post" action="index.php?action=admin_user_toggle" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($f->getId()) ?>">
                        <button type="submit" class="btn btn-small"><?= $f->isBloque() ? 'Débloquer' : 'Bloquer' ?></button>
                    </form>
                    <form method="post" action="index.php?action=admin_user_delete" class="user-card-delete"
                          data-confirm="Supprimer définitivement <?= e($f->getNomComplet()) ?> et toutes ses données (produits, réservations, inscriptions…) ?">
                        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                        <input type="hidden" name="id" value="<?= e($f->getId()) ?>">
                        <button type="submit" class="btn btn-small btn-danger btn-block">Supprimer le compte</button>
                    </form>
                <?php else: ?>
                    <small class="muted">C’est votre propre compte.</small>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>
    <section class="panel">
        <div class="panel-title"><h2>Répartition par rôle</h2></div>
        <?php foreach (AuthController::ALL_ROLES as $r): $n = $stats['byRole'][$r] ?? 0; ?>
            <div class="hbar"><span><?= e(roleLabel($r)) ?></span><i><span style="width: <?= $stats['total'] ? (int) round($n / $stats['total'] * 100) : 0 ?>%"></span></i><b><?= e($n) ?></b></div>
        <?php endforeach; ?>
    </section>
</aside>
</div>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout_admin.php';