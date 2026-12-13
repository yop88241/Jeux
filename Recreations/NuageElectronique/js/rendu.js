/* Nuage — dessin du nuage électronique et du spectre. */
(function (root) {
  'use strict';
  var P = root.Physique;
  var TEINTE = ['157,184,255', '116,220,192', '246,163,207', '243,192,138', '199,181,255', '191,229,138'];
  var CALME = root.matchMedia && root.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* Échelle radiale : logarithmique, pour voir à la fois 1s du calcium et n = 6 de l'hydrogène. */
  var R0 = 0.05, RLIM = 150, DEN = asinh(RLIM / R0);
  function asinh(x) { return Math.log(x + Math.sqrt(x * x + 1)); }
  function comprime(r) { return Math.min(1, asinh(r / R0) / DEN); }

  function gamma(k) {                       // Marsaglia et Tsang, k > 1
    var d = k - 1 / 3, c = 1 / Math.sqrt(9 * d);
    for (;;) {
      var x, v;
      do {
        var u1 = Math.random() || 1e-12, u2 = Math.random();
        x = Math.sqrt(-2 * Math.log(u1)) * Math.cos(2 * Math.PI * u2);
        v = 1 + c * x;
      } while (v <= 0);
      v = v * v * v;
      var u = Math.random() || 1e-12;
      if (Math.log(u) < 0.5 * x * x + d - d * v + d * Math.log(v)) return d * v;
    }
  }

  function Nuage(canvas) {
    this.c = canvas; this.ctx = canvas.getContext('2d');
    this.el = []; this.photons = []; this.grains = []; this.eclairs = [];
    this.angle = 0.6; this.Z = 1; this.sel = null; this.taille = 0;
  }

  /* occ : occupation ; formes : pour chaque sous-couche { exact, Z } ou { zeta, nstar }. */
  Nuage.prototype.etat = function (Z, occ, formes, sel) {
    var anciens = {}, N = P.total(occ), self = this;
    this.el.forEach(function (e) { anciens[e.cle] = e; });
    var parE = Math.max(240, Math.min(2200, Math.round(6400 / Math.max(1, N))));
    var liste = [];
    P.SOUS.forEach(function (id) {
      var k = occ[id] || 0; if (!k) return;
      var q = P.nl(id), cases = P.hund(q.l, k).cases, i = 0;
      cases.forEach(function (cs) {
        ['haut', 'bas'].forEach(function (sp) {
          if (!cs[sp]) return;
          var cle = id + ':' + (i++), f = formes[id], e = anciens[cle];
          var sig = f.exact ? 'H' + f.Z : f.q ? 'L' + f.cle : 'S' + f.zeta.toFixed(4) + ':' + cs.m;
          if (!e || e.pts.length !== parE * 3) {
            e = { cle: cle, pts: new Float32Array(parE * 3), vides: true };
          }
          if (e.sig !== sig) { e.chaud = 1; }
          e.sig = sig; e.id = id; e.l = q.l; e.m = cs.m; e.f = f;
          liste.push(e);
        });
      });
    });
    this.el = liste; this.Z = Z; this.sel = sel;
    this.el.forEach(function (e) { if (e.vides) { self.remplit(e, 1); e.vides = false; e.chaud = 0; } });
  };

  Nuage.prototype.tire = function (e, pts, i) {
    var r, ct, phi, f = e.f;
    if (f.exact || f.q) {
      var q = f.q || P.quantilesH(e.id), u = Math.random() * 256, j = Math.floor(u);
      r = (q[j] + (u - j) * (q[j + 1] - q[j])) / (f.exact ? f.Z : 1);
    } else {
      r = gamma(2 * f.nstar + 1) / (2 * f.zeta);
    }
    if (e.l === 0) { ct = 2 * Math.random() - 1; phi = 2 * Math.PI * Math.random(); }
    else {
      var mx = P.angulaireMax(e.l, e.m), n = 0;
      do { ct = 2 * Math.random() - 1; phi = 2 * Math.PI * Math.random(); }
      while (Math.random() * mx > P.angulaire2(e.l, e.m, ct, phi) && ++n < 60);
    }
    var st = Math.sqrt(1 - ct * ct);
    pts[i] = r * st * Math.cos(phi); pts[i + 1] = r * ct; pts[i + 2] = r * st * Math.sin(phi);
  };
  Nuage.prototype.remplit = function (e, part) {
    var n = e.pts.length / 3, combien = Math.max(1, Math.round(n * part));
    if (part >= 1) { for (var i = 0; i < n; i++) this.tire(e, e.pts, 3 * i); return; }
    for (var k = 0; k < combien; k++) this.tire(e, e.pts, 3 * Math.floor(Math.random() * n));
  };

  Nuage.prototype.photon = function (couleur, bande, entrant) {
    this.photons.push({ t: 0, ang: Math.random() * 2 * Math.PI, couleur: couleur, bande: bande, entrant: !!entrant });
    if (this.photons.length > 14) this.photons.shift();
  };
  Nuage.prototype.grain = function (entrant) {
    this.grains.push({ t: 0, ang: Math.random() * 2 * Math.PI, entrant: !!entrant });
  };
  Nuage.prototype.eclair = function () { this.eclairs.push({ t: 0 }); };

  Nuage.prototype.mesure = function () {
    var b = this.c.parentNode, d = Math.min(2, root.devicePixelRatio || 1);
    var t = Math.max(160, Math.min(620, Math.floor(Math.min(b.clientWidth, b.clientHeight))));
    if (t !== this.taille || d !== this.dpr) {
      this.taille = t; this.dpr = d; this.c.width = t * d; this.c.height = t * d;
      this.c.style.width = t + 'px'; this.c.style.height = t + 'px';
    }
  };

  Nuage.prototype.image = function (dt, style) {
    this.mesure();
    var ctx = this.ctx, T = this.taille, d = this.dpr, cx = T / 2, cy = T / 2, R = T / 2 - 22, self = this;
    ctx.setTransform(d, 0, 0, d, 0, 0);
    ctx.clearRect(0, 0, T, T);
    /* fond et graduations */
    ctx.fillStyle = style.noir; ctx.beginPath(); ctx.arc(cx, cy, R + 14, 0, 2 * Math.PI); ctx.fill();
    ctx.lineWidth = 1; ctx.font = '10px ' + style.police; ctx.textAlign = 'left'; ctx.textBaseline = 'middle';
    [[0.1, '5,3 pm'], [1, '53 pm'], [10, '529 pm'], [100, '5,3 nm']].forEach(function (g) {
      var rr = R * comprime(g[0]);
      ctx.strokeStyle = 'rgba(237,234,224,0.11)'; ctx.setLineDash([2, 5]);
      ctx.beginPath(); ctx.arc(cx, cy, rr, 0, 2 * Math.PI); ctx.stroke(); ctx.setLineDash([]);
      ctx.fillStyle = 'rgba(237,234,224,0.42)';
      ctx.fillText(g[1], cx + rr * 0.7071 + 4, cy + rr * 0.7071 + 2);
    });
    ctx.strokeStyle = style.trait;
    for (var a = 0; a < 72; a++) {
      var an = a * Math.PI / 36, l1 = R + 14, l2 = R + (a % 6 === 0 ? 21 : 17);
      ctx.beginPath(); ctx.moveTo(cx + l1 * Math.cos(an), cy + l1 * Math.sin(an));
      ctx.lineTo(cx + l2 * Math.cos(an), cy + l2 * Math.sin(an)); ctx.stroke();
    }
    ctx.beginPath(); ctx.arc(cx, cy, R + 14, 0, 2 * Math.PI); ctx.stroke();

    /* nuage */
    if (!CALME) this.angle += dt * 0.16;
    var ca = Math.cos(this.angle), sa = Math.sin(this.angle);
    ctx.save(); ctx.beginPath(); ctx.arc(cx, cy, R + 13, 0, 2 * Math.PI); ctx.clip();
    ctx.globalCompositeOperation = 'lighter';
    this.el.forEach(function (e) {
      var part = e.chaud > 0 ? 0.22 : (CALME ? 0.004 : 0.02);
      if (e.chaud > 0) e.chaud -= dt * 2.2;
      self.remplit(e, part);
      var actif = self.sel === e.id, n = e.pts.length / 3, pts = e.pts;
      var base = actif ? 0.95 : (self.sel ? 0.28 : 0.6);
      var t = TEINTE[e.l];
      ctx.fillStyle = 'rgba(' + t + ',' + (base * 0.55).toFixed(3) + ')';
      var pas = actif ? 2.2 : 1.7;
      for (var i = 0; i < n; i++) {
        var x = pts[3 * i], y = pts[3 * i + 1], z = pts[3 * i + 2];
        var X = x * ca + z * sa, Zp = -x * sa + z * ca;
        var r = Math.sqrt(x * x + y * y + z * z); if (r < 1e-9) continue;
        var k = R * comprime(r) / r;
        if (Zp < 0) continue;                         // demi-espace avant : première passe
        ctx.fillRect(cx + X * k - pas / 2, cy - y * k - pas / 2, pas, pas);
      }
      ctx.fillStyle = 'rgba(' + t + ',' + (base * 0.3).toFixed(3) + ')';
      for (i = 0; i < n; i++) {
        x = pts[3 * i]; y = pts[3 * i + 1]; z = pts[3 * i + 2];
        X = x * ca + z * sa; Zp = -x * sa + z * ca;
        r = Math.sqrt(x * x + y * y + z * z); if (r < 1e-9 || Zp >= 0) continue;
        k = R * comprime(r) / r;
        ctx.fillRect(cx + X * k - 0.7, cy - y * k - 0.7, 1.4, 1.4);
      }
    });
    ctx.globalCompositeOperation = 'source-over';

    /* éclair d'excitation */
    this.eclairs = this.eclairs.filter(function (f) {
      f.t += dt; var s = f.t / 0.5; if (s >= 1) return false;
      ctx.strokeStyle = 'rgba(237,234,224,' + (0.5 * (1 - s)).toFixed(3) + ')'; ctx.lineWidth = 2;
      ctx.beginPath(); ctx.arc(cx, cy, R * (0.15 + 0.85 * s), 0, 2 * Math.PI); ctx.stroke(); return true;
    });
    /* électrons qui entrent ou sortent */
    this.grains = this.grains.filter(function (g) {
      g.t += dt; var s = g.t / 0.7; if (s >= 1) return false;
      var p = g.entrant ? 1 - s : s, rr = R * (0.12 + 1.0 * p);
      ctx.fillStyle = style.craie; ctx.beginPath();
      ctx.arc(cx + rr * Math.cos(g.ang + p * 1.2), cy + rr * Math.sin(g.ang + p * 1.2), 3, 0, 2 * Math.PI); ctx.fill();
      return true;
    });
    /* photons : paquets d'ondes */
    this.photons = this.photons.filter(function (f) {
      f.t += dt; var s = f.t / 1.1; if (s >= 1) return false;
      var p = f.entrant ? 1 - s : s, centre = R * (0.1 + 1.05 * p);
      var lam = f.bande === 'X' ? 4 : f.bande === 'UV' ? 7 : f.bande === 'IR' ? 18 : 11;
      var ux = Math.cos(f.ang), uy = Math.sin(f.ang);
      ctx.strokeStyle = f.couleur; ctx.lineWidth = 2; ctx.globalAlpha = Math.min(1, 3 * (1 - s));
      ctx.shadowColor = f.couleur; ctx.shadowBlur = 8;
      ctx.beginPath();
      for (var q = -36; q <= 36; q += 2) {
        var amp = 6.5 * Math.exp(-q * q / 420) * Math.sin(2 * Math.PI * q / lam + f.t * 22);
        var px = cx + (centre + q) * ux - amp * uy, py = cy + (centre + q) * uy + amp * ux;
        if (q === -36) ctx.moveTo(px, py); else ctx.lineTo(px, py);
      }
      ctx.stroke(); ctx.shadowBlur = 0; ctx.globalAlpha = 1;
      return true;
    });
    ctx.restore();
    /* noyau */
    var gr = ctx.createRadialGradient(cx, cy, 0, cx, cy, 9);
    gr.addColorStop(0, 'rgba(255,238,190,1)'); gr.addColorStop(0.35, 'rgba(242,194,75,0.9)'); gr.addColorStop(1, 'rgba(242,194,75,0)');
    ctx.fillStyle = gr; ctx.beginPath(); ctx.arc(cx, cy, 9, 0, 2 * Math.PI); ctx.fill();
  };

  /* ---------- Spectre ---------- */
  function prepare(c) {
    var r = c.getBoundingClientRect(), d = Math.min(2, root.devicePixelRatio || 1);
    var w = Math.max(100, Math.round(r.width)), h = Math.max(20, Math.round(r.height));
    if (c.width !== w * d || c.height !== h * d) { c.width = w * d; c.height = h * d; }
    var ctx = c.getContext('2d'); ctx.setTransform(d, 0, 0, d, 0, 0); ctx.clearRect(0, 0, w, h);
    return { ctx: ctx, w: w, h: h };
  }
  /* raies : [{ nm (dans le vide), couleur, sur (bool), neuf (bool) }] ; fantomes : [nm]. */
  function spectre(cVis, cPan, raies, fantomes, style, zoom) {
    var v = prepare(cVis), ctx = v.ctx, w = v.w, h = v.h, A = 380, B = 750;
    if (zoom) return loupe(v, cPan, raies, fantomes, style, zoom);
    function xv(nm) { return (nm - A) / (B - A) * w; }
    ctx.fillStyle = style.noir; ctx.fillRect(0, 0, w, h);
    for (var x = 0; x < w; x++) {
      ctx.fillStyle = P.couleur(A + (B - A) * x / w); ctx.globalAlpha = 0.55; ctx.fillRect(x, h - 3, 1, 3);
    }
    ctx.globalAlpha = 1; ctx.font = '10px ' + style.police; ctx.textAlign = 'center'; ctx.textBaseline = 'top';
    for (var t = 400; t <= 750; t += 50) {
      ctx.fillStyle = 'rgba(237,234,224,0.16)'; ctx.fillRect(xv(t), 0, 1, h - 3);
      ctx.fillStyle = 'rgba(237,234,224,0.5)'; ctx.fillText(t, Math.min(w - 12, xv(t)), 3);
    }
    fantomes.forEach(function (nm) {
      if (nm < A || nm > B) return;
      ctx.fillStyle = 'rgba(237,234,224,0.2)';
      for (var y = 16; y < h - 5; y += 5) ctx.fillRect(xv(nm), y, 1, 2);
    });
    raies.forEach(function (r) {
      if (r.nm < A || r.nm > B) return;
      if (r.sur) {
        ctx.shadowColor = r.couleur; ctx.shadowBlur = 9; ctx.fillStyle = r.couleur;
        ctx.fillRect(xv(r.nm) - 1, 15, 2.4, h - 19); ctx.shadowBlur = 0;
      } else {
        ctx.fillStyle = 'rgba(169,181,176,0.75)';
        for (var y = 16; y < h - 5; y += 6) ctx.fillRect(xv(r.nm) - 0.5, y, 1.5, 3);
      }
    });

    var p = prepare(cPan); ctx = p.ctx; w = p.w; h = p.h;
    var L0 = -1, L1 = Math.log10(20000);
    function xp(nm) { return (Math.log10(nm) - L0) / (L1 - L0) * w; }
    ctx.fillStyle = style.noir; ctx.fillRect(0, 0, w, h);
    ctx.fillStyle = 'rgba(237,234,224,0.07)'; ctx.fillRect(xp(380), 0, xp(750) - xp(380), h);
    ctx.font = '10px ' + style.police; ctx.textBaseline = 'bottom';
    [[0.1, '0,1 nm'], [1, '1 nm'], [10, '10 nm'], [100, '100 nm'], [1000, '1 µm'], [10000, '10 µm']].forEach(function (g) {
      ctx.fillStyle = 'rgba(237,234,224,0.2)'; ctx.fillRect(xp(g[0]), 0, 1, h);
      ctx.fillStyle = 'rgba(237,234,224,0.5)'; ctx.textAlign = 'left'; ctx.fillText(g[1], xp(g[0]) + 4, h - 2);
    });
    ctx.textBaseline = 'top'; ctx.textAlign = 'center'; ctx.fillStyle = 'rgba(237,234,224,0.42)';
    ctx.fillText('rayons X', (xp(0.1) + xp(10)) / 2, 3);
    ctx.fillText('ultraviolet', (xp(10) + xp(380)) / 2, 3);
    ctx.fillText('infrarouge', (xp(750) + xp(20000)) / 2, 3);
    fantomes.forEach(function (nm) { ctx.fillStyle = 'rgba(237,234,224,0.22)'; ctx.fillRect(xp(nm), h - 22, 1, 6); });
    raies.forEach(function (r) {
      if (r.nm < 0.1 || r.nm > 20000) return;
      ctx.fillStyle = r.sur ? r.couleur : 'rgba(169,181,176,0.7)';
      if (r.sur) { ctx.shadowColor = r.couleur; ctx.shadowBlur = 6; }
      ctx.fillRect(xp(r.nm) - 1, 16, r.sur ? 2 : 1, h - 30); ctx.shadowBlur = 0;
    });
  }

  /* Loupe : fenêtre de quelques nm autour d'une raie, longueurs d'onde dans l'air. */
  function loupe(v, cPan, raies, fantomes, style, zoom) {
    var ctx = v.ctx, w = v.w, h = v.h, A = zoom.centre - zoom.demi, B = zoom.centre + zoom.demi;
    function air(nm) { return nm >= 200 ? P.nmAir(nm) : nm; }
    function xv(nm) { return (nm - A) / (B - A) * w; }
    ctx.fillStyle = style.noir; ctx.fillRect(0, 0, w, h);
    ctx.font = '10px ' + style.police; ctx.textAlign = 'center'; ctx.textBaseline = 'top';
    var pas = zoom.demi > 2 ? 1 : zoom.demi > 0.6 ? 0.2 : 0.1;
    for (var t = Math.ceil(A / pas) * pas; t <= B; t += pas) {
      ctx.fillStyle = 'rgba(237,234,224,0.16)'; ctx.fillRect(xv(t), 14, 1, h - 14);
      ctx.fillStyle = 'rgba(237,234,224,0.55)'; ctx.fillText(t.toFixed(pas < 1 ? 1 : 0).replace('.', ','), Math.max(14, Math.min(w - 14, xv(t))), 2);
    }
    raies.forEach(function (r) {
      var comps = r.comp || [air(r.nm)];
      comps.forEach(function (nm) {
        if (nm < A || nm > B) return;
        ctx.shadowColor = r.couleur; ctx.shadowBlur = 9; ctx.fillStyle = r.sur ? r.couleur : 'rgba(169,181,176,0.75)';
        ctx.fillRect(xv(nm) - 1.2, 16, 2.4, h - 20); ctx.shadowBlur = 0;
        if (r.nom) { ctx.fillStyle = 'rgba(237,234,224,0.85)'; ctx.textAlign = 'left'; ctx.fillText(r.nom, Math.min(w - 60, xv(nm) + 4), h - 16); ctx.textAlign = 'center'; }
      });
    });
    var p = prepare(cPan); p.ctx.fillStyle = style.noir; p.ctx.fillRect(0, 0, p.w, p.h);
    p.ctx.font = '11px ' + style.police; p.ctx.fillStyle = 'rgba(237,234,224,0.6)'; p.ctx.textBaseline = 'middle'; p.ctx.textAlign = 'left';
    p.ctx.fillText('Loupe : ' + (B - A).toFixed(1).replace('.', ',') + ' nm de large, longueurs d’onde dans l’air. Clique de nouveau pour revenir au spectre entier.', 10, p.h / 2);
  }

  root.Rendu = { Nuage: Nuage, spectre: spectre, TEINTE: TEINTE };
})(window);
