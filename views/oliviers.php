<?php $pageTitle = 'Adopte un olivier'; require __DIR__ . '/layout.php'; ?>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />

<section class="container">
    <h1>Oliviers à adopter</h1>
    <?php if (!empty($_SESSION['flash_error'])): ?><p class="alert-error"><?= e($_SESSION['flash_error']) ?></p><?php unset($_SESSION['flash_error']); endif; ?>
    <?php if (!empty($_SESSION['flash_success'])): ?><p class="alert-success"><?= e($_SESSION['flash_success']) ?></p><?php unset($_SESSION['flash_success']); endif; ?>

    <form method="GET" action="index.php" class="filters">
        <input type="hidden" name="action" value="oliviers">
        <input type="text" name="region" placeholder="Région (ex: Béja, Sfax)" value="<?= e($_GET['region'] ?? '') ?>">
        <input type="text" name="variete" placeholder="Variété (ex: Chetoui)" value="<?= e($_GET['variete'] ?? '') ?>">
        <select name="tri">
            <option value="recent" <?= ($_GET['tri'] ?? '') === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="prix_asc" <?= ($_GET['tri'] ?? '') === 'prix_asc' ? 'selected' : '' ?>>Prix croissant</option>
            <option value="prix_desc" <?= ($_GET['tri'] ?? '') === 'prix_desc' ? 'selected' : '' ?>>Prix décroissant</option>
            <option value="age_desc" <?= ($_GET['tri'] ?? '') === 'age_desc' ? 'selected' : '' ?>>Plus anciens</option>
        </select>
        <button type="submit">Filtrer</button>
    </form>

    <div id="oliviers-map" style="height: 280px; border-radius: 10px; margin: 16px 0; border: 1px solid #ccc;"></div>

    <div class="grid">
        <?php foreach ($arbres as $a): ?>
            <?php $occupe = ((int)($a['est_parraine'] ?? 0)) > 0; ?>
            <article class="card">
                <h3><?= e($a['variete']) ?> — <?= e($a['region']) ?></h3>
                <p>Âge : <?= e((string)$a['age_ans']) ?> ans | Prix annuel : <?= e((string)$a['prix_annuel']) ?> DT</p>
                <p>Statut : <strong><?= $occupe ? 'Déjà parrainé' : 'Disponible' ?></strong></p>
                <a href="index.php?action=arbre_detail&id=<?= e((string)$a['id_arbre']) ?>">
                    <?= $occupe ? 'Voir la fiche' : 'Voir & parrainer' ?>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script>
(function() {
    const coordsTunisie = {
        'sfax': [34.7406, 10.7603],
        'beja': [36.7256, 9.1817],
        'béja': [36.7256, 9.1817],
        'sousse': [35.8256, 10.6084],
        'monastir': [35.7643, 10.8113],
        'mahdia': [35.5047, 11.0622],
        'kairouan': [35.6781, 10.0963],
        'zaghouan': [36.4029, 10.1429],
        'bizerte': [37.2744, 9.8739],
        'tunis': [36.8065, 10.1815],
        'nabeul': [36.4561, 10.7376],
        'jendouba': [36.5011, 8.7802],
        'kef': [36.1742, 8.7049],
        'siliana': [36.0849, 9.3708],
        'gabes': [33.8815, 10.0982],
        'gabès': [33.8815, 10.0982],
        'medenine': [33.3549, 10.5055]
    };

    const map = L.map('oliviers-map').setView([35.6, 9.8], 6);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    const arbres = <?= json_encode(array_map(fn($a) => [
        'id' => $a['id_arbre'],
        'variete' => $a['variete'],
        'region' => $a['region'],
        'prix' => $a['prix_annuel'],
        'occupe' => ((int)($a['est_parraine'] ?? 0)) > 0
    ], $arbres)) ?>;

    arbres.forEach((a, idx) => {
        const key = a.region.toLowerCase().trim();
        const base = coordsTunisie[key] || [35.8 + (idx * 0.08), 9.9 + (idx * 0.08)];
        const jitterLat = base[0] + ((idx % 5) - 2) * 0.03;
        const jitterLng = base[1] + ((idx % 4) - 1.5) * 0.03;

        L.marker([jitterLat, jitterLng]).addTo(map)
            .bindPopup(`<strong>${a.variete}</strong> (${a.region})<br>${a.prix} DT/an — ${a.occupe ? 'Parrainé' : 'Disponible'}<br><a href="index.php?action=arbre_detail&id=${a.id}">Ouvrir la fiche</a>`);
    });
})();
</script>
