/* Instrument : champ magnétique — Stern-Gerlach et effet Zeeman. */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Champ B' }, ctx, st, sale = true, jets = [], trace = [], traceCle = '';
  var ATOMES = [1, 2, 3, 6, 7, 8, 9, 11, 12, 17, 19, 20, 24, 26, 29];
  var RAIES = {
    D1: { nom: 'Na D1, 589,59 nm', nm: 589.592, haut: '²P°₁/₂', bas: '²S₁/₂', src: 'fraunhofer' },
    D2: { nom: 'Na D2, 589,00 nm', nm: 588.995, haut: '²P°₃/₂', bas: '²S₁/₂', src: 'fraunhofer' },
    Ca: { nom: 'Ca 422,67 nm', nm: D.CA_RES, haut: '¹P°₁', bas: '¹S₀', src: 'calcium' }
  };
  function etat() {
    var s = ctx.S.xp.mag;
    if (!s) s = ctx.S.xp.mag = { mode: 'sg', Z: 1, raie: 'D1', B: 1, classique: false };
    return s;
  }
  X.monte = function (c) {
    ctx = c; st = etat();
    c.centre.innerHTML =
      '<div class="xp-tete"><h2 id="mg-titre"></h2><p id="mg-sous"></p></div>' +
      '<canvas id="mg-scene" class="xp-scene"></canvas><div id="mg-bas"></div>';
    c.droite.innerHTML =
      '<div class="choix large" role="group" aria-label="Expérience"><button type="button" data-mode="sg">Stern-Gerlach</button><button type="button" data-mode="zeeman">Effet Zeeman</button></div>' +
      '<div id="mg-cmd"></div><div id="mg-texte" class="bilan"></div>';
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.mode) st.mode = b.dataset.mode;
      else if (b.dataset.z) { st.Z = +b.dataset.z; jets = []; }
      else if (b.dataset.raie) st.raie = b.dataset.raie;
      else if (b.id === 'mg-classique') st.classique = !st.classique;
      else return;
      sale = true; ctx.sauve(true); signale();
    });
    c.droite.addEventListener('input', function (ev) { if (ev.target.id === 'mg-B') { st.B = +ev.target.value; sale = true; signale(); } });
    sale = true; signale();
  };
  X.demonte = function () {};
  function terme(Z) { return P.lireTerme(P.EL[Z].terme); }
  function taches(Z) {
    var t = terme(Z), g = P.lande(t.L, t.S, t.J), out = [];
    for (var m = -t.J; m <= t.J + 1e-9; m++) out.push({ m: m, pos: g * m });
    return { t: t, g: g, taches: out };
  }
  function signale() {
    if (st.mode === 'sg') ctx.evt({ t: 'sg', Z: st.Z, taches: taches(st.Z).taches.length, classique: st.classique });
    else ctx.evt({ t: 'zeeman', raie: st.raie, B: st.B, comp: P.zeeman(P.lireTerme(RAIES[st.raie].haut), P.lireTerme(RAIES[st.raie].bas), RAIES[st.raie].nm, st.B).comp.length });
  }
  X.image = function (dt) {
    if (sale) { sale = false; commandes(); }
    if (st.mode === 'sg') sternGerlach(dt); else zeeman();
  };
  function commandes() {
    Array.prototype.forEach.call(ctx.droite.querySelectorAll('[data-mode]'), function (b) { b.setAttribute('aria-pressed', b.dataset.mode === st.mode); });
    var cmd = ctx.droite.querySelector('#mg-cmd'), tx = ctx.droite.querySelector('#mg-texte');
    if (st.mode === 'sg') {
      ctx.centre.querySelector('#mg-titre').textContent = 'Expérience de Stern et Gerlach';
      ctx.centre.querySelector('#mg-sous').textContent = 'Un jet d’atomes traverse un champ magnétique non uniforme, puis frappe un écran.';
      cmd.innerHTML = '<h3>Atomes du jet</h3><div class="tableau petit">' + ATOMES.map(function (Z) {
        return '<button type="button" data-z="' + Z + '" class="' + (Z === st.Z ? 'actuel' : '') + '"><b>' + P.EL[Z].s + '</b><small>' + P.EL[Z].terme + '</small></button>';
      }).join('') + '</div><button type="button" class="bascule" id="mg-classique" aria-pressed="' + st.classique + '">Prévision classique</button>';
      var T = taches(st.Z);
      tx.innerHTML = '<h3>' + P.EL[st.Z].nom + '</h3><dl class="fiche"><dt>Niveau fondamental</dt><dd>' + P.EL[st.Z].terme + ' (NIST)</dd><dt>J</dt><dd>' + fracJ(T.t.J) + '</dd>' +
        '<dt>Facteur de Landé g_J</dt><dd>' + O.fr(T.g, 3) + '</dd><dt>Taches sur l’écran</dt><dd>' + T.taches.length + ' (2J + 1)</dd></dl>' +
        '<p class="calcul">déviation ∝ g_J·m_J, avec m_J = −J … +J</p>' +
        '<p class="note">Classiquement, le moment magnétique de chaque atome pointe au hasard : on attendrait une bande continue. On observe des taches séparées : la projection du moment cinétique est quantifiée. En 1922, Stern et Gerlach utilisaient de l’argent (' + O.lien('sg') + ').</p>' +
        '<p class="note">Facteurs de Landé calculés en couplage LS avec g_s = 2,0023. Les atomes sont supposés tous dans leur niveau fondamental ' + O.src('modele') + '.</p>';
      ctx.centre.querySelector('#mg-bas').innerHTML = '';
    } else {
      var r = RAIES[st.raie], z = P.zeeman(P.lireTerme(r.haut), P.lireTerme(r.bas), r.nm, st.B);
      ctx.centre.querySelector('#mg-titre').textContent = 'Effet Zeeman : ' + r.nom;
      ctx.centre.querySelector('#mg-sous').textContent = 'Une lampe placée dans un champ magnétique ; le spectromètre agrandit la région autour de la raie.';
      cmd.innerHTML = '<h3>Raie observée</h3><div class="liste-choix">' + Object.keys(RAIES).map(function (k) {
        return '<button type="button" data-raie="' + k + '" aria-pressed="' + (k === st.raie) + '">' + RAIES[k].nom + ' (' + RAIES[k].haut + ' → ' + RAIES[k].bas + ')</button>';
      }).join('') + '</div><label class="curseur" for="mg-B">Champ magnétique <output>' + O.fr(st.B, 1) + ' T</output><input type="range" id="mg-B" min="0" max="5" step="0.1" value="' + st.B + '"></label>';
      var dEmax = Math.max.apply(null, z.comp.map(function (c) { return Math.abs(c.dE); }));
      tx.innerHTML = '<h3>Composantes</h3><dl class="fiche"><dt>Nombre</dt><dd>' + uniques(z.comp).length + '</dd><dt>g_J du niveau haut</dt><dd>' + O.fr(z.gH, 3) + '</dd><dt>g_J du niveau bas</dt><dd>' + O.fr(z.gB, 3) + '</dd>' +
        '<dt>Écart maximal</dt><dd>' + O.fr(dEmax * 1e6, 1) + ' µeV, ' + O.fr(r.nm * r.nm * dEmax / P.HC * 1000, 1) + ' pm</dd></dl>' +
        '<p class="calcul">ΔE = μ_B·B·(g_haut·m_haut − g_bas·m_bas), μ_B = ' + O.fr(P.MUB * 1e5, 4) + '·10⁻⁵ eV/T ; Δm = 0, ±1</p>' +
        '<p class="note">Quand les deux niveaux ont le même facteur g (raie singulet du calcium), on voit trois composantes : c’est l’effet Zeeman « normal ». Sinon (raies D du sodium), le motif est plus riche : c’est la signature du spin de l’électron.</p>' +
        '<p class="note">Champ faible, intensités relatives non calculées ' + O.src('modele') + '. Longueurs d’onde : ' + O.lien(r.src) + ' ; découverte : ' + O.lien('zeeman') + '.</p>';
      ctx.centre.querySelector('#mg-bas').innerHTML = '';
    }
  }
  function fracJ(J) { return J % 1 ? (2 * J) + '/2' : String(J); }
  function uniques(comp) {
    var u = []; comp.forEach(function (c) { if (!u.some(function (x) { return Math.abs(x - c.dE) < 1e-12; })) u.push(c.dE); }); return u;
  }
  function sternGerlach(dt) {
    var c = ctx.centre.querySelector('#mg-scene'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, T = taches(st.Z), y0 = h / 2;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    var xa = 40, xb = w * 0.35, xc = w * 0.62, xe = w - 50;
    g.fillStyle = S.craie; g.fillRect(xa - 14, y0 - 8, 14, 16);
    g.fillStyle = S.craie2; g.font = '11px ' + S.police; g.textAlign = 'center'; g.fillText('four', xa - 7, y0 + 24);
    g.fillStyle = 'rgba(157,184,255,0.25)';
    g.beginPath(); g.moveTo(xb, y0 - 60); g.lineTo(xc, y0 - 60); g.lineTo((xb + xc) / 2, y0 - 16); g.closePath(); g.fill();
    g.fillRect(xb, y0 + 18, xc - xb, 42);
    g.fillStyle = S.craie2; g.fillText('aimant : pôle en pointe (N) au-dessus, pôle plat (S) au-dessous', (xb + xc) / 2, y0 + 78);
    g.fillStyle = S.trait; g.fillRect(xe, 20, 6, h - 40); g.fillStyle = S.craie2; g.fillText('écran', xe + 3, 14);
    var mx = Math.max(0.5, Math.max.apply(null, T.taches.map(function (q) { return Math.abs(q.pos); })));
    var ech = (h * 0.36) / Math.max(1, mx);
    if (Math.random() < dt * 40) {
      var dev = st.classique ? (Math.random() * 2 - 1) * mx : T.taches[Math.floor(Math.random() * T.taches.length)].pos;
      jets.push({ t: 0, d: dev });
    }
    if (traceCle !== st.Z + ':' + st.classique) { trace = []; traceCle = st.Z + ':' + st.classique; }
    jets = jets.filter(function (j) {
      j.t += dt * 0.8; var x = xa + (xe - xa) * Math.min(1, j.t);
      var y = y0;
      if (x > xb) { var f = Math.min(1, (x - xb) / (xe - xb)); y = y0 - j.d * ech * f * f; }
      g.fillStyle = S.sodium; g.beginPath(); g.arc(x, y, 2, 0, 2 * Math.PI); g.fill();
      if (j.t >= 1) { trace.push(y0 - j.d * ech); if (trace.length > 600) trace.shift(); return false; }
      return true;
    });
    trace.forEach(function (y) { g.fillStyle = 'rgba(242,194,75,0.35)'; g.fillRect(xe, y - 1.5, 6, 3); });
  }
  function zeeman() {
    var c = ctx.centre.querySelector('#mg-scene'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, r = RAIES[st.raie];
    var z = P.zeeman(P.lireTerme(r.haut), P.lireTerme(r.bas), r.nm, st.B), demi = 0.12;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    function X_(nm) { return w / 2 + (nm - r.nm) / demi * (w / 2 - 20); }
    g.font = '10px ' + S.police; g.textAlign = 'center';
    for (var d = -0.1; d <= 0.1001; d += 0.05) { g.fillStyle = 'rgba(237,234,224,0.12)'; g.fillRect(X_(r.nm + d), 20, 1, h - 60); g.fillStyle = S.craie2; g.fillText((d > 0 ? '+' : d < 0 ? '−' : '') + O.fr(Math.abs(d) * 1000, 0) + ' pm', X_(r.nm + d), h - 26); }
    var col = P.couleur(P.HC / (P.HC / r.nm));
    z.comp.forEach(function (q) {
      var x = X_(q.nm);
      g.fillStyle = col; g.shadowColor = col; g.shadowBlur = 10; g.fillRect(x - 1.5, 30, 3, h - 90); g.shadowBlur = 0;
      g.fillStyle = S.craie2; g.fillText(q.dm === 0 ? 'π' : 'σ', x, h - 46);
    });
    g.fillStyle = S.craie2; g.textAlign = 'left'; g.fillText('écart à la raie sans champ ; π : Δm = 0, σ : Δm = ±1', 12, 14);
  }
  root.Instruments.magnetique = X;
})(window);
