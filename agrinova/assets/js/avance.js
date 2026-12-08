/**
 * assets/js/avance.js — Module 2 (promotions) : confort de saisie uniquement.
 * La date de fin ne peut pas précéder la date de début (le serveur PHP refait toujours ce contrôle).
 */
(function () {
    'use strict';
    var debut = document.getElementById('date_debut');
    var fin = document.getElementById('date_fin');
    if (!debut || !fin) return;

    function sync() {
        if (debut.value) {
            fin.min = debut.value;
            if (fin.value && fin.value < debut.value) fin.value = debut.value;
        }
    }
    debut.addEventListener('change', sync);
    sync();
})();
