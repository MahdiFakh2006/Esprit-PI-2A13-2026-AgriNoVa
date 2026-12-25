<?php
/**
 * views/user_space.php — « Mon espace » du FRONT OFFICE, design V2 (tuiles en verre sur photo).
 * Attend : $user (UserModel) ; facultatif : $alertesStock (M2, vendeur), $bio (BiometrieModel|null)
 * Sans JavaScript : toutes les tuiles sont des liens et tous les modules sont visibles.
 * Avec espace.js : onglets pour filtrer, et le grand panneau montre le module survolé.
 */
$title = 'Mon espace';
$bio = $bio ?? null;
$img = 'assets/img/';

// Icônes (tracés SVG fixes)
$ico = [
    'boutique'   => 'M3 9l1-5h16l1 5M3 9h18M3 9a3 3 0 0 0 6 0 3 3 0 0 0 6 0 3 3 0 0 0 6 0M5 12v8h14v-8M10 20v-5h4v5',
    'panier'     => 'M6 6h15l-1.5 9h-12zM6 6 5 3H2M9 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2zM18 20a1 1 0 1 0 0-2 1 1 0 0 0 0 2z',
    'colis'      => 'M21 8l-9-5-9 5v8l9 5 9-5zM3 8l9 5 9-5M12 13v8',
    'camera'     => 'M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3zM12 16a3 3 0 1 0 0-6 3 3 0 0 0 0 6z',
    'courbe'     => 'M3 3v18h18M7 15l4-4 3 3 5-6',
    'calendrier' => 'M8 2v4M16 2v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2z',
    'chapeau'    => 'M22 10L12 5 2 10l10 5 10-5zM6 12v5c3 2 9 2 12 0v-5',
    'livre'      => 'M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5zM4 19.5A2.5 2.5 0 0 0 6.5 22H20v-5',
    'arbre'      => 'M12 22v-7M12 15c-4 0-7-2.5-7-6a7 7 0 0 1 14 0c0 3.5-3 6-7 6z',
    'bulle'      => 'M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z',
    'coeur'      => 'M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.8 0-3 .5-4.5 2-1.5-1.5-2.7-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z',
    'tag'        => 'M20.6 13.4 13.4 20.6a2 2 0 0 1-2.8 0L3 13V3h10l7.6 7.6a2 2 0 0 1 0 2.8zM7.5 7.5h.01',
];
$svg = fn(string $d, int $t = 20): string => '<svg width="' . $t . '" height="' . $t . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="' . $d . '"/></svg>';

// Raccourcis vers les modules selon le rôle (chaque membre branche son action ici).
// [module, titre, phrase courte, action, groupe, photo ('' = tuile sombre), texte du panneau, bouton, icône]
$shortcuts = [
    'agriculteur' => [
        ['M3', 'Diagnostic IA', 'Envoyer la photo d’une feuille malade.', 'diagnostic', 'cultiver', 'materiel/vente-camera-ia.jpg', 'Choisissez la culture, envoyez la photo d’une feuille : l’IA identifie la maladie probable et propose un traitement.', 'Lancer un diagnostic', 'camera'],
        ['M2', 'Catalogue', 'Acheter capteurs, drones et kits IA.', 'catalogue', 'acheter', 'materiel/vente-drone-surveillance.jpg', 'Capteurs, drones, stations météo et kits IA proposés par les vendeurs de la plateforme.', 'Voir le catalogue', 'boutique'],
        ['M2', 'Mon panier', 'Voir mon panier et valider ma commande.', 'panier', 'acheter', 'materiel/vente-station-meteo.jpg', 'Retrouvez les articles ajoutés, modifiez les quantités et validez votre commande.', 'Ouvrir mon panier', 'panier'],
        ['M2', 'Mes commandes', 'Suivre mes achats.', 'mes_commandes', 'acheter', 'materiel/vente-secateur.jpg', 'Suivez vos achats et téléchargez vos factures.', 'Suivre mes commandes', 'colis'],
        ['M4', 'Location', 'Réserver un équipement pour quelques jours.', 'equipements', 'acheter', 'materiel/loc-tracteur.jpg', 'Réservez un tracteur, un drone ou du matériel d’irrigation pour quelques jours, avec le calendrier des disponibilités.', 'Réserver un équipement', 'calendrier'],
        ['M3', 'Mes analyses', 'Retrouver mes diagnostics.', 'mes_analyses', 'cultiver', 'accueil/slide-3.jpg', 'Retrouvez tous vos diagnostics, leur résultat et le traitement conseillé.', 'Voir mes analyses', 'courbe'],
        ['M7', 'Mes oliviers', 'Proposer mes arbres au parrainage.', 'mes_arbres', 'cultiver', '../olivier.jpg', 'Proposez vos oliviers au parrainage et suivez les arbres déjà adoptés.', 'Gérer mes oliviers', 'arbre'],
        ['M6', 'Formations', 'S’inscrire à une formation.', 'formations', 'apprendre', 'accueil/slide-4.jpg', 'Inscrivez-vous aux formations des experts : irrigation, taille, outils numériques.', 'Voir les formations', 'chapeau'],
        ['M6', 'Mes formations', 'Mes inscriptions, supports et avis.', 'mes_formations', 'apprendre', '', 'Vos inscriptions, les supports de cours et vos avis.', 'Mes inscriptions', 'livre'],
        ['M5', 'Support', 'Déposer une réclamation.', 'mes_reclamations', 'aide', '', 'Déposez une réclamation ou consultez la FAQ : l’équipe vous répond.', 'Ouvrir le support', 'bulle'],
    ],
    'vendeur' => [
        ['M2', 'Mes produits', 'Ajouter et gérer mes produits.', 'mes_produits', 'vendre', 'materiel/vente-capteur-humidite.jpg', 'Ajoutez vos produits, gérez le stock, les promotions et les traductions.', 'Gérer mes produits', 'tag'],
        ['M2', 'Catalogue', 'Voir tous les produits de la plateforme.', 'catalogue', 'vendre', 'materiel/vente-drone-surveillance.jpg', 'Voyez vos produits comme vos clients les voient, à côté de ceux des autres vendeurs.', 'Voir le catalogue', 'boutique'],
        ['M4', 'Mes locations', 'Gérer le matériel mis en location.', 'mes_equipements', 'vendre', 'materiel/loc-drone-t20.jpg', 'Mettez votre matériel en location et répondez aux réservations reçues.', 'Gérer mes locations', 'calendrier'],
        ['M6', 'Mes formations', 'Proposer une formation et voir mes inscrits.', 'formation_proposer', 'apprendre', 'accueil/slide-2.jpg', 'Proposez une formation et suivez la liste de vos inscrits.', 'Proposer une formation', 'chapeau'],
        ['M5', 'Support', 'Mes réclamations et la FAQ.', 'mes_reclamations', 'aide', '', 'Déposez une réclamation ou consultez la FAQ : l’équipe vous répond.', 'Ouvrir le support', 'bulle'],
    ],
    'parrain' => [
        ['M7', 'Adopter un olivier', 'Choisir un olivier à parrainer.', 'oliviers', 'parrainer', '../zitouna.jpg', 'Choisissez un olivier sur la carte et soutenez l’agriculteur qui s’en occupe.', 'Choisir un olivier', 'arbre'],
        ['M7', 'Mes parrainages', 'Suivre le journal de mon arbre.', 'mes_parrainages', 'parrainer', '../olivier.jpg', 'Suivez le journal de votre arbre, saison après saison, jusqu’à la récolte.', 'Mes parrainages', 'coeur'],
        ['M5', 'Support', 'Déposer une réclamation.', 'mes_reclamations', 'aide', '', 'Déposez une réclamation ou consultez la FAQ : l’équipe vous répond.', 'Ouvrir le support', 'bulle'],
    ],
][$user->getRole()] ?? [];

$groupes = ['acheter' => 'Acheter et louer', 'vendre' => 'Vendre et louer', 'cultiver' => 'Cultiver', 'parrainer' => 'Parrainer', 'apprendre' => 'Apprendre', 'aide' => 'Aide'];
$presents = array_unique(array_map(fn($s) => $s[4], $shortcuts));
$onglets = array_filter($groupes, fn($k) => in_array($k, $presents, true), ARRAY_FILTER_USE_KEY);

$photoUrl = fn(string $p): string => $p === '' ? '' : asset($img . $p);
$vedette = $shortcuts[0] ?? null;
$initiales = strtoupper(substr($user->getPrenom(), 0, 1) . substr($user->getNom(), 0, 1));
$membreDepuis = date('d/m/Y', strtotime($user->getDateCreation()) ?: time());
ob_start();
?>
<link rel="stylesheet" href="<?= asset('assets/css/espace.css') ?>">

<section class="esp-hero">
    <img class="esp-hero-bg" src="<?= asset('assets/img/accueil/slide-1.jpg') ?>" alt="">
    <div class="esp-hero-in">
        <div class="esp-head">
            <div>
                <span class="esp-role"><?= e(roleLabel($user->getRole())) ?></span>
                <h1 class="esp-title">Bonjour, <?= e($user->getPrenom()) ?></h1>
                <p class="esp-lead">Toute votre exploitation, à portée de main. Choisissez un module.</p>
            </div>
            <div class="esp-quick">
                <a class="esp-glass esp-pill" href="index.php?action=profile"><span class="esp-avatar"><?= e($initiales) ?></span>Mon profil</a>
                <a class="esp-glass esp-pill" href="index.php?action=<?= $bio ? 'profile' : 'biometrie' ?>"><span class="esp-pill-ico"><?= $svg('M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z', 17) ?></span><?= $bio ? 'Connexion biométrique activée' : 'Activer la connexion par le visage' ?></a>
            </div>
        </div>

        <?php if (count($onglets) > 1): ?>
            <div class="esp-tabs" role="group" aria-label="Filtrer les modules" hidden>
                <button type="button" aria-pressed="true" data-groupe="tous">Tous les modules</button>
                <?php foreach ($onglets as $cle => $libelle): ?>
                    <button type="button" aria-pressed="false" data-groupe="<?= e($cle) ?>"><?= e($libelle) ?></button>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="esp-body">
            <?php if ($vedette): [$vc, $vl, , $va, , $vp, $vt, $vb, $vi] = $vedette; ?>
                <article class="esp-glass esp-feature" aria-live="polite">
                    <div class="esp-feature-media<?= $vp === '' ? ' is-empty' : '' ?>">
                        <img id="esp-f-photo" src="<?= e($photoUrl($vp)) ?>" alt=""<?= $vp === '' ? ' hidden' : '' ?>>
                        <span class="esp-feature-ico" id="esp-f-ico"><?= $svg($ico[$vi], 22) ?></span>
                    </div>
                    <span class="esp-kicker" id="esp-f-kick"><?= e($vc) ?> · <?= e($groupes[$vedette[4]] ?? '') ?></span>
                    <h2 class="esp-feature-title" id="esp-f-title"><?= e($vl) ?></h2>
                    <p class="esp-feature-text" id="esp-f-text"><?= e($vt) ?></p>
                    <a class="esp-cta" id="esp-f-cta" href="index.php?action=<?= e($va) ?>"><span id="esp-f-cta-txt"><?= e($vb) ?></span> <?= $svg('M5 12h14M13 6l6 6-6 6', 18) ?></a>
                </article>
            <?php endif; ?>

            <div class="esp-tiles">
                <?php foreach ($shortcuts as $i => [$code, $label, $desc, $target, $groupe, $photo, $texte, $bouton, $icone]): ?>
                    <a class="esp-tile<?= $photo === '' ? ' is-dark' : '' ?><?= $i === 0 ? ' is-current' : '' ?>" href="index.php?action=<?= e($target) ?>"
                       data-groupe="<?= e($groupe) ?>" data-code="<?= e($code) ?>" data-groupe-label="<?= e($groupes[$groupe] ?? '') ?>"
                       data-titre="<?= e($label) ?>" data-texte="<?= e($texte) ?>" data-bouton="<?= e($bouton) ?>" data-photo="<?= e($photoUrl($photo)) ?>">
                        <?php if ($photo !== ''): ?><img src="<?= e($photoUrl($photo)) ?>" alt="" loading="lazy"><?php endif; ?>
                        <span class="esp-tile-top"><span class="esp-tile-ico"><?= $svg($ico[$icone]) ?></span><span class="esp-tag"><?= e($code) ?></span></span>
                        <b><?= e($label) ?></b>
                        <small><?= e($desc) ?></small>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<?php require __DIR__ . '/_stock_alertes.php'; /* M2 (Eya) : alerte stock bas pour le vendeur */ ?>

<div class="esp-cards">
    <section class="esp-card">
        <div class="esp-card-head">
            <span class="esp-avatar esp-avatar-lg"><?= e($initiales) ?></span>
            <div>
                <h2>Mes informations</h2>
                <small>Membre depuis le <?= e($membreDepuis) ?></small>
            </div>
            <a class="btn btn-ghost" href="index.php?action=profile">Modifier</a>
        </div>
        <dl class="esp-info">
            <div><dt>Nom complet</dt><dd><?= e($user->getNomComplet()) ?></dd></div>
            <div><dt>E-mail</dt><dd><?= e($user->getEmail()) ?></dd></div>
            <div><dt>Téléphone</dt><dd><?= e($user->getTelephone()) ?></dd></div>
            <div><dt>Rôle</dt><dd><?= e(roleLabel($user->getRole())) ?></dd></div>
        </dl>
    </section>

    <section class="esp-card esp-card-dark">
        <div class="esp-card-head">
            <span class="esp-shield"><?= $svg('M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z') ?></span>
            <div><h2>Sécurité du compte</h2></div>
        </div>
        <ul class="esp-secu">
            <li>
                <span><b>Connexion biométrique</b><small>Visage + <?= (int) BiometrieController::NB_GESTES ?> gestes secrets</small></span>
                <?php if ($bio): ?>
                    <span class="esp-on">Activée</span>
                <?php else: ?>
                    <a href="index.php?action=biometrie">Activer</a>
                <?php endif; ?>
            </li>
            <li><span><b>Mot de passe</b><small>Changez-le depuis votre profil</small></span><a href="index.php?action=profile">Changer</a></li>
            <?php if ($user->getRole() === 'agriculteur'): /* les préférences SMS ne concernent que l'agriculteur */ ?>
                <li><span><b>Alertes SMS</b><small>Choisir les messages reçus</small></span><a href="index.php?action=sms_preferences">Gérer</a></li>
            <?php endif; ?>
        </ul>
    </section>
</div>

<script src="<?= asset('assets/js/espace.js') ?>" defer></script>
<?php
$content = ob_get_clean();
require __DIR__ . '/layout.php';
