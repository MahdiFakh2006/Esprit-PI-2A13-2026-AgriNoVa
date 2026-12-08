/**
 * assets/js/traduction.js — [AgriNoVa+] bouton « Traduire avec IA » (formulaire produit et page des traductions).
 * Envoie le nom + la description au serveur (index.php?action=traduction_generer, POST + jeton CSRF),
 * qui appelle l'API IA ; les propositions remplissent les champs FR / AR / EN, que le vendeur vérifie
 * et corrige avant d'enregistrer. Rien n'est enregistré par ce script.
 * (Fichier externe : la politique CSP du site interdit les scripts écrits dans la page.)
 */
(function () {
    'use strict';

    function init(box) {
        const form = box.closest('form');
        const statusEl = box.querySelector('.ai-status');
        const remarquesEl = box.querySelector('.ai-remarques');
        const langueSourceEl = box.querySelector('[data-ai-langue-source]');
        const buttons = box.querySelectorAll('[data-ai-action]');

        function setStatus(text, type) {
            statusEl.textContent = text;
            statusEl.className = 'ai-status' + (type ? ' ai-' + type : '');
        }

        function texteSource() {
            const nomField = box.dataset.nomField ? document.querySelector(box.dataset.nomField) : null;
            const descField = box.dataset.descField ? document.querySelector(box.dataset.descField) : null;
            return {
                nom: (nomField ? nomField.value : box.dataset.nom || '').trim(),
                description: (descField ? descField.value : box.dataset.desc || '').trim()
            };
        }

        function champs(lang) {
            const fs = box.querySelector('.tr-lang[data-lang="' + lang + '"]');
            return {
                nom: fs.querySelector('[data-ai-champ="nom"]'),
                description: fs.querySelector('[data-ai-champ="description"]'),
                source: fs.querySelector('[data-ai-source]')
            };
        }

        function afficherRemarques(list) {
            remarquesEl.innerHTML = '';
            (list || []).forEach(function (r) {
                const li = document.createElement('li');
                li.textContent = r; // textContent : aucune injection HTML possible
                remarquesEl.appendChild(li);
            });
            remarquesEl.hidden = !list || list.length === 0;
        }

        async function demander(regenerer, seulementLangue) {
            const src = texteSource();
            if (src.nom.length < 2) {
                setStatus('Saisissez d’abord le nom du produit (2 caractères minimum).', 'error');
                return;
            }
            if (src.description.length > 2000) {
                setStatus('La description dépasse 2000 caractères.', 'error');
                return;
            }
            if (!seulementLangue) {
                const dejaRempli = ['fr', 'ar', 'en'].some(function (l) { return champs(l).nom.value.trim() !== ''; });
                if (dejaRempli && !window.confirm('Remplacer les traductions affichées par une nouvelle proposition de l’IA ?')) {
                    return;
                }
            }
            const data = new FormData();
            data.append('csrf_token', form.querySelector('input[name="csrf_token"]').value);
            data.append('id_produit', box.dataset.produit || '0');
            data.append('nom', src.nom);
            data.append('description', src.description);
            if (regenerer) { data.append('regenerer', '1'); }

            buttons.forEach(function (b) { b.disabled = true; });
            box.classList.add('is-loading');
            setStatus('Traduction en cours… (quelques secondes)', 'loading');
            try {
                const resp = await fetch(box.dataset.endpoint, {
                    method: 'POST', body: data, credentials: 'same-origin', headers: { 'Accept': 'application/json' }
                });
                let json;
                try { json = await resp.json(); } catch (e) { throw new Error('Session expirée ou réponse invalide du serveur : rechargez la page.'); }
                if (!json.ok) { throw new Error(json.message || 'La traduction a échoué.'); }

                Object.keys(json.traductions).forEach(function (lang) {
                    if (seulementLangue && lang !== seulementLangue) { return; }
                    const c = champs(lang);
                    c.nom.value = json.traductions[lang].nom;
                    c.description.value = json.traductions[lang].description;
                    c.source.value = 'ia';
                    c.nom.dataset.ia = c.nom.value;
                    c.description.dataset.ia = c.description.value;
                    c.nom.classList.remove('is-invalid');
                });
                if (json.langue_source) { langueSourceEl.value = json.langue_source; }
                afficherRemarques(json.remarques);
                setStatus(seulementLangue ? 'Version ' + seulementLangue.toUpperCase() + ' régénérée. Vérifiez-la avant de publier.' : json.message, 'success');
            } catch (err) {
                setStatus(err.message, 'error');
            } finally {
                buttons.forEach(function (b) { b.disabled = false; });
                box.classList.remove('is-loading');
            }
        }

        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                if (btn.dataset.aiAction === 'regenerer') {
                    demander(true, btn.dataset.lang);
                } else {
                    demander(false, null);
                }
            });
        });

        // Traçabilité : une proposition de l'IA modifiée par le vendeur devient « IA corrigée »
        box.querySelectorAll('[data-ai-champ]').forEach(function (champ) {
            champ.addEventListener('input', function () {
                const source = champ.closest('.tr-lang').querySelector('[data-ai-source]');
                if (source.value === 'ia' || source.value === 'ia_corrigee') {
                    source.value = 'ia_corrigee';
                } else {
                    source.value = 'manuel';
                }
            });
        });

        // Contrôle avant envoi : un nom est obligatoire dès qu'une description est saisie dans une langue
        form.addEventListener('submit', function (ev) {
            let erreur = false;
            ['fr', 'ar', 'en'].forEach(function (lang) {
                const c = champs(lang);
                const err = c.nom.closest('.field').querySelector('.field-error');
                if (c.nom.value.trim() === '' && c.description.value.trim() !== '') {
                    erreur = true;
                    c.nom.classList.add('is-invalid');
                    if (err) { err.textContent = 'Nom obligatoire si la description est renseignée.'; }
                } else if (lang === 'ar' && c.nom.value.trim() !== '' && !/[؀-ۿ]/.test(c.nom.value)) {
                    erreur = true;
                    c.nom.classList.add('is-invalid');
                    if (err) { err.textContent = 'La version arabe doit être écrite en caractères arabes.'; }
                }
            });
            if (erreur) {
                ev.preventDefault();
                setStatus('Corrigez les traductions signalées avant d’enregistrer.', 'error');
            }
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.ai-translate').forEach(init);
    });
})();
