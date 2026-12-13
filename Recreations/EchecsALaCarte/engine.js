/* Échecs à la carte — règles, deck et IA. Aucune dépendance, testable sous Node. */
(function (root) {
  'use strict';
  const VAL = { P: 100, N: 320, B: 330, R: 500, Q: 900, K: 20000 };
  const DECK = ['P', 'P', 'P', 'P', 'P', 'P', 'P', 'P', 'N', 'N', 'B', 'B', 'R', 'R', 'Q', 'K', 'JOK', 'JOK', 'SHD', 'REN', 'STR'];
  const PIECES = 'PNBRQK';
  const COST = { P: 1, N: 3, B: 3, R: 4, Q: 7, K: 3, JOK: 5, SHD: 3, REN: 4, STR: 3, GEL: 5, TRP: 4, SWP: 4, CHG: 4 };   // points pour composer un deck
  let NOVICE_BLIND = 0.3, ROOKIE_BLIND = 0.15, JUNIOR_BLIND = 0.1, EASY_BLIND = 0, MEDIUM_BLIND = 0.09, STRONG_BLIND = 0.07;   // part de coups joués au hasard, réglée par simulation   // part d'ordres donnés au hasard, réglée par simulation
  let HAND_START = 7, HAND_MAX = 8;        // réglé par simulation : moins de mains à sec qu'avec 5 et 7
  const WIN = 1e6, NO = [];
  const TRAP_EVERY = 6, TRAP_WARN = 4, HOLE_LIFE = 8;   // trappes : une fissure tous les 6 coups, ouverture 4 coups plus tard, trou ouvert 8 coups
  const other = c => (c === 'w' ? 'b' : 'w');

  function shuffle(a, rnd) {
    for (let i = a.length - 1; i > 0; i--) {
      const j = Math.floor(rnd() * (i + 1));
      const t = a[i]; a[i] = a[j]; a[j] = t;
    }
    return a;
  }

  /* autoTraps : des fissures apparaissent d'elles-mêmes au fil de la partie (oui par défaut). Un trou est noté '##' sur l'échiquier. */
  function newPub(autoTraps) {
    const back = ['R', 'N', 'B', 'Q', 'K', 'B', 'N', 'R'];
    const board = new Array(64).fill('');
    for (let f = 0; f < 8; f++) {
      board[f] = 'b' + back[f]; board[8 + f] = 'bP';
      board[48 + f] = 'wP'; board[56 + f] = 'w' + back[f];
    }
    return {
      board, rights: { wK: true, wQ: true, bK: true, bQ: true }, ep: -1, turn: 'w',
      shield: { w: -1, b: -1 }, frozen: { w: -1, b: -1 }, captured: { w: [], b: [] }, half: 0, n: 0, v: 0, winner: '', last: null,
      auto: autoTraps !== false, traps: [], holes: [], falls: [], fallV: -1
    };
  }

  /* order : ordre de deck imposé ; list : composition du deck (classique par défaut), mélangée. */
  function newPriv(rnd, order, list) {
    const deck = order ? order.slice() : shuffle((list || DECK).slice(), rnd);
    return { deck, hand: deck.splice(0, HAND_START), discard: [], drawnN: -1 };
  }

  function draw(priv, k, rnd) {
    for (let i = 0; i < k; i++) {
      if (!priv.deck.length) {
        if (!priv.discard.length) return;
        priv.deck = shuffle(priv.discard, rnd); priv.discard = [];
      }
      priv.hand.push(priv.deck.pop());
    }
  }

  /* Pioche de début de tour : une seule fois par tour (pub.n), 7 cartes max. */
  function ensureDrawn(pub, priv, rnd) {
    if (priv.drawnN === pub.n) return false;
    priv.drawnN = pub.n;
    if (priv.hand.length < HAND_MAX) draw(priv, 1, rnd);
    return true;
  }

  const KN = [[-2, -1], [-2, 1], [-1, -2], [-1, 2], [1, -2], [1, 2], [2, -1], [2, 1]];
  const DIAG = [[-1, -1], [-1, 1], [1, -1], [1, 1]];
  const ORTH = [[-1, 0], [1, 0], [0, -1], [0, 1]];
  const ALL8 = DIAG.concat(ORTH);

  /* Coups pseudo-légaux : pas de notion d'échec, le roi peut être pris.
     Une pièce sous Bouclier ne peut pas être capturée. */
  function genMoves(s, c, type) {
    const b = s.board, out = [], opp = other(c), sh = s.shield[opp], fz = s.frozen ? s.frozen[c] : -1;   // fz : pièce gelée, immobile ce tour
    for (let i = 0; i < 64; i++) {
      const p = b[i];
      if (!p || p[0] !== c || i === fz) continue;
      const t = p[1];
      if (type && t !== type) continue;
      const r = i >> 3, f = i & 7;
      if (t === 'P') {
        const dir = c === 'w' ? -1 : 1, r1 = r + dir;
        if (r1 < 0 || r1 > 7) continue;
        if (!b[r1 * 8 + f]) {
          out.push({ f: i, t: r1 * 8 + f });
          if (r === (c === 'w' ? 6 : 1) && !b[(r + 2 * dir) * 8 + f]) out.push({ f: i, t: (r + 2 * dir) * 8 + f, dbl: 1 });
        }
        for (const df of [-1, 1]) {
          const f1 = f + df;
          if (f1 < 0 || f1 > 7) continue;
          const j = r1 * 8 + f1, q = b[j];
          if (q) { if (q[0] === opp && j !== sh) out.push({ f: i, t: j }); }
          else if (j === s.ep) {
            const cs = r * 8 + f1;
            if (b[cs] === opp + 'P' && cs !== sh) out.push({ f: i, t: j, ep: cs });
          }
        }
      } else if (t === 'N' || t === 'K') {
        for (const d of (t === 'N' ? KN : ALL8)) {
          const r1 = r + d[0], f1 = f + d[1];
          if (r1 < 0 || r1 > 7 || f1 < 0 || f1 > 7) continue;
          const j = r1 * 8 + f1, q = b[j];
          if (!q || (q[0] === opp && j !== sh)) out.push({ f: i, t: j });
        }
        if (t === 'K') {
          const home = c === 'w' ? 60 : 4;
          if (i === home) {
            if (s.rights[c + 'K'] && !b[home + 1] && !b[home + 2] && b[home + 3] === c + 'R') out.push({ f: i, t: home + 2, cs: 'K' });
            if (s.rights[c + 'Q'] && !b[home - 1] && !b[home - 2] && !b[home - 3] && b[home - 4] === c + 'R') out.push({ f: i, t: home - 2, cs: 'Q' });
          }
        }
      } else {
        const dirs = t === 'B' ? DIAG : t === 'R' ? ORTH : ALL8;
        for (const d of dirs) {
          let r1 = r + d[0], f1 = f + d[1];
          while (r1 >= 0 && r1 < 8 && f1 >= 0 && f1 < 8) {
            const j = r1 * 8 + f1, q = b[j];
            if (!q) out.push({ f: i, t: j });
            else { if (q[0] === opp && j !== sh) out.push({ f: i, t: j }); break; }
            r1 += d[0]; f1 += d[1];
          }
        }
      }
    }
    return out;
  }

  /* La case sq est-elle attaquée par la couleur by ? (ignore le Bouclier) */
  function attacked(s, sq, by) {
    const b = s.board, r = sq >> 3, f = sq & 7;
    const pr = r + (by === 'w' ? 1 : -1);
    if (pr >= 0 && pr < 8) {
      if (f > 0 && b[pr * 8 + f - 1] === by + 'P') return true;
      if (f < 7 && b[pr * 8 + f + 1] === by + 'P') return true;
    }
    for (const d of KN) {
      const r1 = r + d[0], f1 = f + d[1];
      if (r1 >= 0 && r1 < 8 && f1 >= 0 && f1 < 8 && b[r1 * 8 + f1] === by + 'N') return true;
    }
    for (let k = 0; k < 8; k++) {
      const d = ALL8[k], diag = k < 4;
      let r1 = r + d[0], f1 = f + d[1], dist = 1;
      while (r1 >= 0 && r1 < 8 && f1 >= 0 && f1 < 8) {
        const q = b[r1 * 8 + f1];
        if (q) {
          if (q[0] === by) {
            const t = q[1];
            if (t === 'Q' || (diag ? t === 'B' : t === 'R') || (t === 'K' && dist === 1)) return true;
          }
          break;
        }
        r1 += d[0]; f1 += d[1]; dist++;
      }
    }
    return false;
  }

  function kingSq(s, c) { return s.board.indexOf(c + 'K'); }

  /* Le roi de c peut-il être pris au prochain coup adverse ? */
  function kingThreatened(s, c) {
    const k = kingSq(s, c);
    return k >= 0 && s.shield[c] !== k && attacked(s, k, other(c));
  }

  /* Applique un coup. Renvoie la pièce capturée ('' sinon). */
  function applyMove(s, m) {
    const b = s.board, p = b[m.f], c = p[0];
    let cap = b[m.t];
    s.shield[c] = -1;
    if (s.frozen) s.frozen[c] = -1;
    if (m.ep !== undefined) { cap = b[m.ep]; b[m.ep] = ''; }
    b[m.t] = p; b[m.f] = '';
    if (p[1] === 'P' && ((m.t >> 3) === 0 || (m.t >> 3) === 7)) b[m.t] = c + 'Q';
    if (m.cs === 'K') { b[m.t - 1] = b[m.t + 1]; b[m.t + 1] = ''; }
    else if (m.cs === 'Q') { b[m.t + 1] = b[m.t - 2]; b[m.t - 2] = ''; }
    const R = s.rights;
    if (m.f === 60 || m.t === 60) { R.wK = false; R.wQ = false; }
    if (m.f === 4 || m.t === 4) { R.bK = false; R.bQ = false; }
    if (m.f === 63 || m.t === 63) R.wK = false;
    if (m.f === 56 || m.t === 56) R.wQ = false;
    if (m.f === 7 || m.t === 7) R.bK = false;
    if (m.f === 0 || m.t === 0) R.bQ = false;
    s.ep = m.dbl ? (m.f + m.t) >> 1 : -1;
    return cap || '';
  }

  /* ---------- Actions d'un tour ---------- */
  function takeCards(priv, idxs) {
    const cards = idxs.map(i => priv.hand[i]);
    idxs.slice().sort((a, b) => b - a).forEach(i => priv.hand.splice(i, 1));
    priv.discard.push(...cards);
    return cards;
  }
  function validIdxs(priv, idxs, min, max) {
    if (!Array.isArray(idxs) || idxs.length < min || idxs.length > max) return false;
    const seen = new Set();
    for (const i of idxs) {
      if (!Number.isInteger(i) || i < 0 || i >= priv.hand.length || seen.has(i)) return false;
      seen.add(i);
    }
    return true;
  }

  /* Coups permis par une sélection de cartes (1 carte pièce/Joker, ou 2 cartes = coup libre). */
  function movesFor(pub, priv, idxs) {
    if (idxs.length === 2) return genMoves(pub, pub.turn, null);
    if (idxs.length !== 1) return [];
    const card = priv.hand[idxs[0]];
    if (card === 'JOK') return genMoves(pub, pub.turn, null);
    if (PIECES.includes(card) && card.length === 1) return genMoves(pub, pub.turn, card);
    return [];
  }

  function renfortTypes(pub, c) {
    const seen = [];
    for (const t of pub.captured[c]) if (t !== 'Q' && !seen.includes(t)) seen.push(t);
    return seen.sort((a, b) => VAL[b] - VAL[a]);
  }
  function renfortSquares(pub, c, type) {
    const row = type === 'P' ? (c === 'w' ? 6 : 1) : (c === 'w' ? 7 : 0), out = [];
    for (let f = 0; f < 8; f++) if (!pub.board[row * 8 + f]) out.push(row * 8 + f);
    return out;
  }

  function pickTrapSquare(pub, rnd) {
    const b = pub.board, occ = [], empty = [];
    for (let i = 0; i < 64; i++) {
      if (b[i] === '##' || pub.traps.some(t => t.sq === i)) continue;
      if (b[i]) { if (b[i][1] !== 'K') occ.push(i); }
      else if ((i >> 3) >= 2 && (i >> 3) <= 5) empty.push(i);
    }
    const pool = ((rnd() < 0.5 && occ.length) || !empty.length) ? occ : empty;
    return pool.length ? pool[Math.floor(rnd() * pool.length)] : -1;
  }
  function endTurn(pub, rnd) {
    const b = pub.board;
    if (pub.frozen) pub.frozen[pub.turn] = -1;       // le gel ne dure qu'un tour
    pub.turn = other(pub.turn);
    pub.n++;
    pub.falls = [];
    if (pub.holes.length) pub.holes = pub.holes.filter(h => {          // les vieux trous se referment
      if (h.until > pub.n) return true;
      if (b[h.sq] === '##') b[h.sq] = '';
      return false;
    });
    if (pub.traps.length) {                                              // les fissures arrivées à terme s'ouvrent
      const keep = [];
      for (const t of pub.traps) {
        if (t.at > pub.n) { keep.push(t); continue; }
        const p = b[t.sq];
        if (p && p !== '##') {
          pub.falls.push({ sq: t.sq, piece: p });
          if (p[1] === 'K') { if (!pub.winner) pub.winner = other(p[0]); } else pub.captured[p[0]].push(p[1]);
          for (const k of ['w', 'b']) { if (pub.shield[k] === t.sq) pub.shield[k] = -1; if (pub.frozen[k] === t.sq) pub.frozen[k] = -1; }
          pub.half = 0;
        }
        b[t.sq] = '##';
        pub.holes.push({ sq: t.sq, until: pub.n + HOLE_LIFE });
        if (pub.ep === t.sq) pub.ep = -1;
      }
      pub.traps = keep;
      if (pub.falls.length) pub.fallV = pub.v;
    }
    if (pub.auto && !pub.winner && pub.n % TRAP_EVERY === 0) {
      const sq = pickTrapSquare(pub, rnd);
      if (sq >= 0) pub.traps.push({ sq, at: pub.n + TRAP_WARN });
    }
    if (!pub.winner) {
      let others = 0;
      for (let i = 0; i < 64; i++) if (b[i] && b[i] !== '##' && b[i][1] !== 'K') others++;
      if (others === 0 || pub.half >= 100) pub.winner = 'draw';
    }
  }

  /* Échange : deux pièces du même camp permutent. Charge : tous les pions qui le peuvent avancent d'une case. */
  function swapOk(s, c, a, b2) {
    const b = s.board;
    if (!Number.isInteger(a) || !Number.isInteger(b2) || a === b2 || a < 0 || b2 < 0 || a > 63 || b2 > 63) return false;
    if (!b[a] || !b[b2] || b[a][0] !== c || b[b2][0] !== c) return false;
    if (s.frozen && (s.frozen[c] === a || s.frozen[c] === b2)) return false;
    for (const [x, y] of [[a, b2], [b2, a]]) if (b[x][1] === 'P' && ((y >> 3) === 0 || (y >> 3) === 7)) return false;
    return true;
  }
  function doSwap(s, a, b2) {
    const b = s.board, t = b[a], R = s.rights;
    b[a] = b[b2]; b[b2] = t;
    for (const x of [a, b2]) {
      if (x === 60) { R.wK = false; R.wQ = false; } else if (x === 4) { R.bK = false; R.bQ = false; }
      else if (x === 63) R.wK = false; else if (x === 56) R.wQ = false; else if (x === 7) R.bK = false; else if (x === 0) R.bQ = false;
    }
  }
  function doCharge(s, c) {
    const b = s.board, dir = c === 'w' ? -8 : 8, fz = s.frozen ? s.frozen[c] : -1;
    let n = 0;
    for (let k = 0; k < 8; k++) {
      const r = c === 'w' ? k : 7 - k;                 // du pion le plus avancé au moins avancé
      for (let f = 0; f < 8; f++) {
        const i = r * 8 + f, j = i + dir;
        if (b[i] !== c + 'P' || i === fz || j < 0 || j > 63 || b[j]) continue;
        b[j] = ((j >> 3) === 0 || (j >> 3) === 7) ? c + 'Q' : c + 'P'; b[i] = ''; n++;
      }
    }
    return n;
  }
  const chargeCount = (s, c) => doCharge(light(s), c);

  /* Joue une action pour le joueur au trait. priv = sa main privée.
     Renvoie {ok, endTurn} ou {ok:false, err}. */
  function act(pub, priv, a, rnd) {
    if (pub.winner) return { ok: false, err: 'Partie terminée.' };
    const c = pub.turn;
    if (a.k === 'move') {
      if (!validIdxs(priv, a.cards, 1, 2)) return { ok: false, err: 'Cartes invalides.' };
      const m = movesFor(pub, priv, a.cards).find(x => x.f === a.from && x.t === a.to);
      if (!m) return { ok: false, err: 'Coup impossible avec cette carte.' };
      const piece = pub.board[m.f][1];
      const cards = takeCards(priv, a.cards);
      const cap = applyMove(pub, m);
      if (cap) {
        if (cap[1] === 'K') pub.winner = c; else pub.captured[cap[0]].push(cap[1]);
      }
      pub.half = (cap || piece === 'P') ? 0 : pub.half + 1;
      pub.last = { c, k: 'move', cards, piece, from: m.f, to: m.t, cap: cap ? cap[1] : '', capSq: m.ep !== undefined ? m.ep : m.t, cs: m.cs || '', promo: piece === 'P' && pub.board[m.t][1] === 'Q' };
    } else if (a.k === 'shield') {
      if (priv.hand[a.card] !== 'SHD') return { ok: false, err: 'Carte invalide.' };
      if (!pub.board[a.sq] || pub.board[a.sq][0] !== c) return { ok: false, err: 'Choisis une de tes pièces.' };
      takeCards(priv, [a.card]);
      pub.shield[c] = a.sq; pub.ep = -1; pub.half++;
      pub.last = { c, k: 'shield', cards: ['SHD'], sq: a.sq, piece: pub.board[a.sq][1] };
    } else if (a.k === 'renfort') {
      if (priv.hand[a.card] !== 'REN') return { ok: false, err: 'Carte invalide.' };
      if (!renfortTypes(pub, c).includes(a.type) || !renfortSquares(pub, c, a.type).includes(a.sq)) return { ok: false, err: 'Renfort impossible ici.' };
      takeCards(priv, [a.card]);
      pub.captured[c].splice(pub.captured[c].indexOf(a.type), 1);
      pub.board[a.sq] = c + a.type;
      pub.shield[c] = -1; pub.ep = -1; pub.half = 0;
      pub.last = { c, k: 'renfort', cards: ['REN'], sq: a.sq, piece: a.type };
    } else if (a.k === 'gel') {
      if (priv.hand[a.card] !== 'GEL') return { ok: false, err: 'Carte invalide.' };
      if (!pub.board[a.sq] || pub.board[a.sq][0] !== other(c)) return { ok: false, err: 'Choisis une pièce adverse.' };
      takeCards(priv, [a.card]);
      pub.frozen[other(c)] = a.sq;
      pub.shield[c] = -1; pub.ep = -1; pub.half++;
      pub.last = { c, k: 'gel', cards: ['GEL'], sq: a.sq, piece: pub.board[a.sq][1] };
    } else if (a.k === 'trap') {
      if (priv.hand[a.card] !== 'TRP') return { ok: false, err: 'Carte invalide.' };
      const q = Number.isInteger(a.sq) && a.sq >= 0 && a.sq <= 63 ? pub.board[a.sq] : '##';
      if (q === '##' || (q && q[1] === 'K') || pub.traps.some(t => t.sq === a.sq)) return { ok: false, err: 'Trappe impossible ici.' };
      takeCards(priv, [a.card]);
      pub.traps.push({ sq: a.sq, at: pub.n + TRAP_WARN });
      pub.shield[c] = -1; pub.ep = -1; pub.half++;
      pub.last = { c, k: 'trap', cards: ['TRP'], sq: a.sq, piece: q ? q[1] : '' };
    } else if (a.k === 'swap') {
      if (priv.hand[a.card] !== 'SWP') return { ok: false, err: 'Carte invalide.' };
      if (!swapOk(pub, c, a.a, a.b)) return { ok: false, err: 'Échange impossible.' };
      takeCards(priv, [a.card]);
      const pa = pub.board[a.a][1], pb = pub.board[a.b][1];
      doSwap(pub, a.a, a.b);
      pub.shield[c] = -1; pub.ep = -1; pub.half++;
      pub.last = { c, k: 'swap', cards: ['SWP'], from: a.a, to: a.b, piece: pa, cap: pb };
    } else if (a.k === 'charge') {
      if (priv.hand[a.card] !== 'CHG') return { ok: false, err: 'Carte invalide.' };
      if (!chargeCount(pub, c)) return { ok: false, err: 'Aucun pion ne peut avancer.' };
      takeCards(priv, [a.card]);
      const n = doCharge(pub, c);
      pub.shield[c] = -1; pub.ep = -1; pub.half = 0;
      pub.last = { c, k: 'charge', cards: ['CHG'], count: n };
    } else if (a.k === 'strat') {
      if (priv.hand[a.card] !== 'STR') return { ok: false, err: 'Carte invalide.' };
      takeCards(priv, [a.card]);
      draw(priv, Math.min(2, HAND_MAX - priv.hand.length), rnd);
      pub.last = { c, k: 'strat', cards: ['STR'] };
      pub.v++;
      return { ok: true, endTurn: false };
    } else if (a.k === 'rest') {
      if (!validIdxs(priv, a.cards, 0, priv.hand.length)) return { ok: false, err: 'Cartes invalides.' };
      takeCards(priv, a.cards);
      if (priv.hand.length < HAND_START) draw(priv, HAND_START - priv.hand.length, rnd);
      pub.shield[c] = -1; pub.ep = -1; pub.half++;
      pub.last = { c, k: 'rest', cards: [], count: a.cards.length };
    } else return { ok: false, err: 'Action inconnue.' };
    pub.v++;
    endTurn(pub, rnd);
    return { ok: true, endTurn: true };
  }

  /* ---------- IA ---------- */
  const light = s => ({ board: s.board.slice(), rights: { wK: s.rights.wK, wQ: s.rights.wQ, bK: s.rights.bK, bQ: s.rights.bQ }, ep: s.ep, shield: { w: s.shield.w, b: s.shield.b }, frozen: s.frozen ? { w: s.frozen.w, b: s.frozen.b } : { w: -1, b: -1 }, crk: s.crk || (s.traps && s.traps.length ? s.traps.map(t => t.sq) : NO) });

  function evalBoard(s, c) {
    let sc = 0;
    const b = s.board, crk = s.crk || NO;
    for (let i = 0; i < 64; i++) {
      const p = b[i];
      if (!p || p === '##') continue;
      const t = p[1], w = p[0] === 'w', r = i >> 3, f = i & 7;
      const adv = w ? 7 - r : r;                                   // rangées avancées
      const cen = 3 - Math.max(Math.abs(r - 3.5), Math.abs(f - 3.5)) + 0.5; // 0..3
      let v = VAL[t];
      if (t === 'P') v += adv * 6 + (f > 1 && f < 6 ? cen * 5 : 0) + (adv >= 5 ? 30 : 0);
      else if (t === 'N') v += cen * 12;
      else if (t === 'B') v += cen * 7;
      else if (t === 'Q') v += cen * 2;
      else if (t === 'K') v -= adv * 18;
      if (crk.length && crk.indexOf(i) >= 0) v = t === 'K' ? v - 4000 : v * 0.3;     // pièce sur une fissure : sans doute perdue
      sc += (p[0] === c) ? v : -v;
    }
    return sc;
  }

  let nodes = 0, replyAllow = null;
  function search(s, turn, depth, alpha, beta, ply) {
    nodes++;
    const opp = other(turn);
    if (depth <= 0) {
      const k = kingSq(s, opp);
      if (k < 0) return WIN - ply;
      if (s.shield[opp] !== k && attacked(s, k, turn)) return WIN - ply - 1;
      let e = evalBoard(s, turn);
      if (kingThreatened(s, turn)) e -= 60;
      return e;
    }
    let moves = genMoves(s, turn, null);
    const b = s.board;
    if (ply === 1 && replyAllow) moves = moves.filter(m => {          // pari : réponses limitées aux cartes probables, sauf grosse prise par coup libre
      if (replyAllow.types[b[m.f][1]]) return true;
      const q = b[m.t];
      return replyAllow.free && !!q && q !== '##' && (q[1] === 'K' || VAL[q[1]] >= 500);
    });
    let nCap = 0;
    for (let i = 0; i < moves.length; i++) {
      const m = moves[i], q = m.ep !== undefined ? 'xP' : b[m.t];
      if (q) {
        if (q[1] === 'K') return WIN - ply;
        m.o = VAL[q[1]] * 8 - VAL[b[m.f][1]] / 8;
        nCap++;
      } else m.o = 0;
    }
    if (nCap) moves.sort((x, y) => y.o - x.o);
    if (!moves.length) return evalBoard(s, turn);
    let best = -Infinity;
    for (let i = 0; i < moves.length; i++) {
      const s2 = light(s);
      applyMove(s2, moves[i]);
      const v = -search(s2, opp, depth - 1, -beta, -alpha, ply + 1);
      if (v > best) { best = v; if (v > alpha) { alpha = v; if (alpha >= beta) break; } }
    }
    return best;
  }

  /* Les k meilleurs coups trouvés pour le joueur au trait, limités à un type de pièce (ou tous si type est vide), du meilleur au moins bon. */
  function bestMoves(pub, type, depth, k) {
    const me = pub.turn, opp = other(me), moves = genMoves(pub, me, type || null), top = [];
    k = k || 1;
    for (const m of moves) m.o = pub.board[m.t] ? VAL[pub.board[m.t][1]] : (m.ep !== undefined ? 100 : 0);
    moves.sort((x, y) => y.o - x.o);
    nodes = 0;
    for (const m of moves) {
      let v;
      if (pub.board[m.t] && pub.board[m.t][1] === 'K') v = WIN;
      else {
        const bound = top.length >= k ? top[k - 1].v : -Infinity;
        const s2 = light(pub);
        applyMove(s2, m);
        v = -search(s2, opp, (depth || 4) - 1, -Infinity, -bound, 1);
      }
      if (top.length < k || v > top[k - 1].v) {
        let i = top.length;
        while (i > 0 && top[i - 1].v < v) i--;
        top.splice(i, 0, { f: m.f, t: m.t, v });
        if (top.length > k) top.pop();
      }
    }
    return top.map(x => ({ f: x.f, t: x.t }));
  }
  function bestMove(pub, type, depth) { return bestMoves(pub, type, depth, 1)[0] || null; }

  /* Ordres (variante non utilisée par le jeu actuel). Une carte désigne un type de pièce ; le joueur choisit un ordre et la pièce obéit, sans voir plus loin :
     - att : prend la pièce la plus précieuse à portée ; sinon va menacer la plus précieuse ;
     - def : sauve le roi menacé ; sinon met à l'abri une pièce attaquée ; sinon se rapproche du roi (ou roque) ;
     - adv : avance le plus loin possible vers le camp adverse, sans prise.
     À égalité, un coup qui n'expose pas le roi et n'arrive pas sur une case attaquée ou fissurée est préféré. */
  function orderMoves(s, c, type) {
    const opp = other(c), b = s.board, moves = genMoves(s, c, type || null), res = { att: null, def: null, adv: null };
    if (!moves.length) return res;
    const kThreat = kingThreatened(s, c), k0 = kingSq(s, c), crk = s.crk || (s.traps && s.traps.length ? s.traps.map(t => t.sq) : NO);
    const cheb = (x, y) => Math.max(Math.abs((x >> 3) - (y >> 3)), Math.abs((x & 7) - (y & 7)));
    let bA = -Infinity, bD = -Infinity, bV = -Infinity, tierD = 0;
    for (const m of moves) {
      const t = b[m.f][1], q = m.ep !== undefined ? opp + 'P' : b[m.t];
      const s2 = light(s);
      applyMove(s2, m);
      const capK = !!q && q[1] === 'K';
      const kSafe = capK || !kingThreatened(s2, c);
      const hang = !capK && attacked(s2, m.t, opp);
      const bad = (hang ? 1 : 0) + (crk.length && crk.indexOf(m.t) >= 0 ? 1 : 0);
      let a = 0;
      if (q) a = 1e6 + VAL[q[1]] * 100 - VAL[t] / 10;
      else {
        let thr = 0;
        for (const x of genMoves(s2, c, s2.board[m.t][1])) if (x.f === m.t) { const y = s2.board[x.t]; if (y && y[0] === opp && VAL[y[1]] > thr) thr = VAL[y[1]]; }
        if (thr) a = thr * 100 - VAL[t] / 10;
      }
      if (a) { a += (kSafe ? 5e6 : 0) - bad * 40; if (a > bA) { bA = a; res.att = m; } }
      if (kSafe) {
        let tier = 0, d = 0;
        if (kThreat) { tier = 3; d = (q ? VAL[q[1]] : 0) - bad * VAL[t] / 2; }
        else if (!hang && attacked(s, m.f, opp)) { tier = 2; d = VAL[t] * 10 + (q ? VAL[q[1]] : 0) - cheb(m.t, kingSq(s2, c)); }
        else if (m.cs || (!hang && !q && t !== 'K' && cheb(m.t, k0) < cheb(m.f, k0))) { tier = 1; d = (m.cs ? 500 : 0) - cheb(m.t, k0) * 10 - bad * 50; }
        if (tier && (tier > tierD || (tier === tierD && d > bD))) { tierD = tier; bD = d; res.def = m; }
      }
      const fwd = c === 'w' ? (m.f >> 3) - (m.t >> 3) : (m.t >> 3) - (m.f >> 3);
      if (!q && fwd > 0) {
        const v = (kSafe ? 1e6 : 0) + fwd * 100 - bad * 150 + (3.5 - Math.abs((m.t & 7) - 3.5)) * 5;
        if (v > bV) { bV = v; res.adv = m; }
      }
    }
    return res;
  }

  /* Caractères des adversaires du tournoi. Chaque réglage biaise le choix du coup :
     type : goût pour un type de pièce ; greed : attrait (ou crainte, si négatif) des prises ; safe : refus d'arriver sur une case attaquée ;
     guard : idem pour un type précis ; flee : envie de mettre à l'abri une pièce attaquée ; hug : envie de rester près de son roi ;
     adv : goût pour l'avance ; threat : goût pour menacer le roi ; spend : rapport aux Jokers et coups libres (>1 = économe) ;
     special : goût pour certaines cartes ; gamble : parie que l'adversaire n'a pas une carte quand sa probabilité est sous ce seuil. */
  const STYLES = {
    gontran: { greed: -1, safe: 1, flee: 0.8, hug: 40, adv: -15 },
    petronille: { type: { P: 55 }, adv: 22, special: { charge: 160 } },
    balourd: { greed: 1.5, threat: 150 },
    tourmente: { safe: 0.35, hug: 8, type: { R: 22 }, adv: -4, spend: 1.6, special: { shield: 60, trap: 90 } },
    cavale: { type: { N: 80 }, threat: 60, adv: 8 },
    reine: { type: { Q: 60 }, guard: { Q: 0.6 }, greed: 0.15, special: { gel: 60, trap: 60 } },
    embrouille: { gamble: 0.45, spend: 0.6, special: { gel: 40, trap: 40, swap: 40 } }
  };
  const NOSTYLE = {};

  function keepValue(card, pub, me) {
    if (card === 'JOK') return 30;
    if (card === 'SHD') return 14;
    if (card === 'REN') return renfortTypes(pub, me).length ? 18 : 6;
    if (card === 'STR') return 20;
    if (card === 'GEL') return 16;
    if (card === 'TRP' || card === 'SWP') return 14;
    if (card === 'CHG') return pub.board.includes(me + 'P') ? 8 : 0;
    if (!pub.board.includes(me + card)) return 0;
    return { K: 26, Q: 22, R: 12, B: 10, N: 10, P: 5 }[card];
  }

  /* Choisit l'action de l'IA. Elle ne connaît que sa propre main ;
     elle suppose que l'adversaire peut jouer n'importe quel coup. */
  /* opt.style : caractère (voir STYLES). opt.opp : ce que l'IA sait de l'adversaire sans voir sa main
     ({hand : nombre de cartes, discard : sa défausse, list : la composition de son deck}). */
  function aiChoose(pub, priv, level, rnd, opt) {
    try { return aiPick(pub, priv, level, rnd, opt || NOSTYLE); } finally { replyAllow = null; }
  }
  function aiPick(pub, priv, level, rnd, opt) {
    const me = pub.turn, opp = other(me), hand = priv.hand, st = opt.style || NOSTYLE;
    const si = hand.indexOf('STR');
    if (si >= 0) return { k: 'strat', card: si };
    const weak = level === 'novice' || level === 'rookie' || level === 'junior';
    const blind = level === 'novice' ? NOVICE_BLIND : level === 'rookie' ? ROOKIE_BLIND : level === 'junior' ? JUNIOR_BLIND : level === 'easy' ? EASY_BLIND : level === 'medium' ? MEDIUM_BLIND : level === 'strong' ? STRONG_BLIND : 0;   // part de coups joués au hasard
    const miss = level === 'novice' ? 0.35 : level === 'rookie' ? 0.2 : level === 'junior' ? 0.08 : 0;                          // prise du roi non vue
    const depth = level === 'easy' || weak ? 2 : level === 'hard' ? 4 : 3;
    const noise = level === 'novice' ? 220 : level === 'rookie' ? 150 : level === 'junior' ? 120 : level === 'easy' ? 90 : level === 'medium' ? 40 : level === 'strong' ? 20 : level === 'hard' ? 0 : 8;
    const keep = hand.map(cd => keepValue(cd, pub, me));
    const order = hand.map((_, i) => i).sort((a, b) => keep[a] - keep[b]);
    const kMe = kingSq(pub, me), spend = st.spend || 1, sp = k => (st.special && st.special[k]) || 0;
    const cheb = (x, y) => Math.max(Math.abs((x >> 3) - (y >> 3)), Math.abs((x & 7) - (y & 7)));
    const styleBonus = (m, s2) => {                       // biais de caractère pour un coup
      if (st === NOSTYLE) return 0;
      const t = pub.board[m.f][1], q = m.ep !== undefined ? opp + 'P' : pub.board[m.t], v = Math.min(VAL[t], 900);
      let b = (st.type && st.type[t]) || 0;
      if (q && st.greed) b += st.greed * VAL[q[1]];
      if (st.adv) b += st.adv * (me === 'w' ? (m.f >> 3) - (m.t >> 3) : (m.t >> 3) - (m.f >> 3));
      if (st.hug && t !== 'K' && kMe >= 0) b += st.hug * (cheb(m.f, kMe) - cheb(m.t, kMe));
      if (st.safe || st.flee || st.guard) {
        const hang = attacked(s2, m.t, opp);
        if (hang && st.safe) b -= st.safe * v;
        if (hang && st.guard && st.guard[t]) b -= st.guard[t] * v;
        if (!hang && st.flee && attacked(pub, m.f, opp)) b += st.flee * v;
      }
      if (st.threat && kingThreatened(s2, opp)) b += st.threat;
      return b;
    };
    let allow = null;                                     // pari sur les cartes que l'adversaire n'a sans doute pas
    if (st.gamble && opt.opp) {
      const o = opt.opp, cnt = {};
      for (const c of o.list) cnt[c] = (cnt[c] || 0) + 1;
      for (const c of o.discard) if (cnt[c] > 0) cnt[c]--;
      let U = 0; for (const k in cnt) U += cnt[k];
      const h = Math.min(o.hand, U);
      const pHold = k => { if (k <= 0 || h <= 0) return 0; if (U - k < h) return 1; let p = 1; for (let i = 0; i < h; i++) p *= (U - k - i) / (U - i); return 1 - p; };
      const types = {};
      for (const T of PIECES) types[T] = pHold((cnt[T] || 0) + (cnt.JOK || 0)) >= st.gamble;
      allow = { types, free: o.hand >= 2 };
      replyAllow = allow;
    }
    let best = null, bestV = -Infinity;
    const consider = (a, raw, cost) => {
      const v = raw - cost + (noise ? (rnd() * 2 - 1) * noise : 0);
      if (v > bestV) { bestV = v; best = a; }
    };
    const reply = s2 => -search(s2, opp, depth - 1, -Infinity, -(bestV - 130), 1);
    nodes = 0;
    /* Une carte pièce joue n'importe quel coup de ce type ; à défaut, un Joker ou un coup libre (2 cartes) joue n'importe quelle pièce. */
    const plans = {};
    const planFor = t => {
      if (t in plans) return plans[t];
      let p = null;
      const i = hand.indexOf(t), j = hand.indexOf('JOK');
      if (i >= 0) p = { cards: [i], cost: 0 };
      else {
        const free = hand.length >= 2 ? { cards: [order[0], order[1]], cost: (12 + keep[order[0]] + keep[order[1]]) * spend } : null;
        const jok = j >= 0 ? { cards: [j], cost: 22 * spend } : null;
        p = free && jok ? (free.cost <= jok.cost ? free : jok) : (free || jok);
      }
      return (plans[t] = p);
    };
    const moves = genMoves(pub, me, null);
    if (blind && rnd() < blind) {        // les plus faibles « ferment les yeux » : un coup au hasard parmi ceux que la main permet
      const ok = moves.filter(m => planFor(pub.board[m.f][1]) && !(pub.board[m.t] && pub.board[m.t][1] === 'K'));
      if (ok.length) { const m = ok[Math.floor(rnd() * ok.length)]; return { k: 'move', cards: planFor(pub.board[m.f][1]).cards, from: m.f, to: m.t }; }
    }
    for (const m of moves) m.o = pub.board[m.t] ? VAL[pub.board[m.t][1]] : 0;
    moves.sort((x, y) => y.o - x.o);
    for (const m of moves) {
      const plan = planFor(pub.board[m.f][1]);
      if (!plan) continue;
      const a = { k: 'move', cards: plan.cards, from: m.f, to: m.t };
      if (pub.board[m.t] && pub.board[m.t][1] === 'K') {
        if (miss && rnd() < miss) continue;
        return a;
      }
      const s2 = light(pub);
      applyMove(s2, m);
      consider(a, reply(s2) + styleBonus(m, s2), plan.cost);
    }
    const shd = hand.indexOf('SHD');
    if (shd >= 0) {
      for (let i = 0; i < 64; i++) {
        const p = pub.board[i];
        if (!p || p[0] !== me || VAL[p[1]] < 300 || !attacked(pub, i, opp)) continue;
        const s2 = light(pub);
        s2.shield[me] = i; s2.ep = -1;
        consider({ k: 'shield', card: shd, sq: i }, reply(s2) + sp('shield'), 15);
      }
    }
    const gel = hand.indexOf('GEL');
    if (gel >= 0) {
      const seen = {};
      for (const m of genMoves(pub, opp, null)) {            // geler une pièce qui menace une de mes pièces de valeur
        const q = pub.board[m.t];
        if (!q || VAL[q[1]] < 300 || seen[m.f]) continue;
        seen[m.f] = 1;
        const s2 = light(pub);
        s2.frozen[opp] = m.f; s2.shield[me] = -1; s2.ep = -1;
        consider({ k: 'gel', card: gel, sq: m.f }, reply(s2) + sp('gel'), 12);
      }
    }
    const trp = hand.indexOf('TRP');
    if (trp >= 0) {                                                   // fissurer la case d'une pièce adverse précieuse
      const tg = [];
      for (let i = 0; i < 64; i++) { const p = pub.board[i]; if (p && p[0] === opp && p[1] !== 'K' && !pub.traps.some(t => t.sq === i)) tg.push(i); }
      tg.sort((x, y) => VAL[pub.board[y][1]] - VAL[pub.board[x][1]]);
      for (const sq of tg.slice(0, 3)) {
        const s2 = light(pub);
        s2.crk = s2.crk.concat(sq); s2.shield[me] = -1; s2.ep = -1;
        consider({ k: 'trap', card: trp, sq }, reply(s2) + sp('trap'), 10);
      }
    }
    const swp = hand.indexOf('SWP');
    if (swp >= 0) {                                                   // sortir le roi d'une menace, ou une grosse pièce attaquée
      const mine = [], k = kingSq(pub, me), pairs = [];
      for (let i = 0; i < 64; i++) { const p = pub.board[i]; if (p && p[0] === me) mine.push(i); }
      if (kingThreatened(pub, me)) for (const i of mine) if (i !== k) pairs.push([k, i]);
      let top = -1;
      for (const i of mine) if (i !== k && VAL[pub.board[i][1]] >= 500 && attacked(pub, i, opp) && (top < 0 || VAL[pub.board[i][1]] > VAL[pub.board[top][1]])) top = i;
      if (top >= 0) for (const i of mine) if (i !== top && i !== k && VAL[pub.board[i][1]] < VAL[pub.board[top][1]]) pairs.push([top, i]);
      for (const pr of pairs.slice(0, 24)) {
        if (!swapOk(pub, me, pr[0], pr[1])) continue;
        const s2 = light(pub);
        doSwap(s2, pr[0], pr[1]); s2.shield[me] = -1; s2.ep = -1;
        consider({ k: 'swap', card: swp, a: pr[0], b: pr[1] }, reply(s2) + sp('swap'), 10);
      }
    }
    const chg = hand.indexOf('CHG');
    if (chg >= 0) {
      const s2 = light(pub);
      if (doCharge(s2, me)) { s2.shield[me] = -1; s2.ep = -1; consider({ k: 'charge', card: chg }, reply(s2) + sp('charge'), 8); }
    }
    const ren = hand.indexOf('REN');
    if (ren >= 0) {
      const types = renfortTypes(pub, me);
      if (types.length) {
        for (const sq of renfortSquares(pub, me, types[0])) {
          const s2 = light(pub);
          s2.board[sq] = me + types[0]; s2.shield[me] = -1; s2.ep = -1;
          consider({ k: 'renfort', card: ren, sq, type: types[0] }, reply(s2) + sp('renfort'), 5);
        }
      }
    }
    {
      const dead = hand.map((_, i) => i).filter(i => keep[i] === 0);
      const s2 = light(pub);
      s2.shield[me] = -1; s2.ep = -1;
      const cards = dead.length ? dead : (best ? [] : order.slice(0, Math.min(2, order.length)));
      consider({ k: 'rest', cards }, reply(s2), 10 - 8 * dead.length);
    }
    if (allow && best && best.k === 'move') {             // a-t-il laissé une pièce en prise en pariant sur une carte absente ?
      const mm = moves.find(m => m.f === best.from && m.t === best.to), s2 = light(pub);
      if (mm) {
        applyMove(s2, mm);
        for (const m of genMoves(s2, opp, null)) {
          const q = s2.board[m.t];
          if (q && q[0] === me && q[1] !== 'K' && VAL[q[1]] >= 300 && !allow.types[s2.board[m.f][1]]) { best.bluff = true; break; }
        }
      }
    }
    return best;
  }

  const E = {
    VAL, DECK, COST, STYLES, get HAND_START() { return HAND_START; }, get HAND_MAX() { return HAND_MAX; },
    setHand(a, b) { HAND_START = a; HAND_MAX = b; }, setBlind(x, y, z, e) { NOVICE_BLIND = x; if (y !== undefined) ROOKIE_BLIND = y; if (z !== undefined) JUNIOR_BLIND = z; if (e !== undefined) EASY_BLIND = e; }, setMedium(x, y) { MEDIUM_BLIND = x; if (y !== undefined) STRONG_BLIND = y; }, other, shuffle, newPub, newPriv, draw, ensureDrawn, genMoves, attacked,
    kingSq, kingThreatened, applyMove, movesFor, renfortTypes, renfortSquares, act, aiChoose, bestMove, bestMoves, orderMoves, swapOk, chargeCount, TRAP_WARN, HOLE_LIFE, TRAP_EVERY, light, evalBoard,
    get nodes() { return nodes; }
  };
  root.EAC = E;
  if (typeof module !== 'undefined' && module.exports) module.exports = E;
})(typeof window !== 'undefined' ? window : globalThis);
