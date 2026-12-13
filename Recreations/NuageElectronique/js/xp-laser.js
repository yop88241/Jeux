/* Instrument : laser — pompage, inversion de population, émission stimulée. */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Laser' }, ctx, st, sale = true, sim, hist = [], photons = [], tLas = 0;
  var K = 200, BETA = 1e-4, TC0 = 0.0005, ECRAN = 2;        // le temps τ du niveau haut dure 2 s à l'écran
  var SCHEMAS = {
    deux: { nom: '2 niveaux', nm: null },
    trois: { nom: '3 niveaux (rubis)', nm: D.LASERS.rubis.nm },
    quatre: { nom: '4 niveaux (type He-Ne)', nm: D.LASERS.hene.nm }
  };
  function etat() {
    var s = ctx.S.xp.laser;
    if (!s) s = ctx.S.xp.laser = { schema: 'trois', W: 0.5, R: 0.99 };
    return s;
  }
  function raz() { sim = { n1: 1, n2: 0, q: 0 }; hist = []; tLas = 0; }
  function tc() { return TC0 / (1 - st.R); }
  function seuilInv() { return 1 / (K * tc()); }
  function inversion() { return st.schema === 'quatre' ? sim.n2 : sim.n2 - sim.n1; }
  function pas(dt) {
    var W = st.W, n1 = sim.n1, n2 = sim.n2, q = sim.q, g = K * q * inversion(), dn2;
    if (st.schema === 'deux') dn2 = W * (n1 - n2) - n2 - g;
    else if (st.schema === 'trois') dn2 = W * n1 - n2 - g;
    else dn2 = W * (1 - n2) - n2 - g;
    var dq = K * q * inversion() - q / tc() + BETA * n2;
    sim.n2 = Math.max(0, Math.min(1, n2 + dn2 * dt));
    sim.n1 = 1 - sim.n2;
    sim.q = Math.max(0, Math.min(1e3, q + dq * dt));
  }
  X.monte = function (c) {
    ctx = c; st = etat(); raz();
    c.centre.innerHTML = '<div class="xp-tete"><h2 id="la-titre"></h2><p>Un milieu pompé entre deux miroirs. Le miroir de droite laisse sortir une partie de la lumière.</p></div>' +
      '<canvas id="la-scene" class="xp-scene"></canvas><div class="xp-graphe"><div class="spectre-tete"><h3>Populations et puissance de sortie</h3><span>sur les 6 dernières durées de vie</span></div><canvas id="la-courbe"></canvas></div>';
    c.droite.innerHTML = '<h3>Schéma de niveaux</h3><div class="liste-choix" id="la-sch"></div>' +
      '<label class="curseur" for="la-W">Taux de pompage <output id="la-Wv"></output><input type="range" id="la-W" min="0" max="4" step="0.02"></label>' +
      '<label class="curseur" for="la-R">Réflectivité du miroir de sortie <output id="la-Rv"></output><input type="range" id="la-R" min="0.95" max="0.999" step="0.001"></label>' +
      '<div id="la-texte" class="bilan"></div>';
    var W = c.droite.querySelector('#la-W'), R = c.droite.querySelector('#la-R'); W.value = st.W; R.value = st.R;
    W.addEventListener('input', function () { st.W = +W.value; sale = true; ctx.evt({ t: 'laserReglage' }); });
    R.addEventListener('input', function () { st.R = +R.value; sale = true; });
    c.droite.addEventListener('click', function (ev) { var b = ev.target.closest('[data-sch]'); if (!b) return; st.schema = b.dataset.sch; raz(); sale = true; ctx.sauve(true); ctx.evt({ t: 'laserReglage' }); });
    sale = true;
  };
  X.demonte = function () {};
  X.image = function (dt) {
    var tau = dt * ctx.S.vitesse / ECRAN, n = Math.ceil(tau / 2e-4);
    for (var i = 0; i < n; i++) pas(tau / n);
    hist.push([sim.n2, sim.n1, sim.q / tc()]); if (hist.length > 360) hist.shift();
    var sort = sim.q / tc() > 0.05;
    tLas = sort ? tLas + tau : 0;
    if (tLas > 1) { ctx.evt({ t: 'laser', schema: st.schema, W: st.W }); tLas = -1e9; }
    if (sale) { sale = false; commandes(); }
    scene(dt); courbe();
    if (Math.random() < 0.1) texte();
  };
  function commandes() {
    ctx.droite.querySelector('#la-sch').innerHTML = Object.keys(SCHEMAS).map(function (k) { return '<button type="button" data-sch="' + k + '" aria-pressed="' + (k === st.schema) + '">' + SCHEMAS[k].nom + '</button>'; }).join('');
    ctx.droite.querySelector('#la-Wv').textContent = O.fr(st.W, 2) + ' / τ';
    ctx.droite.querySelector('#la-Rv').textContent = O.fr(st.R * 100, 1) + ' %';
    ctx.centre.querySelector('#la-titre').textContent = 'Laser : schéma à ' + SCHEMAS[st.schema].nom;
    texte();
  }
  function texte() {
    var el = ctx.droite.querySelector('#la-texte'); if (!el) return;
    var inv = inversion(), th = seuilInv(), out = sim.q / tc(), s = st.schema;
    var Wseuil = s === 'trois' ? (1 + th) / (1 - th) : s === 'quatre' ? th / (1 - th) : Infinity;
    el.innerHTML = '<h3>État du milieu</h3><dl class="fiche"><dt>Niveau haut</dt><dd>' + O.fr(sim.n2 * 100, 1) + ' % des atomes</dd>' +
      '<dt>Inversion</dt><dd>' + O.fr(inv * 100, 1) + ' % (seuil ' + O.fr(th * 100, 1) + ' %)</dd>' +
      '<dt>Pompage au seuil</dt><dd>' + (isFinite(Wseuil) && Wseuil > 0 ? O.fr(Wseuil, 2) + ' / τ' : 'jamais atteint') + '</dd>' +
      '<dt>Sortie</dt><dd>' + (out > 0.05 ? 'effet laser' : 'fluorescence seulement') + '</dd></dl>' +
      '<p class="calcul">gain = K·(n_haut − n_bas) ; seuil : gain = pertes du miroir</p>' +
      (s === 'deux' ? '<p class="note">Avec deux niveaux, la lumière de pompe excite et désexcite au même rythme : le niveau haut ne dépasse jamais la moitié des atomes. Pas d’inversion, pas de laser.</p>' : '') +
      (s === 'trois' ? '<p class="note">Rubis : le niveau bas du laser est le niveau fondamental. Il faut exciter plus de la moitié des atomes avant le moindre gain. Rayonnement à ' + O.fr(D.LASERS.rubis.nm, 1) + ' nm ; durée de vie du niveau haut ≈ 3 ms (' + O.lien('maiman') + ').</p>' : '') +
      (s === 'quatre' ? '<p class="note">Quatre niveaux : le niveau bas du laser se vide aussitôt. La moindre population du niveau haut est une inversion, d’où un seuil bien plus bas. Le laser He-Ne émet à 632,8 nm (' + O.lien('hene') + ').</p>' : '') +
      '<p class="note">Équations de population normalisées : temps en durées de vie τ du niveau haut, gain et pertes choisis pour l’affichage ' + O.src('illustratif') + '. Principe de l’émission stimulée : ' + O.lien('einstein17') + '.</p>';
  }
  function scene(dt) {
    var c = ctx.centre.querySelector('#la-scene'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, nm = SCHEMAS[st.schema].nm || 694.3, col = P.couleur(nm), out = sim.q / tc();
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    var x0 = w * 0.36, x1 = w - 70, y0 = h / 2;
    g.fillStyle = 'rgba(242,194,75,0.15)'; g.fillRect(x0 + 10, y0 - 34, x1 - x0 - 20, 68);
    g.fillStyle = S.craie; g.fillRect(x0, y0 - 46, 5, 92); g.fillStyle = 'rgba(237,234,224,0.6)'; g.fillRect(x1, y0 - 46, 5, 92);
    g.font = '11px ' + S.police; g.fillStyle = S.craie2; g.textAlign = 'center';
    g.fillText('miroir 100 %', x0, y0 + 62); g.fillText('miroir ' + O.fr(st.R * 100, 1) + ' %', x1, y0 + 62); g.fillText('milieu pompé', (x0 + x1) / 2, y0 - 42);
    var nb = Math.min(60, Math.round(8 * Math.log10(1 + out * 50)));
    while (photons.length < nb) photons.push({ x: x0 + Math.random() * (x1 - x0), y: y0 + (Math.random() - 0.5) * 50, v: Math.random() < 0.5 ? 1 : -1 });
    photons.length = Math.min(photons.length, nb);
    photons.forEach(function (ph) { ph.x += ph.v * dt * 400; if (ph.x > x1) { ph.x = x1; ph.v = -1; } if (ph.x < x0 + 5) { ph.x = x0 + 5; ph.v = 1; } g.fillStyle = col; g.fillRect(ph.x - 3, ph.y - 1, 6, 2); });
    if (out > 0.05) { var a = Math.min(1, 0.3 + Math.log10(1 + out) / 2); g.globalAlpha = a; g.shadowColor = col; g.shadowBlur = 14; g.fillStyle = col; g.fillRect(x1 + 5, y0 - 4, w - x1, 8); g.shadowBlur = 0; g.globalAlpha = 1; }
    /* diagramme de niveaux */
    var lx = 20, lw = x0 - 60, niv = st.schema === 'deux' ? [['haut', sim.n2], ['bas', sim.n1]] : st.schema === 'trois' ? [['pompe', 0], ['haut (métastable)', sim.n2], ['bas = fondamental', sim.n1]] : [['pompe', 0], ['haut', sim.n2], ['bas du laser', 0], ['fondamental', sim.n1]];
    niv.forEach(function (nv, k) {
      var y = 26 + k * (h - 52) / (niv.length - 1);
      g.fillStyle = S.trait; g.fillRect(lx, y, lw, 1.5);
      g.fillStyle = S.sodium; g.fillRect(lx, y - 9, lw * nv[1], 7);
      g.fillStyle = S.craie2; g.textAlign = 'left'; g.fillText(nv[0], lx, y + 13);
    });
  }
  function courbe() {
    var c = ctx.centre.querySelector('#la-courbe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 34, gy = 8, gw = w - gx - 10, gh = h - gy - 20;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.fillStyle = S.craie2; g.textAlign = 'right';
    [0, 0.5, 1].forEach(function (v) { var y = gy + gh - gh * v; g.fillStyle = 'rgba(237,234,224,0.1)'; g.fillRect(gx, y, gw, 1); g.fillStyle = S.craie2; g.fillText(O.fr(v * 100, 0) + ' %', gx - 4, y + 3); });
    var mx = 0; hist.forEach(function (q) { if (q[2] > mx) mx = q[2]; });
    function trace(k, col, ech) { g.beginPath(); hist.forEach(function (q, i) { var x = gx + gw * i / 360, y = gy + gh - gh * Math.min(1, q[k] / ech); if (i) g.lineTo(x, y); else g.moveTo(x, y); }); g.strokeStyle = col; g.lineWidth = 1.5; g.stroke(); }
    trace(0, S.t0, 1); trace(1, S.craie2, 1); if (mx > 0.05) trace(2, S.alerte, mx * 1.1);
    g.textAlign = 'left'; g.fillStyle = S.t0; g.fillText('niveau haut', gx + 6, gy + 10); g.fillStyle = S.craie2; g.fillText('niveau bas', gx + 80, gy + 10); g.fillStyle = S.alerte; g.fillText('sortie (échelle libre)', gx + 150, gy + 10);
  }
  root.Instruments.laser = X;
})(window);
