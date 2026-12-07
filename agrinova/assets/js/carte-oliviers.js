/**
 * assets/js/carte-oliviers.js — M7 : met en évidence sur la carte l'olivier survolé dans la liste « Oliviers proches »
 * (et inversement). La carte elle-même est dessinée par PHP : sans JavaScript, elle reste complète et cliquable.
 */
(function () {
    'use strict';
    const liens = document.querySelectorAll('.ol-carte [data-point]');
    function surligner(id, actif) {
        document.querySelectorAll('.ol-carte [data-point="' + id + '"]').forEach((el) => el.classList.toggle('actif', actif));
    }
    liens.forEach((el) => {
        el.addEventListener('mouseenter', () => surligner(el.dataset.point, true));
        el.addEventListener('mouseleave', () => surligner(el.dataset.point, false));
        el.addEventListener('focus', () => surligner(el.dataset.point, true));
        el.addEventListener('blur', () => surligner(el.dataset.point, false));
    });
    const choix = document.getElementById('depart');
    if (choix) choix.addEventListener('change', () => choix.form.submit());
})();
