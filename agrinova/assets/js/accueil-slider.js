/* assets/js/accueil-slider.js — diaporama du haut de la page d'accueil (design de Mohamed Moalla).
   Les diapositives sont écrites en PHP (views/_accueil_slider.php) ; ce script gère seulement les animations :
   transition entre diapositives, défilement automatique, flèches, clavier, glissement au doigt,
   parallaxe à la souris et particules. Aucun appel externe (compatible avec la CSP du site). */
(function () {
    'use strict';
    var root = document.getElementById('hs');
    if (!root) return;

    var stage = document.getElementById('hs-stage');
    var reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    var LAYERS = ['photo', 'copy-layer', 'card-layer'];
    var FACTOR = { 'photo': 0.12, 'copy-layer': 0.26, 'card-layer': 0.5 };
    var KB = [[-3, -2, 0.14, 0.6, 15], [3, -1.5, 0.12, -0.5, 17], [-2, 2.5, 0.16, 0.4, 14], [2.5, 1.5, 0.13, -0.6, 16], [-3, 1, 0.12, 0.5, 18]];
    var AUTOPLAY = 6500, PAUSE = 10000, DUR = 970;

    var buttons = root.querySelectorAll('#hs-sel button');
    var SLIDES = Array.prototype.map.call(root.querySelectorAll('.hs-slide'), function (el, i) {
        var s = { el: el, layers: {}, links: el.querySelectorAll('a'), btn: buttons[i], bar: buttons[i].querySelector('i') };
        LAYERS.forEach(function (n) { s.layers[n] = el.querySelector('.hs-' + n); });
        // Photo absente (fichier non ajouté) : on garde le fond dégradé de la diapositive
        var img = el.querySelector('.hs-photo img');
        if (img) {
            var cacher = function () { img.classList.add('hs-missing'); };
            img.addEventListener('error', cacher);
            if (img.complete && img.naturalWidth === 0 && img.getAttribute('loading') !== 'lazy') cacher();
        }
        // Lent zoom « Ken Burns » sur la photo
        if (!reduced.matches && el.querySelector('.hs-kb').animate) {
            var k = KB[i % KB.length];
            el.querySelector('.hs-kb').animate(
                [{ transform: 'scale(1) translate(0, 0) rotate(0deg)' },
                 { transform: 'scale(' + (1 + k[2]) + ') translate(' + k[0] + '%, ' + k[1] + '%) rotate(' + k[3] + 'deg)' }],
                { duration: k[4] * 1000, iterations: Infinity, direction: 'alternate', easing: 'ease-in-out', delay: -Math.random() * k[4] * 1000 }
            );
        }
        buttons[i].addEventListener('click', function () { touch(); go(i, i > cur ? 1 : -1); });
        return s;
    });
    if (!SLIDES.length) return;

    function enter(s) { s.el.classList.remove('enter'); void s.el.offsetWidth; s.el.classList.add('enter'); }
    function sync() {
        SLIDES.forEach(function (s, i) {
            var on = i === cur;
            s.btn.setAttribute('aria-current', on ? 'true' : 'false');
            s.btn.setAttribute('aria-selected', on ? 'true' : 'false');
            s.el.setAttribute('aria-hidden', on ? 'false' : 'true');
            Array.prototype.forEach.call(s.links, function (a) { a.tabIndex = on ? 0 : -1; });
            if (!on) s.bar.style.transform = 'scaleX(0)';
        });
    }

    /* Transition : courbe de recouvrement mesurée + parallaxe des couches */
    var CT = [0, .031, .134, .206, .278, .34, .412, .485, .546, .583, .62, .69, .79, .85, .93, 1];
    var CC = [0, .006, .012, .023, .047, .07, .105, .158, .246, .55, .825, .9, .94, .956, .975, 1];
    function cover(t) {
        if (t <= 0) return 0;
        if (t >= 1) return 1;
        var i = 0;
        while (t > CT[i + 1]) i++;
        var k = (t - CT[i]) / (CT[i + 1] - CT[i]);
        return CC[i] + (CC[i + 1] - CC[i]) * (3 * k * k - 2 * k * k * k);
    }
    function clamp01(x) { return Math.max(0, Math.min(1, x)); }
    function easeOutQuad(x) { return 1 - (1 - x) * (1 - x); }

    var cur = 0, busy = true, slideStart = performance.now(), lastTouch = -Infinity;
    function touch() { lastTouch = Date.now(); }
    function setX(s, fn) { LAYERS.forEach(function (n) { if (s.layers[n]) s.layers[n].style.transform = 'translateX(' + fn(n) + 'px)'; }); }
    function clear(s) {
        s.el.style.clipPath = ''; s.el.style.zIndex = ''; s.el.style.visibility = '';
        LAYERS.forEach(function (n) { if (s.layers[n]) s.layers[n].style.transform = ''; });
    }

    function go(to, dir) {
        if (busy || to === cur) return;
        var A = SLIDES[cur], B = SLIDES[to];
        cur = to;
        sync();
        slideStart = performance.now();
        if (reduced.matches) {
            A.el.classList.remove('cur', 'on', 'enter');
            B.el.classList.add('cur', 'on', 'enter');
            return;
        }
        busy = true;
        B.el.style.visibility = 'visible';
        B.el.style.zIndex = 1;
        A.el.style.zIndex = 2;
        B.el.classList.remove('on');
        void B.el.offsetWidth;
        B.el.classList.add('on');
        enter(B);
        var FW = root.clientWidth, t0 = performance.now();
        setX(B, function (n) { return dir * FACTOR[n] * FW; });
        (function frame(now) {
            var t = (now - t0) / DUR, c = cover(t);
            A.el.style.clipPath = dir > 0 ? 'inset(0 ' + (c * 100) + '% 0 0)' : 'inset(0 0 0 ' + (c * 100) + '%)';
            setX(A, function () { return -dir * c * 0.14 * FW; });
            var k = easeOutQuad(clamp01((t - 0.5) / 0.42));
            setX(B, function (n) { return dir * (1 - k) * FACTOR[n] * FW; });
            if (t < 1 || k < 1) return requestAnimationFrame(frame);
            A.el.classList.remove('cur', 'on', 'enter');
            B.el.classList.add('cur');
            clear(A);
            clear(B);
            busy = false;
            slideStart = performance.now();
        })(t0);
    }
    function next() { go((cur + 1) % SLIDES.length, 1); }
    function prev() { go((cur - 1 + SLIDES.length) % SLIDES.length, -1); }

    /* Défilement automatique + ligne de progression sous l'onglet actif (en pause hors écran) */
    var visible = true;
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(function (e) { visible = e[0].isIntersecting; }).observe(root);
    }
    function paused() { return busy || !visible || Date.now() - lastTouch < PAUSE || document.visibilityState !== 'visible'; }
    (function tick(now) {
        if (paused()) slideStart = now;
        var p = clamp01((now - slideStart) / AUTOPLAY);
        SLIDES[cur].bar.style.transform = 'scaleX(' + p + ')';
        if (p >= 1) next();
        requestAnimationFrame(tick);
    })(performance.now());

    /* Commandes : flèches, clavier (si le diaporama est visible), glissement */
    document.getElementById('hs-next').addEventListener('click', function () { touch(); next(); });
    document.getElementById('hs-prev').addEventListener('click', function () { touch(); prev(); });
    window.addEventListener('keydown', function (e) {
        if (!visible || /input|textarea|select/i.test((e.target && e.target.tagName) || '')) return;
        if (e.key === 'ArrowRight') { touch(); next(); } else if (e.key === 'ArrowLeft') { touch(); prev(); }
    });
    var down = null;
    stage.addEventListener('pointerdown', function (e) { down = { x: e.clientX, y: e.clientY }; });
    window.addEventListener('pointerup', function (e) {
        if (!down) return;
        var dx = e.clientX - down.x, dy = e.clientY - down.y;
        down = null;
        if (Math.abs(dx) > 45 && Math.abs(dx) > Math.abs(dy)) { touch(); if (dx < 0) next(); else prev(); }
    });
    stage.addEventListener('focusin', touch);

    /* Parallaxe à la souris + boutons « aimantés » */
    var fine = window.matchMedia('(pointer: fine)');
    var mx = 0, my = 0, tx = 0, ty = 0;
    root.addEventListener('pointermove', function (e) {
        if (!fine.matches || reduced.matches) return;
        var r = root.getBoundingClientRect();
        tx = ((e.clientX - r.left) / r.width) * 2 - 1;
        ty = ((e.clientY - r.top) / r.height) * 2 - 1;
    });
    root.addEventListener('pointerleave', function () { tx = 0; ty = 0; });
    (function drift() {
        mx += (tx - mx) * 0.06;
        my += (ty - my) * 0.06;
        root.style.setProperty('--mx', mx.toFixed(4));
        root.style.setProperty('--my', my.toFixed(4));
        requestAnimationFrame(drift);
    })();
    Array.prototype.forEach.call(root.querySelectorAll('.hs-btn-main'), function (b) {
        b.addEventListener('pointermove', function (e) {
            if (!fine.matches || reduced.matches) return;
            var r = b.getBoundingClientRect();
            b.style.setProperty('--bx', ((e.clientX - r.left - r.width / 2) * 0.25).toFixed(1) + 'px');
            b.style.setProperty('--by', ((e.clientY - r.top - r.height / 2) * 0.35).toFixed(1) + 'px');
        });
        b.addEventListener('pointerleave', function () { b.style.setProperty('--bx', '0px'); b.style.setProperty('--by', '0px'); });
    });

    /* Particules menthe */
    var fx = document.getElementById('hs-fx'), ctx = fx && fx.getContext ? fx.getContext('2d') : null;
    var parts = [], dpr = 1, W = 0, H = 0;
    function sizeFx() {
        if (!ctx) return;
        dpr = Math.min(window.devicePixelRatio || 1, 2);
        W = root.clientWidth; H = root.clientHeight;
        fx.width = W * dpr; fx.height = H * dpr;
        parts = [];
        for (var n = 0; n < (W < 820 ? 24 : 55); n++) {
            parts.push({ x: Math.random() * W, y: Math.random() * H, r: 0.6 + Math.random() * 2.2, vx: 0.08 + Math.random() * 0.35,
                vy: -(0.05 + Math.random() * 0.3), ph: Math.random() * 6.28, sp: 0.01 + Math.random() * 0.02, z: 0.3 + Math.random() });
        }
    }
    sizeFx();
    window.addEventListener('resize', sizeFx);
    (function particles() {
        if (ctx && !reduced.matches && visible) {
            ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
            ctx.clearRect(0, 0, W, H);
            parts.forEach(function (p) {
                p.x += p.vx * p.z; p.y += p.vy * p.z; p.ph += p.sp;
                if (p.x > W + 10) p.x = -10;
                if (p.y < -10) p.y = H + 10;
                var a = 0.1 + 0.35 * (0.5 + 0.5 * Math.sin(p.ph));
                var x = p.x + mx * 22 * p.z, y = p.y + my * 14 * p.z;
                var g = ctx.createRadialGradient(x, y, 0, x, y, p.r * 3);
                g.addColorStop(0, 'rgba(184,242,228,' + a + ')');
                g.addColorStop(1, 'rgba(184,242,228,0)');
                ctx.fillStyle = g;
                ctx.beginPath();
                ctx.arc(x, y, p.r * 3, 0, 6.283);
                ctx.fill();
            });
        }
        requestAnimationFrame(particles);
    })();

    /* Ouverture : première diapositive animée */
    sync();
    if (reduced.matches) {
        SLIDES[0].el.classList.add('enter');
        busy = false;
    } else {
        var S = SLIDES[0], FW = root.clientWidth;
        ['copy-layer', 'card-layer'].forEach(function (n) {
            if (S.layers[n] && S.layers[n].animate) {
                S.layers[n].animate([{ transform: 'translateX(' + (FACTOR[n] * FW * 0.4) + 'px)' }, { transform: 'translateX(0)' }], { duration: 1300, easing: 'cubic-bezier(.16,.84,.24,1)' });
            }
        });
        enter(S);
        setTimeout(function () { busy = false; slideStart = performance.now(); }, 1000);
    }
})();
