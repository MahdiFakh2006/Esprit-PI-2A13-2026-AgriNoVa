/**
 * assets/js/location.js — Module 4 : Location d'équipements
 * Formulaire de réservation : calcul EN DIRECT du montant (tarif × jours, remise dégressive),
 * bornes des champs date et contrôle de la durée maximale.
 * Les mêmes règles sont refaites côté PHP (ReservationController) : ce script n'améliore que le confort.
 *
 * Attributs lus sur <form data-location> :
 *   data-tarif="250.00"  data-caution="1500.00"  data-remises="15:15,7:10"  data-max-jours="30"
 * Éléments mis à jour (facultatifs) : #recap-jours, #recap-brut, #recap-remise, #recap-montant, #recap-total, #recap-note
 */
(function () {
    'use strict';

    const fmt = (n) => n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' DT';

    function parseRemises(text) {
        // « 15:15,7:10 » → [[15, 15], [7, 10]] trié du seuil le plus haut au plus bas
        return (text || '').split(',').filter(Boolean)
            .map((p) => p.split(':').map(Number))
            .filter((p) => p.length === 2 && !isNaN(p[0]) && !isNaN(p[1]))
            .sort((a, b) => b[0] - a[0]);
    }

    /** Nombre de jours, jour de début et jour de fin compris ; 0 si les dates sont absentes ou incohérentes. */
    function nbJours(debut, fin) {
        if (!debut || !fin) return 0;
        const d = new Date(debut + 'T00:00:00');
        const f = new Date(fin + 'T00:00:00');
        if (isNaN(d) || isNaN(f) || f < d) return 0;
        return Math.round((f - d) / 86400000) + 1;
    }

    document.addEventListener('DOMContentLoaded', () => {
        // Navigation du calendrier (12 mois pré-rendus depuis les données de réservation).
        document.querySelectorAll('[data-availability-calendar]').forEach((calendar) => {
            const months = Array.from(calendar.querySelectorAll('[data-calendar-month]'));
            const title = calendar.querySelector('[data-calendar-title]');
            const prev = calendar.querySelector('[data-calendar-prev]');
            const next = calendar.querySelector('[data-calendar-next]');
            let current = 0;
            const showMonth = (index) => {
                current = Math.max(0, Math.min(months.length - 1, index));
                months.forEach((month, i) => month.classList.toggle('is-active', i === current));
                if (title) title.textContent = months[current].dataset.monthLabel;
                if (prev) prev.disabled = current === 0;
                if (next) next.disabled = current === months.length - 1;
            };
            if (prev) prev.addEventListener('click', () => showMonth(current - 1));
            if (next) next.addEventListener('click', () => showMonth(current + 1));
            showMonth(0);
        });

        const form = document.querySelector('form[data-location]');
        if (!form) return;

        const tarif = parseFloat(form.dataset.tarif || '0');
        const caution = parseFloat(form.dataset.caution || '0');
        const remises = parseRemises(form.dataset.remises);
        const maxJours = parseInt(form.dataset.maxJours || '30', 10);
        const debut = form.querySelector('[name="date_debut"]');
        const fin = form.querySelector('[name="date_fin"]');
        const $ = (id) => document.getElementById(id);

        function refresh() {
            // La date de fin ne peut pas précéder la date de début
            if (debut.value) fin.min = debut.value;

            const jours = nbJours(debut.value, fin.value);
            let pct = 0;
            for (const [seuil, remise] of remises) {
                if (jours >= seuil) { pct = remise; break; }
            }
            const brut = Math.round(tarif * jours * 100) / 100;
            const remise = Math.round(brut * pct) / 100;
            const montant = Math.round((brut - remise) * 100) / 100;

            if ($('recap-jours')) $('recap-jours').textContent = jours > 0 ? jours + ' jour(s)' : '—';
            if ($('recap-brut')) $('recap-brut').textContent = jours > 0 ? fmt(brut) : '—';
            if ($('recap-remise')) $('recap-remise').textContent = pct > 0 ? '− ' + fmt(remise) + ' (' + pct + ' %)' : '—';
            if ($('recap-montant')) $('recap-montant').textContent = jours > 0 ? fmt(montant) : '—';
            if ($('recap-total')) $('recap-total').textContent = jours > 0 ? fmt(montant + caution) : '—';
        }

        // Durée maximale (en plus des règles data-rules de validation.js)
        form.addEventListener('submit', (event) => {
            const jours = nbJours(debut.value, fin.value);
            if (jours > maxJours) {
                const slot = fin.closest('.field').querySelector('.field-error');
                fin.classList.add('is-invalid');
                if (slot) slot.textContent = 'Une location ne peut pas dépasser ' + maxJours + ' jours.';
                fin.focus();
                event.preventDefault();
            }
        });

        [debut, fin].forEach((input) => {
            input.addEventListener('input', refresh);
            input.addEventListener('change', refresh);
        });
        refresh();
    });
})();
