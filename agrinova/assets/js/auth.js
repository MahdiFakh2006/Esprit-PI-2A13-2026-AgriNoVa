/**
 * assets/js/auth.js — petites aides des pages de connexion et d'inscription (design V2).
 * Fichier externe : la CSP du site interdit les scripts en ligne.
 *  - bouton « œil » : affiche ou masque un mot de passe ([data-pw-toggle="id du champ"]) ;
 *  - jauge de force du mot de passe ([data-pw-meter="id du champ"]) ;
 *  - texte du bouton d'inscription selon le profil choisi ([data-role-label]).
 * Sans JavaScript, les pages fonctionnent pareil : ces aides sont seulement en plus.
 * La vraie vérification reste celle de validation.js et du serveur.
 */
(function () {
    'use strict';

    // ---------- Afficher / masquer le mot de passe ----------
    document.querySelectorAll('[data-pw-toggle]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-pw-toggle'));
        if (!input) return;
        btn.hidden = false;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', show ? 'true' : 'false');
            btn.setAttribute('aria-label', show ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
            input.focus();
        });
    });

    // ---------- Force du mot de passe ----------
    var LABELS = ['', 'Force : faible', 'Force : moyenne', 'Force : bonne', 'Force : excellente'];
    document.querySelectorAll('[data-pw-meter]').forEach(function (meter) {
        var input = document.getElementById(meter.getAttribute('data-pw-meter'));
        var label = document.getElementById(meter.getAttribute('data-pw-label'));
        if (!input) return;
        meter.hidden = false;
        var update = function () {
            var v = input.value || '';
            var s = 0;
            if (v.length >= 8) s++;
            if (/[A-Z]/.test(v) && /[a-z]/.test(v)) s++;
            if (/[0-9]/.test(v)) s++;
            if (/[^A-Za-z0-9]/.test(v) || v.length >= 12) s++;
            // trop court = toujours « faible », même avec des symboles (le serveur le refuserait)
            s = v.length === 0 ? 0 : (v.length < 8 ? 1 : Math.max(1, s));
            meter.setAttribute('data-score', String(s));
            if (label) label.textContent = LABELS[s];
        };
        input.addEventListener('input', update);
        update();
    });

    // ---------- Bouton « Continuer en tant que … » ----------
    var roleLabel = document.querySelector('[data-role-label]');
    if (roleLabel) {
        var radios = document.querySelectorAll('input[name="role"]');
        var refresh = function () {
            var checked = document.querySelector('input[name="role"]:checked');
            if (checked && checked.getAttribute('data-label')) {
                roleLabel.textContent = 'Continuer en tant que ' + checked.getAttribute('data-label');
            }
        };
        radios.forEach(function (r) { r.addEventListener('change', refresh); });
        refresh();
    }
})();
