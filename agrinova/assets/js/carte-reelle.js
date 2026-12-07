/**
 * assets/js/carte-reelle.js — M7 : carte réelle (fond OpenStreetMap) écrite sans bibliothèque externe.
 *
 * Principe (projection Web Mercator, celle de Google Maps / OpenStreetMap) :
 *   au niveau de zoom z, le monde mesure 256 × 2^z pixels ;
 *   x = (longitude + 180) / 360 × taille ;  y = (1 − ln(tan φ + 1/cos φ) / π) / 2 × taille
 * La carte affiche les tuiles 256 × 256 qui couvrent la zone visible et place les oliviers par-dessus.
 * Fond « Satellite » : API MapTiler (images satellite + routes et noms de lieux), clé dans config/maps.php.
 * Fond « Plan » : tuiles OpenStreetMap (sans clé). Sans clé MapTiler, seul le plan est proposé.
 * Déplacement à la souris ou au doigt, zoom avec la molette ou les boutons + / −.
 *
 * Deux usages :
 *   data-mode="affichage" : oliviers colorés par le score de l'IA (data-points), zone recommandée, domicile + rayon ;
 *   data-mode="choix"     : l'agriculteur clique pour placer son olivier (remplit les champs latitude / longitude).
 * Sans internet, les tuiles ne se chargent pas : la carte simplifiée dessinée par PHP (SVG) reste affichée.
 */
(function () {
    'use strict';

    const TUILE = 256;
    // Fonds de carte : satellite + noms (MapTiler « hybrid », clé API) ou plan OpenStreetMap (sans clé)
    const FONDS = {
        satellite: { url: (z, x, y, cle) => 'https://api.maptiler.com/maps/hybrid/256/' + z + '/' + x + '/' + y + '.jpg?key=' + encodeURIComponent(cle),
                     credit: '© MapTiler © contributeurs OpenStreetMap', lien: 'https://www.maptiler.com/copyright/' },
        plan: { url: (z, x, y) => 'https://tile.openstreetmap.org/' + z + '/' + x + '/' + y + '.png',
                credit: '© contributeurs OpenStreetMap', lien: 'https://www.openstreetmap.org/copyright' },
    };
    const ZOOM_MIN = 5;
    const ZOOM_MAX = 17;

    function versPixels(lat, lon, z) {
        const taille = TUILE * Math.pow(2, z);
        const phi = lat * Math.PI / 180;
        return {
            x: (lon + 180) / 360 * taille,
            y: (1 - Math.log(Math.tan(phi) + 1 / Math.cos(phi)) / Math.PI) / 2 * taille,
        };
    }

    function versLatLon(x, y, z) {
        const taille = TUILE * Math.pow(2, z);
        const n = Math.PI - 2 * Math.PI * y / taille;
        return { lat: 180 / Math.PI * Math.atan(Math.sinh(n)), lon: x / taille * 360 - 180 };
    }

    /** Mètres représentés par un pixel à cette latitude et ce zoom. */
    function metresParPixel(lat, z) {
        return 156543.03392 * Math.cos(lat * Math.PI / 180) / Math.pow(2, z);
    }

    function element(tag, classe, texte) {
        const el = document.createElement(tag);
        if (classe) el.className = classe;
        if (texte !== undefined) el.textContent = texte;
        return el;
    }

    function creerCarte(conteneur) {
        const lire = (cle, defaut) => {
            try { return JSON.parse(conteneur.dataset[cle] || 'null') ?? defaut; } catch (e) { return defaut; }
        };
        const points = lire('points', []);
        const domicile = lire('domicile', null);       // { lat, lon, rayonKm }
        const zone = lire('zone', null);               // { lat, lon, nom }
        const mode = conteneur.dataset.mode || 'affichage';
        const cle = conteneur.dataset.maptiler || '';
        let fondActif = cle ? 'satellite' : 'plan';
        let centre = lire('centre', { lat: 34.6, lon: 9.6 });
        let zoom = parseInt(conteneur.dataset.zoom || '6', 10);

        // Construction de la carte par-dessus la version SVG (gardée en secours si les tuiles ne chargent pas)
        const carte = element('div', 'cr-carte');
        const fond = element('div', 'cr-fond');
        const calque = element('div', 'cr-calque');
        const popup = element('div', 'cr-popup');
        popup.hidden = true;
        const zoomPlus = element('button', 'cr-zoom cr-zoom-plus', '+');
        const zoomMoins = element('button', 'cr-zoom cr-zoom-moins', '−');
        zoomPlus.type = zoomMoins.type = 'button';
        zoomPlus.setAttribute('aria-label', 'Zoomer');
        zoomMoins.setAttribute('aria-label', 'Dézoomer');
        const credit = element('div', 'cr-credit');
        const lienCredit = element('a', '');
        lienCredit.target = '_blank';
        lienCredit.rel = 'noopener';
        credit.appendChild(lienCredit);
        carte.append(fond, calque, popup, zoomPlus, zoomMoins, credit);
        // Bouton Satellite / Plan (seulement si une clé MapTiler est configurée)
        if (cle) {
            const bascule = element('div', 'cr-fonds');
            ['satellite', 'plan'].forEach((nom) => {
                const b = element('button', 'cr-fond-btn', nom === 'satellite' ? 'Satellite' : 'Plan');
                b.type = 'button';
                b.dataset.fond = nom;
                b.addEventListener('click', (e) => {
                    e.stopPropagation();
                    fondActif = nom;
                    bascule.querySelectorAll('button').forEach((x) => x.classList.toggle('actif', x.dataset.fond === fondActif));
                    dessiner();
                });
                bascule.appendChild(b);
            });
            bascule.querySelector('[data-fond="satellite"]').classList.add('actif');
            carte.appendChild(bascule);
        }
        conteneur.classList.add('cr-active');
        conteneur.prepend(carte);

        let tuilesChargees = 0;
        let tuilesEnErreur = 0;
        let marqueurChoix = null;

        function dessiner() {
            const largeur = carte.clientWidth;
            const hauteur = carte.clientHeight;
            const c = versPixels(centre.lat, centre.lon, zoom);
            const gauche = c.x - largeur / 2;
            const haut = c.y - hauteur / 2;
            const nb = Math.pow(2, zoom);

            fond.replaceChildren();
            for (let tx = Math.floor(gauche / TUILE); tx <= Math.floor((gauche + largeur) / TUILE); tx++) {
                for (let ty = Math.floor(haut / TUILE); ty <= Math.floor((haut + hauteur) / TUILE); ty++) {
                    if (ty < 0 || ty >= nb) continue;
                    const img = new Image(TUILE, TUILE);
                    img.alt = '';
                    img.draggable = false;
                    img.style.left = Math.round(tx * TUILE - gauche) + 'px';
                    img.style.top = Math.round(ty * TUILE - haut) + 'px';
                    img.addEventListener('load', () => { tuilesChargees++; conteneur.classList.add('cr-ok'); });
                    img.addEventListener('error', () => { tuilesEnErreur++; verifierHorsLigne(); });
                    img.src = FONDS[fondActif].url(zoom, ((tx % nb) + nb) % nb, ty, cle);
                    fond.appendChild(img);
                }
            }

            lienCredit.textContent = FONDS[fondActif].credit;
            lienCredit.href = FONDS[fondActif].lien;
            calque.replaceChildren();
            const placer = (lat, lon, el) => {
                const p = versPixels(lat, lon, zoom);
                el.style.left = Math.round(p.x - gauche) + 'px';
                el.style.top = Math.round(p.y - haut) + 'px';
                calque.appendChild(el);
                return el;
            };

            if (zone) {
                const halo = placer(zone.lat, zone.lon, element('div', 'cr-zone'));
                const diametre = Math.max(40, 2 * 30000 / metresParPixel(zone.lat, zoom));
                halo.style.width = halo.style.height = diametre + 'px';
                halo.title = 'Zone recommandée : ' + zone.nom;
            }
            if (domicile) {
                const cercle = placer(domicile.lat, domicile.lon, element('div', 'cr-rayon'));
                const d = 2 * domicile.rayonKm * 1000 / metresParPixel(domicile.lat, zoom);
                cercle.style.width = cercle.style.height = d + 'px';
                placer(domicile.lat, domicile.lon, element('div', 'cr-maison', '⌂')).title = 'Votre gouvernorat';
            }
            points.forEach((p) => {
                const m = placer(p.lat, p.lon, element('button', 'cr-point cr-' + p.classe));
                m.type = 'button';
                m.setAttribute('aria-label', p.titre);
                m.title = p.titre;
                m.addEventListener('click', (e) => { e.stopPropagation(); ouvrirPopup(p); });
            });
            if (marqueurChoix) {
                placer(marqueurChoix.lat, marqueurChoix.lon, element('div', 'cr-point cr-choix'));
            }
            zoomPlus.disabled = zoom >= ZOOM_MAX;
            zoomMoins.disabled = zoom <= ZOOM_MIN;
        }

        function verifierHorsLigne() {
            // Aucune tuile chargée : pas d'internet → on garde la carte simplifiée (SVG)
            if (tuilesChargees === 0 && tuilesEnErreur >= 4) {
                conteneur.classList.remove('cr-active');
                conteneur.classList.add('cr-hors-ligne');
                carte.remove();
            }
        }

        function ouvrirPopup(p) {
            popup.replaceChildren();
            popup.appendChild(element('b', '', p.variete + ' · ' + p.gouv));
            popup.appendChild(element('span', '', p.details));
            const lien = element('a', 'btn btn-dark btn-small', p.occupe ? 'Voir la fiche' : 'Voir et parrainer');
            lien.href = 'index.php?action=arbre_detail&id=' + encodeURIComponent(p.id);
            popup.appendChild(lien);
            const fermer = element('button', 'cr-popup-fermer', '×');
            fermer.type = 'button';
            fermer.setAttribute('aria-label', 'Fermer');
            fermer.addEventListener('click', () => { popup.hidden = true; });
            popup.appendChild(fermer);
            popup.hidden = false;
            centre = { lat: p.lat, lon: p.lon };
            dessiner();
        }

        function changerZoom(delta, x, y) {
            const nouveau = Math.max(ZOOM_MIN, Math.min(ZOOM_MAX, zoom + delta));
            if (nouveau === zoom) return;
            if (x !== undefined) {
                // Zoom autour du point visé : ce point reste sous le curseur
                const c = versPixels(centre.lat, centre.lon, zoom);
                const vise = versLatLon(c.x - carte.clientWidth / 2 + x, c.y - carte.clientHeight / 2 + y, zoom);
                const pv = versPixels(vise.lat, vise.lon, nouveau);
                centre = versLatLon(pv.x - x + carte.clientWidth / 2, pv.y - y + carte.clientHeight / 2, nouveau);
            }
            zoom = nouveau;
            dessiner();
        }

        zoomPlus.addEventListener('click', () => changerZoom(1));
        zoomMoins.addEventListener('click', () => changerZoom(-1));
        carte.addEventListener('wheel', (e) => {
            e.preventDefault();
            const r = carte.getBoundingClientRect();
            changerZoom(e.deltaY < 0 ? 1 : -1, e.clientX - r.left, e.clientY - r.top);
        }, { passive: false });

        // Déplacement (souris et écran tactile)
        let glisse = null;
        carte.addEventListener('pointerdown', (e) => {
            if (e.target.closest('button, a, .cr-popup')) return;
            glisse = { x: e.clientX, y: e.clientY, depart: versPixels(centre.lat, centre.lon, zoom), bouge: false };
            carte.setPointerCapture(e.pointerId);
        });
        carte.addEventListener('pointermove', (e) => {
            if (!glisse) return;
            const dx = e.clientX - glisse.x;
            const dy = e.clientY - glisse.y;
            if (Math.abs(dx) + Math.abs(dy) > 3) glisse.bouge = true;
            if (glisse.bouge) {
                centre = versLatLon(glisse.depart.x - dx, glisse.depart.y - dy, zoom);
                dessiner();
            }
        });
        carte.addEventListener('pointerup', (e) => {
            if (glisse && !glisse.bouge && mode === 'choix') {
                // Clic simple en mode « choix » : l'agriculteur place son olivier
                const r = carte.getBoundingClientRect();
                const c = versPixels(centre.lat, centre.lon, zoom);
                const pos = versLatLon(c.x - r.width / 2 + (e.clientX - r.left), c.y - r.height / 2 + (e.clientY - r.top), zoom);
                marqueurChoix = { lat: pos.lat, lon: pos.lon };
                const champLat = document.getElementById(conteneur.dataset.champLat);
                const champLon = document.getElementById(conteneur.dataset.champLon);
                if (champLat && champLon) {
                    champLat.value = pos.lat.toFixed(6);
                    champLon.value = pos.lon.toFixed(6);
                    champLat.dispatchEvent(new Event('change', { bubbles: true }));
                }
                const info = document.getElementById(conteneur.dataset.info || '');
                if (info) info.textContent = 'Position choisie : ' + pos.lat.toFixed(5) + ', ' + pos.lon.toFixed(5);
                dessiner();
            }
            glisse = null;
        });
        window.addEventListener('resize', dessiner);

        if (mode === 'choix') {
            const champLat = document.getElementById(conteneur.dataset.champLat);
            const champLon = document.getElementById(conteneur.dataset.champLon);
            if (champLat && champLon && champLat.value !== '' && champLon.value !== '') {
                marqueurChoix = { lat: parseFloat(champLat.value), lon: parseFloat(champLon.value) };
                centre = { lat: marqueurChoix.lat, lon: marqueurChoix.lon };
            }
        }
        dessiner();
        setTimeout(verifierHorsLigne, 5000);
    }

    document.querySelectorAll('[data-carte-reelle]').forEach(creerCarte);
})();
