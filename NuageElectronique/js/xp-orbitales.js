/* Instrument : orbitales exactes d'un atome à un électron (H, He⁺, Li²⁺…). */
(function (root) {
  'use strict';
  var P = root.Physique, O = root.Outils;
  root.Instruments = root.Instruments || {};
  var X = { nom: 'Orbitales' }, ctx, st, cache = null, sale = true;

  function etat() {
    var s = ctx.S.xp.orb;
    if (!s) s = ctx.S.xp.orb = { n: 2, l: 1, m: 0, Z: 1, bohr: false, horiz: false };
    return s;
  }
  X.monte = function (c) {
    ctx = c; st = etat(); cache = null;
    c.centre.innerHTML =
      '<div class="xp-tete"><h2 id="or-titre"></h2><p id="or-sous"></p></div>' +
      '<div class="or-cadre"><canvas id="or-coupe" aria-label="Coupe de l’orbitale"></canvas>' +
      '<ul class="cle-couleurs"><li><i style="background:#f2c24b"></i>ψ positive</li><li><i style="background:#74dcc0"></i>ψ négative</li></ul></div>' +
      '<div class="xp-graphe"><div class="spectre-tete"><h3>Distribution radiale r²R²(r)</h3><span>probabilité de trouver l’électron à la distance r</span></div><canvas id="or-radial"></canvas></div>';
    c.droite.innerHTML =
      '<h3>Nombres quantiques</h3>' +
      '<div class="qn"><span>n</span><div class="choix" id="or-n" role="group" aria-label="n"></div></div>' +
      '<div class="qn"><span>l</span><div class="choix" id="or-l" role="group" aria-label="l"></div></div>' +
      '<div class="qn"><span>m</span><div class="choix" id="or-m" role="group" aria-label="m"></div></div>' +
      '<div class="qn"><span>Z</span><div class="choix" id="or-Z" role="group" aria-label="Charge du noyau"></div></div>' +
      '<div class="rang"><button type="button" class="bascule" id="or-bohr" aria-pressed="false">Orbite de Bohr</button><button type="button" class="bascule" id="or-horiz" aria-pressed="false">Coupe horizontale</button></div>' +
      '<div id="or-faits" class="bilan"></div>';
    c.droite.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.n) { st.n = +b.dataset.n; st.l = Math.min(st.l, st.n - 1); st.m = Math.max(-st.l, Math.min(st.l, st.m)); }
      else if (b.dataset.l) { st.l = +b.dataset.l; st.m = Math.max(-st.l, Math.min(st.l, st.m)); }
      else if (b.dataset.m) st.m = +b.dataset.m;
      else if (b.dataset.z) st.Z = +b.dataset.z;
      else if (b.id === 'or-bohr') st.bohr = !st.bohr;
      else if (b.id === 'or-horiz') st.horiz = !st.horiz;
      else return;
      cache = null; sale = true; ctx.sauve(true);
      ctx.evt({ t: 'orb', n: st.n, l: st.l, m: st.m, Z: st.Z, bohr: st.bohr });
    });
    sale = true;
    ctx.evt({ t: 'orb', n: st.n, l: st.l, m: st.m, Z: st.Z, bohr: st.bohr });
  };
  X.demonte = function () {};

  function boutons(id, liste, actif, cle) {
    ctx.droite.querySelector(id).innerHTML = liste.map(function (v) {
      return '<button type="button" data-' + cle + '="' + v[0] + '" aria-pressed="' + (v[0] === actif) + '">' + v[1] + '</button>';
    }).join('');
  }
  /* Échelle : la coupe montre jusqu'à rmax (a₀). */
  function rmax() { return Math.max(4, (3 * st.n * st.n + 6 * st.n) / st.Z * 1.0); }
  function noeudsRadiaux() {
    var id = P.id(st.n, st.l), N = 0, prev = 0;
    for (var r = 0.01; r < rmax() * 1.5; r += 0.005) {
      var v = P.Rnl(id, r, st.Z);
      if (prev !== 0 && v * prev < 0) N++;
      if (Math.abs(v) > 1e-12) prev = v;
    }
    return N;
  }

  function calcule(w) {
    var N = Math.min(240, Math.round(w)), id = P.id(st.n, st.l), Rm = rmax(), img = new Float32Array(N * N), mx = 0;
    var phi0 = st.m < 0 ? Math.PI / (2 * Math.abs(st.m)) : 0;
    for (var j = 0; j < N; j++) for (var i = 0; i < N; i++) {
      var u = (i + 0.5) / N * 2 - 1, v = 1 - (j + 0.5) / N * 2, x, y, z;
      if (st.horiz) { x = u * Rm; y = v * Rm; z = 0; }
      else { x = u * Rm * Math.cos(phi0); y = u * Rm * Math.sin(phi0); z = v * Rm; }
      var r = Math.sqrt(x * x + y * y + z * z);
      var ct = r > 1e-9 ? z / r : 1, ph = Math.atan2(y, x);
      var psi = P.Rnl(id, r, st.Z) * P.ylm(st.l, st.m, ct, ph);
      img[j * N + i] = psi;
      var a = psi * psi; if (a > mx) mx = a;
    }
    return { N: N, img: img, mx: mx, phi0: phi0, Rm: Rm };
  }

  X.image = function () {
    if (!sale) return;
    sale = false;
    var nom = P.nomOrbitale(st.n, st.l, st.m), esp = st.Z === 1 ? 'hydrogène' : P.EL[st.Z].s + (st.Z - 1 > 1 ? P.exposant(st.Z - 1) : '') + '⁺';
    ctx.centre.querySelector('#or-titre').textContent = 'Orbitale ' + nom + ' de ' + (st.Z === 1 ? 'l’' : '') + esp;
    ctx.centre.querySelector('#or-sous').textContent = st.horiz ? 'Coupe dans le plan horizontal xy, passant par le noyau.' : 'Coupe verticale contenant l’axe z, passant par le noyau.';
    boutons('#or-n', [1, 2, 3, 4, 5, 6].map(function (v) { return [v, v]; }), st.n, 'n');
    var ls = []; for (var l = 0; l < st.n; l++) ls.push([l, l + ' (' + P.LET[l] + ')']);
    boutons('#or-l', ls, st.l, 'l');
    var ms = []; for (var m = -st.l; m <= st.l; m++) ms.push([m, m > 0 ? '+' + m : String(m).replace('-', '−')]);
    boutons('#or-m', ms, st.m, 'm');
    boutons('#or-Z', [1, 2, 3, 6, 10].map(function (z) { return [z, z]; }), st.Z, 'z');
    ctx.droite.querySelector('#or-bohr').setAttribute('aria-pressed', st.bohr);
    ctx.droite.querySelector('#or-horiz').setAttribute('aria-pressed', st.horiz);
    dessineCoupe(); dessineRadial(); faits();
  };

  function dessineCoupe() {
    var c = ctx.centre.querySelector('#or-coupe'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, T = Math.min(p.w, p.h), S = ctx.style, ox = (p.w - T) / 2, oy = (p.h - T) / 2;
    if (!cache || cache.T !== T) { cache = calcule(T); cache.T = T; }
    var N = cache.N, im = g.createImageData(N, N), d = im.data;
    for (var k = 0; k < N * N; k++) {
      var v = cache.img[k], a = Math.pow(v * v / cache.mx, 0.42);
      var col = v >= 0 ? [242, 194, 75] : [116, 220, 192];
      d[4 * k] = 9 + (col[0] - 9) * a; d[4 * k + 1] = 12 + (col[1] - 12) * a; d[4 * k + 2] = 13 + (col[2] - 13) * a; d[4 * k + 3] = 255;
    }
    var tmp = document.createElement('canvas'); tmp.width = N; tmp.height = N; tmp.getContext('2d').putImageData(im, 0, 0);
    g.imageSmoothingEnabled = true; g.drawImage(tmp, ox, oy, T, T);
    var k2 = T / (2 * cache.Rm), cx = ox + T / 2, cy = oy + T / 2;
    g.strokeStyle = 'rgba(237,234,224,0.18)'; g.beginPath(); g.moveTo(ox, cy); g.lineTo(ox + T, cy); g.moveTo(cx, oy); g.lineTo(cx, oy + T); g.stroke();
    g.font = '11px ' + S.police; g.fillStyle = S.craie2;
    g.fillText(st.horiz ? 'x' : (st.m < 0 ? 'axe horizontal' : 'x'), ox + T - 70, cy - 6); g.fillText(st.horiz ? 'y' : 'z', cx + 6, oy + 14);
    /* règle */
    var pas = O.reglette(0, cache.Rm, 3)[1] || 1, L = pas * k2;
    g.fillStyle = S.craie; g.fillRect(ox + 14, oy + T - 18, L, 2);
    g.fillText(O.fr(pas, 0) + ' a₀ = ' + O.fr(pas * P.A0_PM, 0) + ' pm', ox + 14, oy + T - 24);
    if (st.bohr) {
      var rb = st.n * st.n / st.Z * k2;
      g.strokeStyle = S.craie; g.lineWidth = 1.5; g.setLineDash([5, 4]); g.beginPath(); g.arc(cx, cy, rb, 0, 2 * Math.PI); g.stroke(); g.setLineDash([]);
      g.fillStyle = S.craie; g.fillText('orbite de Bohr, ' + O.fr(st.n * st.n / st.Z, 2) + ' a₀', cx + rb * 0.72 + 6, cy - rb * 0.72);
    }
    g.fillStyle = '#ffeebe'; g.beginPath(); g.arc(cx, cy, 2.5, 0, 2 * Math.PI); g.fill();
  }

  function dessineRadial() {
    var c = ctx.centre.querySelector('#or-radial'); if (!c) return;
    var p = O.prepare(c), g = p.ctx, w = p.w, h = p.h, S = ctx.style, id = P.id(st.n, st.l), Rm = rmax() * 1.15;
    var gx = 36, gy = 8, gw = w - gx - 12, gh = h - gy - 24, pts = [], mx = 0, rp = 0;
    for (var i = 0; i <= 400; i++) { var r = Rm * i / 400, R = P.Rnl(id, r, st.Z), v = r * r * R * R; pts.push(v); if (v > mx) { mx = v; rp = r; } }
    g.fillStyle = S.noir; g.fillRect(0, 0, w, h);
    g.font = '10px ' + S.police; g.fillStyle = S.craie2; g.textAlign = 'center';
    O.reglette(0, Rm, 6).forEach(function (t) { var x = gx + gw * t / Rm; g.fillStyle = 'rgba(237,234,224,0.1)'; g.fillRect(x, gy, 1, gh); g.fillStyle = S.craie2; g.fillText(O.fr(t, t < 10 ? 1 : 0), x, gy + gh + 13); });
    g.textAlign = 'left'; g.fillText('r (a₀)', w - 40, gy + gh + 13);
    g.beginPath(); g.moveTo(gx, gy + gh);
    pts.forEach(function (v, k) { g.lineTo(gx + gw * k / 400, gy + gh - gh * v / mx * 0.92); });
    g.lineTo(gx + gw, gy + gh); g.closePath(); g.fillStyle = 'rgba(242,194,75,0.18)'; g.fill();
    g.beginPath(); pts.forEach(function (v, k) { var x = gx + gw * k / 400, y = gy + gh - gh * v / mx * 0.92; if (k) g.lineTo(x, y); else g.moveTo(x, y); });
    g.strokeStyle = S.sodium; g.lineWidth = 1.6; g.stroke();
    function repere(r, txt, col, haut) {
      var x = gx + gw * r / Rm; g.strokeStyle = col; g.setLineDash([3, 3]); g.beginPath(); g.moveTo(x, gy); g.lineTo(x, gy + gh); g.stroke(); g.setLineDash([]);
      g.fillStyle = col; g.fillText(txt, Math.min(x + 4, w - 90), gy + 10 + haut);
    }
    repere(P.rMoyen(st.n, st.l, st.Z), '⟨r⟩', S.craie, 0);
    if (st.bohr) repere(st.n * st.n / st.Z, 'Bohr', S.t0, 13);
    X._rp = rp;
  }

  function faits() {
    var nr = noeudsRadiaux(), E = -P.ryM(st.Z, 'H') * st.Z * st.Z / (st.n * st.n), rm = P.rMoyen(st.n, st.l, st.Z);
    ctx.droite.querySelector('#or-faits').innerHTML =
      '<h3>Ce que dit le calcul</h3>' +
      '<dl class="fiche">' +
      '<dt>Énergie</dt><dd>' + O.eV(E) + ' ' + O.src('exact') + '</dd>' +
      '<dt>Nœuds radiaux</dt><dd>' + nr + ' (n − l − 1 = ' + (st.n - st.l - 1) + ')</dd>' +
      '<dt>Nœuds angulaires</dt><dd>' + st.l + ' (l)</dd>' +
      '<dt>Distance moyenne ⟨r⟩</dt><dd>' + O.fr(rm, 2) + ' a₀ = ' + O.fr(rm * P.A0_PM, 0) + ' pm</dd>' +
      '<dt>Rayon le plus probable</dt><dd>' + O.fr(X._rp || 0, 2) + ' a₀</dd>' +
      '<dt>Orbite de Bohr</dt><dd>' + O.fr(st.n * st.n / st.Z, 2) + ' a₀</dd>' +
      '<dt>Orbitales de même n</dt><dd>' + (st.n * st.n) + ', soit ' + (2 * st.n * st.n) + ' électrons</dd>' +
      '</dl>' +
      '<p class="calcul">ψ = R<sub>' + st.n + st.l + '</sub>(r)·Y<sub>' + st.l + ',' + st.m + '</sub>(θ, φ) ; ⟨r⟩ = a₀(3n² − l(l + 1))/(2Z)</p>' +
      '<p class="note">Fonctions d’onde exactes de l’atome à un électron, non relativistes. Pour un même n, toutes les orbitales ont la même énergie : seule la forme change.</p>';
  }

  root.Instruments.orbitales = X;
})(window);
