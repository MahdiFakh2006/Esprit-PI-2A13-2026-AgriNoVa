/**
 * assets/js/espace.js — « Mon espace » (design V2). Fichier externe : la CSP interdit les scripts en ligne.
 *  - onglets : filtrent les tuiles par groupe (Acheter et louer, Cultiver…) ;
 *  - survol ou focus d'une tuile : le grand panneau montre ce module (le clic ouvre toujours le module).
 * Sans JavaScript, toutes les tuiles restent visibles et cliquables.
 */
(function () {
    'use strict';
    var tiles = Array.prototype.slice.call(document.querySelectorAll('.esp-tile'));
    if (!tiles.length) return;

    var feature = document.querySelector('.esp-feature');
    var $ = function (id) { return document.getElementById(id); };
    var photo = $('esp-f-photo'), media = photo ? photo.parentNode : null;
    var icoBox = $('esp-f-ico');
    var current = document.querySelector('.esp-tile.is-current');

    function show(tile) {
        if (!feature || tile === current) return;
        if (current) current.classList.remove('is-current');
        current = tile;
        tile.classList.add('is-current');
        var d = tile.dataset;
        $('esp-f-kick').textContent = d.code + ' · ' + d.groupeLabel;
        $('esp-f-title').textContent = d.titre;
        $('esp-f-text').textContent = d.texte;
        $('esp-f-cta-txt').textContent = d.bouton;
        $('esp-f-cta').setAttribute('href', tile.getAttribute('href'));
        if (d.photo) { photo.src = d.photo; photo.hidden = false; media.classList.remove('is-empty'); }
        else { photo.hidden = true; media.classList.add('is-empty'); }
        var svg = tile.querySelector('.esp-tile-ico svg');
        if (svg && icoBox) icoBox.replaceChildren(svg.cloneNode(true));
        feature.classList.remove('is-swap');
        void feature.offsetWidth; // relance l'animation
        feature.classList.add('is-swap');
    }

    tiles.forEach(function (t) {
        t.addEventListener('mouseenter', function () { show(t); });
        t.addEventListener('focus', function () { show(t); });
    });

    // ---------- Onglets ----------
    var bar = document.querySelector('.esp-tabs');
    if (!bar) return;
    bar.hidden = false;
    var tabs = Array.prototype.slice.call(bar.querySelectorAll('[data-groupe]'));
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var g = tab.getAttribute('data-groupe');
            tabs.forEach(function (o) { o.setAttribute('aria-pressed', o === tab ? 'true' : 'false'); });
            var first = null;
            tiles.forEach(function (t) {
                var on = g === 'tous' || t.getAttribute('data-groupe') === g;
                t.hidden = !on;
                if (on && !first) first = t;
            });
            if (first) show(first);
        });
    });
    // Flèches gauche / droite entre les onglets (clavier)
    bar.addEventListener('keydown', function (e) {
        var i = tabs.indexOf(document.activeElement);
        if (i < 0 || (e.key !== 'ArrowRight' && e.key !== 'ArrowLeft')) return;
        var n = tabs[(i + (e.key === 'ArrowRight' ? 1 : tabs.length - 1)) % tabs.length];
        n.focus();
        n.click();
        e.preventDefault();
    });
})();
