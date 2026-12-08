/**
 * assets/js/commande.js — formulaire de commande (Module 2 Marketplace)
 *  - affiche / masque le bloc « carte bancaire » selon le mode de paiement choisi
 *  - formate le numéro de carte (groupes de 4) et la date d'expiration (MM/AA)
 *  - contrôle le numéro (algorithme de Luhn), la date d'expiration et le CVV avant l'envoi
 * validation.js gère les autres champs (data-rules). Le PHP refait toutes les vérifications.
 */
(function () {
    'use strict';

    function luhnOk(digits) {
        var sum = 0, dbl = false;
        for (var i = digits.length - 1; i >= 0; i--) {
            var d = parseInt(digits.charAt(i), 10);
            if (dbl) { d *= 2; if (d > 9) d -= 9; }
            sum += d;
            dbl = !dbl;
        }
        return sum % 10 === 0;
    }

    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('form.js-commande');
        if (!form) return;
        var bloc = document.getElementById('bloc-carte');
        var radios = form.querySelectorAll('input[name="mode_paiement"]');
        var cardInputs = bloc.querySelectorAll('[data-card-rules]');
        var numero = form.querySelector('[name="carte_numero"]');
        var expiration = form.querySelector('[name="carte_expiration"]');
        var cvv = form.querySelector('[name="carte_cvv"]');
        var hasSavedCard = form.getAttribute('data-carte-enregistree') === '1';

        function currentMode() {
            var checked = form.querySelector('input[name="mode_paiement"]:checked');
            return checked ? checked.value : '';
        }

        function setError(input, message) {
            var field = input.closest('.field');
            var slot = field ? field.querySelector('.field-error') : null;
            input.classList.toggle('is-invalid', message !== '');
            if (slot) slot.textContent = message;
        }

        // Active les règles des champs carte seulement si « Carte bancaire » est choisi
        function refresh() {
            var carte = currentMode() === 'carte';
            bloc.hidden = !carte;
            cardInputs.forEach(function (input) {
                if (carte) {
                    input.setAttribute('data-rules', input.getAttribute('data-card-rules'));
                } else {
                    input.removeAttribute('data-rules');
                    setError(input, '');
                }
            });
        }
        radios.forEach(function (r) { r.addEventListener('change', refresh); });
        refresh();

        numero.addEventListener('input', function () {
            var digits = numero.value.replace(/\D/g, '').slice(0, 19);
            numero.value = digits.replace(/(\d{4})(?=\d)/g, '$1 ');
        });
        expiration.addEventListener('input', function () {
            var digits = expiration.value.replace(/\D/g, '').slice(0, 4);
            expiration.value = digits.length > 2 ? digits.slice(0, 2) + '/' + digits.slice(2) : digits;
        });

        form.addEventListener('submit', function (event) {
            if (currentMode() !== 'carte') return;
            var anyFilled = [numero, expiration, cvv, form.querySelector('[name="carte_titulaire"]')]
                .some(function (i) { return i.value.trim() !== ''; });
            if (hasSavedCard && !anyFilled) return; // on garde la carte déjà enregistrée

            var ok = true;
            var digits = numero.value.replace(/\D/g, '');
            if (digits !== '' && (digits.length < 13 || !luhnOk(digits))) {
                setError(numero, 'Numéro de carte invalide.'); ok = false;
            }
            var m = /^(0[1-9]|1[0-2])\/(\d{2})$/.exec(expiration.value.trim());
            if (expiration.value.trim() !== '') {
                if (!m) {
                    setError(expiration, 'Format attendu : MM/AA (ex : 09/28).'); ok = false;
                } else {
                    var endOfMonth = new Date(2000 + parseInt(m[2], 10), parseInt(m[1], 10), 0, 23, 59, 59);
                    if (endOfMonth < new Date()) { setError(expiration, 'Cette carte est expirée.'); ok = false; }
                }
            }
            if (cvv.value.trim() !== '' && !/^\d{3,4}$/.test(cvv.value.trim())) {
                setError(cvv, 'Le CVV contient 3 ou 4 chiffres.'); ok = false;
            }
            if (!ok) event.preventDefault();
        });
    });
})();
