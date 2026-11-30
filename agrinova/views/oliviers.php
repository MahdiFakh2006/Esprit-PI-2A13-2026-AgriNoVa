<?php $pageTitle = 'Adopte un olivier'; require __DIR__ . '/layout.php'; ?>
<section class="container">
    <h1>Oliviers à adopter</h1>
    <?php if (!empty($_SESSION['flash_error'])): ?><p class="alert-error"><?= e($_SESSION['flash_error']) ?></p><?php unset($_SESSION['flash_error']); endif; ?>
    <?php if (!empty($_SESSION['flash_success'])): ?><p class="alert-success"><?= e($_SESSION['flash_success']) ?></p><?php unset($_SESSION['flash_success']); endif; ?>

    <form method="GET" action="index.php" class="filters">
        <input type="hidden" name="action" value="oliviers">
        <input type="text" name="region" placeholder="Région (ex: Béja, Sfax)" value="<?= e($_GET['region'] ?? '') ?>">
        <input type="text" name="variete" placeholder="Variété (ex: Chetoui)" value="<?= e($_GET['variete'] ?? '') ?>">
        <button type="submit">Filtrer</button>
    </form>

    <div class="grid">
        <?php foreach ($arbres as $a): ?>
            <article class="card">
                <h3><?= e($a['variete']) ?> — <?= e($a['region']) ?></h3>
                <p>Âge : <?= e((string)$a['age_ans']) ?> ans | Prix annuel : <?= e((string)$a['prix_annuel']) ?> DT</p>
                <a href="index.php?action=arbre_detail&id=<?= e((string)$a['id_arbre']) ?>">Voir & parrainer</a>
            </article>
        <?php endforeach; ?>
    </div>
</section>
