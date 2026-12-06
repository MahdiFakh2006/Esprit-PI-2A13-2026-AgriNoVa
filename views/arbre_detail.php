<?php $pageTitle = 'Détail olivier'; require __DIR__ . '/layout.php'; ?>
<section class="container">
    <h1><?= e($arbre['variete']) ?> (<?= e($arbre['region']) ?>)</h1>
    <?php if (!empty($_SESSION['flash_error'])): ?><p class="alert-error"><?= e($_SESSION['flash_error']) ?></p><?php unset($_SESSION['flash_error']); endif; ?>
    <p>Âge : <?= e((string)$arbre['age_ans']) ?> ans | Prix annuel : <?= e((string)$arbre['prix_annuel']) ?> DT</p>
    <p>Description : <?= e($arbre['description'] ?? '—') ?></p>
    <p>Journal / récolte : <?= e($arbre['journal_recolte'] ?? 'Aucun journal publié') ?></p>

    <?php if (!empty($dejaParraine)): ?>
        <p class="alert-error">Cet olivier possède déjà un parrainage actif.</p>
    <?php else: ?>
        <h2>Parrainer cet olivier</h2>
        <form method="POST" action="index.php?action=parrainer" class="js-validate" novalidate>
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="id_arbre" value="<?= e((string)$arbre['id_arbre']) ?>">

            <div class="field">
                <label>Date de début</label>
                <input type="date" name="date_debut" min="<?= e(date('Y-m-d')) ?>" value="<?= e(old('date_debut', date('Y-m-d'))) ?>" data-rules="required|future_date">
                <small class="field-error"><?= e(fieldError('date_debut', $errors ?? [])) ?></small>
            </div>

            <div class="field">
                <label>Durée (1 à 36 mois)</label>
                <input type="number" id="duree_mois" name="duree_mois" min="1" max="36" value="<?= e(old('duree_mois', '12')) ?>" data-rules="required|number|min:1|max:36">
                <small class="field-error"><?= e(fieldError('duree_mois', $errors ?? [])) ?></small>
            </div>

            <div id="simulateur-box" style="padding:12px; margin:12px 0; border:1px solid #2e7d32; border-radius:8px; background:#f4fbf4;">
                <strong>Simulation de votre parrainage :</strong>
                <p style="margin:6px 0;">Montant total : <strong id="sim-montant">--</strong> DT (<span id="sim-remise">0%</span> de remise)</p>
                <p style="margin:6px 0;">Récolte estimée : <strong id="sim-huile">--</strong> L d'huile d'olive | Impact : <strong id="sim-co2">--</strong> kg CO₂ absorbé</p>
            </div>

            <button type="submit">Confirmer le parrainage</button>
        </form>
    <?php endif; ?>
</section>

<script src="public/js/validation_m7.js"></script>
<script>
(function() {
    const dureeInput = document.getElementById('duree_mois');
    if (!dureeInput) return;

    const prixAnnuel = <?= json_encode((float)$arbre['prix_annuel']) ?>;
    const ageAns = <?= json_encode((int)$arbre['age_ans']) ?>;

    function updateSimulation() {
        const mois = Math.max(1, Math.min(36, parseInt(dureeInput.value, 10) || 12));
        const brut = (prixAnnuel / 12) * mois;
        let remise = 0;
        if (mois >= 24) remise = 15;
        else if (mois >= 12) remise = 5;

        const net = (brut * (1 - remise / 100)).toFixed(2);
        const facteurMaturite = ageAns >= 15 ? 1.3 : (ageAns >= 5 ? 1.0 : 0.6);
        const annees = mois / 12;
        const huile = (4.5 * facteurMaturite * annees).toFixed(1);
        const co2 = (21.5 * annees).toFixed(1);

        document.getElementById('sim-montant').textContent = net;
        document.getElementById('sim-remise').textContent = remise + '%';
        document.getElementById('sim-huile').textContent = huile;
        document.getElementById('sim-co2').textContent = co2;
    }

    dureeInput.addEventListener('input', updateSimulation);
    updateSimulation();
})();
</script>
