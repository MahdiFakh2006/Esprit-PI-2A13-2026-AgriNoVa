<?php
/**
 * views/accueil.php — page d'accueil du site (maquette « FO · Accueil »), pour les visiteurs et les connectés.
 * Visiteur : les liens mènent à l'inscription ; connecté : ils mènent aux modules de son rôle.
 * Attend : $prochaines (FormationModel[], 3 au plus)
 */
$mois = ['', 'JANV.', 'FÉVR.', 'MARS', 'AVR.', 'MAI', 'JUIN', 'JUIL.', 'AOÛT', 'SEPT.', 'OCT.', 'NOV.', 'DÉC.'];
$flashes = AuthController::takeFlashes();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AgriNoVa · L’intelligence au service de la terre</title>
    <meta name="description" content="Matériel intelligent, diagnostic des cultures par IA, location, formations et parrainage d’oliviers pour les agriculteurs tunisiens.">
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/accueil.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/accueil-slider.css') ?>">
</head>
<body class="landing">
<?php foreach ($flashes as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> landing-flash" role="status"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
<div style="font-family: var(--font); color: #EAF2EE; background: #06120D; min-height: 100vh; overflow: hidden;">

  <?php require __DIR__ . '/_accueil_slider.php'; ?>

  <section style="background: #F4F1EA; color: #10201A;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 130px 32px 110px; display: flex; flex-direction: column; gap: 56px;">
      <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 24px;">
        <div class="rv" style="display: flex; flex-direction: column; gap: 18px; max-width: 760px;">
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2.5px; text-transform: uppercase; color: #2E7A5C;">La plateforme</span>
          <h2 style="margin: 0; font-family: var(--font-title); font-weight: 800; font-size: clamp(40px, 5vw, 72px); line-height: 0.95; letter-spacing: -2.2px;">Six services. Une exploitation plus intelligente.</h2>
        </div>
        <p class="rv d2" style="margin: 0; max-width: 380px; font-size: 17px; line-height: 1.6; color: #4E5A54;">Passez de l’achat au diagnostic, de la location à la formation, sans jamais changer d’outil.</p>
      </div>

      <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 20px;">
        <a class="rv d1 lift" href="<?= e(lienModule('marketplace')) ?>" style="grid-row: span 2; text-decoration: none; color: #EAF2EE; background: #0C1F17; border-radius: 30px; padding: 36px; display: flex; flex-direction: column; justify-content: space-between; gap: 40px; min-height: 460px; position: relative; overflow: hidden;">
          <div aria-hidden="true" style="position: absolute; right: -120px; top: -120px; width: 360px; height: 360px; border-radius: 50%; background: #1F7A5A; filter: blur(80px); opacity: .6; animation: glow 8s ease-in-out infinite;"></div>
          <span style="position: relative; color: #86E3CE; font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase;">01 · Marketplace</span>
          <svg aria-hidden="true" width="100%" height="200" viewBox="0 0 300 200" style="position: relative;">
            <g fill="none" stroke="#86E3CE" stroke-width="1.4" stroke-linecap="round">
              <circle cx="150" cy="100" r="34" style="animation: glow 4s ease-in-out infinite; transform-origin: 150px 100px;"/>
              <circle cx="150" cy="100" r="64" stroke-opacity=".4"/>
              <circle cx="150" cy="100" r="94" stroke-opacity=".18"/>
              <path d="M150 66V30M150 134v36M116 100H70M184 100h46" stroke-opacity=".7"/>
            </g>
            <circle cx="150" cy="100" r="8" fill="#86E3CE"/>
          </svg>
          <div style="position: relative;">
            <h3 style="margin: 0 0 10px; font-family: var(--font-title); font-weight: 700; font-size: 36px; letter-spacing: -0.5px; color: #F4F8F6;">Matériel intelligent</h3>
            <p style="margin: 0; font-size: 16px; line-height: 1.6; color: #A9BBB2;">Capteurs, drones, stations météo et kits IA vendus par des vendeurs vérifiés.</p>
          </div>
        </a>

        <a class="rv d2 lift" href="<?= e(lienModule('location')) ?>" style="text-decoration: none; color: #10201A; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #FFF1C9; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#7A5A00" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #4E5A54;">02 · Location</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Louez au lieu d’acheter</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4E5A54;">Un drone pour trois jours, une station pour la saison : payez seulement l’usage.</p>
        </a>

        <a class="rv d3 lift" href="<?= e(lienModule('diagnostic')) ?>" style="text-decoration: none; color: #10201A; background: #D7F3E9; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #FFFFFF; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#14382B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M12 8a4 4 0 0 0-4 4c2 0 4-1 4-4Zm0 0a4 4 0 0 1 4 4c-2 0-4-1-4-4Zm0 0v8"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #14382B;">03 · Diagnostic IA</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Une photo, un diagnostic</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #2C4A3D;">Détectez une maladie en quelques secondes et recevez le traitement conseillé.</p>
        </a>

        <a class="rv d4 lift" href="<?= e(lienModule('formations')) ?>" style="text-decoration: none; color: #10201A; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #E4EEF9; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#1F4E86" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #4E5A54;">04 · Formations</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Apprenez avec des pros</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4E5A54;">Irrigation connectée, pilotage de drones, IA agricole, agriculture biologique.</p>
        </a>

        <a class="rv d5 lift" href="<?= e(lienModule('olivier')) ?>" style="text-decoration: none; color: #10201A; background: #EBDDF3; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #FFFFFF; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#6B2C83" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="animation: sway 5s ease-in-out infinite; transform-origin: 12px 22px;"><path d="M12 22v-8"/><path d="M12 14c-4 0-7-3-7-7 4 0 7 3 7 7Zm0 0c4 0 7-3 7-7-4 0-7 3-7 7Z"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #6B2C83;">05 · Adopte un olivier</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Parrainez un arbre</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4A2F57;">Soutenez un agriculteur et recevez votre part d’huile d’olive.</p>
        </a>

        <a class="rv d6 lift" href="<?= e(lienModule('support')) ?>" style="text-decoration: none; color: #10201A; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #F6E3DA; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#8A3A1C" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #4E5A54;">06 · Support</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Une équipe qui répond</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4E5A54;">Commande, location ou diagnostic : suivez chaque demande jusqu’à sa résolution.</p>
        </a>
      </div>
    </div>
  </section>

  <section style="position: relative; background: #06120D; overflow: hidden;">
    <div aria-hidden="true" style="position: absolute; left: 50%; top: 50%; width: 900px; height: 900px; margin: -450px 0 0 -450px; border-radius: 50%; background: #1F7A5A; filter: blur(180px); opacity: .35; animation: glow 10s ease-in-out infinite;"></div>
    <div style="position: relative; max-width: 1320px; margin: 0 auto; padding: 140px 32px; display: flex; flex-wrap: wrap; gap: 72px; align-items: center;">
      <div style="flex: 1 1 480px; min-width: 0; display: flex; flex-direction: column; gap: 28px;">
        <span class="rv" style="color: #86E3CE; font-size: 13px; font-weight: 600; letter-spacing: 2.5px; text-transform: uppercase;">Diagnostic IA</span>
        <h2 class="rv d1" style="margin: 0; font-family: var(--font-title); font-weight: 800; font-size: clamp(40px, 5vw, 76px); line-height: 0.94; letter-spacing: -2.4px; color: #F4F8F6;">Voyez la maladie avant qu’elle ne gagne la parcelle.</h2>
        <p class="rv d2" style="margin: 0; font-size: 18px; line-height: 1.65; color: #A9BBB2; max-width: 520px;">Photographiez une feuille. L’IA propose la maladie la plus probable, son niveau de confiance et le traitement adapté — puis garde tout dans votre historique.</p>
        <div class="rv d3" style="display: flex; flex-wrap: wrap; gap: 12px;">
          <a class="btn-glow" href="<?= e(lienModule('diagnostic')) ?>" style="text-decoration: none; background: #86E3CE; color: #06120D; font-weight: 700; font-size: 16px; padding: 18px 30px; border-radius: 999px;">Lancer un diagnostic</a>
          <a href="<?= e(lienModule('diagnostic')) ?>" style="text-decoration: none; color: #EAF2EE; border: 1px solid rgba(234,242,238,0.25); font-weight: 600; font-size: 16px; padding: 17px 28px; border-radius: 999px;">Voir comment ça marche</a>
        </div>
      </div>
      <div class="rv d2" style="flex: 1 1 460px; min-width: 0; display: flex; justify-content: center;">
        <div style="position: relative; width: 420px; max-width: 100%; aspect-ratio: 4 / 5; border-radius: 36px; background: #0D2219; border: 1px solid rgba(234,242,238,0.12); overflow: hidden; box-shadow: 0 60px 120px -40px rgba(0,0,0,.8);">
          <div style="position: absolute; inset: 0; display: grid; place-items: center;">
            <svg width="62%" viewBox="0 0 24 24" fill="none" stroke="#86E3CE" stroke-width="0.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/><path d="M8 12c2 0 4-1 6-3M9 16c2-.5 4-1.5 6-4" stroke-opacity=".5"/><circle cx="11" cy="13" r="0.9" fill="#F08A6B" stroke="none"/><circle cx="14.5" cy="9.5" r="0.6" fill="#F08A6B" stroke="none"/><circle cx="12.5" cy="15.5" r="0.5" fill="#F08A6B" stroke="none"/></svg>
          </div>
          <span aria-hidden="true" style="position: absolute; left: 0; right: 0; height: 3px; background: #86E3CE; box-shadow: 0 0 30px 8px rgba(134,227,206,.5); animation: scan 4s ease-in-out infinite;"></span>
          <span aria-hidden="true" style="position: absolute; left: 24px; top: 24px; width: 36px; height: 36px; border-left: 2px solid #86E3CE; border-top: 2px solid #86E3CE; border-radius: 8px 0 0 0;"></span>
          <span aria-hidden="true" style="position: absolute; right: 24px; top: 24px; width: 36px; height: 36px; border-right: 2px solid #86E3CE; border-top: 2px solid #86E3CE; border-radius: 0 8px 0 0;"></span>
          <span aria-hidden="true" style="position: absolute; left: 24px; bottom: 24px; width: 36px; height: 36px; border-left: 2px solid #86E3CE; border-bottom: 2px solid #86E3CE; border-radius: 0 0 0 8px;"></span>
          <span aria-hidden="true" style="position: absolute; right: 24px; bottom: 24px; width: 36px; height: 36px; border-right: 2px solid #86E3CE; border-bottom: 2px solid #86E3CE; border-radius: 0 0 8px 0;"></span>
          <div style="position: absolute; left: 28px; right: 28px; bottom: 28px; background: rgba(6,18,13,0.82); border: 1px solid rgba(134,227,206,0.25); border-radius: 22px; padding: 18px; backdrop-filter: blur(14px); display: flex; justify-content: space-between; align-items: center; gap: 12px; animation: up 1s cubic-bezier(.16,.84,.24,1) 1.6s both;">
            <div><p style="margin: 0; font-size: 12px; color: #86E3CE; font-weight: 600; letter-spacing: 1px; text-transform: uppercase;">Résultat</p><p style="margin: 2px 0 0; font-family: var(--font-title); font-weight: 700; font-size: 24px; color: #F4F8F6;">Mildiou · Tomate</p></div>
            <b style="font-family: var(--font-title); font-size: 30px; color: #86E3CE;">92 %</b>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section style="background: #F4F1EA; color: #10201A;">
    <div style="max-width: 1320px; margin: 0 auto; padding: 120px 32px; display: flex; flex-wrap: wrap; gap: 24px;">
      <div class="rv lift" style="flex: 1.3 1 520px; min-width: 0; background: #2A1236; color: #F6EEF9; border-radius: 38px; padding: 56px; display: flex; flex-direction: column; gap: 24px; position: relative; overflow: hidden; min-height: 460px;">
        <div aria-hidden="true" style="position: absolute; right: -100px; bottom: -100px; width: 420px; height: 420px; border-radius: 50%; background: #C98BDB; filter: blur(110px); opacity: .45; animation: glow 9s ease-in-out infinite;"></div>
        <svg aria-hidden="true" width="260" height="260" viewBox="0 0 24 24" fill="none" stroke="#E3C2EE" stroke-width="0.5" stroke-linecap="round" stroke-linejoin="round" style="position: absolute; right: 40px; bottom: 30px; opacity: .55; animation: sway 7s ease-in-out infinite; transform-origin: 50% 100%;"><path d="M12 22v-8"/><path d="M12 14c-4 0-7-3-7-7 4 0 7 3 7 7Zm0 0c4 0 7-3 7-7-4 0-7 3-7 7Z"/></svg>
        <span style="position: relative; color: #E3C2EE; font-size: 13px; font-weight: 600; letter-spacing: 2.5px; text-transform: uppercase;">Adopte un olivier</span>
        <h2 style="position: relative; margin: 0; font-family: var(--font-title); font-weight: 800; font-size: clamp(36px, 4.4vw, 62px); line-height: 0.95; letter-spacing: -2px; max-width: 560px;">Un arbre. Une famille d’agriculteurs. Votre huile.</h2>
        <p style="position: relative; margin: 0; font-size: 17px; line-height: 1.6; color: #D9C3E2; max-width: 460px;">Choisissez un olivier sur la carte, suivez son journal au fil des saisons et recevez votre part de la récolte.</p>
        <a class="btn-glow" href="<?= e(lienModule('olivier')) ?>" style="position: relative; align-self: flex-start; margin-top: auto; text-decoration: none; background: #F6EEF9; color: #2A1236; font-weight: 700; font-size: 16px; padding: 17px 30px; border-radius: 999px;">Choisir mon olivier</a>
      </div>
      <div class="rv d2" style="flex: 1 1 380px; min-width: 0; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 38px; padding: 40px; display: flex; flex-direction: column; gap: 6px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
          <h2 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 30px; letter-spacing: -0.5px;">Prochaines formations</h2>
          <a href="<?= e(lienModule('formations')) ?>" style="font-weight: 600; font-size: 14px; color: #14382B;">Tout voir</a>
        </div>
        <?php if (!$prochaines): ?>
          <p style="margin: 8px 0 0; color: #4E5A54;">Les prochaines formations seront bientôt annoncées.</p>
        <?php endif; ?>
        <?php foreach ($prochaines as $n => $f): $ts = strtotime($f->getDateFormation()); $fonds = ['#0C1F17', '#E4EEF9', '#EBDDF3']; ?>
        <a class="lift" href="<?= e(lienModule('formations')) ?>" style="text-decoration: none; color: #10201A; display: flex; gap: 18px; align-items: center; padding: 18px; border-radius: 22px;<?= $n === 0 ? ' background: #F4F1EA;' : '' ?>">
          <span style="width: 64px; flex-shrink: 0; text-align: center; background: <?= $fonds[$n % 3] ?>; color: <?= $n === 0 ? '#86E3CE' : '#10201A' ?>; border-radius: 16px; padding: 10px 0;"><b style="display: block; font-family: var(--font-title); font-size: 26px; line-height: 1;"><?= e(date('d', $ts)) ?></b><span style="font-size: 12px; font-weight: 600;"><?= e($mois[(int) date('n', $ts)]) ?></span></span>
          <div style="flex: 1; min-width: 0;"><p style="margin: 0; font-weight: 600;"><?= e($f->getTitre()) ?></p><p style="margin: 2px 0 0; font-size: 14px; color: #4E5A54;"><?= e($f->getTheme()) ?> · <?= e($f->getPlacesRestantes()) ?> place(s) restante(s)</p></div>
        </a>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section style="position: relative; background: #06120D; overflow: hidden;">
    <div aria-hidden="true" style="position: absolute; left: 50%; top: 50%; width: 1100px; height: 520px; margin: -260px 0 0 -550px; border-radius: 50%; background: #86E3CE; filter: blur(170px); opacity: .18; animation: glow 8s ease-in-out infinite;"></div>
    <div style="position: relative; max-width: 1100px; margin: 0 auto; padding: 160px 32px; display: flex; flex-direction: column; align-items: center; gap: 34px; text-align: center;">
      <h2 class="rv" style="margin: 0; font-family: var(--font-title); font-weight: 800; font-size: clamp(44px, 6.4vw, 100px); line-height: 0.92; letter-spacing: -3.4px; color: #F4F8F6;">Prêt à moderniser <span style="color: #86E3CE;">votre exploitation&#160;?</span></h2>
      <p class="rv d1" style="margin: 0; font-size: 19px; line-height: 1.6; color: #A9BBB2; max-width: 600px;">Créez votre compte en une minute et accédez à tous les services AgriNoVa.</p>
      <div class="rv d2" style="display: flex; flex-wrap: wrap; justify-content: center; gap: 14px;">
        <a class="btn-glow" href="<?= e(lienModule('espace')) ?>" style="text-decoration: none; background: #86E3CE; color: #06120D; font-weight: 700; font-size: 17px; padding: 20px 36px; border-radius: 999px;"><?= AuthController::isAuthenticated() ? 'Aller à mon espace' : 'Créer un compte gratuit' ?></a>
        <a href="<?= e(lienModule('marketplace')) ?>" style="text-decoration: none; color: #EAF2EE; border: 1px solid rgba(234,242,238,0.25); font-weight: 600; font-size: 17px; padding: 19px 34px; border-radius: 999px;">Explorer la marketplace</a>
      </div>
    </div>
  </section>

  <?php require __DIR__ . '/_site_footer.php'; ?>
</div>
</body>
</html>
