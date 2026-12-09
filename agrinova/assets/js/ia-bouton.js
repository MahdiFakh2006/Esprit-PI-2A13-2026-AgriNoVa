/**
 * assets/js/ia-bouton.js — Module 3 : bouton « Analyser avec l'IA ».
 * Pendant que le serveur interroge l'IA (quelques secondes), le bouton est désactivé
 * et affiche « Analyse par l'IA en cours… » : l'utilisateur ne clique pas deux fois.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('form.js-ia-form').forEach((form) => {
        form.addEventListener('submit', (e) => {
            // on laisse d'abord la validation JS bloquer l'envoi si un champ est faux
            setTimeout(() => {
                if (e.defaultPrevented) return;
                const btn = form.querySelector('.btn-ia');
                if (!btn) return;
                btn.disabled = true;
                btn.classList.add('is-loading');
                btn.textContent = 'Analyse par l’IA en cours…';
            }, 0);
        });
    });
});
