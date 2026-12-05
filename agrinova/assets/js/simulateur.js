/* assets/js/simulateur.js — Module 4 : simulateur « acheter ou louer ? » (page Location).
   Louer = tarif/jour × jours ; acheter = prix / 5 ans + entretien 10 % par an. */
(function () {
    var box = document.getElementById('simulateur');
    if (!box) return;
    var items = box.querySelectorAll('.l-simu-item');
    var jours = document.getElementById('simu-jours');
    var achat = document.getElementById('simu-achat');
    var dt = function (n) { return Math.round(n).toLocaleString('fr-FR') + ' DT'; };
    var tarif = 0;

    function calcul() {
        var j = parseInt(jours.value, 10) || 1;
        var prix = Math.max(0, parseFloat(achat.value) || 0);
        var louer = tarif * j;
        var acheter = prix / 5 + prix * 0.10;
        var seuil = tarif > 0 ? Math.ceil(acheter / tarif) : 0;
        var max = Math.max(louer, acheter, 1);
        document.getElementById('simu-jours-out').textContent = j;
        document.getElementById('simu-calc').textContent = dt(tarif) + ' × ' + j + ' j';
        document.getElementById('simu-louer').textContent = dt(louer);
        document.getElementById('simu-acheter').textContent = dt(acheter);
        document.getElementById('simu-seuil').textContent = seuil;
        document.getElementById('simu-bar-louer').style.width = (louer / max * 100) + '%';
        document.getElementById('simu-bar-acheter').style.width = (acheter / max * 100) + '%';
        var verdict = document.getElementById('simu-verdict');
        var louerMieux = louer <= acheter;
        verdict.className = 'l-simu-verdict ' + (louerMieux ? 'ok' : 'ko');
        document.getElementById('simu-titre').textContent = louerMieux ? 'La location est plus avantageuse' : 'L’achat devient rentable';
        document.getElementById('simu-texte').textContent = louerMieux
            ? 'Vous économisez ' + dt(acheter - louer) + ' par an en louant ' + j + ' jour(s).'
            : 'Au-delà de ' + seuil + ' jours par an, acheter coûte ' + dt(louer - acheter) + ' de moins.';
    }

    function choisir(btn) {
        items.forEach(function (b) { b.classList.remove('active'); b.setAttribute('aria-pressed', 'false'); });
        btn.classList.add('active');
        btn.setAttribute('aria-pressed', 'true');
        tarif = parseFloat(btn.dataset.tarif) || 0;
        achat.value = btn.dataset.achat;
        calcul();
    }

    items.forEach(function (b) { b.addEventListener('click', function () { choisir(b); }); });
    jours.addEventListener('input', calcul);
    achat.addEventListener('input', calcul);
    if (items.length) choisir(items[0]);
})();
