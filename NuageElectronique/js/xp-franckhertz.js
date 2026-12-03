/* Instrument : expérience de Franck et Hertz (vapeur de mercure). */
(function (root) {
  'use strict';
  var P = root.Physique, D = root.Donnees, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Franck-Hertz' }, ctx, st, sale = true, balaye = false, eclats = [];
  var E1 = D.HG['6s6p 3P1'] * P.CM_EV;           // 4,8865 eV (NIST)
  var UR = 1.5;                                    // V, contre-tension avant l'anode
  var UMAX = 30;

  /* Courant reçu par l'anode pour une tension U : Monte-Carlo à une dimension.
     Les électrons gagnent de l'énergie linéairement dans le tube ; au-delà de E1, un choc
     inélastique survient après un parcours aléatoire de libre parcours moyen λ. */
  function courant(U, lam, n) {
    var arrives = 0;
    for (var k = 0; k < n; k++) {
      var x = 0, e0 = -0.5 * Math.log(Math.random() || 1e-12);   // énergie thermique de départ, dispersée (≈ 0,5 eV)
      for (var garde = 0; garde < 40; garde++) {
        var xs = x + (E1 - e0) / U;                // point où l'énergie atteint E1
        if (xs >= 1) break;
        var libre = -lam * Math.log(Math.random() || 1e-12);
        if (xs + libre >= 1) break;
        x = xs + libre; e0 = libre * U;            // énergie gagnée au-delà de E1, conservée après le choc
      }
      var Ef = e0 + (1 - x) * U;
      if (Ef >= UR) arrives++;
    }
    return arrives / n * Math.pow(U / UMAX, 1.5);  // croissance générale du courant avec U (charge d'espace)
  }
  function etat() {
    var s = ctx.S.xp.fh;
    if (!s) s = ctx.S.xp.fh = { U: 0, lam: 0.02, pts: [] };
    return s;
  }
  X.monte = function (c) {
    ctx = c; st = etat();
    c.centre.innerHTML =
      '<div class="xp-tete"><h2>Expérience de Franck et Hertz</h2><p>Des électrons accélérés traversent de la vapeur de mercure ; on mesure le courant qui atteint l’anode.</p></div>' +
      '<canvas id="fh-tube" class="xp-scene basse"></canvas>' +
      '<div class="xp-graphe"><div class="spectre-tete"><h3>Courant d’anode en fonction de la tension</h3><span id="fh-info"></span></div><canvas id="fh-courbe"></canvas></div>';
    c.droite.innerHTML =
      '<h3>Commandes</h3>' +
      '<label class="curseur" for="fh-U">Tension accélératrice <output id="fh-Uv"></output><input type="range" id="fh-U" min="0" max="30" step="0.1"></label>' +
      '<label class="curseur" for="fh-l">Pression de la vapeur <output id="fh-lv"></output><input type="range" id="fh-l" min="0.005" max="0.08" step="0.005"></label>' +
      '<div class="rang"><button type="button" class="bouton" id="fh-bal">Balayer de 0 à 30 V</button><button type="button" class="bouton discret" id="fh-raz">Effacer la courbe</button></div>' +
      '<div id="fh-texte" class="bilan"></div>';
    var U = c.droite.querySelector('#fh-U'), L = c.droite.querySelector('#fh-l');
    U.value = st.U; L.value = 0.085 - st.lam;
    U.addEventListener('input', function () { st.U = +U.value; mesure(st.U); sale = true; });
    L.addEventListener('input', function () { st.lam = 0.085 - +L.value; st.pts = []; sale = true; });
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.id === 'fh-bal') { balaye = true; st.U = 0; st.pts = []; }
      if (b.id === 'fh-raz') { st.pts = []; balaye = false; }
      sale = true;
    });
    sale = true;
  };
  X.demonte = function () { balaye = false; };
  function mesure(U) {
    var I = courant(Math.max(U, 0.05), st.lam, 1500), i = Math.round(U * 10);
    st.pts = st.pts.filter(function (p) { return p[0] !== i; }); st.pts.push([i, I]);
    st.pts.sort(function (a, b) { return a[0] - b[0]; });
  }
  function minima() {
    var p = st.pts, out = [], W = 8;
    if (p.length < 60) return out;
    var lisse = p.map(function (q, k) { var s = 0, n = 0; for (var j = -2; j <= 2; j++) if (p[k + j]) { s += p[k + j][1]; n++; } return s / n; });
    for (var k = W; k < p.length - W; k++) {
      var ok = true;
      for (var j = -W; j <= W; j++) if (j && lisse[k + j] < lisse[k]) ok = false;
      if (ok && p[k][0] > 30 && (!out.length || p[k][0] / 10 - out[out.length - 1] > 2.5)) out.push(p[k][0] / 10);
    }
    return out;
  }
  X.image = function (dt) {
    if (balaye) {
      st.U = Math.min(UMAX, st.U + dt * 4);
      mesure(st.U);
      var inp = ctx.droite.querySelector('#fh-U'); if (inp) inp.value = st.U;
      if (st.U >= UMAX) {
        balaye = false; ctx.sauve(true);
        ctx.evt({ t: 'fh', Umax: UMAX, minima: minima().length });
      }
      sale = true;
    }
    dessineTube(dt);
    if (sale) { sale = false; dessineCourbe(); texte(); }
  };
  function dessineTube(dt) {
    var c = ctx.centre.querySelector('#fh-tube'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    var x0 = 50, x1 = w - 60, y = h / 2;
    g.strokeStyle = S.trait; g.strokeRect(x0 - 10, y - 40, x1 - x0 + 30, 80);
    g.fillStyle = S.craie2; g.font = '11px ' + S.police; g.textAlign = 'center';
    g.fillText('cathode', x0 - 6, y + 56); g.fillText('grille', x1 - 8, y + 56); g.fillText('anode', x1 + 28, y + 56);
    g.fillStyle = S.craie; g.fillRect(x0 - 8, y - 30, 4, 60);
    g.fillStyle = S.craie2; for (var k = -30; k <= 30; k += 6) g.fillRect(x1, y + k, 2, 3);
    g.fillStyle = S.craie; g.fillRect(x1 + 16, y - 30, 4, 60);
    /* zones de choc : là où l'énergie atteint E1, E1·2… */
    var U = Math.max(st.U, 0.05), n = Math.floor(U / E1);
    for (var j = 1; j <= n; j++) {
      var xs = x0 + (x1 - x0) * (j * E1) / U;
      if (Math.random() < dt * 30) eclats.push({ x: xs + (Math.random() - 0.5) * 14, y: y + (Math.random() - 0.5) * 60, t: 0 });
    }
    eclats = eclats.filter(function (e) {
      e.t += dt; var a = 1 - e.t / 0.6; if (a <= 0) return false;
      g.fillStyle = 'rgba(183,166,245,' + (a * 0.9).toFixed(2) + ')'; g.beginPath(); g.arc(e.x, e.y, 2.5 + 4 * e.t, 0, 2 * Math.PI); g.fill(); return true;
    });
    g.fillStyle = S.craie2; g.textAlign = 'left';
    g.fillText(n ? n + (n > 1 ? ' zones de chocs' : ' zone de chocs') + ' : le mercure réémet à 253,7 nm (UV, figuré en violet)' : 'énergie trop faible pour exciter le mercure : chocs élastiques seulement', x0 - 10, 18);
  }
  function dessineCourbe() {
    var c = ctx.centre.querySelector('#fh-courbe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, gx = 40, gy = 10, gw = w - gx - 12, gh = h - gy - 26;
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.fillStyle = S.craie2; g.textAlign = 'center';
    for (var v = 0; v <= UMAX; v += 5) { var x = gx + gw * v / UMAX; g.fillStyle = 'rgba(237,234,224,0.1)'; g.fillRect(x, gy, 1, gh); g.fillStyle = S.craie2; g.fillText(v + ' V', x, gy + gh + 14); }
    var mx = 0; st.pts.forEach(function (q) { if (q[1] > mx) mx = q[1]; });
    if (!st.pts.length) { g.fillStyle = S.craie2; g.fillText('Lance un balayage ou bouge le curseur de tension.', gx + gw / 2, gy + gh / 2); return; }
    g.beginPath();
    st.pts.forEach(function (q, k) { var xx = gx + gw * q[0] / 10 / UMAX, yy = gy + gh - gh * q[1] / (mx || 1) * 0.92; if (k) g.lineTo(xx, yy); else g.moveTo(xx, yy); });
    g.strokeStyle = S.sodium; g.lineWidth = 1.6; g.stroke();
    minima().forEach(function (m) { var xx = gx + gw * m / UMAX; g.strokeStyle = S.t0; g.setLineDash([3, 3]); g.beginPath(); g.moveTo(xx, gy); g.lineTo(xx, gy + gh); g.stroke(); g.setLineDash([]); g.fillStyle = S.t0; g.fillText(O.fr(m, 1), xx, gy + 10); });
    var xu = gx + gw * st.U / UMAX; g.fillStyle = S.craie; g.fillRect(xu - 0.5, gy, 1, gh);
  }
  function texte() {
    ctx.droite.querySelector('#fh-Uv').textContent = O.fr(st.U, 1) + ' V';
    ctx.droite.querySelector('#fh-lv').textContent = st.lam < 0.02 ? 'forte' : st.lam < 0.045 ? 'moyenne' : 'faible';
    var m = minima(), ecarts = [];
    for (var k = 1; k < m.length; k++) ecarts.push(m[k] - m[k - 1]);
    var moy = ecarts.length ? ecarts.reduce(function (a, b) { return a + b; }, 0) / ecarts.length : null;
    ctx.centre.querySelector('#fh-info').textContent = m.length ? m.length + ' creux repérés' : '';
    ctx.droite.querySelector('#fh-texte').innerHTML =
      '<h3>Mesure</h3>' + (moy ? '<p class="calcul">Écart moyen entre deux creux : <b>' + O.fr(moy, 2) + ' V</b></p>' : '<p class="note">Il faut balayer toute la plage pour repérer les creux.</p>') +
      '<p class="note">Premier niveau excité du mercure atteint par choc : 6s6p ³P₁, à ' + O.fr(D.HG['6s6p 3P1'], 3) + ' cm⁻¹ du fondamental, soit ' + O.eV(E1) + ' (' + O.lien('mercure') + ').</p>' +
      '<p class="note">Le courant s’effondre chaque fois que les électrons atteignent cette énergie avant la grille : ils la cèdent à un atome et ne franchissent plus la contre-tension de ' + O.fr(UR, 1) + ' V. Le dessin du tube et la forme de la courbe sont simplifiés ' + O.src('illustratif') + ' ; l’écart entre creux découle de la mesure NIST.</p>' +
      '<p class="note">Expérience d’origine : ' + O.lien('fh') + '.</p>';
  }
  root.Instruments.franckhertz = X;
})(window);
