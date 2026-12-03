/* Instrument : diffusion des particules α par une feuille d'or (Geiger, Marsden, Rutherford). */
(function (root) {
  'use strict';
  var P = root.Physique, O = root.Outils;
  root.Instruments = root.Instruments || {};

  var OR = { Z: 79, rho: 19.283, M: 196.97 };            // g/cm³, g/mol (Wikipedia, Gold)
  var NA = 6.02214076e23;
  var R_AT = 1.44e-10;                                     // m, rayon de l'atome de Thomson (ordre de grandeur)
  var NB = 36;

  function etatVide() { return { total: 0, grands: 0, moyens: 0, hist: new Array(NB).fill(0) }; }

  function physique(E, tUm) {
    var n = OR.rho / OR.M * NA * 1e6;                     // atomes par m³
    var t = tUm * 1e-6;
    var d = 2 * OR.Z * P.E2 / E * 1e-15;                   // m, distance minimale (choc frontal)
    var bmax = 1 / Math.sqrt(Math.PI * n * t);             // m, une cible par disque
    /* Thomson : sphère uniforme de rayon R, déviations aléatoires cumulées. */
    var R = R_AT, m2 = 0, K = 400;
    for (var i = 0; i < K; i++) {
      var b = R * Math.sqrt((i + 0.5) / K), c = Math.sqrt(R * R - b * b);
      var th = (d / 2) * (2 * b * c / (R * R * R) + (2 / b) * (1 - c / R));
      m2 += th * th / K;
    }
    var N = t * n * Math.PI * R * R;
    return { n: n, t: t, d: d, bmax: bmax, sigma: Math.sqrt(N * m2 / 2), N: N };
  }
  function tire(modele, ph) {
    if (modele === 'rutherford') {
      var b = ph.bmax * Math.sqrt(Math.random() || 1e-12);
      return 2 * Math.atan(ph.d / (2 * b));
    }
    var u1 = Math.random() || 1e-12, u2 = Math.random();
    var r = Math.sqrt(-2 * Math.log(u1)), gx = r * Math.cos(2 * Math.PI * u2) * ph.sigma, gy = r * Math.sin(2 * Math.PI * u2) * ph.sigma;
    return Math.min(Math.PI, Math.sqrt(gx * gx + gy * gy));
  }

  var X = { nom: 'Rutherford' }, ctx, st, ph, vol = [], file = 0, continu = false, sale = true;

  function etat() {
    var s = ctx.S.xp.ruth;
    if (!s) s = ctx.S.xp.ruth = { modele: 'thomson', E: 7.7, t: 0.4, thomson: etatVide(), rutherford: etatVide() };
    return s;
  }
  X.monte = function (c) {
    ctx = c; st = etat(); ph = physique(st.E, st.t);
    c.centre.innerHTML =
      '<div class="xp-tete"><h2>Diffusion des particules α par une feuille d’or</h2><p>Une source envoie des α à gauche ; un écran circulaire compte les déviations.</p></div>' +
      '<canvas id="ru-scene" class="xp-scene"></canvas>' +
      '<div class="xp-graphe"><div class="spectre-tete"><h3>Nombre d’α par tranche de 5°</h3><span>échelle logarithmique</span></div><canvas id="ru-hist"></canvas></div>';
    c.droite.innerHTML =
      '<h3>Modèle d’atome</h3><div class="choix large" role="group" aria-label="Modèle d’atome">' +
      '<button type="button" data-mod="thomson">Thomson : charge étalée</button><button type="button" data-mod="rutherford">Rutherford : noyau</button></div>' +
      '<label class="curseur" for="ru-E">Énergie des α <output id="ru-Ev"></output><input type="range" id="ru-E" min="4" max="9" step="0.1"></label>' +
      '<label class="curseur" for="ru-t">Épaisseur de la feuille <output id="ru-tv"></output><input type="range" id="ru-t" min="0.1" max="2" step="0.1"></label>' +
      '<div class="rang"><button type="button" class="bouton" data-tir="1000">Tirer 1 000 α</button><button type="button" class="bouton" data-tir="100000">Tirer 100 000 α</button>' +
      '<button type="button" class="bouton discret" id="ru-cont" aria-pressed="false">Tir continu</button><button type="button" class="bouton discret" id="ru-raz">Remettre à zéro</button></div>' +
      '<div id="ru-stats" class="stats"></div><div id="ru-note" class="bilan"></div>';
    var E = c.droite.querySelector('#ru-E'), T = c.droite.querySelector('#ru-t');
    E.value = st.E; T.value = st.t;
    E.addEventListener('input', function () { st.E = +E.value; change(); });
    T.addEventListener('input', function () { st.t = +T.value; change(); });
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.mod) { st.modele = b.dataset.mod; vol = []; sale = true; ctx.sauve(); }
      else if (b.dataset.tir) { file += +b.dataset.tir; }
      else if (b.id === 'ru-cont') { continu = !continu; b.setAttribute('aria-pressed', continu); }
      else if (b.id === 'ru-raz') { st.thomson = etatVide(); st.rutherford = etatVide(); vol = []; sale = true; ctx.sauve(); }
    });
    sale = true;
  };
  function change() { ph = physique(st.E, st.t); st.thomson = etatVide(); st.rutherford = etatVide(); vol = []; sale = true; ctx.sauve(); }
  X.demonte = function () { continu = false; file = 0; };

  function compte(n) {
    var s = st[st.modele];
    for (var i = 0; i < n; i++) {
      var th = tire(st.modele, ph), k = Math.min(NB - 1, Math.floor(th * 180 / Math.PI / 5));
      s.hist[k]++; s.total++;
      if (th > Math.PI / 2) s.grands++;
      if (th > Math.PI / 18) s.moyens++;
    }
  }

  X.image = function (dt) {
    var n = 0;
    if (continu) n += Math.round(4000 * dt);
    if (file > 0) { var k = Math.min(file, 25000); file -= k; n += k; }
    if (n > 0) {
      var avant = st[st.modele].grands;
      compte(n);
      /* quelques α visibles, dont les grandes déviations si elles ont eu lieu */
      var visibles = Math.min(3, n);
      for (var i = 0; i < visibles; i++) vol.push({ t: 0, y: (Math.random() - 0.5) * 0.5, th: tire(st.modele, ph), s: Math.random() < 0.5 ? -1 : 1 });
      if (st[st.modele].grands > avant) vol.push({ t: 0, y: (Math.random() - 0.5) * 0.08, th: Math.PI / 2 + Math.random() * Math.PI / 2, s: Math.random() < 0.5 ? -1 : 1, rare: true });
      if (vol.length > 60) vol.splice(0, vol.length - 60);
      sale = true;
      var s = st[st.modele];
      ctx.evt({ t: 'ruth', modele: st.modele, total: s.total, grands: s.grands });
    }
    dessineScene(dt);
    if (sale) { sale = false; dessineHist(); stats(); ctx.sauve(true); }
  };

  function dessineScene(dt) {
    var c = ctx.centre.querySelector('#ru-scene'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, cx = w * 0.55, cy = h / 2, R = Math.min(w * 0.42, h * 0.40);
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.strokeStyle = S.trait; g.setLineDash([3, 5]); g.beginPath(); g.arc(cx, cy, R, 0, 2 * Math.PI); g.stroke(); g.setLineDash([]);
    g.fillStyle = 'rgba(242,194,75,0.85)'; g.fillRect(cx - 2, cy - R * 0.55, 4, R * 1.1);
    g.fillStyle = S.craie2; g.font = '11px ' + S.police; g.textAlign = 'center';
    g.fillText('feuille d’or', cx, cy - R * 0.55 - 8);
    g.fillText('source α', 34, cy - 18);
    g.fillStyle = S.craie; g.fillRect(16, cy - 9, 30, 18);
    [[0, '0°'], [Math.PI / 2, '90°'], [Math.PI, '180°']].forEach(function (a) {
      g.fillStyle = S.craie2; g.fillText(a[1], cx + (R + 14) * Math.cos(a[0]), cy - (R + 14) * Math.sin(a[0]) + 4);
    });
    var vit = 1.3;
    vol = vol.filter(function (v) {
      v.t += dt * vit;
      var y0 = cy + v.y * R, x0 = 46, L1 = cx - x0;
      g.strokeStyle = v.rare ? S.sodium : 'rgba(237,234,224,0.35)'; g.lineWidth = v.rare ? 2 : 1;
      g.beginPath(); g.moveTo(x0, y0);
      var pos;
      if (v.t < 0.5) { pos = [x0 + L1 * v.t * 2, y0]; g.lineTo(pos[0], pos[1]); }
      else {
        g.lineTo(cx, y0);
        var f = Math.min(1, (v.t - 0.5) * 2), a = v.th * v.s;
        pos = [cx + R * f * Math.cos(a), y0 - R * f * Math.sin(a)];
        g.lineTo(pos[0], pos[1]);
      }
      g.stroke();
      g.fillStyle = v.rare ? S.sodium : S.craie; g.beginPath(); g.arc(pos[0], pos[1], v.rare ? 3.5 : 2, 0, 2 * Math.PI); g.fill();
      return v.t < (v.rare ? 2.2 : 1.05);
    });
  }

  function dessineHist() {
    var c = ctx.centre.querySelector('#ru-hist'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, s = st[st.modele];
    var gx = 44, gy = 10, gw = w - gx - 10, gh = h - gy - 26, ymax = Math.max(1, Math.ceil(Math.log10(Math.max(10, s.total))));
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.fillStyle = S.craie2; g.textAlign = 'right';
    for (var e = 0; e <= ymax; e++) {
      var y = gy + gh - gh * e / ymax;
      g.fillStyle = 'rgba(237,234,224,0.12)'; g.fillRect(gx, y, gw, 1);
      g.fillStyle = S.craie2; g.fillText(e === 0 ? '1' : '10' + P.exposant(e), gx - 5, y + 3);
    }
    g.textAlign = 'center';
    for (var a = 0; a <= 180; a += 30) { g.fillStyle = S.craie2; g.fillText(a + '°', gx + gw * a / 180, gy + gh + 14); }
    var bw = gw / NB;
    for (var i = 0; i < NB; i++) {
      if (!s.hist[i]) continue;
      var hh = gh * Math.log10(s.hist[i] + 1) / ymax;
      g.fillStyle = i >= 18 ? S.sodium : 'rgba(116,220,192,0.8)';
      g.fillRect(gx + i * bw + 1, gy + gh - hh, bw - 2, hh);
    }
    if (st.modele === 'rutherford' && s.total > 0) {
      g.strokeStyle = S.craie; g.lineWidth = 1.5; g.setLineDash([4, 3]); g.beginPath();
      var debut = true;
      for (i = 0; i < NB; i++) {
        var t1 = i * 5 * Math.PI / 180, t2 = (i + 1) * 5 * Math.PI / 180;
        var q = function (t) { if (t <= 0) return 1; var b = ph.d / (2 * Math.tan(t / 2)); return Math.min(1, (b / ph.bmax) * (b / ph.bmax)); };
        var attendu = s.total * (q(t1) - q(t2));
        if (attendu <= 0) continue;
        var yy = gy + gh - gh * Math.log10(attendu + 1) / ymax, xx = gx + (i + 0.5) * bw;
        if (debut) { g.moveTo(xx, yy); debut = false; } else g.lineTo(xx, yy);
      }
      g.stroke(); g.setLineDash([]);
    }
  }

  function stats() {
    var s = st[st.modele], el = ctx.droite.querySelector('#ru-stats'); if (!el) return;
    Array.prototype.forEach.call(ctx.droite.querySelectorAll('[data-mod]'), function (b) { b.setAttribute('aria-pressed', b.dataset.mod === st.modele); });
    ctx.droite.querySelector('#ru-Ev').textContent = O.fr(st.E, 1) + ' MeV';
    ctx.droite.querySelector('#ru-tv').textContent = O.fr(st.t, 1) + ' µm';
    var frac = s.total ? s.grands / s.total : 0;
    var prevu = Math.min(1, Math.pow(ph.d / 2 / ph.bmax, 2));
    el.innerHTML = '<dl class="fiche">' +
      '<dt>α tirées</dt><dd>' + s.total.toLocaleString('fr-FR') + '</dd>' +
      '<dt>déviées de plus de 10°</dt><dd>' + s.moyens.toLocaleString('fr-FR') + '</dd>' +
      '<dt>déviées de plus de 90°</dt><dd>' + s.grands.toLocaleString('fr-FR') + (s.grands ? ' (1 sur ' + Math.round(s.total / s.grands).toLocaleString('fr-FR') + ')' : '') + '</dd>' +
      (st.modele === 'rutherford' ? '<dt>prévu par la loi</dt><dd>1 sur ' + Math.round(1 / prevu).toLocaleString('fr-FR') + '</dd>' : '<dt>déviation typique</dt><dd>' + O.fr(ph.sigma * 1.2533 * 180 / Math.PI, 2) + '°</dd>') +
      '</dl>';
    ctx.droite.querySelector('#ru-note').innerHTML =
      '<p class="calcul">d = 2Ze²/(4πε₀E) = 2 × 79 × ' + O.fr(P.E2, 3) + ' / ' + O.fr(st.E, 1) + ' = <b>' + O.fr(ph.d * 1e15, 1) + ' fm</b></p>' +
      (st.modele === 'rutherford'
        ? '<p class="note">Chaque α passe près d’un seul noyau, à une distance b tirée au hasard ; elle dévie de θ avec tan(θ/2) = d/(2b). Les déviations multiples par les autres atomes sont négligées. ' + O.src('modele') + '</p>'
        : '<p class="note">La charge positive est étalée sur une sphère de 0,14 nm. Une α traverse environ ' + Math.round(ph.N).toLocaleString('fr-FR') + ' atomes et cumule de minuscules déviations au hasard. Ordre de grandeur seulement. ' + O.src('illustratif') + '</p>') +
      '<p class="note">Or : ' + O.lien('or') + '.</p>';
  }

  root.Instruments.rutherford = X;
})(window);
