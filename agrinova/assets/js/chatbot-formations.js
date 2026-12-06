/**
 * assets/js/chatbot-formations.js — Module 6 : fenêtre de l'assistant IA des formations.
 * Envoie la question au serveur (fetch POST + jeton CSRF), affiche la réponse et les cartes de formations.
 * Tout le texte est inséré avec textContent : aucune balise venant du serveur ou de l'utilisateur n'est interprétée.
 */
(function () {
    'use strict';

    const racine = document.getElementById('assistant');
    if (!racine) return;

    const panneau = document.getElementById('cb-panel');
    const bouton = document.getElementById('cb-toggle');
    const fermer = document.getElementById('cb-close');
    const liste = document.getElementById('cb-msgs');
    const formulaire = document.getElementById('cb-form');
    const champ = document.getElementById('cb-input');
    const erreur = document.getElementById('cb-erreur');
    const MAX = parseInt(champ.getAttribute('maxlength'), 10) || 300;
    let enCours = false;

    function ouvrir() {
        panneau.hidden = false;
        bouton.setAttribute('aria-expanded', 'true');
        racine.classList.add('cb-ouvert');
        liste.scrollTop = liste.scrollHeight;
        champ.focus();
    }

    function fermerPanneau() {
        panneau.hidden = true;
        bouton.setAttribute('aria-expanded', 'false');
        racine.classList.remove('cb-ouvert');
        bouton.focus();
    }

    bouton.addEventListener('click', () => (panneau.hidden ? ouvrir() : fermerPanneau()));
    fermer.addEventListener('click', fermerPanneau);
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !panneau.hidden) fermerPanneau();
    });
    document.querySelectorAll('[data-cb-open]').forEach((lien) => {
        lien.addEventListener('click', (e) => {
            e.preventDefault();
            ouvrir();
        });
    });
    if (window.location.hash === '#assistant') ouvrir();

    function element(tag, classe, texte) {
        const el = document.createElement(tag);
        if (classe) el.className = classe;
        if (texte !== undefined) el.textContent = texte;
        return el;
    }

    /** Même rendu que la fonction $cbBulle de views/_chatbot_formations.php. */
    function bulle(message) {
        const bloc = element('div', 'cb-msg cb-' + (message.auteur === 'assistant' ? 'assistant' : 'utilisateur'));
        const contenu = element('div', 'cb-bulle');
        String(message.texte || '').split('\n').forEach((ligne) => contenu.appendChild(element('p', '', ligne)));
        (message.formations || []).forEach((f) => {
            const carte = element('a', 'cb-carte');
            carte.href = 'index.php?action=formation_detail&id=' + encodeURIComponent(f.id);
            const tags = element('span', 'cb-carte-tags');
            tags.appendChild(element('span', '', f.theme || ''));
            tags.appendChild(element('span', '', f.niveau || ''));
            carte.appendChild(tags);
            carte.appendChild(element('b', '', f.titre || ''));
            carte.appendChild(element('small', '', (f.date || '') + (f.places !== null && f.places !== undefined ? ' · ' + f.places + ' place(s)' : '')));
            if (f.raison) carte.appendChild(element('em', '', f.raison));
            contenu.appendChild(carte);
        });
        bloc.appendChild(contenu);
        bloc.appendChild(element('time', '', message.heure || ''));
        liste.appendChild(bloc);
        liste.scrollTop = liste.scrollHeight;
    }

    function montrerErreur(texte) {
        erreur.textContent = texte;
        erreur.hidden = !texte;
    }

    async function envoyer(question) {
        question = question.trim();
        if (enCours) return;
        if (question === '') {
            montrerErreur('Écrivez une question.');
            return;
        }
        if (question.length > MAX) {
            montrerErreur('Votre message dépasse ' + MAX + ' caractères.');
            return;
        }
        montrerErreur('');
        enCours = true;
        champ.value = '';
        const attente = element('div', 'cb-msg cb-assistant cb-attente');
        const points = element('div', 'cb-bulle');
        points.appendChild(element('span', 'cb-points', '•••'));
        attente.appendChild(points);
        liste.appendChild(attente);
        liste.scrollTop = liste.scrollHeight;

        try {
            const donnees = new FormData();
            donnees.append('csrf_token', racine.dataset.csrf);
            donnees.append('message', question);
            const reponse = await fetch(racine.dataset.url, {
                method: 'POST',
                body: donnees,
                credentials: 'same-origin',
                headers: { Accept: 'application/json' },
            });
            const json = await reponse.json();
            attente.remove();
            if (json.erreur) {
                montrerErreur(json.erreur);
                champ.value = question;
            } else {
                json.messages.forEach(bulle);
            }
        } catch (e) {
            attente.remove();
            montrerErreur('L’assistant ne répond pas. Vérifiez la connexion puis réessayez.');
            champ.value = question;
        } finally {
            enCours = false;
            champ.focus();
        }
    }

    formulaire.addEventListener('submit', (e) => {
        e.preventDefault();
        envoyer(champ.value);
    });
    document.querySelectorAll('.cb-chip').forEach((chip) => {
        chip.addEventListener('click', () => envoyer(chip.dataset.q || ''));
    });
})();
