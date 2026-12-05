<?php
/**
 * views/_accueil_slider.php — haut de la page d'accueil : diaporama plein écran (design de Mohamed Moalla).
 * 5 diapositives (pulvérisation, cartographie, capteurs, irrigation, location) avec photo, texte et carte « en verre ».
 * Les photos sont des fichiers locaux (la CSP interdit les images externes) : assets/img/accueil/slide-1.jpg … slide-5.jpg.
 * Si une photo manque, la diapositive garde un fond dégradé. Animations : assets/js/accueil-slider.js.
 */
$fleche = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h12M11 5l5 5-5 5"/></svg>';
$icone = [
    'drone'   => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#86E3CE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="5" r="2.5"/><circle cx="19" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><rect x="8" y="9" width="8" height="6" rx="2"/><path d="M7 7l2 2M17 7l-2 2M7 17l2-2M17 17l-2-2"/></svg>',
    'leaf'    => '<svg width="70" height="70" viewBox="0 0 24 24" fill="none" stroke="#86E3CE" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/><circle cx="11" cy="13" r="1.3" fill="#F08A6B" stroke="none"/><circle cx="14.5" cy="9.5" r="0.9" fill="#F08A6B" stroke="none"/></svg>',
    'tractor' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#86E3CE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="7" cy="17" r="3.5"/><circle cx="18" cy="18" r="2.5"/><path d="M10.5 17h5M3.5 15V9h6l2 5h6.5v2.5M9.5 9V5h3"/></svg>',
];
$cartes = [
    'spray' => '<div class="hs-card-head"><span>Mission en cours</span><span class="hs-chip"><i></i>En direct</span></div>
        <div class="hs-card-row"><span class="hs-ico">' . $icone['drone'] . '</span><div class="hs-grow"><p class="hs-card-title">Drone T20 · Pulvérisation</p><p class="hs-card-sub">Parcelle nord · Olivier</p></div></div>
        <div class="hs-track" style="--v:72%"><b></b></div><div class="hs-price"><span>Surface traitée</span><b>72 %</b></div>',
    'diag' => '<div class="hs-card-head"><span>Diagnostic IA</span><span class="hs-chip"><i></i>Analyse…</span></div>
        <div class="hs-scan">' . $icone['leaf'] . '</div>
        <div class="hs-card-row"><div><p class="hs-card-title">Œil de paon</p><p class="hs-card-sub">Olivier · Chemlali</p></div><span class="hs-big">87 %</span></div>
        <div class="hs-track" style="--v:87%"><b></b></div>',
    'soil' => '<div class="hs-card-head"><span>Humidité du sol</span><span class="hs-chip"><i></i>Capteur 04</span></div>
        <div class="hs-ring"><svg width="20" height="20" viewBox="0 0 120 120" aria-hidden="true"><circle cx="60" cy="60" r="48" fill="none" stroke="rgba(234,242,238,0.1)" stroke-width="10"/><circle class="v" cx="60" cy="60" r="48" fill="none" stroke="#86E3CE" stroke-width="10" stroke-linecap="round" style="--off:96"/></svg><b>68 %</b></div>
        <p class="hs-note hs-center">Niveau <b class="hs-mint">optimal</b> · mis à jour il y a 2 min</p>',
    'water' => '<div class="hs-card-head"><span>Arrosage · 7 derniers jours</span></div>
        <div class="hs-bars" aria-hidden="true">' . implode('', array_map(fn ($h, $k) => '<span style="--h:' . $h . '%;--d:' . (1000 + $k * 90) . 'ms"></span>', [46, 62, 38, 70, 52, 34, 58], array_keys([46, 62, 38, 70, 52, 34, 58]))) . '</div>
        <p class="hs-note"><b>−18 %</b> d’eau par rapport à la saison passée</p>',
    'rent' => '<div class="hs-card-head"><span>Réservation</span><span class="hs-chip"><i></i>Confirmée</span></div>
        <div class="hs-card-row"><span class="hs-ico">' . $icone['tractor'] . '</span><div class="hs-grow"><p class="hs-card-title">Tracteur 90 ch</p><p class="hs-card-sub">3 jours · livraison incluse</p></div></div>
        <div class="hs-price"><span>Tarif</span><b>250 DT / jour</b></div>',
];
// tab, côté du texte, cadrage photo (ordinateur / téléphone), ajustement [taille %, gauche %, haut %], textes, bouton → module
$slides = [
    ['Pulvérisation', 'left', '30% 40%', '52% 40%', [140, 0, -18], 'Un drone agricole pulvérise des rangs de cultures vertes', 'Drones de pulvérisation',
        ['Pulvérisez', 'avec précision,', 'depuis le ciel.'], 'Traitez chaque rang de façon homogène avec moins de produit, moins d’eau et sans tasser le sol, grâce à des trajectoires guidées au centimètre.', 'Découvrir les drones', 'marketplace', 'spray'],
    ['Cartographie', 'left', '70% 35%', '70% 35%', null, 'Un drone de cartographie survole un champ sous un ciel bleu', 'Drones de cartographie',
        ['Chaque hectare,', 'vu d’en haut,', 'chaque jour.'], 'Les drones multispectraux et le diagnostic IA transforment vos parcelles en cartes de santé des cultures, pour agir avant que le stress ou les maladies ne coûtent votre récolte.', 'Lancer un diagnostic', 'diagnostic', 'diag'],
    ['Capteurs', 'left', '60% 55%', '60% 55%', [155, 0, -34], 'Un capteur de sol sans fil planté dans la terre à côté d’une jeune plante', 'Capteurs connectés',
        ['Écoutez', 'ce que dit', 'votre sol.'], 'Des capteurs sans fil mesurent l’humidité, la température et les nutriments du sol en temps réel, et envoient les données directement sur votre téléphone.', 'Voir les capteurs', 'marketplace', 'soil'],
    ['Irrigation', 'left', '50% 50%', '50% 50%', null, 'Un arroseur irrigue un champ agricole verdoyant', 'Irrigation intelligente',
        ['L’eau, là', 'où elle compte', 'vraiment.'], 'Nos contrôleurs croisent les données des capteurs et les prévisions météo pour n’arroser que quand, et seulement là où, vos cultures en ont besoin.', 'Découvrir les formations', 'formations', 'water'],
    ['Location', 'right', '65% 55%', '30% 55%', [125, -25, -12], 'Un tracteur vert travaille dans un champ moissonné avec des bottes de foin', 'Location de matériel',
        ['Louez le matériel,', 'gardez', 'la récolte.'], 'Tracteurs, drones et outils disponibles à la location près de chez vous, avec un simulateur pour savoir quand louer plutôt qu’acheter.', 'Louer du matériel', 'location', 'rent'],
];
$services = ['Capteurs connectés', 'Drones agricoles', 'Diagnostic IA', 'Location de matériel', 'Formations', 'Adopte un olivier'];
?>
<section class="hs" id="hs" aria-label="Nos solutions" aria-roledescription="carrousel">
    <div class="hs-stage" id="hs-stage">
        <?php foreach ($slides as $i => [$tab, $side, $pos, $posM, $fit, $alt, $pill, $lines, $text, $cta, $module, $card]):
            $mots = count(explode(' ', implode(' ', $lines)));
            $fitVars = $fit ? '--w:' . $fit[0] . '%;--x:' . $fit[1] . '%;--y:' . $fit[2] . '%;' : ''; ?>
            <section class="hs-slide<?= $i === 0 ? ' cur on' : '' ?>" data-side="<?= e($side) ?>" id="hs-slide-<?= $i ?>" role="tabpanel"
                     aria-roledescription="diapositive" aria-label="<?= $i + 1 ?> sur <?= count($slides) ?> : <?= e($tab) ?>">
                <div class="hs-layer hs-photo">
                    <div class="hs-kb">
                        <img src="assets/img/accueil/slide-<?= $i + 1 ?>.jpg" alt="<?= e($alt) ?>" decoding="async" <?= $i === 0 ? 'fetchpriority="high"' : 'loading="lazy"' ?>
                             style="object-position:<?= e($pos) ?>;--pm:<?= e($posM) ?>;<?= e($fitVars) ?>">
                    </div>
                    <div class="hs-shade"></div>
                </div>
                <div class="hs-layer hs-copy-layer"><div class="hs-copy">
                    <p class="hs-pill hs-anim" style="--d:250ms"><i></i><?= e($pill) ?></p>
                    <h1 aria-label="<?= e(implode(' ', $lines)) ?>">
                        <?php foreach ($lines as $k => $l): ?><span class="hs-line" aria-hidden="true"><span style="--d:<?= 330 + $k * 140 ?>ms"><?= e($l) ?></span></span><?php endforeach; ?>
                    </h1>
                    <p class="hs-lead hs-anim" style="--d:<?= 640 + $mots * 10 ?>ms"><?= e($text) ?></p>
                    <div class="hs-ctas hs-anim" style="--d:880ms">
                        <a class="hs-btn hs-btn-main" href="<?= e(lienModule($module)) ?>"><?= e($cta) ?> <?= $fleche ?></a>
                        <a class="hs-btn hs-btn-ghost" href="<?= e(lienModule('support')) ?>"><?= AuthController::isAuthenticated() ? 'Contacter le support' : 'Créer un compte' ?></a>
                    </div>
                </div></div>
                <div class="hs-layer hs-card-layer"><div class="hs-card-wrap hs-anim" style="--d:700ms" aria-hidden="true">
                    <div class="hs-card" style="animation-delay:<?= -$i * 1.3 ?>s"><?= $cartes[$card] ?></div>
                </div></div>
            </section>
        <?php endforeach; ?>
    </div>

    <div class="hs-atmos" aria-hidden="true">
        <div class="hs-blob hs-b1"></div><div class="hs-blob hs-b2"></div><div class="hs-blob hs-b3"></div>
        <svg class="hs-contours" viewBox="0 0 1440 940" preserveAspectRatio="xMidYMid slice">
            <g class="hs-lines" fill="none" stroke="#86E3CE" stroke-width="1" stroke-opacity=".22">
                <path d="M-20 700 C 240 620, 420 760, 700 680 S 1180 560, 1460 640"/><path d="M-20 750 C 260 670, 440 810, 720 730 S 1200 610, 1460 690"/>
                <path d="M-20 800 C 280 720, 460 860, 740 780 S 1220 660, 1460 740"/><path d="M-20 850 C 300 770, 480 910, 760 830 S 1240 710, 1460 790"/>
                <path d="M-20 900 C 320 820, 500 960, 780 880 S 1260 760, 1460 840"/>
            </g>
            <g stroke="#EAF2EE" stroke-opacity=".035"><path d="M0 120H1440M0 240H1440M0 360H1440M0 480H1440M0 600H1440M0 720H1440M0 840H1440M120 0V940M240 0V940M360 0V940M480 0V940M600 0V940M720 0V940M840 0V940M960 0V940M1080 0V940M1200 0V940M1320 0V940"/></g>
        </svg>
    </div>
    <canvas class="hs-fx" id="hs-fx" aria-hidden="true"></canvas>

    <div class="hs-ui">
        <div class="hs-head"><?php require __DIR__ . '/_site_header.php'; ?></div>
        <div class="hs-bottom">
            <div class="hs-sel" id="hs-sel" role="tablist" aria-label="Nos solutions">
                <?php foreach ($slides as $i => $s): ?>
                    <button type="button" role="tab" aria-controls="hs-slide-<?= $i ?>" aria-current="<?= $i === 0 ? 'true' : 'false' ?>"><i></i><em><?= sprintf('%02d', $i + 1) ?></em><?= e($s[0]) ?></button>
                <?php endforeach; ?>
            </div>
            <div class="hs-arrows">
                <button class="hs-arrow hs-prev" id="hs-prev" type="button" aria-label="Solution précédente"><svg width="20" height="20" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M24 14H4M12 6l-8 8 8 8"/></svg></button>
                <button class="hs-arrow hs-next" id="hs-next" type="button" aria-label="Solution suivante"><svg width="20" height="20" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 14h20M16 6l8 8-8 8"/></svg></button>
            </div>
        </div>
        <div class="hs-marquee" aria-hidden="true"><div>
            <?php for ($r = 0; $r < 4; $r++): foreach ($services as $sv): ?><span><?= e($sv) ?></span><span class="hs-star">✦</span><?php endforeach; endfor; ?>
        </div></div>
    </div>
</section>
<script src="<?= asset('assets/js/accueil-slider.js') ?>" defer></script>
