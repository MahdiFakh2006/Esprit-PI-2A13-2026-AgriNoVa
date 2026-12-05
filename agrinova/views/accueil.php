<?php
/**
 * views/accueil.php — page d'accueil publique (visiteur non connecté).
 * Reprise de la maquette « FO · Accueil » ; les liens mènent à l'inscription ou à la connexion.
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
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/accueil.css">
</head>
<body class="landing">
<?php foreach ($flashes as $flash): ?>
    <div class="alert alert-<?= e($flash['type']) ?> landing-flash" role="status"><?= e($flash['message']) ?></div>
<?php endforeach; ?>
<div style="font-family: var(--font); color: #EAF2EE; background: #06120D; min-height: 100vh; overflow: hidden;">

  <section aria-label="Présentation" style="position: relative; min-height: 940px; overflow: hidden; background: #06120D;">
    <div aria-hidden="true" style="position: absolute; inset: 0; pointer-events: none;">
      <div style="position: absolute; left: -10%; top: -20%; width: 760px; height: 760px; border-radius: 50%; background: #1F7A5A; filter: blur(140px); opacity: 0.55; animation: drift1 22s ease-in-out infinite;"></div>
      <div style="position: absolute; right: -12%; top: 10%; width: 680px; height: 680px; border-radius: 50%; background: #86E3CE; filter: blur(160px); opacity: 0.22; animation: drift2 26s ease-in-out infinite;"></div>
      <div style="position: absolute; left: 35%; bottom: -30%; width: 640px; height: 640px; border-radius: 50%; background: #6B2C83; filter: blur(170px); opacity: 0.28; animation: drift3 30s ease-in-out infinite;"></div>
      <svg width="100%" height="100%" viewBox="0 0 1440 940" preserveAspectRatio="xMidYMid slice" style="position: absolute; inset: 0; opacity: 0.5;">
        <g fill="none" stroke="#86E3CE" stroke-width="1" stroke-opacity="0.22" stroke-dasharray="1400" style="animation: draw 6s cubic-bezier(.16,.84,.24,1) both;">
          <path d="M-20 700 C 240 620, 420 760, 700 680 S 1180 560, 1460 640"/>
          <path d="M-20 750 C 260 670, 440 810, 720 730 S 1200 610, 1460 690"/>
          <path d="M-20 800 C 280 720, 460 860, 740 780 S 1220 660, 1460 740"/>
          <path d="M-20 850 C 300 770, 480 910, 760 830 S 1240 710, 1460 790"/>
          <path d="M-20 900 C 320 820, 500 960, 780 880 S 1260 760, 1460 840"/>
        </g>
        <g stroke="#EAF2EE" stroke-opacity="0.04"><path d="M0 120H1440M0 240H1440M0 360H1440M0 480H1440M0 600H1440M120 0V940M240 0V940M360 0V940M480 0V940M600 0V940M720 0V940M840 0V940M960 0V940M1080 0V940M1200 0V940M1320 0V940"/></g>
      </svg>
      <div style="position: absolute; inset: auto 0 0 0; height: 260px; background: linear-gradient(180deg, rgba(6,18,13,0) 0%, #06120D 100%);"></div>
    </div>

    <header class="rv" style="position: relative; z-index: 3;">
      <div style="max-width: 1320px; margin: 0 auto; padding: 22px 32px; display: flex; flex-wrap: wrap; align-items: center; gap: 16px 44px;">
        <a href="index.php?action=register" style="display: flex; align-items: center; gap: 12px; text-decoration: none; color: #EAF2EE;">
          <span style="width: 40px; height: 40px; border-radius: 13px; background: #86E3CE; display: grid; place-items: center; box-shadow: 0 0 30px rgba(134,227,206,.45);">
            <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="#06120D" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/></svg>
          </span>
          <span style="font-family: var(--font-title); font-weight: 800; font-size: 25px; letter-spacing: -0.5px;">AgriNoVa</span>
        </a>
        <nav aria-label="Navigation principale" style="display: flex; flex-wrap: wrap; gap: 8px 32px; flex: 1 1 420px; justify-content: center; font-size: 15px; font-weight: 500;">
          <a class="navlink" href="index.php?action=register" style="color: #C9D6CF;">Marketplace</a>
          <a class="navlink" href="index.php?action=register" style="color: #C9D6CF;">Location</a>
          <a class="navlink" href="index.php?action=register" style="color: #C9D6CF;">Diagnostic IA</a>
          <a class="navlink" href="index.php?action=register" style="color: #C9D6CF;">Formations</a>
          <a class="navlink" href="index.php?action=register" style="color: #C9D6CF;">Adopte un olivier</a>
        </nav>
        <div style="display: flex; align-items: center; gap: 10px;">
          <a href="index.php?action=login" style="text-decoration: none; color: #EAF2EE; font-weight: 600; font-size: 15px; padding: 12px 10px;">Connexion</a>
          <a class="btn-glow" href="index.php?action=register" style="text-decoration: none; background: rgba(234,242,238,0.08); border: 1px solid rgba(234,242,238,0.2); color: #EAF2EE; font-weight: 600; font-size: 15px; padding: 12px 22px; border-radius: 999px; backdrop-filter: blur(12px);">Créer un compte</a>
        </div>
      </div>
    </header>

    <div style="position: relative; z-index: 2; max-width: 1320px; margin: 0 auto; padding: 70px 32px 80px; display: flex; flex-wrap: wrap; gap: 56px; align-items: center;">
      <div style="flex: 1.1 1 560px; min-width: 0; display: flex; flex-direction: column; gap: 30px;">
        <p class="rv d1" style="margin: 0; align-self: flex-start; display: flex; align-items: center; gap: 10px; border: 1px solid rgba(134,227,206,0.35); background: rgba(134,227,206,0.08); color: #B8F2E4; font-size: 13px; font-weight: 600; letter-spacing: 0.5px; padding: 9px 16px; border-radius: 999px;">
          <span style="width: 8px; height: 8px; border-radius: 50%; background: #86E3CE; animation: pulse 2s ease-out infinite;"></span>
          Agriculture intelligente · Tunisie 2026
        </p>
        <h1 style="margin: 0; font-family: var(--font-title); font-weight: 800; font-size: clamp(52px, 7.2vw, 108px); line-height: 0.92; letter-spacing: -3.5px; color: #F4F8F6;">
          <span class="line"><span style="animation-delay: .15s;">Cultivez</span></span>
          <span class="line"><span style="animation-delay: .3s;">l’avenir de</span></span>
          <span class="line"><span style="animation-delay: .45s; color: #86E3CE;">votre terre.</span></span>
        </h1>
        <p class="rv d5" style="margin: 0; font-size: 20px; line-height: 1.55; color: #A9BBB2; max-width: 560px;">Matériel intelligent, diagnostic des cultures par IA, location et formations — réunis dans une seule plateforme pensée pour les agriculteurs tunisiens.</p>

        <form class="rv d6" method="get" action="index.php" role="search" aria-label="Rechercher du matériel" style="background: rgba(234,242,238,0.06); border: 1px solid rgba(234,242,238,0.14); border-radius: 24px; padding: 8px; display: flex; flex-direction: column; gap: 8px; backdrop-filter: blur(18px); max-width: 640px; box-shadow: 0 30px 80px -30px rgba(0,0,0,.6);">
          <div style="display: flex; gap: 4px; padding: 4px;">
            <input type="radio" name="mode" value="achat" id="m-achat" class="sr" checked><label for="m-achat" class="mode">Acheter</label>
            <input type="radio" name="mode" value="location" id="m-location" class="sr"><label for="m-location" class="mode">Louer</label>
          </div>
          <input type="hidden" name="action" value="catalogue">
          <div style="display: flex; flex-wrap: wrap; gap: 8px;">
            <label for="q" style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0);">Matériel recherché</label>
            <input id="q" type="search" name="q" placeholder="Capteur, drone, station météo…" maxlength="100" style="flex: 1 1 240px; min-width: 0; height: 54px; border: 1px solid rgba(234,242,238,0.1); background: rgba(6,18,13,0.55); border-radius: 15px; padding: 0 18px; font-size: 16px; color: #EAF2EE;">
            <button class="btn-glow" type="submit" style="height: 54px; padding: 0 28px; border: none; border-radius: 15px; background: #86E3CE; color: #06120D; font-size: 16px; font-weight: 700; cursor: pointer;">Rechercher</button>
          </div>
        </form>

        <div class="rv d7" style="display: flex; flex-wrap: wrap; gap: 28px; padding-top: 6px;">
          <div><b style="display: block; font-family: var(--font-title); font-size: 34px; color: #F4F8F6;">6</b><span style="font-size: 14px; color: #8FA399;">services connectés</span></div>
          <div style="width: 1px; background: rgba(234,242,238,0.15);"></div>
          <div><b style="display: block; font-family: var(--font-title); font-size: 34px; color: #F4F8F6;">3</b><span style="font-size: 14px; color: #8FA399;">profils : agriculteur, vendeur, parrain</span></div>
          <div style="width: 1px; background: rgba(234,242,238,0.15);"></div>
          <div><b style="display: block; font-family: var(--font-title); font-size: 34px; color: #F4F8F6;">1</b><span style="font-size: 14px; color: #8FA399;">seul compte</span></div>
        </div>
      </div>

      <div aria-label="Aperçu du tableau de bord d’une exploitation" style="flex: 1 1 500px; min-width: 0; position: relative; height: 640px;">
        <div aria-hidden="true" style="position: absolute; left: 50%; top: 50%; width: 520px; height: 520px; margin: -260px 0 0 -260px; border-radius: 50%; border: 1px solid rgba(134,227,206,0.18); animation: spin 60s linear infinite;">
          <span style="position: absolute; left: 50%; top: -5px; width: 10px; height: 10px; border-radius: 50%; background: #86E3CE; box-shadow: 0 0 20px #86E3CE;"></span>
        </div>
        <div aria-hidden="true" style="position: absolute; left: 50%; top: 50%; width: 380px; height: 380px; margin: -190px 0 0 -190px; border-radius: 50%; border: 1px dashed rgba(234,242,238,0.12); animation: spin 40s linear infinite reverse;"></div>

        <div class="rv d4" style="position: absolute; left: 6%; top: 40px; width: 330px;">
          <div style="animation: float 7s ease-in-out infinite; background: rgba(13,32,24,0.78); border: 1px solid rgba(234,242,238,0.12); border-radius: 26px; padding: 20px; backdrop-filter: blur(20px); box-shadow: 0 40px 80px -30px rgba(0,0,0,.7); display: flex; flex-direction: column; gap: 14px;">
            <div style="display: flex; justify-content: space-between; align-items: center;">
              <span style="font-size: 12px; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; color: #8FA399;">Diagnostic IA</span>
              <span style="display: flex; align-items: center; gap: 6px; font-size: 12px; font-weight: 600; color: #86E3CE;"><span style="width: 7px; height: 7px; border-radius: 50%; background: #86E3CE; animation: pulse 1.6s ease-out infinite;"></span>Analyse…</span>
            </div>
            <div style="position: relative; height: 150px; border-radius: 18px; background: #12301F; overflow: hidden; display: grid; place-items: center;">
              <svg width="92" height="92" viewBox="0 0 24 24" fill="none" stroke="#86E3CE" stroke-width="1.1" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"/><path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"/><circle cx="11" cy="13" r="1.3" fill="#F08A6B" stroke="none"/><circle cx="14.5" cy="9.5" r="0.9" fill="#F08A6B" stroke="none"/></svg>
              <span aria-hidden="true" style="position: absolute; left: 0; right: 0; height: 2px; background: #86E3CE; box-shadow: 0 0 18px 4px rgba(134,227,206,.6); animation: scan 3.2s ease-in-out infinite;"></span>
              <span aria-hidden="true" style="position: absolute; inset: 12px; border: 1px solid rgba(134,227,206,0.35); border-radius: 12px;"></span>
            </div>
            <div style="display: flex; justify-content: space-between; align-items: baseline;">
              <div><p style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 22px; color: #F4F8F6;">Œil de paon</p><p style="margin: 2px 0 0; font-size: 13px; color: #8FA399;">Olivier · Chemlali</p></div>
              <b style="font-family: var(--font-title); font-size: 26px; color: #86E3CE;">87 %</b>
            </div>
            <div style="height: 6px; border-radius: 999px; background: rgba(234,242,238,0.1); overflow: hidden;"><div style="width: 87%; height: 100%; border-radius: 999px; background: #86E3CE; transform-origin: left; animation: growx 2s cubic-bezier(.16,.84,.24,1) 1.2s both;"></div></div>
          </div>
        </div>

        <div class="rv d6" style="position: absolute; right: 2%; top: 150px; width: 220px;">
          <div style="animation: floatb 8s ease-in-out infinite; background: rgba(13,32,24,0.78); border: 1px solid rgba(234,242,238,0.12); border-radius: 24px; padding: 18px; backdrop-filter: blur(20px); box-shadow: 0 40px 80px -30px rgba(0,0,0,.7); display: flex; flex-direction: column; align-items: center; gap: 8px;">
            <span style="font-size: 12px; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; color: #8FA399;">Humidité du sol</span>
            <div style="position: relative; width: 120px; height: 120px;">
              <svg width="120" height="120" viewBox="0 0 120 120" aria-hidden="true" style="transform: rotate(-90deg);">
                <circle cx="60" cy="60" r="48" fill="none" stroke="rgba(234,242,238,0.1)" stroke-width="10"/>
                <circle cx="60" cy="60" r="48" fill="none" stroke="#86E3CE" stroke-width="10" stroke-linecap="round" stroke-dasharray="302" stroke-dashoffset="96" style="animation: ring 2.4s cubic-bezier(.16,.84,.24,1) 1s both;"/>
              </svg>
              <b style="position: absolute; inset: 0; display: grid; place-items: center; font-family: var(--font-title); font-size: 30px; color: #F4F8F6;">68 %</b>
            </div>
            <span style="font-size: 13px; color: #86E3CE; font-weight: 600;">Optimal</span>
          </div>
        </div>

        <div class="rv d7" style="position: absolute; left: 0; bottom: 30px; width: 300px;">
          <div style="animation: floatb 9s ease-in-out infinite; background: rgba(13,32,24,0.78); border: 1px solid rgba(234,242,238,0.12); border-radius: 24px; padding: 18px; backdrop-filter: blur(20px); box-shadow: 0 40px 80px -30px rgba(0,0,0,.7); display: flex; flex-direction: column; gap: 12px;">
            <span style="font-size: 12px; font-weight: 600; letter-spacing: 1.5px; text-transform: uppercase; color: #8FA399;">Arrosage · 7 derniers jours</span>
            <div aria-hidden="true" style="display: flex; align-items: flex-end; gap: 8px; height: 80px;">
              <span style="flex: 1; height: 45%; border-radius: 6px; background: rgba(134,227,206,0.35); transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.3s both;"></span>
              <span style="flex: 1; height: 62%; border-radius: 6px; background: rgba(134,227,206,0.35); transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.4s both;"></span>
              <span style="flex: 1; height: 38%; border-radius: 6px; background: rgba(134,227,206,0.35); transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.5s both;"></span>
              <span style="flex: 1; height: 74%; border-radius: 6px; background: rgba(134,227,206,0.35); transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.6s both;"></span>
              <span style="flex: 1; height: 55%; border-radius: 6px; background: rgba(134,227,206,0.35); transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.7s both;"></span>
              <span style="flex: 1; height: 82%; border-radius: 6px; background: rgba(134,227,206,0.35); transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.8s both;"></span>
              <span style="flex: 1; height: 60%; border-radius: 6px; background: #86E3CE; transform-origin: bottom; animation: growy 1s cubic-bezier(.16,.84,.24,1) 1.9s both;"></span>
            </div>
            <p style="margin: 0; font-size: 13px; color: #A9BBB2;">−18 % d’eau par rapport à la saison passée</p>
          </div>
        </div>

        <div class="rv d8" style="position: absolute; right: 4%; bottom: 60px; width: 270px;">
          <div style="animation: float 6.5s ease-in-out infinite; background: #86E3CE; color: #06120D; border-radius: 22px; padding: 18px; box-shadow: 0 30px 70px -20px rgba(134,227,206,.45); display: flex; gap: 14px; align-items: center;">
            <span style="width: 48px; height: 48px; flex-shrink: 0; border-radius: 15px; background: #06120D; display: grid; place-items: center;"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#86E3CE" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="5" r="2.5"/><circle cx="19" cy="5" r="2.5"/><circle cx="5" cy="19" r="2.5"/><circle cx="19" cy="19" r="2.5"/><rect x="8" y="9" width="8" height="6" rx="2"/><path d="M7 7l2 2M17 7l-2 2M7 17l2-2M17 17l-2-2"/></svg></span>
            <div><p style="margin: 0; font-weight: 700; font-size: 15px;">Drone T20 en mission</p><p style="margin: 2px 0 0; font-size: 13px; font-weight: 500;">Loué · 250 DT / jour</p></div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <section aria-label="Nos services" style="border-top: 1px solid rgba(234,242,238,0.08); border-bottom: 1px solid rgba(234,242,238,0.08); overflow: hidden; background: #06120D;">
    <div aria-hidden="true" style="display: flex; width: max-content; animation: marquee 38s linear infinite; padding: 26px 0; font-family: var(--font-title); font-weight: 700; font-size: 34px; letter-spacing: -0.5px; color: #3E5A4D; white-space: nowrap;">
      <span style="padding: 0 28px;">Capteurs connectés</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Drones agricoles</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Diagnostic IA</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Location de matériel</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Formations</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Adopte un olivier</span><span style="color: #86E3CE;">✦</span>
      <span style="padding: 0 28px;">Capteurs connectés</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Drones agricoles</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Diagnostic IA</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Location de matériel</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Formations</span><span style="color: #86E3CE;">✦</span><span style="padding: 0 28px;">Adopte un olivier</span><span style="color: #86E3CE;">✦</span>
    </div>
    <p style="position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); margin: 0;">Capteurs connectés, drones agricoles, diagnostic IA, location de matériel, formations, Adopte un olivier.</p>
  </section>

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
        <a class="rv d1 lift" href="index.php?action=register" style="grid-row: span 2; text-decoration: none; color: #EAF2EE; background: #0C1F17; border-radius: 30px; padding: 36px; display: flex; flex-direction: column; justify-content: space-between; gap: 40px; min-height: 460px; position: relative; overflow: hidden;">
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

        <a class="rv d2 lift" href="index.php?action=register" style="text-decoration: none; color: #10201A; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #FFF1C9; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#7A5A00" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #4E5A54;">02 · Location</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Louez au lieu d’acheter</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4E5A54;">Un drone pour trois jours, une station pour la saison : payez seulement l’usage.</p>
        </a>

        <a class="rv d3 lift" href="index.php?action=register" style="text-decoration: none; color: #10201A; background: #D7F3E9; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #FFFFFF; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#14382B" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2"/><path d="M12 8a4 4 0 0 0-4 4c2 0 4-1 4-4Zm0 0a4 4 0 0 1 4 4c-2 0-4-1-4-4Zm0 0v8"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #14382B;">03 · Diagnostic IA</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Une photo, un diagnostic</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #2C4A3D;">Détectez une maladie en quelques secondes et recevez le traitement conseillé.</p>
        </a>

        <a class="rv d4 lift" href="index.php?action=register" style="text-decoration: none; color: #10201A; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #E4EEF9; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#1F4E86" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 10 12 5 2 10l10 5 10-5Z"/><path d="M6 12v5c3 2 9 2 12 0v-5"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #4E5A54;">04 · Formations</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Apprenez avec des pros</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4E5A54;">Irrigation connectée, pilotage de drones, IA agricole, agriculture biologique.</p>
        </a>

        <a class="rv d5 lift" href="index.php?action=register" style="text-decoration: none; color: #10201A; background: #EBDDF3; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
          <span style="width: 54px; height: 54px; border-radius: 17px; background: #FFFFFF; display: grid; place-items: center;"><svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#6B2C83" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="animation: sway 5s ease-in-out infinite; transform-origin: 12px 22px;"><path d="M12 22v-8"/><path d="M12 14c-4 0-7-3-7-7 4 0 7 3 7 7Zm0 0c4 0 7-3 7-7-4 0-7 3-7 7Z"/></svg></span>
          <span style="font-size: 13px; font-weight: 600; letter-spacing: 2px; text-transform: uppercase; color: #6B2C83;">05 · Adopte un olivier</span>
          <h3 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 27px;">Parrainez un arbre</h3>
          <p style="margin: 0; font-size: 15px; line-height: 1.6; color: #4A2F57;">Soutenez un agriculteur et recevez votre part d’huile d’olive.</p>
        </a>

        <a class="rv d6 lift" href="index.php?action=register" style="text-decoration: none; color: #10201A; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 30px; padding: 32px; display: flex; flex-direction: column; gap: 18px;">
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
          <a class="btn-glow" href="index.php?action=register" style="text-decoration: none; background: #86E3CE; color: #06120D; font-weight: 700; font-size: 16px; padding: 18px 30px; border-radius: 999px;">Lancer un diagnostic</a>
          <a href="index.php?action=register" style="text-decoration: none; color: #EAF2EE; border: 1px solid rgba(234,242,238,0.25); font-weight: 600; font-size: 16px; padding: 17px 28px; border-radius: 999px;">Voir comment ça marche</a>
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
        <a class="btn-glow" href="index.php?action=register" style="position: relative; align-self: flex-start; margin-top: auto; text-decoration: none; background: #F6EEF9; color: #2A1236; font-weight: 700; font-size: 16px; padding: 17px 30px; border-radius: 999px;">Choisir mon olivier</a>
      </div>
      <div class="rv d2" style="flex: 1 1 380px; min-width: 0; background: #FFFFFF; border: 1px solid #E4DFD4; border-radius: 38px; padding: 40px; display: flex; flex-direction: column; gap: 6px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">
          <h2 style="margin: 0; font-family: var(--font-title); font-weight: 700; font-size: 30px; letter-spacing: -0.5px;">Prochaines formations</h2>
          <a href="index.php?action=register" style="font-weight: 600; font-size: 14px; color: #14382B;">Tout voir</a>
        </div>
        <?php if (!$prochaines): ?>
          <p style="margin: 8px 0 0; color: #4E5A54;">Les prochaines formations seront bientôt annoncées.</p>
        <?php endif; ?>
        <?php foreach ($prochaines as $n => $f): $ts = strtotime($f->getDateFormation()); $fonds = ['#0C1F17', '#E4EEF9', '#EBDDF3']; ?>
        <a class="lift" href="index.php?action=register" style="text-decoration: none; color: #10201A; display: flex; gap: 18px; align-items: center; padding: 18px; border-radius: 22px;<?= $n === 0 ? ' background: #F4F1EA;' : '' ?>">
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
        <a class="btn-glow" href="index.php?action=register" style="text-decoration: none; background: #86E3CE; color: #06120D; font-weight: 700; font-size: 17px; padding: 20px 36px; border-radius: 999px;">Créer un compte gratuit</a>
        <a href="index.php?action=register" style="text-decoration: none; color: #EAF2EE; border: 1px solid rgba(234,242,238,0.25); font-weight: 600; font-size: 17px; padding: 19px 34px; border-radius: 999px;">Explorer la marketplace</a>
      </div>
    </div>
  </section>

  <footer style="background: #040C08; color: #8FA399; border-top: 1px solid rgba(234,242,238,0.08);">
    <div style="max-width: 1320px; margin: 0 auto; padding: 80px 32px 40px; display: flex; flex-direction: column; gap: 64px;">
      <div style="display: flex; flex-wrap: wrap; gap: 48px; justify-content: space-between;">
        <div style="flex: 1 1 300px; display: flex; flex-direction: column; gap: 16px; max-width: 380px;">
          <span style="font-family: var(--font-title); font-weight: 800; font-size: 34px; color: #F4F8F6;">AgriNoVa</span>
          <p style="margin: 0; font-size: 15px; line-height: 1.65;">L’intelligence au service de la terre. Une plateforme pour une agriculture tunisienne plus moderne et plus durable.</p>
        </div>
        <nav aria-label="Plateforme" style="display: flex; flex-direction: column; gap: 12px; font-size: 15px;">
          <span style="color: #F4F8F6; font-weight: 600; margin-bottom: 4px;">Plateforme</span>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Marketplace</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Location</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Diagnostic IA</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Formations</a>
        </nav>
        <nav aria-label="Communauté" style="display: flex; flex-direction: column; gap: 12px; font-size: 15px;">
          <span style="color: #F4F8F6; font-weight: 600; margin-bottom: 4px;">Communauté</span>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Adopte un olivier</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Devenir vendeur</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Support</a>
        </nav>
        <nav aria-label="Informations" style="display: flex; flex-direction: column; gap: 12px; font-size: 15px;">
          <span style="color: #F4F8F6; font-weight: 600; margin-bottom: 4px;">Informations</span>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Conditions d’utilisation</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Confidentialité</a>
          <a class="navlink" href="index.php?action=register" style="color: #8FA399; align-self: flex-start;">Contact</a>
        </nav>
      </div>
      <p aria-hidden="true" style="margin: 0; font-family: var(--font-title); font-weight: 800; font-size: clamp(80px, 15vw, 230px); line-height: 0.8; letter-spacing: -8px; color: #0E1F17; text-align: center;">AgriNoVa</p>
      <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; padding-top: 28px; border-top: 1px solid rgba(234,242,238,0.08); font-size: 13px;">
        <span>© 2026 AgriNoVa · Projet développé à Esprit School of Engineering</span>
        <span>Fait en Tunisie</span>
      </div>
    </div>
  </footer>
</div>
</body>
</html>
