/**
 * assets/js/marketplace.js — Marketplace (M2), design V3. Fichier externe : la CSP interdit les scripts en ligne.
 *  - vitrine : vignettes et flèches pour changer de produit (les couleurs suivent le produit) ;
 *  - tri : se recharge dès qu'on change la liste (le bouton « OK » reste pour qui n'a pas JavaScript).
 * Favoris et panier restent de vrais formulaires : ce fichier ne les touche pas.
 */
(function () {
    'use strict';
    document.documentElement.classList.add('js');

    // ---------- Tri automatique ----------
    var tri = document.getElementById('mk-sort');
    if (tri && tri.form) tri.addEventListener('change', function () { tri.form.submit(); });

    // ---------- Vitrine ----------
    var vit = document.querySelector('.mk3-vitrine');
    if (!vit) return;
    var slides = Array.prototype.slice.call(vit.querySelectorAll('.mk3-slide'));
    var bar = vit.querySelector('.mk3-thumbs');
    if (slides.length < 2 || !bar) return;
    var thumbs = Array.prototype.slice.call(bar.querySelectorAll('.mk3-thumb'));
    var cur = 0;
    var pos = document.getElementById('mk3-pos');
    bar.hidden = false;

    function go(i) {
        i = (i + slides.length) % slides.length;
        if (i === cur) return;
        slides[cur].hidden = true;
        slides[cur].classList.remove('is-on', 'is-enter');
        var s = slides[i];
        s.hidden = false;
        s.classList.add('is-on');
        s.classList.remove('is-enter');
        void s.offsetWidth; // relance l'animation d'entrée
        s.classList.add('is-enter');
        vit.style.setProperty('--bg', s.dataset.bg);
        vit.style.setProperty('--ink', s.dataset.ink);
        vit.style.setProperty('--sub', s.dataset.sub);
        thumbs.forEach(function (t, k) {
            t.classList.toggle('is-on', k === i);
            t.setAttribute('aria-pressed', k === i ? 'true' : 'false');
        });
        // la vignette choisie revient au milieu de la rangée (défilement horizontal seulement)
        var t = thumbs[i], row = t.parentNode;
        row.scrollTo({ left: t.offsetLeft - (row.clientWidth - t.offsetWidth) / 2, behavior: 'smooth' });
        if (pos) pos.textContent = String(i + 1);
        cur = i;
    }

    bar.addEventListener('click', function (e) {
        var b = e.target.closest('[data-vit]');
        if (!b) return;
        var v = b.getAttribute('data-vit');
        go(v === 'prev' ? cur - 1 : v === 'next' ? cur + 1 : parseInt(v, 10));
    });
    vit.addEventListener('keydown', function (e) {
        if (e.target.closest('form')) return; // ne pas gêner les boutons favoris / panier
        if (e.key === 'ArrowRight') { go(cur + 1); e.preventDefault(); }
        if (e.key === 'ArrowLeft') { go(cur - 1); e.preventDefault(); }
    });
})();
