/**
 * assets/js/notifications.js — Module 5 : notifications en direct (point vert + alerte).
 * Toutes les 30 s, interroge index.php?action=notifications_poll (réponse JSON très légère).
 * Règles de sécurité : ce script ne recharge JAMAIS la page, ne change JAMAIS d'adresse et ne touche
 * qu'au point vert, au compteur et à la zone d'alerte. Au moindre souci (réseau, session expirée,
 * réponse anormale) il s'arrête silencieusement au lieu de perturber la page.
 */
(function () {
    'use strict';

    const INTERVAL = 30000;     // 30 s
    const REQUEST_TIMEOUT = 10000;
    const MAX_FAILURES = 3;
    let last = 0;
    let failures = 0;
    let timer = null;
    let busy = false;

    function stop() {
        if (timer !== null) {
            clearInterval(timer);
            timer = null;
        }
    }

    function render(count) {
        document.querySelectorAll('span[data-notif-dot]').forEach((el) => el.classList.toggle('is-hidden', count === 0));
        document.querySelectorAll('span[data-notif-count]').forEach((el) => {
            el.textContent = String(count);
            el.classList.toggle('is-hidden', count === 0);
        });
    }

    function toast(item) {
        const zone = document.getElementById('toast-zone');
        if (!zone || !item || typeof item.lien !== 'string' || typeof item.message !== 'string') return;
        const link = document.createElement('a');
        link.className = 'toast';
        link.href = item.lien;
        link.textContent = '🔔 ' + item.message; // textContent : jamais de HTML injecté
        zone.appendChild(link);
        setTimeout(() => link.remove(), 12000);
    }

    async function poll() {
        if (busy || document.hidden) return; // onglet caché ou requête déjà en cours : on attend
        busy = true;
        const controller = new AbortController();
        const abortTimer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT);
        try {
            const response = await fetch('index.php?action=notifications_poll', {
                credentials: 'same-origin',
                redirect: 'error', // une redirection (ex : session expirée) n'est jamais suivie
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            const type = response.headers.get('Content-Type') || '';
            if (!response.ok || type.indexOf('application/json') === -1) {
                stop(); // session expirée ou réponse inattendue : on arrête sans rien afficher
                return;
            }
            const data = await response.json();
            const count = Number(data.count) || 0;
            if (count > last && Array.isArray(data.items)) {
                data.items.slice(0, count - last).forEach(toast);
            }
            last = count;
            render(count);
            failures = 0;
        } catch (e) {
            failures++;
            if (failures >= MAX_FAILURES) stop(); // réseau coupé : inutile d'insister
        } finally {
            clearTimeout(abortTimer);
            busy = false;
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        if (!document.body || !document.body.dataset.notifPoll) return;
        last = Number(document.body.dataset.notifInitial) || 0;
        timer = setInterval(poll, INTERVAL);
        // On revient sur l'onglet : mise à jour immédiate
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden && timer !== null) poll();
        });
    });
})();
