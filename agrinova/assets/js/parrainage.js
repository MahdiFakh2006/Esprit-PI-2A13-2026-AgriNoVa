/**
 * assets/js/parrainage.js — M7 : simulation en direct du parrainage quand la durée ou le prix de l'huile change.
 * Mêmes formules que Parrainage::calculerMontantTotal, ::calculerInvestissement et ::calculerImpactEcologique (PHP).
 * Le serveur recalcule le montant à l'enregistrement : ce script n'améliore que le confort.
 */
(function () {
    'use strict';
    const simu = document.getElementById('ol-simu');
    const champ = document.getElementById('duree_mois');
    const champPrix = document.getElementById('prix_huile');
    if (!simu || !champ) return;

    const prix = parseFloat(simu.dataset.prix) || 0;
    const age = parseInt(simu.dataset.age, 10) || 0;
    const huileAn = parseFloat(simu.dataset.huile) || 0;
    const dinars = (n) => n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DT';
    const nombre = (n) => n.toLocaleString('fr-FR', { minimumFractionDigits: 1, maximumFractionDigits: 1 });
    const arrondi = (n, d) => Math.round(n * Math.pow(10, d)) / Math.pow(10, d);
    const ecrire = (cle, texte) => {
        const el = simu.querySelector('[data-simu="' + cle + '"]');
        if (el) el.textContent = texte;
    };

    function calculer() {
        const duree = parseInt(champ.value, 10);
        if (!(duree >= 1 && duree <= 36)) return;
        let prixHuile = champPrix ? parseFloat(champPrix.value) : 25;
        if (!(prixHuile >= 5 && prixHuile <= 80)) prixHuile = 25;

        // Montant avec remise de fidélité
        const brut = (prix / 12) * duree;
        const remise = duree >= 24 ? 15 : (duree >= 12 ? 5 : 0);
        const net = arrondi(brut * (1 - remise / 100), 2);

        // Investissement
        const annees = duree / 12;
        const huile = arrondi(huileAn * annees, 1);
        const valeur = arrondi(huile * prixHuile, 2);
        const gain = arrondi(valeur - net, 2);
        const coutLitre = huile > 0 ? arrondi(net / huile, 2) : null;
        const valeurMois = huileAn * prixHuile / 12;

        // Impact écologique
        const maturite = age >= 15 ? 1.3 : (age >= 5 ? 1.0 : 0.6);

        ecrire('brut', dinars(arrondi(brut, 2)));
        ecrire('remise', remise + ' %');
        ecrire('net', dinars(net));
        ecrire('huile', nombre(huile) + ' L');
        ecrire('valeur', dinars(valeur));
        ecrire('cout_litre', coutLitre !== null ? dinars(coutLitre) : '—');
        ecrire('gain', dinars(gain));
        ecrire('rendement', nombre(net > 0 ? arrondi(100 * gain / net, 1) : 0) + ' %');
        ecrire('economie', coutLitre !== null ? nombre(arrondi(100 * (prixHuile - coutLitre) / prixHuile, 1)) + ' %' : '—');
        ecrire('seuil', coutLitre !== null ? dinars(coutLitre) + ' / L' : '—');
        ecrire('retour', valeurMois > 0 ? Math.ceil(net / valeurMois) + ' mois' : '—');
        ecrire('co2', nombre(arrondi(21.5 * maturite * annees, 1)) + ' kg');
        const bloc = simu.querySelector('[data-simu-bloc="gain"]');
        if (bloc) {
            bloc.classList.toggle('ol-gain', gain >= 0);
            bloc.classList.toggle('ol-perte', gain < 0);
        }
    }
    champ.addEventListener('input', calculer);
    if (champPrix) champPrix.addEventListener('input', calculer);
    calculer();
})();
