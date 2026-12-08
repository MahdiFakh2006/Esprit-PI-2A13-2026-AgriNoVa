/**
 * assets/js/reclamations.js — Module 5 (Réclamations).
 *  - bouton « Utiliser comme réponse » : copie le brouillon de l'IA dans le champ de réponse ;
 *  - formulaire d'évaluation : exige une note de 1 à 5 étoiles avant l'envoi.
 * (Le PHP revérifie tout côté serveur.)
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        // Brouillon de réponse proposé par l'IA
        document.querySelectorAll('[data-fill-target]').forEach((button) => {
            button.addEventListener('click', () => {
                const target = document.getElementById(button.dataset.fillTarget);
                if (!target) return;
                target.value = button.dataset.fillText || '';
                target.dispatchEvent(new Event('input', { bubbles: true }));
                target.focus();
                target.scrollIntoView({ behavior: 'smooth', block: 'center' });
            });
        });

        // Note obligatoire (étoiles)
        document.querySelectorAll('form.js-rating').forEach((form) => {
            form.addEventListener('submit', (event) => {
                const slot = form.querySelector('.field-error[data-for="note"]');
                if (!form.querySelector('input[name="note"]:checked')) {
                    event.preventDefault();
                    if (slot) slot.textContent = 'Veuillez choisir une note de 1 à 5 étoiles.';
                } else if (slot) {
                    slot.textContent = '';
                }
            });
        });
    });
})();
