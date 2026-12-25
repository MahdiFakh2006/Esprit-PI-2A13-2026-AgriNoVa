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

    // ---------- Quantité : boutons − / + (fiche produit et panier) ----------
    document.querySelectorAll('[data-qty]').forEach(function (box) {
        var input = box.querySelector('input');
        if (!input) return;
        var auto = box.hasAttribute('data-qty-auto'), timer = null;
        box.querySelectorAll('[data-qty-step]').forEach(function (b) {
            b.hidden = false;
            b.addEventListener('click', function () {
                var min = parseInt(input.min || '0', 10), max = parseInt(input.max || '99', 10);
                var v = (parseInt(input.value, 10) || 0) + parseInt(b.getAttribute('data-qty-step'), 10);
                input.value = String(Math.max(min, Math.min(max, v)));
                input.dispatchEvent(new Event('input', { bubbles: true }));
                if (auto && input.form) { clearTimeout(timer); timer = setTimeout(function () { input.form.submit(); }, 600); }
            });
        });
        // panier : la quantité tapée au clavier est enregistrée quand on quitte le champ
        if (auto) input.addEventListener('change', function () { if (input.form) input.form.submit(); });
    });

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
