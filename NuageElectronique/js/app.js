/* Nuage — état, parcours de découverte, instruments, atome. */
(function () {
  'use strict';
  var P = window.Physique, R = window.Rendu, D = window.Donnees, O = window.Outils, CH = window.Parcours;
  var INS = window.Instruments || {};
  function $(id) { return document.getElementById(id); }
  var h = O.h, fr = O.fr, eV = O.eV, eVc = O.eVc, nmTxt = O.nm, duree = O.duree, src = O.src;

  /* ---------- Instruments ---------- */
  var LISTE_INS = [
    { id: 'atome', nom: 'Atome' }, { id: 'rutherford', nom: 'Rutherford' }, { id: 'orbitales', nom: 'Orbitales' },
    { id: 'tableau', nom: 'Tableau' }, { id: 'rayonsx', nom: 'Rayons X' }, { id: 'franckhertz', nom: 'Franck-Hertz' },
    { id: 'magnetique', nom: 'Champ B' }, { id: 'pes', nom: 'Photoélectrons' }, { id: 'spectres', nom: 'Spectres' },
    { id: 'laser', nom: 'Laser' }, { id: 'liaison', nom: 'Liaison' }
  ].filter(function (x) { return x.id === 'atome' || INS[x.id]; });
  CH = CH.filter(function (c) { return c.instrument === 'atome' || INS[c.instrument]; });
  function chapIndex(id) { for (var i = 0; i < CH.length; i++) if (CH[i].id === id) return i; return -1; }

  /* ---------- Règles de jeu ---------- */
  var ECH = 1.5e8;          // ralenti : 1 ns réelle (pour Z = 1) = 0,15 s à l'écran
  var TAUX_MULTI = 0.8;     // s^-1 : délai arbitraire des désexcitations sans données
  var TAUX_CHAMP = 1.2;     // s^-1 : 2s sous champ électrique
  var AM = {
    bat: { nom: 'Batterie', texte: 'Réserve maximale : un geste ne peut pas coûter plus.', niveaux: [100, 400, 1500, 6000, 25000], couts: [0, 6, 15, 35, 80], dit: function (v) { return eV(v); } },
    gen: { nom: 'Générateur', texte: 'Énergie fournie en continu.', niveaux: [3, 10, 30, 100, 300], couts: [0, 6, 15, 35, 80], dit: function (v) { return fr(v, 0) + ' eV/s'; } },
    col: { nom: 'Collecteur de photons', texte: 'Part de chaque photon émis qui revient à la réserve.', niveaux: [0.5, 0.65, 0.8, 0.9], couts: [0, 8, 20, 45], dit: function (v) { return fr(v * 100, 0) + ' %'; } }
  };
  function prixElement(Z) { return 2 + Math.floor(Z / 2); }
  var PTS_FAIRE = 2, PTS_PRED = 5, PTS_CHAP = 5;

  /* ---------- État ---------- */
  function neuf() {
    return { v: 2, t: 0, mode: 'partie', partie: { Z: 1, occ: { '1s': 1 } }, libre: { Z: 11, occ: P.fondamental(11) },
      energie: 60, savoir: 0, niv: { bat: 0, gen: 0, col: 0 }, debloque: 1, prets: {}, raies: {}, champ: false, vitesse: 1,
      chap: 0, etapes: {}, faits: {}, pred: {}, prog: {}, moseley: {}, xp: {}, instrument: 'rutherford', isotope: 'H', loupe: false, modele: 'slater' };
  }
  function valide(o) {
    if (!o || !o.partie || !o.libre || !o.niv) return null;
    var b = neuf(), k;
    if (o.v === 1) { o.v = 2; o.instrument = 'atome'; }
    if (o.v !== 2) return null;
    for (k in b) if (o[k] === undefined) o[k] = b[k];
    [o.partie, o.libre].forEach(function (a) {
      if (!(a.Z >= 1 && a.Z <= P.ZMAX) || !a.occ || P.total(a.occ) > a.Z) { a.Z = 1; a.occ = { '1s': 1 }; }
    });
    if (!(o.chap >= 0 && o.chap < CH.length)) o.chap = 0;
    if (!LISTE_INS.some(function (x) { return x.id === o.instrument; })) o.instrument = 'atome';
    if (!P.ISO[o.isotope]) o.isotope = 'H';
    if (o.modele !== 'lda') o.modele = 'slater';
    return o;
  }
  var S = neuf();
  var sel = null, journal = [], vues = {}, spectreS = {}, dernier = null, onglet = 'chapitre';
  var nuage, style, sale = { tout: true, spectre: true }, cacheV = { cle: '' }, insActif = null, chapVu = 0;
  function at() { return S.mode === 'partie' ? S.partie : S.libre; }
  function enPartie() { return S.mode === 'partie'; }
  function capacite() { return AM.bat.niveaux[S.niv.bat]; }
  /* Un élément est accessible s'il est débloqué, ou prêté par un chapitre déjà atteint. */
  function prete(Z) { for (var i = 0; i <= S.chap && i < CH.length; i++) if ((CH[i].elements || []).indexOf(Z) >= 0) return true; return false; }
  function accessible(Z) { return !enPartie() || Z <= S.debloque || !!S.prets[Z] || prete(Z); }
  function insOuvert(id) {
    if (!enPartie() || id === 'atome') return true;
    for (var i = 0; i <= S.chap && i < CH.length; i++) if (CH[i].instrument === id || (CH[i].aussi || []).indexOf(id) >= 0) return true;
    return false;
  }
  function isotopesOuverts() { return !enPartie() || S.chap >= chapIndex('isotopes') || S.faits.isotopes; }

  /* ---------- Sauvegarde ---------- */
  var CLE = 'nuage-v1', distant = null, envoi = null, enVol = false, aEnvoyer = false;
  function sauve(geste) {
    if (geste) S.t = Date.now();
    try { localStorage.setItem(CLE, JSON.stringify(S)); } catch (e) { /* stockage indisponible : la partie reste en mémoire */ }
    if (geste && distant) { clearTimeout(envoi); envoi = setTimeout(pousse, 9000); }
  }
  function pousse() {
    if (!distant) return;
    if (enVol) { aEnvoyer = true; return; }
    enVol = true;
    distant.set(JSON.parse(JSON.stringify(S))).catch(function () { distant = null; }).then(function () {
      enVol = false; if (aEnvoyer) { aEnvoyer = false; envoi = setTimeout(pousse, 9000); }
    });
  }
  function brancheDistant() {
    var c = window.claude;
    if (!c || typeof c.use !== 'function') return;
    Promise.all([c.use('db'), c.use('user')]).then(function (r) {
      if (!r[0] || !r[1]) return null;
      return r[1].id().then(function (uid) {
        if (!uid) return null;
        var ref = r[0].doc('data/users/' + uid + '/partie');
        return ref.get().then(function (snap) {
          distant = ref;
          var o = snap.exists ? valide(JSON.parse(JSON.stringify(snap.data()))) : null;
          if (o && o.t > S.t + 1000) { S = o; P.isotope = S.isotope; P.modele = S.modele; sel = null; dernier = null; spectreS = {}; chapVu = S.chap; montreInstrument(S.instrument); touche(); annonce('Partie retrouvée.'); }
        });
      });
    }).catch(function () { /* pas de stockage distant : la sauvegarde locale suffit */ });
  }

  /* ---------- Annonces ---------- */
  function annonce(texte, classe) {
    var zone = $('annonces'), d = document.createElement('div');
    d.className = 'annonce' + (classe ? ' ' + classe : ''); d.textContent = texte;
    zone.appendChild(d);
    while (zone.children.length > 3) zone.removeChild(zone.firstChild);
    setTimeout(function () { if (d.parentNode) d.parentNode.removeChild(d); }, classe === 'gain' ? 4200 : 3400);
  }
  function refus(texte) { annonce(texte, 'refus'); }
  function gagne(n) { if (enPartie()) S.savoir += n; }

  /* ---------- Énergie ---------- */
  function payer(c) {
    if (!enPartie()) return true;
    if (c > capacite() + 1e-9) { refus('Ce geste coûte ' + eV(c) + ' : la batterie plafonne à ' + eV(capacite()) + '. Agrandis-la dans l’Atelier.'); secoue(); return false; }
    if (c > S.energie + 1e-9) { refus('Il faut ' + eV(c) + ' et la réserve contient ' + eV(S.energie) + '. Le générateur la remplit.'); secoue(); return false; }
    S.energie -= c; return true;
  }
  function crediter(e) {
    if (!enPartie()) return 0;
    var g = e * AM.col.niveaux[S.niv.col];
    S.energie = Math.min(capacite(), S.energie + g); return g;
  }
  function secoue() { var j = $('jauge-energie'); j.classList.remove('secoue'); void j.offsetWidth; j.classList.add('secoue'); }

  /* ---------- Parcours ---------- */
  function chapActif() { return CH[S.chap]; }
  function etapeActive(c) { var k = S.etapes[c.id] || 0; return k < c.etapes.length ? c.etapes[k] : null; }
  function evt(e) {
    if (e.t === 'etat' && e.N === 0) S.prog['nu' + e.Z] = 1;
    if (e.t === 'etat' && e.N === 2 && e.Z > 2 && e.fond) S.prog['co' + e.Z] = 1;  /* cœur 1s² seul */
    var c = chapActif(); if (!c || S.faits[c.id]) return;
    var avance = false;
    for (var garde = 0; garde < 12; garde++) {
      var et = etapeActive(c);
      if (!et || et.k !== 'faire') break;
      var ok = false; try { ok = et.test(garde === 0 ? e : { t: 'verif' }, S); } catch (x) { ok = false; }
      if (!ok) break;
      S.etapes[c.id] = (S.etapes[c.id] || 0) + 1; gagne(PTS_FAIRE); avance = true;
      annonce('Étape réussie' + (enPartie() ? ' : +' + PTS_FAIRE + ' savoir' : '') + '.', 'gain');
    }
    if (avance) { finChapitre(c); sale.tout = true; }
  }
  function finChapitre(c) {
    if (S.faits[c.id] || etapeActive(c)) return;
    S.faits[c.id] = 1; gagne(PTS_CHAP);
    annonce('Chapitre terminé : ' + c.titre + '. La fiche rejoint ton carnet.', 'gain');
  }
  function valeurVraie(et) { return et.type === 'choix' ? et.bon : et.vrai(); }
  function predire(reponse) {
    var c = chapActif(), et = etapeActive(c); if (!et || et.k !== 'predire') return;
    var vrai = valeurVraie(et), pts, ok, ecart = null;
    if (et.type === 'choix') { ok = reponse === vrai; pts = ok ? 4 : 1; }
    else {
      ecart = vrai === 0 ? Math.abs(reponse) : Math.abs(reponse - vrai) / Math.abs(vrai);
      ok = et.tol === 0 ? Math.abs(reponse - vrai) < 1e-9 : ecart <= et.tol;
      pts = et.tol === 0 ? (ok ? PTS_PRED : 1) : Math.max(1, Math.round(PTS_PRED * Math.max(0, 1 - ecart / (3 * et.tol))));
    }
    S.pred[et.id] = { rep: reponse, vrai: vrai, ok: ok, ecart: ecart, pts: pts };
    S.etapes[c.id] = (S.etapes[c.id] || 0) + 1; gagne(pts);
    annonce((ok ? 'Bonne prédiction' : 'Prédiction notée') + (enPartie() ? ' : +' + pts + ' savoir' : '') + '.', ok ? 'gain' : null);
    evt({ t: 'verif' }); finChapitre(c); touche();
  }
  function chapitreSuivant() {
    if (S.chap < CH.length - 1 && S.faits[CH[S.chap].id]) { S.chap++; chapVu = S.chap; demarreChap(); touche(); }
  }
  function demarreChap() {
    var c = chapActif(); if (!c) return;
    if (enPartie() && c.elements) c.elements.forEach(function (Z) { S.prets[Z] = 1; });
  }

  /* ---------- Raies ---------- */
  function suffixe() { return P.isotope === 'H' ? '' : ':' + P.isotope; }
  function nomRaie(Z, nh, nb) {
    if (Z === 1 && nb === 2) return (P.isotope === 'H' ? 'H' : P.isotope) + P.GREC[nh - nb];
    return P.nomRaieH(Z, nh, nb) + (Z > 1 ? ' de ' + P.espece(Z, 1) : (P.isotope !== 'H' ? ' (' + P.ISO[P.isotope].nom + ')' : ''));
  }
  function emet(ph) {
    var a = P.nmAffiche(ph.eV), vide = P.nmVide(ph.eV);
    ph.nm = a.nm; ph.milieu = a.milieu; ph.vide = vide; ph.bande = P.bande(vide); ph.couleur = P.couleur(vide);
    nuage.photon(ph.couleur, ph.bande, false);
    ph.gain = crediter(ph.eV);
    journal.unshift(ph); if (journal.length > 6) journal.pop();
    spectreS[ph.cle || ('x' + ph.eV.toFixed(4))] = { nm: vide, couleur: ph.couleur, sur: ph.src !== 'slater', comp: ph.comp, nom: ph.court };
    sale.spectre = true;
    if (ph.cle) {
      vues[ph.cle] = 1;
      if (!S.raies[ph.cle]) {
        S.raies[ph.cle] = 1; gagne(2);
        annonce('Raie nouvelle : ' + ph.nom + ', ' + nmTxt(ph.nm) + (enPartie() ? '. +2 savoir' : '.'), 'gain');
      }
      evt({ t: 'raie', cle: ph.cle });
    }
  }

  /* ---------- Gestes sur l'atome ---------- */
  function peutRecevoir(id, Napres) { return P.nl(id).l <= 3 || Napres <= 1; }
  function avec(occ, moins, plus) {
    var o = P.copie(occ);
    if (moins) { o[moins]--; if (!o[moins]) delete o[moins]; }
    if (plus) o[plus] = (o[plus] || 0) + 1;
    return o;
  }
  function apres() {
    var a = at(), N = P.total(a.occ);
    if (sel && !(a.occ[sel] > 0)) sel = null;
    evt({ t: 'etat', Z: a.Z, N: N, conf: P.config(a.occ), fond: P.estFondamental(a.occ, a.Z), modele: S.modele });
    touche();
  }
  function touche() { sale.tout = true; sale.spectre = true; cacheV.cle = ''; sauve(true); }

  function capture(id) {
    var a = at(), N = P.total(a.occ);
    if (N >= a.Z) { refus('L’atome est neutre : il n’accepte pas d’électron de plus (les anions ne sont pas simulés).'); return; }
    if ((a.occ[id] || 0) >= P.cap(id)) { refus('Sous-couche ' + id + ' pleine : le principe de Pauli interdit un électron de plus.'); return; }
    if (!peutRecevoir(id, N + 1)) { refus('Les sous-couches g et h ne sont décrites que pour un électron seul.'); return; }
    var o2 = avec(a.occ, null, id), E0 = P.energie(a.Z, a.occ), E1 = P.energie(a.Z, o2), lib = E0.E - E1.E;
    a.occ = o2; nuage.grain(true);
    var s = P.pire(E0.src, E1.src);
    dernier = { titre: 'Capture d’un électron en ' + id, avant: E0.E, apres: E1.E, src: s, texte: 'L’énergie libérée part dans un photon.' };
    emet({ eV: lib, src: s, type: 'capture', nom: 'Photon de capture en ' + id, Z: a.Z });
    evt({ t: 'capture', Z: a.Z, vers: id, Napres: N + 1 });
    apres();
  }
  function ionise(id) {
    var a = at(), N = P.total(a.occ);
    if (!(a.occ[id] > 0)) return;
    var o2 = avec(a.occ, id, null), E0 = P.energie(a.Z, a.occ), E1 = P.energie(a.Z, o2), cout = E1.E - E0.E;
    if (!payer(cout)) return;
    var neutreFond = N === a.Z && P.estFondamental(a.occ, a.Z);
    a.occ = o2; nuage.grain(false); nuage.eclair();
    var s = P.pire(E0.src, E1.src);
    dernier = { titre: 'Ionisation depuis ' + id, avant: E0.E, apres: E1.E, src: s, cout: cout };
    if (neutreFond && id === externe(P.fondZN(a.Z, a.Z))) dernier.mesure = P.EL[a.Z].ei;
    evt({ t: 'ionise', Z: a.Z, de: id, Navant: N, neutreFond: neutreFond });
    apres();
  }
  function deplace(de, vers) {
    var a = at(), N = P.total(a.occ);
    if ((a.occ[vers] || 0) >= P.cap(vers)) { refus('Sous-couche ' + vers + ' pleine : principe de Pauli.'); return; }
    if (!peutRecevoir(vers, N)) { refus('Les sous-couches g et h ne sont décrites que pour un électron seul.'); return; }
    var o2 = avec(a.occ, de, vers), E0 = P.energie(a.Z, a.occ), E1 = P.energie(a.Z, o2), dE = E1.E - E0.E;
    var nul = Math.abs(dE) < 1e-9;
    if (dE < -1e-9 || (nul && N > 1 && P.rang(vers) < P.rang(de))) {
      refus('L’électron redescend seul vers ' + vers + ' si la transition est permise (Δl = ±1). Sinon, active le champ électrique.'); return;
    }
    if (!nul && !payer(dE)) return;
    a.occ = o2; sel = null; nuage.eclair();
    var s = P.pire(E0.src, E1.src);
    dernier = { titre: 'Excitation ' + de + ' → ' + vers, avant: E0.E, apres: E1.E, src: s, cout: nul ? 0 : dE,
      texte: nul ? (N === 1 ? 'Même énergie : pour un électron seul, les sous-couches de même n sont dégénérées.' : 'Hors modèle : les règles de Slater confondent ns et np, la mesure non.') : 'Énergie apportée par un choc électronique.' };
    evt({ t: 'excite', Z: a.Z, de: de, vers: vers });
    apres();
  }
  /* Électron le plus externe : n le plus grand, puis l le plus grand (4s part avant 3d). */
  function externe(occ) {
    var d = null;
    P.SOUS.forEach(function (id) { if (!(occ[id] > 0)) return; var q = P.nl(id); if (!d || q.n > P.nl(d).n || (q.n === P.nl(d).n && q.l > P.nl(d).l)) d = id; });
    return d;
  }
  function prochaine(occ) {
    for (var i = 0; i < P.ORDRE.length; i++) { var id = P.ORDRE[i]; if ((occ[id] || 0) < P.cap(id) && P.nl(id).l <= 3) return id; }
    return null;
  }

  /* ---------- Désexcitation spontanée ---------- */
  function voies() {
    var a = at(), cle = S.mode + a.Z + '|' + P.config(a.occ) + '|' + S.champ;
    if (cacheV.cle === cle) return cacheV.v;
    var N = P.total(a.occ), v = [];
    if (N === 1) {
      var id = Object.keys(P.copie(a.occ))[0];
      P.voiesH()[id].voies.forEach(function (x) { v.push({ de: id, vers: x.vers, taux: x.A / ECH, mesureA: false }); });
      if (id === '2s' && S.champ) v.push({ de: '2s', vers: '1s', taux: TAUX_CHAMP, induit: true });
    } else if (N > 1) {
      var d = P.descentes(a.Z, a.occ, S.champ, 'async');
      if (!d) return [];
      var vrais = d.filter(function (x) { return !x.horsModele; });
      var liste = vrais.length ? vrais : d, somme = 0, tab = D.A_ALC[a.Z], valenceMes = P.valenceMesuree(a.Z, a.occ);
      var avecA = valenceMes && tab ? liste.filter(function (x) { return tab[x.de + '-' + x.vers]; }) : [];
      if (avecA.length && avecA.length === liste.length) {
        /* probabilités mesurées (NIST), ramenées à l'échelle de l'écran comme pour l'hydrogène */
        avecA.forEach(function (x) { v.push({ de: x.de, vers: x.vers, taux: tab[x.de + '-' + x.vers] / ECH, mesureA: true }); });
      } else {
        liste.forEach(function (x) { x.w = vrais.length ? Math.pow(-x.dE, 3) : 1; somme += x.w; });
        liste.forEach(function (x) { v.push({ de: x.de, vers: x.vers, taux: (vrais.length ? TAUX_MULTI : 0.5) * x.w / somme, induit: x.induit, horsModele: x.horsModele }); });
      }
    }
    cacheV = { cle: cle, v: v };
    return v;
  }
  function relaxe(dt) {
    var v = voies(); if (!v.length) return;
    var tot = 0, i; for (i = 0; i < v.length; i++) tot += v[i].taux;
    if (Math.random() >= 1 - Math.exp(-tot * dt)) return;
    var x = Math.random() * tot;
    for (i = 0; i < v.length; i++) { x -= v[i].taux; if (x <= 0) break; }
    descend(v[Math.min(i, v.length - 1)]);
  }
  function descend(c) {
    var a = at(), N = P.total(a.occ), o2 = avec(a.occ, c.de, c.vers);
    var E0 = P.energie(a.Z, a.occ), E1 = P.energie(a.Z, o2), e = E0.E - E1.E, s = P.pire(E0.src, E1.src);
    a.occ = o2;
    dernier = { titre: 'Émission ' + c.de + ' → ' + c.vers, avant: E0.E, apres: E1.E, src: s,
      texte: c.induit ? 'Transition rendue possible par le champ électrique.' : 'Émission spontanée, Δl = ±1.' + (c.mesureA ? ' Probabilités de transition mesurées (NIST).' : '') };
    if (e > 1e-9) {
      var ph = { eV: e, src: s, de: c.de, vers: c.vers, Z: a.Z, type: 'raie' };
      if (N === 1) {
        var nh = P.nl(c.de).n, nb = P.nl(c.vers).n;
        ph.cle = 'H:' + a.Z + ':' + nh + '-' + nb + (a.Z === 1 ? suffixe() : '');
        ph.nom = nomRaie(a.Z, nh, nb); ph.court = ph.nom;
      } else if (s === 'mesure') {
        ph.cle = 'M:' + a.Z + ':' + c.de + '-' + c.vers;
        ph.nom = P.EL[a.Z].s + ' ' + c.de + ' → ' + c.vers; ph.court = ph.nom;
        ph.comp = P.composantes(a.Z, c.de, c.vers);
      } else ph.nom = P.espece(a.Z, N) + ' ' + c.de + ' → ' + c.vers;
      emet(ph);
      if (N > 1 && c.de === '2p' && c.vers === '1s') {
        S.moseley[a.Z] = e;
        annonce('Raie Kα de ' + P.EL[a.Z].nom.toLowerCase() + ' enregistrée : ' + eV(e) + '.', 'gain');
        evt({ t: 'kalpha', Z: a.Z });
      }
    } else {
      journal.unshift({ horsModele: true, nom: P.espece(a.Z, N) + ' ' + c.de + ' → ' + c.vers }); if (journal.length > 6) journal.pop();
      dernier.texte = 'Hors modèle : les règles de Slater donnent la même énergie à ' + c.de + ' et ' + c.vers + '. Le photon réel existe, son énergie n’est pas calculée ici.';
    }
    if (c.induit) evt({ t: 'champ', Z: a.Z, de: c.de, vers: c.vers });
    apres();
  }

  /* ---------- Éléments, atelier, mode ---------- */
  function choisit(Z, sansAchat) {
    if (enPartie() && !accessible(Z)) {
      if (sansAchat) { refus(P.EL[Z].nom + ' n’est pas encore débloqué.'); return; }
      if (Z !== S.debloque + 1) { refus('Débloque d’abord ' + P.EL[S.debloque + 1].nom.toLowerCase() + '.'); return; }
      var c = prixElement(Z);
      if (S.savoir < c) { refus(P.EL[Z].nom + ' coûte ' + c + ' points de savoir : tu en as ' + S.savoir + '.'); return; }
      S.savoir -= c; S.debloque = Z; annonce(P.EL[Z].nom + ' débloqué.', 'gain');
    }
    while (enPartie() && S.prets[S.debloque + 1]) S.debloque++;
    var a = at(); a.Z = Z; a.occ = P.fondZN(Z, Z);
    sel = null; dernier = null; journal = []; spectreS = {};
    apres();
  }
  function ameliore(k) {
    var o = AM[k], n = S.niv[k];
    if (n >= o.niveaux.length - 1) return;
    var c = o.couts[n + 1];
    if (S.savoir < c) { refus(o.nom + ' : il faut ' + c + ' points de savoir, tu en as ' + S.savoir + '.'); return; }
    S.savoir -= c; S.niv[k] = n + 1; annonce(o.nom + ' : ' + o.dit(o.niveaux[n + 1]) + '.', 'gain'); touche();
  }

  /* ---------- Instruments : bascule ---------- */
  var ctxIns = {
    evt: function (e) { evt(e); }, sauve: function (g) { sauve(g); }, annonce: annonce, refus: refus,
    aller: function (id, Z) { montreInstrument(id); if (Z && accessible(Z)) choisit(Z, true); },
    get S() { return S; }, get style() { return style; }
  };
  function neuve(el) { var c = el.cloneNode(false); el.parentNode.replaceChild(c, el); return c; }
  function montreInstrument(id) {
    if (!insOuvert(id)) { refus('Cet instrument s’ouvre avec un chapitre plus loin dans le parcours.'); return; }
    if (insActif && insActif.demonte) insActif.demonte();
    insActif = null; S.instrument = id;
    var atome = id === 'atome';
    $('vue-atome').hidden = !atome; $('panneau-atome').hidden = !atome;
    var c = neuve($('vue-xp')), d = neuve($('panneau-xp'));
    c.hidden = atome; d.hidden = atome;
    if (!atome) { ctxIns.centre = c; ctxIns.droite = d; insActif = INS[id]; insActif.monte(ctxIns); }
    evt({ t: 'vue', id: id });
    rendInstruments(); sale.tout = true; sale.spectre = true; sauve();
  }
  function rendInstruments() {
    var c = chapActif();
    pose('instruments', LISTE_INS.map(function (x) {
      var ouvert = insOuvert(x.id), cible = c && !S.faits[c.id] && (c.instrument === x.id || (c.aussi || []).indexOf(x.id) >= 0);
      return '<button type="button" data-ins="' + x.id + '" aria-pressed="' + (S.instrument === x.id) + '"' + (ouvert ? '' : ' disabled') +
        (cible ? ' class="cible"' : '') + '>' + x.nom + '</button>';
    }).join(''));
  }

  /* ---------- Affichage : atome ---------- */
  function etatTexte() {
    var a = at(), N = P.total(a.occ), out = [];
    if (N === 0) return ['<span class="pastille">noyau nu</span>', 'clique une case pour capturer un électron'];
    var fond = P.estFondamental(a.occ, a.Z), v = voies();
    if (fond) out.push('<span class="pastille">état fondamental</span>');
    else if (!v.length) out.push('<span class="pastille vive">état métastable</span>');
    else out.push('<span class="pastille vive">état excité</span>');
    if (N === 1) {
      out.push('ion à un électron');
      var id = Object.keys(P.copie(a.occ))[0];
      if (!fond && v.length && id !== '2s') out.push('durée de vie réelle ' + duree(P.voiesH()[id].vie / Math.pow(a.Z, 4)));
      if (id === '2s') out.push(S.champ ? 'le champ le libère' : 'aucune transition permise sans champ');
    } else {
      var t = fond ? P.terme(a.occ) : null, c = P.celibataires(a.occ);
      if (t) out.push('terme ' + t);
      out.push(c === 0 ? 'aucun électron célibataire, diamagnétique' : c + (c > 1 ? ' électrons célibataires' : ' électron célibataire') + ', paramagnétique');
      if (!fond && v.length && v[0].mesureA) { var tot = 0; v.forEach(function (x) { tot += x.taux * ECH; }); out.push('durée de vie réelle ≈ ' + duree(1 / tot) + ' (NIST)'); }
      if (!fond && !v.length) out.push('aucune transition permise sans champ');
    }
    return out;
  }
  function rendAtome() {
    var a = at(), N = P.total(a.occ);
    $('symbole').textContent = P.espece(a.Z, N);
    $('symbole').classList.toggle('long', P.espece(a.Z, N).length > 3);
    $('atome-nom').textContent = (a.Z === 1 && P.isotope !== 'H' ? P.ISO[P.isotope].nom.replace(/^./, function (x) { return x.toUpperCase(); }) : P.EL[a.Z].nom) + ', Z = ' + a.Z + (N < a.Z ? ', ' + N + (N > 1 ? ' électrons' : ' électron') : '');
    $('atome-config').textContent = P.config(a.occ);
    pose('atome-etat', etatTexte().join(' '));
    var iso = $('isotopes'); iso.hidden = !(a.Z === 1 && isotopesOuverts());
    Array.prototype.forEach.call(iso.querySelectorAll('button'), function (b) { b.setAttribute('aria-pressed', b.dataset.iso === P.isotope); });
    var formes = {}, mod = N > 1 ? P.slater(a.Z, a.occ) : null, E = N > 1 ? P.energie(a.Z, a.occ, 'async') : null;
    for (var id in a.occ) {
      if (!(a.occ[id] > 0)) continue;
      if (N === 1) formes[id] = { exact: true, Z: a.Z };
      else if (E && E.lda && E.lda.q && E.lda.q[id]) formes[id] = { q: E.lda.q[id], cle: E.lda.cle };
      else { var G = mod.parSous[id]; formes[id] = { zeta: G.zeff / G.nstar, nstar: G.nstar }; }
    }
    nuage.etat(a.Z, a.occ, formes, sel);
  }
  var COUCHES = ['', 'K', 'L', 'M', 'N', 'O', 'P'];
  function rendTriangle() {
    var a = at(), occ = a.occ, N = P.total(occ), E0 = P.energie(a.Z, occ, 'async'), fond = P.fondZN(a.Z, N), html = '';
    for (var n = 1; n <= 6; n++) {
      html += '<div class="rangee"><div class="couche">' + COUCHES[n] + '<small>n=' + n + '</small></div>';
      for (var l = 0; l < n; l++) {
        var id = P.id(n, l), k = occ[id] || 0, cap = P.cap(id), cls = ['sous', 'l' + l], cout = '', off = false;
        if (!k) cls.push('vide');
        if (k > (fond[id] || 0)) cls.push('excitee');
        if (sel === id) cls.push('choisie');
        if (sel && sel !== id) {
          if (k < cap && peutRecevoir(id, N)) {
            var dE = P.energie(a.Z, avec(occ, sel, id), 'async').E - E0.E;
            if (isNaN(dE)) cout = '…';
            else if (dE > 1e-9) { cout = '↑ ' + eVc(dE); cls.push('cible'); }
            else if (Math.abs(dE) < 1e-9) { cout = '0 eV'; cls.push('cible'); }
            else { cout = 'retombe seul'; cls.push('descend'); }
          } else if (!k) off = true;
        } else if (k > 0) {
          cout = attente(P.energie(a.Z, avec(occ, id, null), 'async').E - E0.E, eVc);
        } else if (N < a.Z && peutRecevoir(id, N + 1)) {
          cout = '+' + attente(E0.E - P.energie(a.Z, avec(occ, null, id), 'async').E, eVc);
        } else off = true;
        var cases = P.hund(l, k).cases.map(function (c) { return '<span>' + (c.haut ? '↑' : '') + (c.bas ? '↓' : '') + '</span>'; }).join('');
        html += '<button type="button" class="' + cls.join(' ') + '" data-id="' + id + '"' + (off ? ' disabled' : '') +
          ' aria-label="Sous-couche ' + id + ', ' + k + ' électron' + (k > 1 ? 's' : '') + ' sur ' + cap + '">' +
          '<span class="nom">' + id + '<small>' + (P.rang(id) + 1) + '</small></span><span class="cases">' + cases + '</span><span class="cout">' + cout + '</span></button>';
      }
      html += '</div>';
    }
    var t = $('triangle'); pose(t, html); t.classList.toggle('hydro', N <= 1);
  }
  function rendGestes() {
    var a = at(), occ = a.occ, N = P.total(occ), E0 = P.energie(a.Z, occ, 'async'), html = '';
    if (sel) {
      html += '<p>Électron <b>' + sel + '</b> sélectionné. Clique une autre sous-couche pour l’y envoyer : le coût s’affiche sous chaque case.</p><div class="rang">';
      html += '<button type="button" class="bouton" data-geste="ioniser">Ioniser cet électron<small>coût ' + attente(P.energie(a.Z, avec(occ, sel, null), 'async').E - E0.E, eV) + '</small></button>';
      if (N < a.Z && occ[sel] < P.cap(sel) && peutRecevoir(sel, N + 1))
        html += '<button type="button" class="bouton discret" data-geste="ajouter">Ajouter un électron en ' + sel + '<small>libère ' + attente(E0.E - P.energie(a.Z, avec(occ, null, sel), 'async').E, eV) + '</small></button>';
      html += '<button type="button" class="bouton discret" data-geste="lacher">Désélectionner</button></div>';
    } else {
      html += '<p class="aide">Sous une case occupée : l’énergie qui retient un de ses électrons. Sous une case vide : l’énergie que libérerait une capture. Clique une case occupée pour sélectionner un électron.</p><div class="rang">';
      var pr = prochaine(occ), ex = externe(occ);
      if (N < a.Z && pr) html += '<button type="button" class="bouton" data-geste="capturer">Capturer un électron en ' + pr + '<small>libère ' + attente(E0.E - P.energie(a.Z, avec(occ, null, pr), 'async').E, eV) + '</small></button>';
      if (ex) html += '<button type="button" class="bouton discret" data-geste="externe">Ioniser l’électron ' + ex + '<small>coût ' + attente(P.energie(a.Z, avec(occ, ex, null), 'async').E - E0.E, eV) + '</small></button>';
      html += '</div>';
    }
    pose('gestes', html);
  }
  /* Ne remplace le contenu que s'il a changé : évite le clignotement, les clics perdus et les saisies effacées. */
  function pose(el, html) {
    if (typeof el === 'string') el = $(el);
    if (!el || el._html === html) return;
    var champ = el.querySelector('#pred-val'), val = champ ? champ.value : null, focus = champ && document.activeElement === champ;
    el.innerHTML = html; el._html = html;
    var n = el.querySelector('#pred-val');
    if (n && val !== null) { n.value = val; if (focus) n.focus(); }
  }
  function attente(x, f) { return isNaN(x) ? '…' : f(x); }
  function sigmaTexte(G) {
    var p = [];
    if (G.meme > 0) p.push(G.meme + ' × ' + fr(G.cMeme, 2));
    if (G.nm1 > 0) p.push(G.nm1 + ' × 0,85');
    if (G.interne > 0) p.push(G.interne + ' × 1');
    return p.length ? p.join(' + ') + ' = ' + fr(G.sigma, 2) : '0';
  }
  function tableSlater(mod, actif) {
    var t = '<div class="tab-cadre"><table><thead><tr><th>Groupe</th><th>e⁻</th><th>Écran σ</th><th>Z*</th><th>n*</th><th>ε par e⁻</th></tr></thead><tbody>';
    mod.groupes.forEach(function (G) {
      t += '<tr' + (actif && G.sous.indexOf(actif) >= 0 ? ' class="actif"' : '') + '><td>' + G.sous.join(' ') + '</td><td>' + G.k + '</td><td>' + sigmaTexte(G) +
        '</td><td>' + fr(G.zeff, 2) + '</td><td>' + fr(G.nstar, 1) + '</td><td>' + eV(G.eps) + '</td></tr>';
    });
    return t + '</tbody></table></div>';
  }
  function rendBilan() {
    var a = at(), occ = a.occ, N = P.total(occ), E = P.energie(a.Z, occ, 'async'), html = '<h3>Bilan d’énergie</h3>';
    var forceLDA = a.Z > P.ZSLATER;
    html += '<div class="choix large modeles" role="group" aria-label="Modèle de calcul"><button type="button" data-modele="slater" aria-pressed="' + (S.modele === 'slater' && !forceLDA) + '"' + (forceLDA ? ' disabled' : '') + '>Règles de Slater</button>' +
      '<button type="button" data-modele="lda" aria-pressed="' + (S.modele === 'lda' || forceLDA) + '">Calcul numérique (LDA)</button></div>';
    if (forceLDA) html += '<p class="note">Au-delà du calcium, les règles de Slater se trompent d’état fondamental : le calcul numérique est imposé.</p>';
    if (N === 0) html += '<p class="note">Noyau nu : aucune énergie électronique. Référence 0 eV, électron libre et immobile.</p>';
    else if (N === 1) {
      var q = P.nl(E.id);
      html += '<p>Énergie du nuage : <b>' + eV(E.E) + '</b> ' + src('exact') + '</p>' +
        '<p class="calcul">E = −Ry · Z² / n² = −' + fr(E.ry, 4) + ' × ' + a.Z + '² / ' + q.n + '² = <b>' + eV(E.E) + '</b></p>' +
        '<p class="note">Ry = ' + fr(E.ry, 4) + ' eV : 13,6057 eV corrigé de la masse du noyau' + (a.Z === 1 ? ' (' + P.ISO[P.isotope].nom + ', M = ' + fr(P.ISO[P.isotope].M, 2) + ' mₑ)' : '') + '.</p>';
    } else if (E.attente) {
      html += '<p>Énergie du nuage : <b>calcul en cours…</b> ' + src('lda') + '</p><p class="note">L’équation de Schrödinger est résolue numériquement pour chaque électron, puis le potentiel est recalculé jusqu’à la cohérence.</p>';
    } else {
      html += '<p>Énergie du nuage : <b>' + eV(E.E) + '</b> ' + src(E.src) + '</p>';
      if (E.src === 'mesure') {
        var v = E.valence;
        html += '<p class="calcul">cœur (' + (E.coeur.orb ? 'calcul LDA' : 'Slater') + ') ' + eV(E.coeur.E) + ' + électron ' + v.id + ' (mesuré) <b>−' + eV(v.liaison) + '</b></p>';
        if (!E.coeur.orb) html += tableSlater(E.coeur, sel);
      } else if (E.src === 'lda') {
        html += '<div class="tab-cadre"><table><thead><tr><th>Orbitale</th><th>e⁻</th><th>Énergie propre ε</th><th>⟨r⟩</th></tr></thead><tbody>' +
          P.SOUS.filter(function (id) { return occ[id] > 0; }).map(function (id) {
            var o = E.lda.orb[id];
            return '<tr' + (sel === id ? ' class="actif"' : '') + '><td>' + id + '</td><td>' + occ[id] + '</td><td>' + eV(o.eps) + '</td><td>' + fr(o.rMoy * P.A0_PM, 0) + ' pm</td></tr>';
          }).join('') + '</tbody></table></div>' +
          '<p class="note">Chaque électron se déplace dans le potentiel moyen du noyau et des autres électrons (Kohn et Sham, 1965). L’énergie totale n’est pas la somme des ε.</p>';
      } else {
        if (E.ldaEchec) html += '<p class="note">Le calcul numérique ne converge pas pour cet état (orbitale non liée) : affichage par les règles de Slater.</p>';
        html += '<p class="calcul">E = Σ ε, avec ε = −' + fr(E.modele.ry, 4) + ' × (Z*/n*)² et Z* = ' + a.Z + ' − σ</p>' + tableSlater(E.modele, sel);
      }
      if (sel && E.modele && E.modele.parSous[sel] && E.src === 'slater') {
        var Gs = E.modele.parSous[sel];
        html += '<p class="note">Rayon de Slater de ' + sel + ' : n*² · a₀ / Z* = ' + fr(Gs.rayon * P.A0_PM, 0) + ' pm.</p>';
      }
    }
    if (N > 1 && N === a.Z && P.estFondamental(occ, a.Z)) html += comparaisonEI(a.Z);
    if (dernier) {
      html += '<p><b>' + h(dernier.titre) + '</b> ' + src(dernier.src) + '</p><p class="calcul">E après − E avant = ' + eV(dernier.apres) + ' − (' + eV(dernier.avant) + ') = <b>' +
        (dernier.apres - dernier.avant > 0 ? '+' : '') + eV(dernier.apres - dernier.avant) + '</b></p>';
      if (dernier.mesure) html += '<p class="note">Mesure NIST de la première ionisation : ' + eV(dernier.mesure) + '.</p>';
      if (dernier.texte) html += '<p class="note">' + h(dernier.texte) + '</p>';
    }
    pose('bilan', html);
  }
  /* Première ionisation selon chaque modèle, côte à côte avec la mesure. */
  function comparaisonEI(Z) {
    var f0 = P.fondZN(Z, Z), f1 = P.fondZN(Z, Z - 1), mes = P.EL[Z].ei, lignes = [];
    var sl = (Z - 1 === 1 ? P.energie(Z, f1).E : P.slater(Z, f1).E) - P.slater(Z, f0).E;
    lignes.push(['Règles de Slater', sl, 'slater']);
    if (window.LDA) {
      var r0 = P.ldaRes[window.LDA.cle(Z, f0)], r1 = Z - 1 === 1 ? { E: P.energie(Z, f1).E, ok: true } : P.ldaRes[window.LDA.cle(Z, f1)];
      if (!r0) P.ldaDemande(Z, f0); if (!r1) P.ldaDemande(Z, f1);
      lignes.push(['Calcul numérique (LDA)', r0 && r1 && r0.ok && r1.ok ? r1.E - r0.E : NaN, 'lda']);
    }
    var v = P.valenceMesuree(Z, f0); if (v) lignes.push(['Niveaux mesurés (alcalin)', v.liaison, 'mesure']);
    return '<h3>Première ionisation : modèles et mesure</h3><div class="tab-cadre"><table><thead><tr><th>Méthode</th><th>Énergie</th><th>Écart</th></tr></thead><tbody>' +
      lignes.map(function (l) { return '<tr><td>' + l[0] + ' ' + src(l[2]) + '</td><td>' + attente(l[1], eV) + '</td><td>' + (isNaN(l[1]) ? '…' : (l[1] > mes ? '+' : '−') + fr(Math.abs(l[1] / mes - 1) * 100, 1) + ' %') + '</td></tr>'; }).join('') +
      '<tr><td>Mesure NIST ' + src('mesure') + '</td><td>' + eV(mes) + '</td><td></td></tr></tbody></table></div>';
  }

  /* ---------- Jauges, spectre ---------- */
  function rendJauges() {
    var p = enPartie();
    $('val-energie').textContent = p ? eV(S.energie) : 'illimitée';
    $('barre-energie').style.width = (p ? Math.min(100, 100 * S.energie / capacite()) : 100) + '%';
    $('note-energie').textContent = p ? 'sur ' + eV(capacite()) + ', +' + AM.gen.dit(AM.gen.niveaux[S.niv.gen]) + ', collecte ' + AM.col.dit(AM.col.niveaux[S.niv.col]) : 'mode libre : tous les instruments, sans budget';
    $('val-savoir').textContent = p ? S.savoir : '—';
  }
  function fantomes(Z) {
    var out = [], ry = P.ryM(Z) * Z * Z, suf = Z === 1 ? suffixe() : '';
    for (var nb = 1; nb <= 5; nb++) for (var nh = nb + 1; nh <= 6; nh++) {
      var k = 'H:' + Z + ':' + nh + '-' + nb + suf;
      if (!S.raies[k] && !vues[k]) out.push(P.nmVide(ry * (1 / (nb * nb) - 1 / (nh * nh))));
    }
    return out;
  }
  function rendSpectre() {
    var liste = []; for (var k in spectreS) liste.push(spectreS[k]);
    var zoom = null;
    if (S.loupe) {
      var ref = journal.filter(function (j) { return !j.horsModele && j.nm > 200 && j.nm < 1000; })[0];
      var c = ref ? ref.nm : 656.28;
      zoom = { centre: c, demi: 1.2 };
      /* en loupe, on montre aussi les raies déjà découvertes de l'hydrogène et de ses isotopes */
      ['H', 'D', 'T'].forEach(function (iso) {
        for (var nh = 3; nh <= 6; nh++) {
          var cle = 'H:1:' + nh + '-2' + (iso === 'H' ? '' : ':' + iso);
          if (!S.raies[cle] && !vues[cle]) continue;
          var e = P.ryM(1, iso) * (0.25 - 1 / (nh * nh));
          liste.push({ nm: P.nmVide(e), couleur: P.couleur(P.nmVide(e)), sur: true, nom: (iso === 'H' ? 'H' : iso) + P.GREC[nh - 2] });
        }
      });
    }
    $('spectre-note').textContent = S.loupe ? 'loupe autour de ' + nmTxt(zoom.centre) : 'visible, de 380 à 750 nm';
    $('loupe').setAttribute('aria-pressed', !!S.loupe);
    R.spectre($('spec-vis'), $('spec-pan'), liste, S.loupe ? [] : fantomes(at().Z), style, zoom);
    var j = $('journal');
    if (!journal.length) { j.innerHTML = '<li class="vide">Aucun photon pour l’instant. Les pointillés marquent les raies de l’ion à un électron qui restent à observer.</li>'; return; }
    j.innerHTML = journal.map(function (ph) {
      if (ph.horsModele) return '<li><i></i><b>?</b><span>' + h(ph.nom) + ', énergie non décrite par le modèle</span></li>';
      var extra = ph.comp ? ', doublet ' + ph.comp.map(function (x) { return fr(x, 2); }).join(' et ') + ' nm' : '';
      return '<li><i style="background:' + ph.couleur + '"></i><b>' + nmTxt(ph.nm) + '</b><span>' + h(ph.nom) + ', ' + eV(ph.eV) +
        (ph.bande !== 'visible' ? ', ' + ({ X: 'rayons X', UV: 'ultraviolet', IR: 'infrarouge' })[ph.bande] : '') + extra + ' ' + src(ph.src) + '</span></li>';
    }).join('');
  }

  /* ---------- Carnet : chapitre, fiches, frise ---------- */
  function rendChapitre() {
    var i = Math.min(chapVu, S.chap), c = CH[i], k = S.etapes[c.id] || 0, fini = !!S.faits[c.id], html = '';
    html += '<div class="chap-nav"><label for="chap-choix">Chapitre</label><select id="chap-choix">' + CH.map(function (x, j) {
      return '<option value="' + j + '"' + (j === i ? ' selected' : '') + (j > S.chap ? ' disabled' : '') + '>' + (j + 1) + '. ' + h(x.titre) + (S.faits[x.id] ? ' ✓' : '') + '</option>';
    }).join('') + '</select></div>';
    html += '<p class="chap-date">' + h(c.date) + ' · ' + h(c.qui) + '</p><h2 class="chap-titre">' + h(c.titre) + '</h2>';
    html += '<p class="chap-intro">' + h(c.intro) + '</p><p class="chap-question">' + h(c.question) + '</p>';
    if (c.instrument !== S.instrument) html += '<button type="button" class="bouton discret" data-ouvrir="' + c.instrument + '">Ouvrir l’instrument ' + h(LISTE_INS.filter(function (x) { return x.id === c.instrument; })[0].nom) + '</button>';
    html += '<ol class="etapes">';
    c.etapes.forEach(function (et, j) {
      var etat = j < k ? 'faite' : j === k && !fini ? 'active' : 'avenir';
      html += '<li class="etape ' + etat + ' ' + et.k + '"><span class="etape-type">' + (et.k === 'predire' ? 'Prédire' : 'Expérience') + '</span>';
      if (etat === 'avenir') { html += '<p class="cache">À venir</p></li>'; return; }
      html += '<p>' + h(et.texte) + '</p>';
      if (et.k === 'predire') {
        var pr = S.pred[et.id];
        if (pr) {
          var vraiTxt = et.type === 'choix' ? et.options[et.bon] : fr(pr.vrai, pr.vrai % 1 === 0 ? 0 : (Math.abs(pr.vrai) >= 100 ? 1 : 2)) + ' ' + et.unite;
          var repTxt = et.type === 'choix' ? et.options[pr.rep] : fr(pr.rep, 2).replace(/,?0+$/, '') + ' ' + et.unite;
          html += '<p class="verdict ' + (pr.ok ? 'bon' : 'rate') + '">Ta réponse : ' + h(repTxt) + '. Valeur : ' + h(vraiTxt) + (pr.ecart !== null ? ' (écart ' + fr(pr.ecart * 100, 1) + ' %)' : '') + '.</p>';
          if (et.apres) html += '<p class="note">' + h(et.apres) + '</p>';
        } else if (etat === 'active') {
          if (et.type === 'choix') html += '<div class="rang">' + et.options.map(function (o, n) { return '<button type="button" class="bouton discret" data-rep="' + n + '">' + h(o) + '</button>'; }).join('') + '</div>';
          else html += '<form class="prediction" id="pred-form"><label for="pred-val" class="visuel-cache">Ta prédiction</label><input id="pred-val" type="text" inputmode="decimal" autocomplete="off" placeholder="ta valeur"><span>' + h(et.unite) + '</span><button type="submit" class="bouton">Valider ma prédiction</button></form>';
        }
      }
      html += '</li>';
    });
    html += '</ol>';
    if (fini) {
      html += '<div class="modele-bloc"><h3>Le modèle</h3><p>' + h(c.modele) + '</p><h3>Sa limite</h3><p>' + h(c.limite) + '</p></div>';
      if (i === S.chap && i < CH.length - 1) html += '<button type="button" class="bouton" id="chap-suivant">Chapitre suivant : ' + h(CH[i + 1].titre) + '</button>';
      else if (i === CH.length - 1) html += '<p class="note">Dernier chapitre de cette version. Le carnet rassemble tout ce que tu as découvert.</p>';
    }
    pose('feuille-chapitre', html);
  }
  function texteFiche(c) {
    return '## ' + c.titre + ' (' + c.date + ', ' + c.qui + ')\n\n' + c.fiche.enonce + '\n\nFormule : ' + c.fiche.formule + '\n\nModèle : ' + c.modele + '\n\nLimite : ' + c.limite + '\n\nSources : ' +
      c.fiche.sources.map(function (s) { var x = D.SRC[s]; return x ? x[0] + ' <' + x[1] + '>' : ''; }).join(' ; ') + '\n';
  }
  function rendCarnet() {
    var faits = CH.filter(function (c) { return S.faits[c.id]; }), html = '';
    html += '<p class="intro">' + faits.length + (faits.length > 1 ? ' fiches' : ' fiche') + ' sur ' + CH.length + '. Chaque chapitre terminé ajoute la sienne.</p>';
    if (faits.length) html += '<div class="rang"><button type="button" class="bouton discret" id="carnet-dl" hidden>Télécharger le carnet</button><button type="button" class="bouton discret" id="carnet-copie">Copier le carnet</button></div>';
    faits.forEach(function (c) {
      html += '<article class="fiche-carnet"><p class="chap-date">' + h(c.date) + ' · ' + h(c.qui) + '</p><h4>' + h(c.titre) + '</h4><p>' + h(c.fiche.enonce) + '</p>' +
        '<p class="calcul">' + h(c.fiche.formule) + '</p><p class="sources-fiche">' + c.fiche.sources.map(O.lien).join(' · ') + '</p></article>';
    });
    if (!faits.length) html += '<p class="note">Aucune fiche pour l’instant. Termine le premier chapitre pour commencer ton carnet.</p>';
    pose('feuille-carnet', html);
    var bdl = $('carnet-dl'); if (bdl) bdl.hidden = !downloads;
  }
  function texteCarnet() {
    return '# Carnet de découvertes — Nuage\n\n' + CH.filter(function (c) { return S.faits[c.id]; }).map(texteFiche).join('\n');
  }
  function rendFrise() {
    var liste = CH.map(function (c, i) { return { c: c, i: i }; }).sort(function (a, b) { return parseInt(a.c.date, 10) - parseInt(b.c.date, 10) || a.c.annee - b.c.annee; });
    pose('feuille-frise', '<p class="intro">Les chapitres du parcours, rangés par date. Les découvertes faites sont marquées.</p><ol class="frise">' + liste.map(function (x) {
      var fait = S.faits[x.c.id], ouvert = x.i <= S.chap;
      return '<li class="' + (fait ? 'fait' : ouvert ? 'ouvert' : '') + '"><span class="an">' + h(x.c.date) + '</span><span><b>' + h(x.c.titre) + '</b><br>' + h(x.c.qui) + '</span></li>';
    }).join('') + '</ol>');
  }
  function rendAtelier() {
    var html = enPartie() ? '<p class="intro">Les améliorations se paient en points de savoir : tu en as ' + S.savoir + '.</p>' : '<p class="intro">En mode libre, l’énergie est illimitée : l’atelier ne sert qu’à la partie.</p>';
    ['bat', 'gen', 'col'].forEach(function (k) {
      var o = AM[k], n = S.niv[k], max = n >= o.niveaux.length - 1;
      html += '<div class="outil"><h4>' + o.nom + '</h4><p>' + o.texte + '</p><p class="valeur">' + o.dit(o.niveaux[n]) + (max ? '' : ' → ' + o.dit(o.niveaux[n + 1])) + '</p>' +
        '<button type="button" class="bouton" data-outil="' + k + '"' + (max || !enPartie() || S.savoir < o.couts[n + 1] ? ' disabled' : '') + '>' + (max ? 'Niveau maximal' : 'Améliorer<small>' + o.couts[n + 1] + ' savoir</small>') + '</button></div>';
    });
    pose('feuille-atelier', html);
  }
  function rendElements() {
    var a = at(), html = '<div class="tableau">', Z, pos = {};
    pos[1] = 0; pos[2] = 7; for (Z = 3; Z <= 10; Z++) pos[Z] = 8 + Z - 3; for (Z = 11; Z <= 18; Z++) pos[Z] = 16 + Z - 11; pos[19] = 24; pos[20] = 25;
    for (Z = 31; Z <= 36; Z++) pos[Z] = 26 + Z - 31;
    for (Z = 21; Z <= 30; Z++) pos[Z] = 32 + Z - 21;
    var grille = []; for (Z = 1; Z <= 36; Z++) grille[pos[Z]] = Z;
    for (var i = 0; i < 42; i++) {
      if (i === 32) html += '</div><p class="intro petit-titre">Bloc d, entre le calcium et le gallium</p><div class="tableau d">';
      Z = grille[i];
      if (!Z) { html += '<span class="vide"></span>'; continue; }
      var ouvert = accessible(Z), achat = enPartie() && !ouvert && Z === S.debloque + 1;
      html += '<button type="button" data-z="' + Z + '" class="' + (Z === a.Z ? 'actuel' : ouvert ? '' : achat ? 'achat' : 'ferme') + '" aria-label="' + P.EL[Z].nom + (achat ? ', à débloquer pour ' + prixElement(Z) + ' points de savoir' : '') + '"><b>' + P.EL[Z].s + '</b><small>' + (achat ? prixElement(Z) + ' pts' : Z) + '</small></button>';
    }
    html += '</div>';
    if (enPartie() && S.debloque < P.ZMAX) html += '<p class="intro">Élément suivant : ' + P.EL[S.debloque + 1].nom.toLowerCase() + ', ' + prixElement(S.debloque + 1) + ' points de savoir. Les chapitres prêtent aussi les éléments dont ils ont besoin.</p>';
    var e = P.EL[a.Z], f = P.fondZN(a.Z, a.Z);
    var sl = a.Z > 1 ? P.slater(a.Z, f) : null, eiS = a.Z > 2 ? P.slater(a.Z, P.fondamental(a.Z - 1)).E - sl.E : null, eiL = D.EI_LDA[a.Z];
    function ecart(x) { return ' (' + (x > e.ei ? '+' : '−') + fr(Math.abs(x / e.ei - 1) * 100, 0) + ' %)'; }
    html += '<h3>' + e.nom + '</h3><dl class="fiche">' +
      '<dt>Numéro atomique</dt><dd>' + a.Z + '</dd><dt>État fondamental</dt><dd>' + P.config(f) + '</dd><dt>Terme (NIST)</dt><dd>' + e.terme + '</dd>' +
      '<dt>1ʳᵉ ionisation mesurée</dt><dd>' + eV(e.ei) + '</dd>' +
      (a.Z === 1 ? '<dt>calcul exact</dt><dd>' + eV(P.ryM(1)) + '</dd>' : '') +
      (eiS !== null && a.Z <= 20 ? '<dt>selon Slater</dt><dd>' + eV(eiS) + ecart(eiS) + '</dd>' : '') +
      (a.Z > 1 ? '<dt>selon le calcul LDA</dt><dd>' + eV(eiL) + ecart(eiL) + '</dd>' : '') +
      '</dl><p class="intro">Changer d’élément remet un atome neutre dans le piège.</p>';
    pose('feuille-elements', html);
  }
  function rendRaies() {
    var a = at(), Z = a.Z, ry = P.ryM(Z) * Z * Z, n = 0, html = '', suf = Z === 1 ? suffixe() : '';
    var t = '<table class="series"><thead><tr><th>vers n</th>';
    for (var nh = 2; nh <= 6; nh++) t += '<th>de ' + nh + '</th>';
    t += '</tr></thead><tbody>';
    for (var nb = 1; nb <= 5; nb++) {
      t += '<tr><th>' + nb + ' ' + P.SERIES[nb] + '</th>';
      for (nh = 2; nh <= 6; nh++) {
        if (nh <= nb) { t += '<td></td>'; continue; }
        var cle = 'H:' + Z + ':' + nh + '-' + nb + suf, e = ry * (1 / (nb * nb) - 1 / (nh * nh)), vu = S.raies[cle] || vues[cle];
        if (vu) { n++; var af = P.nmAffiche(e); t += '<td class="vue"><i style="background:' + P.couleur(P.nmVide(e)) + '"></i>' + nmTxt(af.nm) + '</td>'; }
        else t += '<td>à voir</td>';
      }
      t += '</tr>';
    }
    t += '</tbody></table>';
    html += '<h3>' + P.espece(Z, 1) + ', un seul électron</h3><p class="intro">' + n + ' raies observées sur 15. ' + (Z > 1 ? 'Il faut d’abord ne laisser qu’un électron à l’atome. ' : '') + 'Longueurs d’onde dans l’air au-delà de 200 nm, dans le vide en deçà.</p>' + t;
    if (P.ALC[Z]) {
      var liste = [], k;
      for (k in S.raies) if (k.indexOf('M:' + Z + ':') === 0) liste.push(k);
      for (k in vues) if (k.indexOf('M:' + Z + ':') === 0 && liste.indexOf(k) < 0) liste.push(k);
      html += '<h3>' + P.EL[Z].s + ' neutre, électron de valence</h3>';
      if (!liste.length) html += '<p class="intro">Aucune raie mesurée observée. Excite l’électron de valence vers une sous-couche étiquetée « mesuré ».</p>';
      else html += '<ul class="liste-raies">' + liste.map(function (cle) {
        var p = cle.split(':'), q = p[2].split('-'), A = P.ALC[Z], o1 = P.copie(A.coeur), o2 = P.copie(A.coeur); o1[q[0]] = 1; o2[q[1]] = 1;
        var dE = P.energie(Z, o1).E - P.energie(Z, o2).E, af = P.nmAffiche(dE);
        return '<li><i class="pastille-couleur" style="background:' + P.couleur(P.nmVide(dE)) + '"></i>' + P.EL[Z].s + ' ' + q[0] + ' → ' + q[1] + ' : ' + nmTxt(af.nm) + ', ' + eV(dE) + '</li>';
      }).join('') + '</ul>';
    }
    var tot = Object.keys(S.raies).length;
    html += '<p class="intro">Collection : ' + tot + (tot > 1 ? ' raies' : ' raie') + ', tous éléments et isotopes confondus. Chaque raie nouvelle rapporte 2 points de savoir.</p>';
    pose('feuille-raies', html);
  }
  function rendSources() {
    var el = $('sources-auto'); if (!el || el.dataset.fait) return;
    el.dataset.fait = '1';
    el.innerHTML = '<h3>Sources des chapitres et des instruments</h3><ul class="sources">' + Object.keys(D.SRC).map(function (k) { return '<li>' + O.lien(k) + '</li>'; }).join('') + '</ul>';
  }
  function rendCarnetOnglet() {
    if (onglet === 'chapitre') rendChapitre(); else if (onglet === 'carnet') rendCarnet(); else if (onglet === 'frise') rendFrise();
    else if (onglet === 'atelier') rendAtelier(); else if (onglet === 'elements') rendElements(); else if (onglet === 'raies') rendRaies();
    else if (onglet === 'modele') rendSources();
  }
  function rendReglages() {
    $('mode-partie').setAttribute('aria-pressed', enPartie()); $('mode-libre').setAttribute('aria-pressed', !enPartie());
    Array.prototype.forEach.call(document.querySelectorAll('[data-vitesse]'), function (b) { b.setAttribute('aria-pressed', +b.dataset.vitesse === S.vitesse); });
    $('champ').setAttribute('aria-pressed', !!S.champ);
  }
  function rendTout() {
    if (S.instrument === 'atome') { rendAtome(); rendTriangle(); rendGestes(); rendBilan(); }
    rendJauges(); rendCarnetOnglet(); rendReglages(); rendInstruments();
  }

  /* ---------- Événements ---------- */
  var downloads = null;
  function ecoute() {
    $('triangle').addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-id]'); if (!b || b.disabled) return;
      var id = b.dataset.id, a = at(), k = a.occ[id] || 0;
      if (sel === null) { if (k > 0) { sel = id; evt({ t: 'sel', Z: a.Z, id: id }); touche(); } else capture(id); }
      else if (sel === id) { sel = null; touche(); }
      else deplace(sel, id);
    });
    $('gestes').addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-geste]'); if (!b) return;
      var g = b.dataset.geste, a = at();
      if (g === 'ioniser') ionise(sel);
      else if (g === 'ajouter') capture(sel);
      else if (g === 'lacher') { sel = null; touche(); }
      else if (g === 'capturer') capture(prochaine(a.occ));
      else if (g === 'externe') ionise(externe(a.occ));
    });
    $('isotopes').addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-iso]'); if (!b) return;
      P.isotope = S.isotope = b.dataset.iso; journal = []; spectreS = {}; dernier = null;
      evt({ t: 'iso', iso: P.isotope }); touche();
    });
    $('loupe').addEventListener('click', function () { S.loupe = !S.loupe; if (S.loupe) evt({ t: 'loupe' }); touche(); });
    $('bilan').addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-modele]'); if (!b || b.disabled) return;
      S.modele = P.modele = b.dataset.modele; dernier = null; journal = []; spectreS = {};
      evt({ t: 'modele', modele: S.modele }); touche();
    });
    $('instruments').addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-ins]'); if (!b || b.disabled) return;
      montreInstrument(b.dataset.ins);
    });
    document.querySelector('.onglets').addEventListener('click', function (ev) {
      var b = ev.target.closest('button[data-onglet]'); if (!b) return;
      onglet = b.dataset.onglet;
      Array.prototype.forEach.call(document.querySelectorAll('.onglets button'), function (x) { x.setAttribute('aria-selected', x === b); });
      ['chapitre', 'carnet', 'frise', 'atelier', 'elements', 'raies', 'modele'].forEach(function (o) { $('feuille-' + o).hidden = o !== onglet; });
      rendCarnetOnglet();
    });
    var carnet = document.querySelector('.carnet');
    carnet.addEventListener('click', function (ev) {
      var b = ev.target.closest('button'); if (!b) return;
      if (b.dataset.z) choisit(+b.dataset.z);
      else if (b.dataset.outil) ameliore(b.dataset.outil);
      else if (b.dataset.ouvrir) montreInstrument(b.dataset.ouvrir);
      else if (b.dataset.rep !== undefined) predire(+b.dataset.rep);
      else if (b.id === 'chap-suivant') chapitreSuivant();
      else if (b.id === 'carnet-copie') {
        try { navigator.clipboard.writeText(texteCarnet()).then(function () { annonce('Carnet copié.'); }, function () { refus('La copie a été refusée par le navigateur.'); }); }
        catch (e) { refus('La copie a été refusée par le navigateur.'); }
      } else if (b.id === 'carnet-dl' && downloads) {
        downloads.save({ filename: 'carnet-nuage.md', data: texteCarnet() }).then(function () { annonce('Carnet téléchargé.'); }, function () { refus('Le téléchargement n’a pas eu lieu.'); });
      }
    });
    carnet.addEventListener('change', function (ev) {
      if (ev.target.id === 'chap-choix') { chapVu = +ev.target.value; rendChapitre(); }
    });
    carnet.addEventListener('submit', function (ev) {
      if (ev.target.id !== 'pred-form') return;
      ev.preventDefault();
      var v = parseFloat(String($('pred-val').value).replace(/\s/g, '').replace(',', '.'));
      if (!isFinite(v)) { refus('Écris un nombre, par exemple 486 ou 0,18.'); return; }
      predire(v);
    });
    $('mode-partie').addEventListener('click', function () { change('partie'); });
    $('mode-libre').addEventListener('click', function () { change('libre'); });
    function change(m) {
      if (S.mode === m) return; S.mode = m; sel = null; dernier = null; journal = []; spectreS = {};
      if (!insOuvert(S.instrument)) montreInstrument('atome'); else rendInstruments();
      touche();
    }
    /* adresse venue d'une autre page du site : #Z=26 ouvre le fer en mode libre (ta partie n'est pas touchée) */
    function suisAdresse() {
      var m = /^#Z=(\d{1,2})$/.exec(location.hash); if (!m) return;
      var Z = +m[1]; if (!(Z >= 1 && Z <= P.ZMAX)) return;
      change('libre'); choisit(Z, true); montreInstrument('atome');
      try { history.replaceState(null, '', location.pathname + location.search); } catch (e) { /* adresse laissée telle quelle */ }
    }
    window.addEventListener('hashchange', suisAdresse);
    setTimeout(suisAdresse, 0);
    Array.prototype.forEach.call(document.querySelectorAll('[data-vitesse]'), function (b) {
      b.addEventListener('click', function () { S.vitesse = +b.dataset.vitesse; rendReglages(); sauve(); });
    });
    $('champ').addEventListener('click', function () { S.champ = !S.champ; touche(); });
    window.addEventListener('resize', function () { sale.spectre = true; if (insActif && insActif.rafraichir) insActif.rafraichir(); });
  }

  /* ---------- Boucle ---------- */
  var avant = 0, cumul = 0;
  function boucle(t) {
    var dt = Math.min(0.1, (t - avant) / 1000 || 0); avant = t;
    if (enPartie()) S.energie = Math.min(capacite(), S.energie + AM.gen.niveaux[S.niv.gen] * dt);
    relaxe(dt * S.vitesse);
    if (sale.tout) { sale.tout = false; sale.atome = false; rendTout(); }
    else if (sale.atome) { sale.atome = false; if (S.instrument === 'atome') { rendAtome(); rendTriangle(); rendGestes(); rendBilan(); } }
    if (S.instrument === 'atome') {
      if (sale.spectre) { sale.spectre = false; rendSpectre(); }
      nuage.image(dt, style);
    } else if (insActif) insActif.image(dt);
    cumul += dt; if (cumul > 0.2) { cumul = 0; rendJauges(); }
    requestAnimationFrame(boucle);
  }
  function demarre(repris) {
    var o = valide(repris && repris.v ? repris : null);
    if (!o) { try { o = valide(JSON.parse(localStorage.getItem(CLE))); } catch (e) { o = null; } }
    if (o) S = o;
    P.isotope = S.isotope; P.modele = S.modele; chapVu = S.chap;
    var reveil = null;
    P.surLDA = function () { if (reveil) return; reveil = setTimeout(function () { reveil = null; sale.atome = true; cacheV.cle = ''; }, 150); };
    style = O.style();
    nuage = new R.Nuage($('nuage'));
    P.voiesH();
    ecoute(); brancheDistant(); demarreChap();
    var c = window.claude;
    if (c && typeof c.use === 'function') c.use('downloads').then(function (d) { downloads = d; if (onglet === 'carnet') rendCarnet(); }, function () {});
    else if (window.self === window.top) downloads = { save: function (o) {   // sur un site web (page hors cadre) : téléchargement du navigateur
      var l = document.createElement('a'); l.href = URL.createObjectURL(new Blob([o.data], { type: 'text/markdown;charset=utf-8' })); l.download = o.filename;
      document.body.appendChild(l); l.click(); setTimeout(function () { URL.revokeObjectURL(l.href); l.remove(); }, 4000); return Promise.resolve(); } };
    montreInstrument(insOuvert(S.instrument) ? S.instrument : 'atome');
    setInterval(function () { sauve(); }, 20000);
    requestAnimationFrame(function (t) { avant = t; boucle(t); });
  }
  var chaud = window.claude && window.claude.hot;
  if (chaud && typeof chaud.snapshot === 'function') { try { chaud.snapshot(function () { return JSON.parse(JSON.stringify(S)); }); } catch (e) { /* sans importance */ } }
  if (chaud && typeof chaud.ready === 'function') chaud.ready(demarre); else demarre((chaud && chaud.data) || {});

  window.__nuage = { evt: evt, etat: function () { return S; }, capture: capture, ionise: ionise, deplace: deplace, choisit: choisit, predire: predire, montre: montreInstrument, suivant: chapitreSuivant };
})();
