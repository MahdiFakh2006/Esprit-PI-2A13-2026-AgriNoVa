/**
 * assets/js/biometrie.js
 * Connexion « visage + geste secret » : toute l'IA tourne dans le navigateur (bibliothèque Human, licence MIT).
 *
 *   mode « setup » : enregistre l'empreinte du visage et laisse choisir 3 gestes ;
 *   mode « login » : visage → sourire (preuve de vie) → 3 gestes secrets → envoi au serveur.
 *
 * Le serveur (BiometrieController.php) refait toutes les vérifications importantes :
 * comparaison des visages et contrôle des gestes. Ce script ne décide jamais seul.
 */
import { Human } from './human/human.esm.js';

// Réglages : seuils de confiance (0 à 1) et durées (millisecondes)
const SEUILS = {
    visage: 0.75,        // le détecteur est sûr qu'il s'agit d'un visage
    reel: 0.35,          // anti-photo : visage réel, pas une image imprimée ou un écran
    vivant: 0.35,        // preuve de vie : visage vivant (modèle « liveness »)
    sourire: 0.6,        // émotion « happy »
    neutre: 0.3,         // en dessous : visage neutre (pas de sourire)
    main: 0.6,           // la main est bien détectée
    imagesVisage: 6,     // nombre d'images moyennées pour l'empreinte du visage
    maintienSourire: 500,
    maintienGeste: 700,  // un geste doit être tenu ce temps-là pour compter
    pauseGeste: 400,     // main baissée (aucun geste) avant le geste suivant
};

const NOMS = {
    main_ouverte: '✋ Main ouverte',
    poing: '✊ Poing fermé',
    victoire: '✌️ Victoire',
    pouce: '👍 Pouce levé',
    index: '☝️ Index levé',
};

const CONFIG = {
    modelBasePath: 'assets/models/human/',   // modèles stockés dans le projet : marche sans Internet
    backend: 'webgl',
    debug: false,
    cacheSensitivity: 0,
    filter: { enabled: true, equalization: false, flip: false },
    face: {
        enabled: true,
        detector: { rotation: false, maxDetected: 1, minConfidence: 0.5 },
        mesh: { enabled: true },
        attention: { enabled: false },
        iris: { enabled: false },
        description: { enabled: true },   // empreinte du visage (1024 nombres)
        emotion: { enabled: true },       // pour le sourire
        antispoof: { enabled: true },     // photo / écran ?
        liveness: { enabled: true },      // visage vivant ?
    },
    hand: { enabled: true, maxDetected: 1, minConfidence: 0.5, landmarks: true },
    body: { enabled: false },
    object: { enabled: false },
    gesture: { enabled: false },
    segmentation: { enabled: false },
};

/**
 * Reconnaît le geste à partir de l'état de chaque doigt calculé par Human :
 * curl = « none » (tendu), « half » ou « full » (plié) ; direction = « verticalUp », etc.
 */
export function classerGeste(main) {
    const d = main && main.landmarks;
    if (!d || !d.index || !d.thumb) return null;
    const tendu = (doigt) => d[doigt].curl === 'none';
    const plie = (doigt) => d[doigt].curl === 'half' || d[doigt].curl === 'full';
    const quatre = ['index', 'middle', 'ring', 'pinky'];

    if (quatre.every(tendu)) return 'main_ouverte';
    if (tendu('index') && tendu('middle') && plie('ring') && plie('pinky')) return 'victoire';
    if (tendu('index') && plie('middle') && plie('ring') && plie('pinky')) return 'index';
    if (quatre.every(plie)) {
        return tendu('thumb') && /Up/.test(d.thumb.direction) ? 'pouce' : 'poing';
    }
    return null;
}

const racine = document.querySelector('[data-bio]');
if (racine) demarrerModule(racine);

function demarrerModule(root) {
    const mode = root.dataset.bio;                       // « setup » ou « login »
    const nbGestes = Number(root.dataset.nbGestes) || 3;
    const $ = (id) => document.getElementById(id);
    const video = $('bio-video');
    const canvas = $('bio-canvas');
    const ctx = canvas.getContext('2d');
    const status = $('bio-status');
    const champVisage = $('bio-descripteur');
    const champGestes = $('bio-gestes');
    const form = $('bio-form');

    const human = new Human(CONFIG);
    const etat = {
        etape: 'attente', empreintes: [], gestes: [], candidat: null, depuis: 0,
        libre: true, libreDepuis: 0, sourireDepuis: 0, neutreVu: false, fini: false,
    };

    const afficher = (texte, type = '') => {
        status.textContent = texte;
        status.dataset.type = type;
    };
    const marquer = (etape, classe) => {
        const bloc = root.querySelector(`[data-step="${etape}"]`);
        if (bloc) bloc.classList.add(classe);
    };
    const changerEtape = (suivante) => {
        if (etat.etape !== 'attente') marquer(etat.etape, 'is-done');
        etat.etape = suivante;
        marquer(suivante, 'is-active');
    };

    // ---------- Cases des gestes ----------
    const cases = $('bio-slots');
    const dessinerCases = () => {
        cases.innerHTML = '';
        for (let i = 0; i < nbGestes; i++) {
            const g = etat.gestes[i];
            const span = document.createElement('span');
            span.className = 'bio-slot' + (g ? ' is-filled' : '');
            // En connexion, on affiche un point et pas l'émoji : personne ne voit le secret par-dessus l'épaule
            span.textContent = g ? (mode === 'setup' ? NOMS[g].split(' ')[0] : '●') : String(i + 1);
            cases.appendChild(span);
        }
        if (mode === 'setup') majBoutonActiver();
    };
    $('bio-reset').addEventListener('click', () => {
        etat.gestes = [];
        etat.libre = false;
        dessinerCases();
    });

    // ---------- Mode « setup » : choix des gestes dans la palette ----------
    const majBoutonActiver = () => {
        champGestes.value = etat.gestes.length === nbGestes ? etat.gestes.join(',') : '';
        $('bio-submit').disabled = !(champVisage.value && champGestes.value);
        if (champGestes.value) marquer('gestes', 'is-done');
        else root.querySelector('[data-step="gestes"]').classList.remove('is-done');
    };
    if (mode === 'setup') {
        root.querySelectorAll('[data-geste]').forEach((bouton) => {
            bouton.addEventListener('click', () => {
                if (etat.gestes.length < nbGestes) etat.gestes.push(bouton.dataset.geste);
                dessinerCases();
            });
        });
    }
    dessinerCases();

    // ---------- Chargement de l'IA (en arrière-plan dès l'ouverture de la page) ----------
    afficher('Chargement de l’intelligence artificielle…');
    const chargement = human.load()
        .then(() => afficher('Prêt. Démarrez la caméra.'))
        .catch((e) => {
            console.error(e);
            afficher('Impossible de charger l’IA dans ce navigateur. Utilisez Chrome, Edge ou Firefox récent.', 'error');
            throw e;
        });

    $('bio-start').addEventListener('click', demarrerCamera);
    if (mode === 'login' && root.dataset.auto === '1') demarrerCamera();

    async function demarrerCamera() {
        let flux;
        try {
            flux = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } }, audio: false,
            });
        } catch (e) {
            afficher('Caméra inaccessible : autorisez-la dans le navigateur (icône 🔒 de la barre d’adresse)'
                + (mode === 'login' ? ', ou utilisez le code par e-mail.' : '.'), 'error');
            return;
        }
        video.srcObject = flux;
        await video.play();
        $('bio-placeholder').hidden = true;
        try { await chargement; } catch (e) { return; }
        canvas.width = video.videoWidth;
        canvas.height = video.videoHeight;
        changerEtape('visage');
        boucle();
    }

    function arreterCamera() {
        etat.fini = true;
        if (video.srcObject) video.srcObject.getTracks().forEach((t) => t.stop());
    }

    // ---------- Boucle d'analyse : une image après l'autre ----------
    async function boucle() {
        if (etat.fini) return;
        const avecVisage = etat.etape === 'visage' || etat.etape === 'sourire';
        const avecMain = etat.etape === 'gestes';
        const resultat = await human.detect(video, {
            face: { enabled: avecVisage },
            hand: { enabled: avecMain },
        });
        dessiner(resultat);
        if (etat.etape === 'visage') etapeVisage(resultat);
        else if (etat.etape === 'sourire') etapeSourire(resultat);
        else if (etat.etape === 'gestes') etapeGestes(resultat);
        requestAnimationFrame(boucle);
    }

    function etapeVisage(r) {
        if (r.face.length === 0) return afficher('Placez votre visage au centre de l’image.');
        if (r.face.length > 1) return afficher('Une seule personne devant la caméra, s’il vous plaît.', 'warn');
        const f = r.face[0];
        if (f.score < SEUILS.visage || !f.embedding || f.embedding.length === 0) {
            return afficher('Rapprochez-vous un peu et regardez la caméra.');
        }
        if ((f.real ?? 1) < SEUILS.reel || (f.live ?? 1) < SEUILS.vivant) {
            return afficher('Anti-fraude : on dirait une photo ou un écran. Montrez votre vrai visage, bien éclairé.', 'warn');
        }
        if (scoreJoie(f) < SEUILS.neutre) etat.neutreVu = true;
        etat.empreintes.push(Array.from(f.embedding));
        $('bio-face-progress').style.width = Math.min(100, 100 * etat.empreintes.length / SEUILS.imagesVisage) + '%';
        afficher('Visage détecté, ne bougez pas…', 'ok');
        if (etat.empreintes.length < SEUILS.imagesVisage) return;

        // Moyenne de plusieurs images : empreinte plus stable
        const taille = etat.empreintes[0].length;
        const moyenne = new Array(taille).fill(0);
        etat.empreintes.forEach((e) => e.forEach((v, i) => { moyenne[i] += v / etat.empreintes.length; }));
        champVisage.value = JSON.stringify(moyenne.map((v) => Math.round(v * 1e5) / 1e5));

        if (mode === 'setup') {
            afficher('✔ Visage enregistré. Choisissez maintenant vos gestes.', 'ok');
            changerEtape('gestes');
            majBoutonActiver();
        } else {
            afficher('✔ Visage reconnu. Maintenant, souriez !', 'ok');
            changerEtape('sourire');
        }
    }

    const scoreJoie = (f) => (f && f.emotion ? (f.emotion.find((e) => e.emotion === 'happy') || {}).score || 0 : 0);

    function etapeSourire(r) {
        const f = r.face[0];
        const joie = scoreJoie(f);
        // Preuve de vie : il faut PASSER d'un visage neutre à un sourire.
        // Une photo (même souriante) ne peut pas changer d'expression.
        if (!etat.neutreVu) {
            if (f && joie < SEUILS.neutre) etat.neutreVu = true;
            else return afficher('Ne souriez pas encore : gardez un visage neutre une seconde…', 'warn');
        }
        if (joie < SEUILS.sourire) {
            etat.sourireDepuis = 0;
            return afficher('Souriez 😀');
        }
        if (!etat.sourireDepuis) etat.sourireDepuis = performance.now();
        afficher('Beau sourire, gardez-le…', 'ok');
        if (performance.now() - etat.sourireDepuis >= SEUILS.maintienSourire) {
            afficher('✔ Preuve de vie validée. Faites votre 1er geste secret.', 'ok');
            changerEtape('gestes');
        }
    }

    function etapeGestes(r) {
        const main = r.hand.find((h) => h.score >= SEUILS.main);
        const geste = main ? classerGeste(main) : null;
        const maintenant = performance.now();

        if (mode === 'setup') {
            $('bio-live').textContent = geste ? NOMS[geste] : (main ? 'geste non reconnu' : 'aucune main');
            return;
        }

        // Après un geste capturé, il faut baisser la main un instant avant le suivant
        if (!etat.libre) {
            if (geste) { etat.libreDepuis = 0; return; }
            if (!etat.libreDepuis) etat.libreDepuis = maintenant;
            if (maintenant - etat.libreDepuis >= SEUILS.pauseGeste) { etat.libre = true; etat.candidat = null; }
            return afficher(`Geste ${etat.gestes.length + 1} sur ${nbGestes} : montrez-le.`);
        }
        if (!geste) {
            etat.candidat = null;
            return afficher(main ? 'Main détectée, faites un geste.' : `Geste ${etat.gestes.length + 1} sur ${nbGestes} : montrez votre main.`);
        }
        if (geste !== etat.candidat) { etat.candidat = geste; etat.depuis = maintenant; }
        afficher('Geste détecté, gardez-le…', 'ok');
        if (maintenant - etat.depuis < SEUILS.maintienGeste) return;

        etat.gestes.push(geste);
        etat.libre = false;
        etat.libreDepuis = 0;
        dessinerCases();
        if (etat.gestes.length < nbGestes) return afficher('✔ Geste enregistré. Baissez la main.', 'ok');

        // Les 3 gestes sont faits : envoi au serveur, qui décide
        champGestes.value = etat.gestes.join(',');
        marquer('gestes', 'is-done');
        afficher('Vérification en cours…', 'ok');
        arreterCamera();
        form.submit();
    }

    // ---------- Dessin par-dessus la vidéo ----------
    function dessiner(r) {
        ctx.clearRect(0, 0, canvas.width, canvas.height);
        ctx.lineWidth = 3;
        for (const f of r.face) {
            const [x, y, w, h] = f.box;
            ctx.strokeStyle = (f.real ?? 1) >= SEUILS.reel ? '#2ECC71' : '#E67E22';
            ctx.strokeRect(x, y, w, h);
        }
        for (const h of r.hand) {
            ctx.fillStyle = '#86E3CE';
            for (const [x, y] of h.keypoints) {
                ctx.beginPath();
                ctx.arc(x, y, 4, 0, 2 * Math.PI);
                ctx.fill();
            }
        }
    }
}
