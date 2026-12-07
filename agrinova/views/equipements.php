<?php
/**
 * views/equipements.php — FRONT OFFICE : catalogue des équipements à louer (recherche, filtres, tri, pagination).
 * Attend : $result (equipements, total, page, pages, q, type, etat, sort), $csrfToken
 */
$title = 'Location d’équipements';
$m4Tab = 'catalogue';
$query = ['action' => 'equipements', 'q' => $result['q'], 'type' => $result['type'], 'etat' => $result['etat'], 'sort' => $result['sort']];
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/location.css') ?>">

<?php $simu = array_slice(array_values(array_filter($result['equipements'], fn ($eq) => $eq->getEtat() === 'disponible')), 0, 5); ?>
<section class="fo-hero fo-hero-dark">
    <div class="fo-hero-in">
        <div class="fo-hero-text">
            <p class="fo-eyebrow">Location d’équipements</p>
            <h1 class="fo-title">Louez le matériel.<br>Gardez votre trésorerie.</h1>
            <p class="fo-lead">Tracteurs, drones, pulvérisateurs… Le simulateur vous montre, au dinar près, quand il vaut mieux louer que d’acheter.</p>
            <ul class="fo-checks"><li>Dates déjà prises bloquées automatiquement</li><li>Caution restituée au retour</li></ul>
        </div>
        <?php if ($simu): ?>
        <div class="fo-hero-side">
            <div class="fo-float l-simu" id="simulateur">
                <div class="l-simu-head">
                    <h2>Simulateur : acheter ou louer ?</h2>
                    <small>Achat amorti sur 5 ans + entretien 10 %/an</small>
                </div>
                <div class="l-simu-items" role="group" aria-label="Équipement simulé">
                    <?php foreach ($simu as $k => $eq): ?>
                        <button type="button" class="l-simu-item<?= $k === 0 ? ' active' : '' ?>" aria-pressed="<?= $k === 0 ? 'true' : 'false' ?>"
                                data-tarif="<?= e($eq->getTarifJour()) ?>" data-achat="<?= e(round($eq->getTarifJour() * 90, -2)) ?>"><?= e($eq->getNom()) ?></button>
                    <?php endforeach; ?>
                </div>
                <div class="l-simu-row">
                    <label for="simu-jours">Jours d’utilisation par an</label>
                    <b><output id="simu-jours-out">10</output> j</b>
                </div>
                <input type="range" id="simu-jours" min="1" max="60" value="10">
                <div class="l-simu-row l-simu-small"><span>1 jour</span><span class="l-simu-seuil">Seuil de rentabilité : <b id="simu-seuil">—</b> j</span><span>60 jours</span></div>
                <div class="l-simu-row">
                    <label for="simu-achat">Prix d’achat neuf (estimation modifiable)</label>
                    <span><input type="number" id="simu-achat" min="100" step="100" value="0"> DT</span>
                </div>
                <div class="l-simu-bar"><div class="l-simu-row"><span>Louer · <span id="simu-calc">—</span></span><b id="simu-louer">—</b></div><i><span id="simu-bar-louer"></span></i></div>
                <div class="l-simu-bar"><div class="l-simu-row"><span>Acheter · coût annuel</span><b id="simu-acheter">—</b></div><i><span id="simu-bar-acheter"></span></i></div>
                <div class="l-simu-verdict" id="simu-verdict"><b id="simu-titre">—</b><span id="simu-texte"></span></div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
<script src="<?= asset('assets/js/simulateur.js') ?>" defer></script>

<?php if (!empty($reco)) { require __DIR__ . '/_reco_location.php'; } // M4 outil IA : recommandation ?>

<div class="fo-section-head">
    <div>
        <p class="fo-eyebrow">Réserver</p>
        <h2>Choisissez un équipement, puis vos dates</h2>
    </div>
    <?php require __DIR__ . '/_m4_tabs.php'; ?>
</div>

<div class="toolbar">
    <form method="get" action="index.php" class="filters">
        <input type="hidden" name="action" value="equipements">
        <input type="search" name="q" value="<?= e($result['q']) ?>" placeholder="Rechercher un équipement" maxlength="100">
        <select name="type">
            <option value="">Tous les types</option>
            <?php foreach (EquipementController::TYPES as $t): ?>
                <option value="<?= e($t) ?>" <?= $result['type'] === $t ? 'selected' : '' ?>><?= e($t) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="etat">
            <option value="">Tous les états</option>
            <?php foreach (EquipementController::ETATS as $k => $label): ?>
                <option value="<?= e($k) ?>" <?= $result['etat'] === $k ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
        <select name="sort">
            <option value="recent" <?= $result['sort'] === 'recent' ? 'selected' : '' ?>>Plus récents</option>
            <option value="nom" <?= $result['sort'] === 'nom' ? 'selected' : '' ?>>Nom (A → Z)</option>
            <option value="tarif_asc" <?= $result['sort'] === 'tarif_asc' ? 'selected' : '' ?>>Tarif croissant</option>
            <option value="tarif_desc" <?= $result['sort'] === 'tarif_desc' ? 'selected' : '' ?>>Tarif décroissant</option>
        </select>
        <button type="submit" class="btn btn-dark">Filtrer</button>
    </form>
</div>

<p class="muted"><?= e($result['total']) ?> équipement(s)</p>

<?php if (!$result['equipements']): ?>
    <section class="panel"><p class="muted">Aucun équipement ne correspond à votre recherche.</p></section>
<?php endif; ?>

<div class="l-grid">
    <?php foreach ($result['equipements'] as $eq): ?>
        <article class="l-card">
            <?php $photo = equipementPhotoUrl($eq->getPhoto()); ?>
            <a class="l-photo" href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>">
                <?php if ($photo !== ''): ?>
                    <img src="<?= e($photo) ?>" alt="<?= e($eq->getNom()) ?>" loading="lazy">
                <?php else: ?>
                    <span class="no-img">Photo à venir</span>
                <?php endif; ?>
            </a>
            <span class="l-type"><?= e($eq->getType()) ?></span>
            <h3><a href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>"><?= e($eq->getNom()) ?></a></h3>
            <p class="l-meta">Proposé par <?= e($eq->getVendeurNom()) ?></p>
            <p class="l-meta">Caution : <?= e(money($eq->getCaution())) ?></p>
            <div class="l-foot">
                <span class="l-price"><?= e(money($eq->getTarifJour())) ?> <small>/ jour</small></span>
                <?= equipementEtatBadge($eq->getEtat()) ?>
            </div>
            <a class="btn btn-small btn-primary" href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>">Voir la fiche</a>
        </article>
    <?php endforeach; ?>
</div>

<?php if ($result['pages'] > 1): ?>
    <nav class="pagination">
        <?php for ($i = 1; $i <= $result['pages']; $i++): ?>
            <a class="<?= $i === $result['page'] ? 'current' : '' ?>" href="index.php?<?= e(http_build_query($query + ['page' => $i])) ?>"><?= $i ?></a>
        <?php endfor; ?>
    </nav>
<?php endif; ?>
<section class="steps4">
    <div><b>01</b><h3>Simulez</h3><p>Vérifiez si la location est plus avantageuse que l’achat pour votre usage.</p></div>
    <div><b>02</b><h3>Réservez</h3><p>Choisissez vos dates : les périodes déjà louées sont bloquées.</p></div>
    <div><b>03</b><h3>Le vendeur valide</h3><p>Il accepte la demande et prépare le matériel pour la date prévue.</p></div>
    <div><b>04</b><h3>Utilisez et rendez</h3><p>La caution vous est restituée au retour du matériel en bon état.</p></div>
</section>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
