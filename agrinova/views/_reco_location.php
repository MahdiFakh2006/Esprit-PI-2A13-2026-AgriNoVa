<?php
/**
 * views/_reco_location.php — M4 outil IA : « Recommandé pour vous » (agriculteur).
 * Attend : $reco (RecommandationLocationController::recommander)
 */
$p = $reco['profil'];
?>
<link rel="stylesheet" href="<?= asset('assets/css/location-ia.css') ?>">
<section class="l-reco" aria-labelledby="l-reco-titre">
    <div class="l-reco-head">
        <div>
            <p class="l-reco-tag"><?= $reco['mode'] === 'ia' ? 'Recommandé par l’IA (Google Gemini)' : 'Recommandé pour vous · mode hors ligne' ?></p>
            <h2 id="l-reco-titre">Le bon matériel au bon moment</h2>
        </div>
        <ul class="l-reco-profil" aria-label="Ce que l’assistant a pris en compte">
            <li><b>Saison :</b> <?= e($p['saison']) ?></li>
            <li><b>Vos cultures :</b> <?= $p['cultures'] ? e(implode(', ', array_slice($p['cultures'], 0, 3))) : 'aucune analyse récente' ?></li>
            <?php if ($p['maladie']): ?>
                <li><b>Dernier diagnostic :</b> <?= e($p['maladie']['nom']) ?> (<?= e($p['maladie']['culture']) ?>)</li>
            <?php endif; ?>
        </ul>
    </div>
    <?php if (!$reco['recommandations']): ?>
        <p class="l-reco-vide">Aucun équipement disponible ne correspond pour le moment. Faites un diagnostic de vos cultures pour des conseils plus précis.</p>
    <?php else: ?>
        <div class="l-reco-grid">
            <?php foreach ($reco['recommandations'] as $i => $r): $eq = $r['equipement']; $photo = function_exists('equipementPhotoUrl') ? equipementPhotoUrl($eq->getPhoto()) : ''; ?>
                <article class="l-reco-card">
                    <span class="l-reco-rang"><?= $i + 1 ?></span>
                    <?php if ($photo !== ''): ?><img src="<?= e($photo) ?>" alt="" loading="lazy"><?php endif; ?>
                    <div>
                        <span class="l-type"><?= e($eq->getType()) ?></span>
                        <h3><a href="index.php?action=equipement_detail&amp;id=<?= e($eq->getId()) ?>"><?= e($eq->getNom()) ?></a></h3>
                        <p class="l-reco-prix"><?= e(money($eq->getTarifJour())) ?> / jour</p>
                        <ul class="l-reco-raisons">
                            <?php foreach ($r['raisons'] as $raison): ?><li><?= e(ucfirst($raison)) ?></li><?php endforeach; ?>
                        </ul>
                        <a class="btn btn-primary btn-small" href="index.php?action=reservation_create&amp;id_equipement=<?= e($eq->getId()) ?>">Réserver</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
