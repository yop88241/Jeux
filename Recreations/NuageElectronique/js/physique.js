/* Nuage — moteur physique.
   Trois niveaux de fiabilité, toujours étiquetés :
   - "exact"  : un seul électron (hydrogénoïde), mécanique quantique non relativiste ;
   - "mesure" : électron de valence de Li, Na, K (niveaux NIST) ;
   - "slater" : tous les autres cas, règles de Slater (1930). */
(function (root) {
  'use strict';
  var P = {};

  /* Constantes (CODATA 2022, NIST) */
  P.RY = 13.605693122990;        // eV, énergie de Rydberg (masse nucléaire infinie)
  P.HC = 1239.841984;            // eV·nm
  P.A0_PM = 52.917721054;        // pm, rayon de Bohr
  P.ALPHA = 1 / 137.035999177;   // constante de structure fine
  P.T_AU = 2.4188843265864e-17;  // s, unité atomique de temps
  P.MP_ME = 1836.152673426;      // masse du proton / masse de l'électron
  P.MU_ME = 1822.888486209;      // unité de masse atomique / masse de l'électron
  P.CM_EV = P.HC * 1e-7;         // eV par cm^-1
  P.A2S_H = 8.229;               // s^-1, désintégration à deux photons de 2s (× Z^6)

  /* Éléments 1 à 20. ei = énergie de première ionisation mesurée (eV),
     terme = niveau fondamental. Source : NIST Atomic Spectra Database. */
  P.EL = [null,
    { z: 1, s: 'H', nom: 'Hydrogène', A: 1, ei: 13.598434599702, terme: '²S₁/₂' },
    { z: 2, s: 'He', nom: 'Hélium', A: 4, ei: 24.587389011, terme: '¹S₀' },
    { z: 3, s: 'Li', nom: 'Lithium', A: 7, ei: 5.391714996, terme: '²S₁/₂' },
    { z: 4, s: 'Be', nom: 'Béryllium', A: 9, ei: 9.322699, terme: '¹S₀' },
    { z: 5, s: 'B', nom: 'Bore', A: 11, ei: 8.298019, terme: '²P°₁/₂' },
    { z: 6, s: 'C', nom: 'Carbone', A: 12, ei: 11.2602880, terme: '³P₀' },
    { z: 7, s: 'N', nom: 'Azote', A: 14, ei: 14.53413, terme: '⁴S°₃/₂' },
    { z: 8, s: 'O', nom: 'Oxygène', A: 16, ei: 13.618055, terme: '³P₂' },
    { z: 9, s: 'F', nom: 'Fluor', A: 19, ei: 17.42282, terme: '²P°₃/₂' },
    { z: 10, s: 'Ne', nom: 'Néon', A: 20, ei: 21.564541, terme: '¹S₀' },
    { z: 11, s: 'Na', nom: 'Sodium', A: 23, ei: 5.13907696, terme: '²S₁/₂' },
    { z: 12, s: 'Mg', nom: 'Magnésium', A: 24, ei: 7.646236, terme: '¹S₀' },
    { z: 13, s: 'Al', nom: 'Aluminium', A: 27, ei: 5.985769, terme: '²P°₁/₂' },
    { z: 14, s: 'Si', nom: 'Silicium', A: 28, ei: 8.15168, terme: '³P₀' },
    { z: 15, s: 'P', nom: 'Phosphore', A: 31, ei: 10.486686, terme: '⁴S°₃/₂' },
    { z: 16, s: 'S', nom: 'Soufre', A: 32, ei: 10.3600167, terme: '³P₂' },
    { z: 17, s: 'Cl', nom: 'Chlore', A: 35, ei: 12.967633, terme: '²P°₃/₂' },
    { z: 18, s: 'Ar', nom: 'Argon', A: 40, ei: 15.7596119, terme: '¹S₀' },
    { z: 19, s: 'K', nom: 'Potassium', A: 39, ei: 4.34066373, terme: '²S₁/₂' },
    { z: 20, s: 'Ca', nom: 'Calcium', A: 40, ei: 6.1131549210, terme: '¹S₀' }
  ];
  var D = root.Donnees || (typeof require !== 'undefined' ? require('./donnees.js') : null);
  D.EL2.forEach(function (x) { P.EL[x[0]] = { z: x[0], s: x[1], nom: x[2], A: x[3], ei: x[4], terme: x[5] }; });
  P.ZMAX = 36;            // données (périodicité, Moseley, Stern-Gerlach)
  P.ZATOME = 20;          // atome manipulable avec le modèle de Slater

  /* Isotopes de l'hydrogène : masse du noyau en masses d'électron (CODATA 2022). */
  P.ISO = { H: { nom: 'hydrogène', s: 'H', M: 1836.152673426 }, D: { nom: 'deutérium', s: 'D', M: 3670.482967655 }, T: { nom: 'tritium', s: 'T', M: 5496.92153551 } };
  P.isotope = 'H';
  P.MUB = 5.7883817982e-5;       // eV/T, magnéton de Bohr (CODATA 2022)
  P.GS = 2.00231930436;          // facteur g de l'électron
  P.E2 = 1.439964548;            // MeV·fm, e²/(4πε₀) = ħcα (CODATA 2022)

  /* Niveaux mesurés de l'électron de valence des alcalins, en cm^-1,
     avec leur poids 2J+1. Source : NIST Handbook of Basic Atomic
     Spectroscopic Data (tables « Energy Levels » de Li I, Na I, K I). */
  P.ALC = {
    3: { coeur: { '1s': 2 }, limite: 43487.150, niv: {
      '2s': [[0, 2]], '2p': [[14903.622, 2], [14903.957, 4]], '3s': [[27206.066, 2]],
      '3p': [[30925.517, 2], [30925.613, 4]], '3d': [[31283.018, 4], [31283.053, 6]],
      '4p': [[36469.714, 2], [36469.754, 4]], '4d': [[36623.297, 4], [36623.312, 6]] } },
    11: { coeur: { '1s': 2, '2s': 2, '2p': 6 }, limite: 41449.451, niv: {
      '3s': [[0, 2]], '3p': [[16956.172, 2], [16973.368, 4]], '4s': [[25739.991, 2]],
      '3d': [[29172.839, 6], [29172.889, 4]], '4p': [[30266.99, 2], [30272.58, 4]],
      '4f': [[34586.92, 14]], '5p': [[35040.38, 2], [35042.85, 4]] } },
    19: { coeur: { '1s': 2, '2s': 2, '2p': 6, '3s': 2, '3p': 6 }, limite: 35009.8140, niv: {
      '4s': [[0, 2]], '4p': [[12985.186, 2], [13042.896, 4]],
      '3d': [[21534.700, 6], [21537.004, 4]], '5p': [[24701.382, 2], [24720.139, 4]] } }
  };

  /* ---------- Sous-couches ---------- */
  var LET = 'spdfgh';
  P.LET = LET;
  P.id = function (n, l) { return n + LET[l]; };
  P.nl = function (id) { return { n: +id.charAt(0), l: LET.indexOf(id.charAt(1)) }; };
  P.cap = function (id) { return 2 * (2 * P.nl(id).l + 1); };
  P.SOUS = [];
  for (var n = 1; n <= 6; n++) for (var l = 0; l < n; l++) P.SOUS.push(P.id(n, l));
  /* Ordre de Klechkowski : n + l croissant, puis n croissant. */
  P.ORDRE = P.SOUS.slice().sort(function (a, b) {
    var A = P.nl(a), B = P.nl(b);
    return (A.n + A.l) - (B.n + B.l) || A.n - B.n;
  });
  P.rang = function (id) { return P.ORDRE.indexOf(id); };
  P.total = function (occ) { var t = 0; for (var k in occ) t += occ[k]; return t; };
  P.copie = function (occ) { var o = {}; for (var k in occ) if (occ[k] > 0) o[k] = occ[k]; return o; };
  P.fondamental = function (N) {
    var o = {}, i = 0;
    while (N > 0) { var id = P.ORDRE[i++], c = Math.min(N, P.cap(id)); o[id] = c; N -= c; }
    return o;
  };
  /* État fondamental mesuré d'un atome neutre (Cr et Cu dérogent à Klechkowski). */
  P.fondamentalNeutre = function (Z) {
    var o = P.fondamental(Z), ex = D.EXCEPTIONS[Z];
    if (ex) for (var k in ex) o[k] = ex[k];
    return o;
  };
  P.memes = function (a, b) {
    for (var i = 0; i < P.SOUS.length; i++) { var k = P.SOUS[i]; if ((a[k] || 0) !== (b[k] || 0)) return false; }
    return true;
  };
  /* État fondamental mesuré (NIST) de l'espèce de charge Z avec N électrons :
     neutres (Cr, Cu à part), ions +1 du bloc 3d, puis [Ar]3dⁿ pour les cations du bloc d. */
  var ION1 = { 21: { '3d': 1, '4s': 1 }, 22: { '3d': 2, '4s': 1 }, 23: { '3d': 4 }, 24: { '3d': 5 }, 25: { '3d': 5, '4s': 1 },
    26: { '3d': 6, '4s': 1 }, 27: { '3d': 8 }, 28: { '3d': 9 }, 29: { '3d': 10 }, 30: { '3d': 10, '4s': 1 } };
  P.fondZN = function (Z, N) {
    if (N === Z) return P.fondamentalNeutre(Z);
    if (Z < 21 || N <= 18 || N > Z) return P.fondamental(N);
    var o = P.fondamental(18), k;
    if (Z <= 30 && N === Z - 1) { for (k in ION1[Z]) o[k] = ION1[Z][k]; return o; }
    if (N <= 28) o['3d'] = N - 18;
    else if (N <= 30) { o['3d'] = 10; o['4s'] = N - 28; }
    else { o['3d'] = 10; o['4s'] = 2; o['4p'] = N - 30; }
    return o;
  };
  P.estFondamental = function (occ, Z) { var N = P.total(occ); return P.memes(occ, Z ? P.fondZN(Z, N) : P.fondamental(N)); };
  var EXP = { 0: '⁰', 1: '¹', 2: '²', 3: '³', 4: '⁴', 5: '⁵', 6: '⁶', 7: '⁷', 8: '⁸', 9: '⁹' };
  P.exposant = function (k) { return String(k).split('').map(function (c) { return EXP[c] || c; }).join(''); };
  P.config = function (occ) {
    var out = [];
    P.SOUS.forEach(function (id) { if (occ[id] > 0) out.push(id + P.exposant(occ[id])); });
    return out.length ? out.join(' ') : 'noyau nu';
  };

  /* ---------- Masse réduite ---------- */
  P.ryM = function (Z, iso) {
    var M = Z === 1 ? P.ISO[iso || P.isotope].M : P.EL[Z].A * P.MU_ME - Z;
    return P.RY / (1 + 1 / M);
  };

  /* ---------- Règles de Slater ---------- */
  var NSTAR = [0, 1, 2, 3, 3.7, 4.0, 4.2];
  var TYPES = ['sp', 'd', 'f'];
  function typeDe(l) { return l <= 1 ? 0 : l - 1; }           // 0 = sp, 1 = d, 2 = f
  /* Renvoie l'énergie totale et le détail groupe par groupe. */
  P.slater = function (Z, occ) {
    var ry = P.ryM(Z), g = {}, liste = [], parSous = {}, E = 0;
    P.SOUS.forEach(function (id) {
      var k = occ[id] || 0; if (!k) return;
      var q = P.nl(id), t = typeDe(q.l);
      if (t > 2) throw new Error('Slater : sous-couche ' + id + ' hors du domaine des règles');
      var cle = q.n + TYPES[t];
      if (!g[cle]) { g[cle] = { cle: cle, n: q.n, t: t, k: 0, sous: [] }; liste.push(g[cle]); }
      g[cle].k += k; g[cle].sous.push(id);
    });
    liste.sort(function (a, b) { return a.n - b.n || a.t - b.t; });
    liste.forEach(function (G) {
      var cMeme = (G.n === 1) ? 0.30 : 0.35;
      var meme = G.k - 1, nm1 = 0, interne = 0;
      liste.forEach(function (H) {
        if (H === G) return;
        if (G.t === 0) {
          if (H.n === G.n - 1) nm1 += H.k;
          else if (H.n <= G.n - 2) interne += H.k;
        } else if (H.n < G.n || (H.n === G.n && H.t < G.t)) interne += H.k;
      });
      G.cMeme = cMeme; G.meme = meme; G.nm1 = nm1; G.interne = interne;
      G.sigma = cMeme * meme + 0.85 * nm1 + interne;
      G.zeff = Z - G.sigma; G.nstar = NSTAR[G.n];
      G.eps = -ry * Math.pow(G.zeff / G.nstar, 2);
      G.rayon = G.nstar * G.nstar / G.zeff;                  // en rayons de Bohr
      E += G.k * G.eps;
      G.sous.forEach(function (id) { parSous[id] = G; });
    });
    return { E: E, groupes: liste, parSous: parSous, ry: ry };
  };

  /* ---------- Alcalins : électron de valence mesuré ---------- */
  function moyenne(niv) {
    var s = 0, w = 0; niv.forEach(function (x) { s += x[0] * x[1]; w += x[1]; }); return s / w;
  }
  /* Si l'atome est un alcalin neutre (cœur de gaz noble + un électron dans une
     sous-couche tabulée), renvoie { id, liaison, T } en eV ; sinon null. */
  P.valenceMesuree = function (Z, occ) {
    var A = P.ALC[Z]; if (!A) return null;
    if (P.total(occ) !== Z) return null;
    var reste = P.copie(occ), k;
    for (k in A.coeur) { if ((reste[k] || 0) !== A.coeur[k]) return null; delete reste[k]; }
    var ids = Object.keys(reste);
    if (ids.length !== 1 || reste[ids[0]] !== 1 || !A.niv[ids[0]]) return null;
    var T = moyenne(A.niv[ids[0]]) * P.CM_EV;
    return { id: ids[0], T: T, liaison: A.limite * P.CM_EV - T };
  };

  /* ---------- Calcul numérique (LDA) : cache, calcul en arrière-plan ---------- */
  P.modele = 'slater';                          // choix de l'utilisateur pour Z ≤ 20
  P.ZSLATER = 20;                               // au-delà, Slater se trompe d'état fondamental : LDA imposé
  P.utiliseLDA = function (Z) { return !!root.LDA && (P.modele === 'lda' || Z > P.ZSLATER); };
  P.ldaRes = {}; P.ldaAttente = {}; P.surLDA = null;
  var travailleur = null, fileLocale = [], minuterie = null, travaux = {}, verifie = false, garde = null;
  /* Si le calcul en arrière-plan échoue ou ne répond pas, on bascule sur un calcul par tranches. */
  function abandonne() {
    if (!travailleur) return;
    try { travailleur.terminate(); } catch (e) { /* déjà arrêté */ }
    travailleur = null; clearTimeout(garde);
    Object.keys(travaux).forEach(function (cle) { fileLocale.push(travaux[cle]); });
    travaux = {}; lance();
  }
  try {
    if (typeof Worker !== 'undefined' && typeof location !== 'undefined' && location.protocol !== 'file:') {
      travailleur = new Worker('js/lda-worker.js');
      travailleur.onmessage = function (ev) {
        var r = ev.data; verifie = true; clearTimeout(garde);
        P.ldaRes[r.cle] = r; delete P.ldaAttente[r.cle]; delete travaux[r.cle]; if (P.surLDA) P.surLDA();
      };
      travailleur.onerror = abandonne;
    }
  } catch (e) { travailleur = null; }
  function lance() {
    if (minuterie || !fileLocale.length) return;
    minuterie = setTimeout(function tour() {
      var t0 = Date.now();
      while (fileLocale.length && Date.now() - t0 < 25) { var j = fileLocale.shift(); P.ldaSync(j[0], j[1]); delete P.ldaAttente[root.LDA.cle(j[0], j[1])]; }
      if (P.surLDA) P.surLDA();
      minuterie = fileLocale.length ? setTimeout(tour, 0) : null;
    }, 0);
  }
  function resume(res, cle) {
    var q = {};
    if (res.ok) Object.keys(res.orb).forEach(function (id) { q[id] = root.LDA.quantiles(res, id); });
    return { cle: cle, ok: res.ok, E: res.E, orb: res.orb || {}, q: q };
  }
  P.ldaSync = function (Z, occ) {
    var cle = root.LDA.cle(Z, occ);
    if (!P.ldaRes[cle]) P.ldaRes[cle] = resume(root.LDA.calcule(Z, occ), cle);
    return P.ldaRes[cle];
  };
  P.ldaDemande = function (Z, occ) {
    var cle = root.LDA.cle(Z, occ);
    if (P.ldaRes[cle] || P.ldaAttente[cle]) return;
    P.ldaAttente[cle] = 1;
    if (travailleur) {
      travaux[cle] = [Z, P.copie(occ)];
      travailleur.postMessage({ cle: cle, Z: Z, occ: P.copie(occ) });
      if (!verifie && !garde) garde = setTimeout(function () { if (!verifie) abandonne(); }, 6000);
      return;
    }
    fileLocale.push([Z, P.copie(occ)]); lance();
  };

  /* ---------- Énergie totale d'un état ----------
     mode 'async' : si le calcul numérique n'est pas prêt, renvoie E = NaN et le lance. */
  P.energie = function (Z, occ, mode) {
    var N = P.total(occ);
    if (N === 0) return { E: 0, src: 'exact', N: 0 };
    if (N === 1) {
      var id = Object.keys(P.copie(occ))[0], q = P.nl(id), ry = P.ryM(Z);
      return { E: -ry * Z * Z / (q.n * q.n), src: 'exact', N: 1, id: id, ry: ry };
    }
    var v = P.valenceMesuree(Z, occ);
    if (v) {
      var coeur = P.utiliseLDA(Z) ? ldaE(Z, P.ALC[Z].coeur, mode) : P.slater(Z, P.ALC[Z].coeur);
      if (coeur.attente) return { E: NaN, src: 'mesure', N: N, attente: true };
      return { E: coeur.E - v.liaison, src: 'mesure', N: N, valence: v, coeur: coeur, modele: P.slater(Z, occ) };
    }
    if (P.utiliseLDA(Z)) {
      var l = ldaE(Z, occ, mode);
      if (l.attente) return { E: NaN, src: 'lda', N: N, attente: true, modele: P.slater(Z, occ) };
      if (l.ok) return { E: l.E, src: 'lda', N: N, lda: l, modele: P.slater(Z, occ) };
    }
    var s = P.slater(Z, occ);
    return { E: s.E, src: 'slater', N: N, modele: s, ldaEchec: P.utiliseLDA(Z) };
  };
  function ldaE(Z, occ, mode) {
    var cle = root.LDA.cle(Z, occ), r = P.ldaRes[cle];
    if (r) return r;
    if (mode === 'async') { P.ldaDemande(Z, occ); return { attente: true }; }
    return P.ldaSync(Z, occ);
  }
  /* Source la moins fiable des deux (pour étiqueter une différence d'énergie). */
  var FIAB = { exact: 0, mesure: 1, lda: 2, slater: 3 };
  P.pire = function (a, b) { return FIAB[a] >= FIAB[b] ? a : b; };
  P.autorise = function (occ, id) {
    /* g et h ne sont définies que pour un électron seul. */
    return P.nl(id).l <= 3 || P.total(occ) <= 1;
  };

  /* ---------- Règle de Hund et terme spectroscopique ---------- */
  /* Cases d'une sous-couche : m de +l à -l, spin haut d'abord. */
  P.hund = function (l, k) {
    var nb = 2 * l + 1, cases = [], i;
    for (i = 0; i < nb; i++) cases.push({ m: l - i, haut: i < k, bas: i < k - nb });
    var S = (Math.min(k, nb) - Math.max(0, k - nb)) / 2, L = 0;
    cases.forEach(function (c) { L += c.m * ((c.haut ? 1 : 0) + (c.bas ? 1 : 0)); });
    return { cases: cases, S: S, L: Math.abs(L), celib: Math.round(2 * S) };
  };
  P.celibataires = function (occ) {
    var c = 0; for (var id in occ) if (occ[id] > 0) c += P.hund(P.nl(id).l, occ[id]).celib; return c;
  };
  var IND = { 0: '₀', 1: '₁', 2: '₂', 3: '₃', 4: '₄', 5: '₅', 6: '₆', 7: '₇', 8: '₈', 9: '₉', '/': '/' };
  function indice(x) { return String(x).split('').map(function (c) { return IND[c] || c; }).join(''); }
  /* Terme fondamental par les règles de Hund ; valable pour une seule sous-couche ouverte. */
  P.terme = function (occ) {
    var S = 0, L = 0, ouvertes = [], parite = 0;
    for (var id in occ) {
      var k = occ[id]; if (!k) continue;
      var q = P.nl(id); parite += q.l * k;
      if (k < P.cap(id)) { var h = P.hund(q.l, k); S += h.S; L += h.L; ouvertes.push({ id: id, k: k, l: q.l }); }
    }
    if (ouvertes.length > 1) return null;
    var J = 0;
    if (ouvertes.length === 1) {
      var o = ouvertes[0];
      J = (o.k <= 2 * o.l + 1) ? Math.abs(L - S) : L + S;
    }
    var Jtxt = (J % 1 === 0) ? String(J) : (2 * J) + '/2';
    return P.exposant(2 * S + 1) + 'SPDFGHI'[L] + (parite % 2 ? '°' : '') + indice(Jtxt);
  };

  /* ---------- Hydrogène : fonctions radiales, probabilités de transition ---------- */
  var DR = 0.02, RMAX = 520, NR = Math.round(RMAX / DR) + 1;
  var RAD = {};
  function laguerre(k, a, x) {
    if (k === 0) return 1;
    var L0 = 1, L1 = 1 + a - x;
    for (var i = 1; i < k; i++) { var L2 = ((2 * i + 1 + a - x) * L1 - (i + a) * L0) / (i + 1); L0 = L1; L1 = L2; }
    return L1;
  }
  function radiale(id) {
    if (RAD[id]) return RAD[id];
    var q = P.nl(id), R = new Float64Array(NR), s = 0, i;
    for (i = 0; i < NR; i++) {
      var r = i * DR, x = 2 * r / q.n;
      R[i] = Math.pow(x, q.l) * Math.exp(-x / 2) * laguerre(q.n - q.l - 1, 2 * q.l + 1, x);
      s += R[i] * R[i] * r * r * DR;
    }
    var nrm = 1 / Math.sqrt(s);
    for (i = 0; i < NR; i++) R[i] *= nrm;
    return (RAD[id] = R);
  }
  P.integraleDipolaire = function (a, b) {
    var Ra = radiale(a), Rb = radiale(b), s = 0;
    for (var i = 1; i < NR; i++) { var r = i * DR; s += Ra[i] * Rb[i] * r * r * r; }
    return s * DR;
  };
  /* Coefficient d'Einstein A (s^-1) pour Z = 1 ; il croît comme Z^4. */
  P.einsteinA = function (haut, bas) {
    var a = P.nl(haut), b = P.nl(bas);
    if (Math.abs(a.l - b.l) !== 1 || b.n >= a.n) return 0;
    var w = 0.5 * (1 / (b.n * b.n) - 1 / (a.n * a.n));           // en hartree
    var I = P.integraleDipolaire(haut, bas);
    return (4 / 3) * Math.pow(P.ALPHA, 3) * w * w * w * (Math.max(a.l, b.l) / (2 * a.l + 1)) * I * I / P.T_AU;
  };
  var VOIES = null;
  P.voiesH = function () {
    if (VOIES) return VOIES;
    VOIES = {};
    P.SOUS.forEach(function (haut) {
      var liste = [], tot = 0;
      P.SOUS.forEach(function (bas) { var A = P.einsteinA(haut, bas); if (A > 0) { liste.push({ vers: bas, A: A }); tot += A; } });
      liste.forEach(function (v) { v.part = v.A / tot; });
      VOIES[haut] = { voies: liste, A: tot, vie: tot > 0 ? 1 / tot : Infinity };
    });
    return VOIES;
  };
  /* Fonction radiale normalisée R_nl(r) pour une charge Z (r en a₀). */
  P.Rnl = function (id, r, Z) {
    var R = radiale(id), x = r * Z / DR, i = Math.floor(x);
    if (i >= NR - 1) return 0;
    var f = x - i;
    return Math.pow(Z, 1.5) * (R[i] * (1 - f) + R[i + 1] * f);
  };
  P.rMoyen = function (n, l, Z) { return (3 * n * n - l * (l + 1)) / (2 * Z); };
  /* Quantiles de la distribution radiale r²R² (Z = 1), pour dessiner le nuage. */
  var QUANT = {};
  P.quantilesH = function (id) {
    if (QUANT[id]) return QUANT[id];
    var R = radiale(id), NQ = 256, q = new Float32Array(NQ + 1), cum = 0, j = 1;
    for (var i = 1; i < NR && j <= NQ; i++) {
      var r = i * DR; cum += R[i] * R[i] * r * r * DR;
      while (j <= NQ && cum >= j / NQ - 1e-9) { q[j++] = r; }
    }
    while (j <= NQ) q[j++] = RMAX;
    return (QUANT[id] = q);
  };

  /* ---------- Harmoniques sphériques réelles (forme des orbitales) ---------- */
  function legendre(l, m, x) {
    var pmm = 1, i;
    if (m > 0) { var s = Math.sqrt(Math.max(0, 1 - x * x)), f = 1; for (i = 1; i <= m; i++) { pmm *= -f * s; f += 2; } }
    if (l === m) return pmm;
    var pmm1 = x * (2 * m + 1) * pmm;
    if (l === m + 1) return pmm1;
    var pll = 0;
    for (i = m + 2; i <= l; i++) { pll = (x * (2 * i - 1) * pmm1 - (i + m - 1) * pmm) / (i - m); pmm = pmm1; pmm1 = pll; }
    return pll;
  }
  /* Harmonique sphérique réelle (non normalisée, signe conservé). */
  P.ylm = function (l, m, ct, phi) {
    var am = Math.abs(m), v = legendre(l, am, ct);
    if (m > 0) v *= Math.cos(am * phi); else if (m < 0) v *= Math.sin(am * phi);
    return v;
  };
  /* Nom usuel d'une orbitale réelle. */
  P.nomOrbitale = function (n, l, m) {
    var t = { '1:1': 'x', '1:-1': 'y', '1:0': 'z', '2:0': 'z²', '2:1': 'xz', '2:-1': 'yz', '2:2': 'x²−y²', '2:-2': 'xy' }[l + ':' + m];
    return n + LET[l] + (t ? '\u2009' + t : (l > 0 ? ' (m = ' + m + ')' : ''));
  };
  /* Facteur de Landé en couplage LS. */
  P.lande = function (L, S, J) {
    if (J === 0) return 0;
    return 1 + (P.GS - 1) * (J * (J + 1) + S * (S + 1) - L * (L + 1)) / (2 * J * (J + 1));
  };
  /* Lit un terme « ²P°₃/₂ » : renvoie { S, L, J }. */
  P.lireTerme = function (t) {
    var SUP = '⁰¹²³⁴⁵⁶⁷⁸⁹', SUB = '₀₁₂₃₄₅₆₇₈₉', i = 0, mult = '', j = '';
    while (SUP.indexOf(t[i]) >= 0) mult += SUP.indexOf(t[i++]);
    var L = 'SPDFGHI'.indexOf(t[i++]);
    for (; i < t.length; i++) { if (SUB.indexOf(t[i]) >= 0) j += SUB.indexOf(t[i]); else if (t[i] === '/') j += '/'; }
    var J = j.indexOf('/') >= 0 ? +j.split('/')[0] / +j.split('/')[1] : +j;
    return { S: (+mult - 1) / 2, L: L, J: J };
  };
  P.angulaire2 = function (l, m, ct, phi) {
    var am = Math.abs(m), v = legendre(l, am, ct);
    if (m > 0) v *= Math.cos(am * phi); else if (m < 0) v *= Math.sin(am * phi);
    return v * v;
  };
  var AMAX = {};
  P.angulaireMax = function (l, m) {
    var cle = l + ':' + m; if (AMAX[cle]) return AMAX[cle];
    var mx = 0;
    for (var i = 0; i <= 200; i++) for (var j = 0; j < 24; j++) {
      var v = P.angulaire2(l, m, -1 + i / 100, j * Math.PI / 12); if (v > mx) mx = v;
    }
    return (AMAX[cle] = mx * 1.02);
  };

  /* ---------- Longueurs d'onde ---------- */
  P.nmVide = function (eV) { return P.HC / eV; };
  /* Vide -> air : formule de Peck et Reeder (1972), celle qu'utilise le NIST. */
  P.nmAir = function (nmVide) {
    var s2 = Math.pow(1000 / nmVide, 2);
    var n = 1 + 1e-8 * (8060.51 + 2480990 / (132.274 - s2) + 17455.7 / (39.32957 - s2));
    return nmVide / n;
  };
  /* Convention des tables : dans l'air au-delà de 200 nm, dans le vide en deçà. */
  P.nmAffiche = function (eV) {
    var v = P.nmVide(eV);
    return v >= 200 ? { nm: P.nmAir(v), milieu: 'air' } : { nm: v, milieu: 'vide' };
  };
  P.bande = function (nm) { return nm < 10 ? 'X' : nm < 380 ? 'UV' : nm <= 750 ? 'visible' : 'IR'; };
  /* Couleur approchée d'une longueur d'onde visible (approximation usuelle par morceaux). */
  P.rvb = function (nm) {
    var r = 0, g = 0, b = 0, f = 1;
    if (nm < 380 || nm > 780) return null;
    if (nm < 440) { r = (440 - nm) / 60; b = 1; }
    else if (nm < 490) { g = (nm - 440) / 50; b = 1; }
    else if (nm < 510) { g = 1; b = (510 - nm) / 20; }
    else if (nm < 580) { r = (nm - 510) / 70; g = 1; }
    else if (nm < 645) { r = 1; g = (645 - nm) / 65; }
    else { r = 1; }
    if (nm < 420) f = 0.35 + 0.65 * (nm - 380) / 40; else if (nm > 700) f = 0.35 + 0.65 * (780 - nm) / 80;
    function c(x) { return Math.round(255 * Math.pow(x * f, 0.8)); }
    return [c(r), c(g), c(b)];
  };
  P.couleur = function (nm) {
    var c = P.rvb(nm);
    if (c) return 'rgb(' + c.join(',') + ')';
    return nm < 10 ? '#dfe8ff' : nm < 380 ? '#b7a6f5' : '#a2553f';
  };

  /* ---------- Noms des raies hydrogénoïdes ---------- */
  var SERIES = [null, 'Lyman', 'Balmer', 'Paschen', 'Brackett', 'Pfund'];
  var GREC = [null, 'α', 'β', 'γ', 'δ', 'ε'];
  P.SERIES = SERIES; P.GREC = GREC;
  P.nomRaieH = function (Z, nh, nb) {
    if (Z === 1 && nb === 2) return 'H' + GREC[nh - nb];
    return SERIES[nb] + ' ' + GREC[nh - nb];
  };
  P.espece = function (Z, N) {
    var q = Z - N, s = Z === 1 ? P.ISO[P.isotope].s : P.EL[Z].s;
    if (q === 0) return s;
    return s + (q === 1 ? '' : P.exposant(q)) + '⁺';
  };

  /* ---------- Désexcitations possibles (états à plusieurs électrons) ---------- */
  /* Un électron passe de a vers b si b a une place, si l'énergie baisse (ou reste
     égale en revenant vers l'ordre de Klechkowski) et si Δl = ±1 (ou 0 sous champ). */
  P.descentes = function (Z, occ, champ, mode) {
    if (P.estFondamental(occ, Z)) return [];
    var E0 = P.energie(Z, occ, mode), out = [], attente = !!E0.attente, lourd = P.utiliseLDA(Z);
    P.SOUS.forEach(function (a) {
      if (!(occ[a] > 0)) return;
      P.SOUS.forEach(function (b) {
        if (a === b || (occ[b] || 0) >= P.cap(b) || !P.autorise(occ, b)) return;
        /* calcul numérique : on n'essaie que les sous-couches plus basses dans l'ordre de remplissage */
        if (lourd && P.rang(b) >= P.rang(a)) return;
        var qa = P.nl(a), qb = P.nl(b), dl = Math.abs(qa.l - qb.l);
        if (!(dl === 1 || (champ && dl === 0))) return;
        var o2 = P.copie(occ); o2[a]--; o2[b] = (o2[b] || 0) + 1;
        var E1 = P.energie(Z, o2, mode), dE = E1.E - E0.E;
        if (E1.attente || E0.attente) { attente = true; return; }
        var egal = Math.abs(dE) < 1e-9;
        if (dE < -1e-9 || (egal && P.rang(b) < P.rang(a))) {
          out.push({ de: a, vers: b, dE: egal ? 0 : dE, src: P.pire(E0.src, E1.src), horsModele: egal, induit: dl === 0 });
        }
      });
    });
    return attente ? null : out;
  };

  /* Composantes de structure fine d'une raie mesurée (doublets des alcalins), en nm. */
  P.composantes = function (Z, haut, bas) {
    var A = P.ALC[Z]; if (!A || !A.niv[haut] || !A.niv[bas]) return null;
    var h = A.niv[haut], b = A.niv[bas];
    if (b.length !== 1 || h.length !== 2) return null;
    return h.map(function (x) { return P.nmAffiche((x[0] - b[0][0]) * P.CM_EV).nm; }).sort(function (x, y) { return x - y; });
  };

  /* Raies d'un alcalin entre niveaux tabulés : Δl = ±1, composantes de structure fine
     ΔJ = 0, ±1 (longueurs d'onde affichées : air au-delà de 200 nm). */
  P.raiesAlcalin = function (Z) {
    var A = P.ALC[Z]; if (!A) return [];
    var ids = Object.keys(A.niv), out = [];
    ids.forEach(function (u) { ids.forEach(function (b) {
      var qu = P.nl(u), qb = P.nl(b);
      if (Math.abs(qu.l - qb.l) !== 1) return;
      A.niv[u].forEach(function (x) { A.niv[b].forEach(function (y) {
        if (x[0] <= y[0]) return;
        var Ju = (x[1] - 1) / 2, Jb = (y[1] - 1) / 2;
        if (A.niv[u].length > 1 && A.niv[b].length > 1 && Math.abs(Ju - Jb) > 1) return;
        var e = (x[0] - y[0]) * P.CM_EV;
        out.push({ haut: u, bas: b, eV: e, nm: P.nmAffiche(e).nm, vide: P.nmVide(e) });
      }); });
    }); });
    return out;
  };
  /* Effet Zeeman en champ faible : composantes d'une raie J_haut → J_bas. */
  P.zeeman = function (tH, tB, nm0, B) {
    var gH = P.lande(tH.L, tH.S, tH.J), gB = P.lande(tB.L, tB.S, tB.J), out = [];
    for (var mH = -tH.J; mH <= tH.J + 1e-9; mH++) for (var mB = -tB.J; mB <= tB.J + 1e-9; mB++) {
      var dm = Math.round(mH - mB); if (Math.abs(dm) > 1) continue;
      var dE = P.MUB * B * (gH * mH - gB * mB);
      out.push({ dm: dm, dE: dE, nm: nm0 - nm0 * nm0 * dE / P.HC });
    }
    return { gH: gH, gB: gB, comp: out };
  };

  root.Physique = P;
  if (typeof module !== 'undefined' && module.exports) module.exports = P;
})(typeof window !== 'undefined' ? window : globalThis);
