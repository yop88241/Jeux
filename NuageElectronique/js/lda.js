/* Nuage — calcul numérique auto-cohérent d'un atome (Kohn-Sham, approximation locale).
   Équation radiale de Schrödinger résolue sur une grille logarithmique (méthode de Numerov),
   densité à symétrie sphérique, échange de Dirac-Slater et corrélation de Perdew-Zunger (1981),
   potentiel corrigé à longue distance par la coupure de Latter : V(r) ≥ −(Z − N + 1)/r.
   Unités atomiques (hartree, rayon de Bohr). Énergie totale = fonctionnelle LDA. */
(function (root) {
  'use strict';
  var L = {};
  var HA = 27.211386245981;                       // eV par hartree (CODATA 2022)
  var LET = 'spdfgh';
  L.HA = HA;

  function grille(Z) {
    var r0 = 1e-4 / Z, rmax = 160, h = 0.02;
    var N = Math.ceil(Math.log(rmax / r0) / h) + 1, r = new Float64Array(N);
    for (var i = 0; i < N; i++) r[i] = r0 * Math.exp(i * h);
    return { r: r, h: h, N: N };
  }
  function xc(n) {                                // renvoie [ε_xc, v_xc] en hartree
    if (n < 1e-14) return [0, 0];
    var rs = Math.pow(3 / (4 * Math.PI * n), 1 / 3);
    var ex = -0.75 * Math.pow(3 / Math.PI, 1 / 3) * Math.pow(n, 1 / 3), vx = 4 / 3 * ex;
    var ec, vc;
    if (rs >= 1) {
      var g = -0.1423, b1 = 1.0529, b2 = 0.3334, sq = Math.sqrt(rs), den = 1 + b1 * sq + b2 * rs;
      ec = g / den;
      vc = ec * (1 + 7 / 6 * b1 * sq + 4 / 3 * b2 * rs) / den;
    } else {
      var A = 0.0311, B = -0.048, C = 0.0020, D = -0.0116, lr = Math.log(rs);
      ec = A * lr + B + C * rs * lr + D * rs;
      vc = A * lr + (B - A / 3) + 2 / 3 * C * rs * lr + (2 * D - C) / 3 * rs;
    }
    return [ex + ec, vx + vc];
  }

  /* Intègre vers l'extérieur ; renvoie le nombre de nœuds (changements de signe). */
  function integre(G, V, l, E, f, garde) {
    var r = G.r, h2 = G.h * G.h / 12, N = G.N, L2 = (l + 0.5) * (l + 0.5), noeuds = 0;
    if (!G.k) { G.k = new Float64Array(N); G.r2 = new Float64Array(N); for (var j = 0; j < N; j++) G.r2[j] = 2 * r[j] * r[j]; }
    var k = G.k, r2 = G.r2;
    for (var i = 0; i < N; i++) k[i] = L2 + r2[i] * (V[i] - E);
    f[0] = Math.pow(r[0], l + 0.5); f[1] = Math.pow(r[1], l + 0.5);
    var fin = N;
    for (i = 1; i < N - 1; i++) {
      /* au-delà, le pas ne résout plus la croissance exponentielle : on s'arrête (zone interdite) */
      if (h2 * k[i + 1] > 0.5) { fin = i + 1; break; }
      f[i + 1] = (2 * f[i] * (1 + 5 * h2 * k[i]) - f[i - 1] * (1 - h2 * k[i - 1])) / (1 - h2 * k[i + 1]);
      if (f[i + 1] * f[i] < 0) noeuds++;
      if (Math.abs(f[i + 1]) > 1e250) { fin = i + 2; break; }
    }
    for (i = fin; i < N; i++) f[i] = f[fin - 1] * 1e10;
    if (garde) garde.fin = fin;
    return noeuds;
  }
  /* Valeur propre par dichotomie sur le nombre de nœuds. */
  function propre(G, V, n, l, Zc, f, guess) {
    var cible = n - l - 1, Emin = -Zc * Zc / (2 * n * n) * 1.6 - 5, Emax = 0;
    var bas = Emin, haut = Emax;
    if (guess !== undefined) {
      var d = Math.max(0.02, Math.abs(guess) * 0.08);
      var a = guess - d, b = Math.min(guess + d, -1e-6);
      if (integre(G, V, l, a, f) <= cible && integre(G, V, l, b, f) > cible) { bas = a; haut = b; }
    }
    if (integre(G, V, l, haut, f) <= cible) return null;       // état non lié
    for (var it = 0; it < 60; it++) {
      var m = 0.5 * (bas + haut);
      if (integre(G, V, l, m, f) > cible) haut = m; else bas = m;
      if (haut - bas < 1e-8 * Math.max(1, Math.abs(m))) break;
    }
    var E = 0.5 * (bas + haut);
    integre(G, V, l, E, f);
    /* coupe la queue divergente : après le dernier minimum de |f| au-delà du point tournant */
    var r = G.r, N = G.N, tour = 0, i;
    for (i = N - 1; i > 0; i--) if (V[i] - E < 0) { tour = i; break; }
    var coupe = N;
    for (i = Math.max(tour, 2); i < N - 1; i++) if (Math.abs(f[i + 1]) > Math.abs(f[i])) { coupe = i + 1; break; }
    for (i = coupe; i < N; i++) f[i] = 0;
    /* u = √r·f ; normalisation ∫u² dr = ∫ f² r² dx */
    var s = 0;
    for (i = 0; i < N; i++) s += f[i] * f[i] * r[i] * r[i];
    s *= G.h;
    var c = 1 / Math.sqrt(s), u = new Float64Array(N);
    for (i = 0; i < N; i++) u[i] = f[i] * c * Math.sqrt(r[i]);
    return { E: E, u: u };
  }

  var CACHE = {}, DERNIER = {};
  L.cle = function (Z, occ) {
    return Z + '|' + Object.keys(occ).filter(function (k) { return occ[k] > 0; }).sort().map(function (k) { return k + occ[k]; }).join(',');
  };
  L.dejaCalcule = function (Z, occ) { return !!CACHE[L.cle(Z, occ)]; };

  /* Calcul auto-cohérent. occ : { '1s': 2, '2p': 3, … }. Renvoie E (eV), orbitales, rayons. */
  L.calcule = function (Z, occ) {
    var cle = L.cle(Z, occ); if (CACHE[cle]) return CACHE[cle];
    var G = grille(Z), r = G.r, N = G.N, h = G.h, i;
    var orb = Object.keys(occ).filter(function (k) { return occ[k] > 0; }).map(function (k) { return { id: k, n: +k[0], l: LET.indexOf(k[1]), f: occ[k] }; });
    var Ne = orb.reduce(function (a, o) { return a + o.f; }, 0), Zion = Z - Ne + 1;
    var V = new Float64Array(N), Vin = DERNIER[Z];
    if (Vin && Vin.length === N) { for (i = 0; i < N; i++) V[i] = Vin[i]; }
    else {
      /* départ : noyau écranté de façon exponentielle par les électrons */
      var a = 1.5 * Math.pow(Z, 1 / 3);
      for (i = 0; i < N; i++) V[i] = -(Zion + (Z - Zion) * Math.exp(-a * r[i])) / r[i];
    }
    var f = new Float64Array(N), dens = new Float64Array(N), Etot = 0, prec = 0, vh = new Float64Array(N), vxc = new Float64Array(N), exc = new Float64Array(N);
    var alpha = 0.35, ok = false;
    for (var iter = 0; iter < 120; iter++) {
      for (i = 0; i < N; i++) dens[i] = 0;
      var sommeE = 0, bon = true;
      for (var k = 0; k < orb.length; k++) {
        var o = orb[k], s = propre(G, V, o.n, o.l, Z, f, o.E);
        if (!s) { bon = false; o.lie = false; break; }
        o.E = s.E; o.u = s.u; o.lie = true;
        sommeE += o.f * s.E;
        for (i = 0; i < N; i++) dens[i] += o.f * s.u[i] * s.u[i] / (4 * Math.PI * r[i] * r[i]);
      }
      if (!bon) break;
      /* potentiel de Hartree : V_H(r) = Q(r)/r + ∫_r^∞ 4πr'n dr' (intégrales en x = ln r) */
      var Q = new Float64Array(N), ext = new Float64Array(N);
      for (i = 1; i < N; i++) Q[i] = Q[i - 1] + 0.5 * h * (4 * Math.PI * (dens[i] * r[i] * r[i] * r[i] + dens[i - 1] * r[i - 1] * r[i - 1] * r[i - 1]));
      for (i = N - 2; i >= 0; i--) ext[i] = ext[i + 1] + 0.5 * h * (4 * Math.PI * (dens[i] * r[i] * r[i] + dens[i + 1] * r[i + 1] * r[i + 1]));
      var Vout = new Float64Array(N);
      for (i = 0; i < N; i++) {
        vh[i] = Q[i] / r[i] + ext[i];
        var xx = xc(dens[i]); exc[i] = xx[0]; vxc[i] = xx[1];
        Vout[i] = Math.min(-Z / r[i] + vh[i] + vxc[i], -Zion / r[i]);
      }
      /* énergie totale : T = Σ fε − ∫n·V_entrée ; E = T − Z∫n/r + ½∫n·V_H + ∫n·ε_xc */
      var nV = 0, nZ = 0, J = 0, X = 0;
      for (i = 0; i < N; i++) {
        var w = 4 * Math.PI * dens[i] * r[i] * r[i] * r[i] * h;
        nV += w * V[i]; nZ += w * Z / r[i]; J += w * vh[i]; X += w * exc[i];
      }
      Etot = (sommeE - nV) - nZ + 0.5 * J + X;
      var ecart = 0; for (i = 0; i < N; i++) ecart = Math.max(ecart, Math.abs(Vout[i] - V[i]) * r[i]);
      for (i = 0; i < N; i++) V[i] = (1 - alpha) * V[i] + alpha * Vout[i];
      if (iter > 3 && Math.abs(Etot - prec) < 2e-7 && ecart < 1e-4) { ok = true; break; }
      prec = Etot;
    }
    var res;
    if (!ok && !orb.every(function (o) { return o.lie; })) res = { ok: false, E: NaN };
    else {
      DERNIER[Z] = V;
      res = { ok: true, E: Etot * HA, orb: {}, iter: iter };
      orb.forEach(function (o) {
        var rm = 0; for (var j = 0; j < N; j++) rm += o.u[j] * o.u[j] * r[j] * r[j] * h;
        res.orb[o.id] = { eps: o.E * HA, rMoy: rm };
      });
      res.grille = G; res.dens = dens; res.u = {}; orb.forEach(function (o) { res.u[o.id] = o.u; });
    }
    CACHE[cle] = res;
    var cles = Object.keys(CACHE); if (cles.length > 400) delete CACHE[cles[0]];
    return res;
  };
  /* Distribution radiale r²|R|² d'une orbitale calculée, pour tracer le nuage. */
  L.quantiles = function (res, id) {
    var u = res.u[id], r = res.grille.r, h = res.grille.h, N = r.length, NQ = 256, q = new Float32Array(NQ + 1), cum = 0, j = 1;
    for (var i = 0; i < N && j <= NQ; i++) {
      cum += u[i] * u[i] * r[i] * h;
      while (j <= NQ && cum >= j / NQ - 1e-9) q[j++] = r[i];
    }
    while (j <= NQ) q[j++] = r[N - 1];
    return q;
  };

  root.LDA = L;
  if (typeof module !== 'undefined' && module.exports) module.exports = L;
})(typeof window !== 'undefined' ? window : globalThis);
