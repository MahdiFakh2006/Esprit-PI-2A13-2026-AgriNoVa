/**
 * assets/js/favoris.js — Module 2 : Marketplace · favoris
 * Désactive le bouton « favoris » dès le premier clic pour éviter un double envoi.
 * (Même sans ce script, la contrainte UNIQUE (id_user, id_produit) de MySQL empêche les doublons.)
 * Fichier externe obligatoire : la politique CSP du projet interdit le JavaScript écrit dans la page.
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', () => {
        document.querySelectorAll('form.fav-form').forEach((form) => {
            let envoye = false;
            form.addEventListener('submit', (event) => {
                if (envoye) { event.preventDefault(); return; }
                envoye = true;
                const bouton = form.querySelector('button[type="submit"]');
                if (bouton) {
                    // Désactivé APRÈS l'envoi : un bouton désactivé avant n'enverrait rien
                    setTimeout(() => { bouton.disabled = true; }, 0);
                }
            });
        });
    });
})();
