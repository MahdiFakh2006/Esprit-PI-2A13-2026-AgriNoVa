/**
 * assets/js/diagnostic-etapes.js — Module 3 : parcours du diagnostic en étapes.
 *  - boutons de culture (remplacent la liste déroulante, qui reste dans la page pour la validation) ;
 *  - zone photo : glisser-déposer + miniature de la photo choisie ;
 *  - barre des étapes qui avance : Culture → Photo → Analyse IA → Résultat.
 * Aucune donnée n'est envoyée ici : le formulaire est toujours validé puis analysé par le serveur.
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('diag-form');
    const barre = document.querySelector('[data-etapes]');
    if (!form || !barre) return;

    const select = form.querySelector('#culture');
    const input = form.querySelector('#image');
    const chips = form.querySelector('[data-culture-chips]');
    const drop = form.querySelector('[data-drop]');

    /** Met la barre à l'étape n (les précédentes deviennent « faites »). */
    function etape(n, enCours) {
        barre.querySelectorAll('.etape').forEach((li) => {
            const k = Number(li.dataset.etapeN);
            li.classList.toggle('is-done', k < n);
            li.classList.toggle('is-current', k === n);
            li.classList.toggle('is-loading', k === n && !!enCours);
            if (k === n) li.setAttribute('aria-current', 'step'); else li.removeAttribute('aria-current');
        });
    }
    const etapeActuelle = () => (select.value === '' ? 1 : (input.files && input.files.length ? 3 : 2));

    // --- 1. Boutons de culture -------------------------------------------------
    if (chips) {
        chips.hidden = false;
        select.classList.add('diag-select-cache');   // reste dans la page (validation, accessibilité)
        chips.addEventListener('click', (e) => {
            const b = e.target.closest('[data-culture-chip]');
            if (!b) return;
            select.value = b.dataset.cultureChip;
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
        select.addEventListener('change', () => {
            chips.querySelectorAll('[data-culture-chip]').forEach((b) => {
                const on = b.dataset.cultureChip === select.value;
                b.classList.toggle('is-on', on);
                b.setAttribute('aria-pressed', on ? 'true' : 'false');
            });
        });
    }

    // --- 2. Zone photo : miniature + glisser-déposer ---------------------------
    // Miniature en « data: » (FileReader) : la politique de sécurité (CSP) du site refuse les adresses blob:
    function montrerPhoto() {
        const vide = drop.querySelector('.diag-drop-vide');
        const plein = drop.querySelector('.diag-drop-plein');
        const f = input.files && input.files[0];
        if (!f || !/^image\/(jpeg|png)$/.test(f.type)) {
            vide.hidden = false; plein.hidden = true; drop.classList.remove('is-filled');
            return;
        }
        const lecteur = new FileReader();
        lecteur.onload = () => {
            drop.querySelector('[data-drop-img]').src = String(lecteur.result);
            drop.querySelector('[data-drop-nom]').textContent = f.name;
            vide.hidden = true; plein.hidden = false; drop.classList.add('is-filled');
        };
        lecteur.readAsDataURL(f);
    }
    if (drop) {
        input.addEventListener('change', montrerPhoto);
        ['dragenter', 'dragover'].forEach((t) => drop.addEventListener(t, (e) => { e.preventDefault(); drop.classList.add('is-over'); }));
        ['dragleave', 'drop'].forEach((t) => drop.addEventListener(t, () => drop.classList.remove('is-over')));
        drop.addEventListener('drop', (e) => {
            e.preventDefault();
            if (!e.dataTransfer || !e.dataTransfer.files.length) return;
            input.files = e.dataTransfer.files;
            input.dispatchEvent(new Event('change', { bubbles: true }));
        });
    }

    // --- 3. Barre des étapes ---------------------------------------------------
    select.addEventListener('change', () => etape(etapeActuelle()));
    input.addEventListener('change', () => etape(etapeActuelle()));
    form.addEventListener('submit', (e) => {
        setTimeout(() => { if (!e.defaultPrevented) etape(3, true); }, 0);   // la validation peut bloquer l'envoi
    });

    if (select.value !== '' && chips) select.dispatchEvent(new Event('change'));
    etape(etapeActuelle());
});
