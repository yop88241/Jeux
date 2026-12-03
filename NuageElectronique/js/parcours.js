/* Nuage — parcours de découverte. Chaque chapitre : un phénomène, une question,
   des expériences et des prédictions, puis le modèle qui l'explique et sa limite. */
(function (root) {
  'use strict';
  var P = root.Physique;
  function raie(cle) { return function (e, S) { return !!S.raies[cle]; }; }
  function vue(id) { return function (e) { return e.t === 'vue' && e.id === id; }; }

  var C = [];

  C.push({
    id: 'noyau', titre: 'Le noyau', date: '1909–1911', annee: 1911, qui: 'Geiger, Marsden, Rutherford', instrument: 'rutherford',
    intro: 'Vers 1909, Geiger et Marsden envoient des particules α sur une mince feuille d’or. Dans le modèle de Thomson, la charge positive est étalée dans tout l’atome, comme une pâte où baignent les électrons. Les α devraient traverser presque sans dévier.',
    question: 'Que se passe-t-il vraiment quand une α traverse la feuille ?',
    etapes: [
      { k: 'predire', id: 'noyau-a', type: 'choix', texte: 'Avec le modèle de Thomson, quelle part des α devrait rebondir, c’est-à-dire dévier de plus de 90° ?', options: ['Environ la moitié', 'Une sur quelques milliers', 'Pratiquement aucune'], bon: 2,
        apres: 'Dans le modèle de Thomson, la charge positive est trop diluée pour renverser une α : la déviation reste de l’ordre du degré.' },
      { k: 'faire', texte: 'Ouvre l’instrument Rutherford, choisis le modèle de Thomson et tire au moins 2 000 particules α.', test: function (e) { return e.t === 'ruth' && e.modele === 'thomson' && e.total >= 2000; } },
      { k: 'faire', texte: 'Passe au modèle à noyau : toute la charge positive dans une sphère minuscule. Tire jusqu’à observer au moins une α déviée de plus de 90°.', test: function (e) { return e.t === 'ruth' && e.modele === 'rutherford' && e.grands >= 1; } },
      { k: 'predire', id: 'noyau-d', type: 'nombre', unite: 'fm', tol: 0.1, texte: 'Une α de 7,7 MeV fonce droit sur un noyau d’or (Z = 79). Son énergie cinétique devient énergie électrique : E = 2·Z·e²/(4πε₀·d), avec e²/(4πε₀) = 1,44 MeV·fm. À quelle distance d s’arrête-t-elle ?',
        vrai: function () { return 2 * 79 * P.E2 / 7.7; }, apres: 'd = 2 × 79 × 1,44 / 7,7 ≈ 29,5 fm, soit 3·10⁻¹⁴ m : le noyau est au moins 10 000 fois plus petit que l’atome.' },
      { k: 'faire', texte: 'Tire au total 100 000 α avec le modèle à noyau et compare l’histogramme à la courbe de Rutherford.', test: function (e) { return e.t === 'ruth' && e.modele === 'rutherford' && e.total >= 100000; } }
    ],
    modele: 'La charge positive et presque toute la masse de l’atome sont concentrées dans un noyau. Une α qui passe à la distance b du noyau dévie d’un angle θ tel que tan(θ/2) = d/(2b). Le nombre d’α déviées varie alors comme 1/sin⁴(θ/2).',
    limite: 'Un électron qui tourne autour du noyau est une charge accélérée. D’après l’électromagnétisme classique, il devrait rayonner, perdre son énergie et tomber sur le noyau. L’atome de Rutherford ne devrait pas être stable.',
    fiche: { enonce: 'L’atome possède un noyau minuscule, chargé positivement, qui porte presque toute sa masse.', formule: 'N(θ) ∝ 1/sin⁴(θ/2) ; d = 2Ze²/(4πε₀E)', sources: ['rutherford', 'geiger', 'codata'] }
  });

  C.push({
    id: 'balmer', titre: 'Les raies de l’hydrogène', date: '1885', annee: 1885, qui: 'Balmer, Rydberg', instrument: 'atome', elements: [1],
    intro: 'Un tube d’hydrogène excité n’émet pas un arc-en-ciel continu, mais quelques couleurs précises. En 1885, Johann Balmer trouve une formule empirique qui donne leurs longueurs d’onde : λ = B·n²/(n² − 4), avec B = 364,51 nm et n = 3, 4, 5…',
    question: 'D’où viennent ces couleurs, et pourquoi des nombres entiers ?',
    etapes: [
      { k: 'faire', texte: 'Dans l’atome d’hydrogène, clique l’électron 1s puis la sous-couche 3d : il retombe en passant par 2p et émet la raie rouge Hα.', test: raie('H:1:3-2') },
      { k: 'predire', id: 'balmer-hb', type: 'nombre', unite: 'nm', tol: 0.005, texte: 'Avec la formule de Balmer, calcule la longueur d’onde de la raie suivante (n = 4).',
        vrai: function () { return 364.50682 * 16 / 12; }, apres: 'B·16/12 = 486,0 nm. La mesure donne 486,13 nm dans l’air.' },
      { k: 'faire', texte: 'Observe cette raie, Hβ : envoie l’électron en 4d.', test: raie('H:1:4-2') },
      { k: 'faire', texte: 'Complète la série visible : Hγ (n = 5) et Hδ (n = 6). Le temps ×5 ou ×25 aide pour les niveaux lents.', test: function (e, S) { return ['H:1:3-2', 'H:1:4-2', 'H:1:5-2', 'H:1:6-2'].every(function (k) { return S.raies[k]; }); } }
    ],
    modele: 'Balmer (1885) : λ = B·n²/(n² − 4). Rydberg généralise la formule en 1888 : 1/λ = R·(1/n₁² − 1/n₂²). Les quatre raies visibles correspondent à n₁ = 2.',
    limite: 'La formule décrit les mesures sans les expliquer. Personne ne sait encore pourquoi des entiers apparaissent.',
    fiche: { enonce: 'L’hydrogène émet des raies dont les longueurs d’onde suivent une loi simple en nombres entiers.', formule: '1/λ = R·(1/n₁² − 1/n₂²)', sources: ['balmer', 'nistHB'] }
  });

  C.push({
    id: 'bohr', titre: 'Les niveaux d’énergie', date: '1913', annee: 1913, qui: 'Bohr', instrument: 'atome', elements: [1], aussi: ['orbitales'],
    intro: 'Niels Bohr postule que l’électron ne peut occuper que certaines orbites, d’énergie Eₙ = −13,6 eV/n² pour l’hydrogène. Il ne rayonne qu’en sautant d’une orbite à l’autre, et le photon emporte la différence d’énergie.',
    question: 'Les énergies prévues par Bohr correspondent-elles aux raies observées ?',
    etapes: [
      { k: 'predire', id: 'bohr-ei', type: 'nombre', unite: 'eV', tol: 0.03, texte: 'Quelle énergie faut-il pour arracher l’électron d’un atome d’hydrogène dans l’état n = 1 ?',
        vrai: function () { return P.ryM(1, 'H'); }, apres: 'De n = 1 à n = ∞ : 13,6 eV. Le NIST mesure 13,598 eV.' },
      { k: 'faire', texte: 'Ionise l’hydrogène depuis 1s.', test: function (e) { return e.t === 'ionise' && e.Z === 1 && e.de === '1s'; } },
      { k: 'faire', texte: 'Sur le proton nu, clique la case 1s : l’électron capturé cède toute son énergie à un photon de 91,2 nm.', test: function (e) { return e.t === 'capture' && e.Z === 1 && e.vers === '1s'; } },
      { k: 'predire', id: 'bohr-ly', type: 'nombre', unite: 'eV', tol: 0.03, texte: 'Quelle est l’énergie du photon émis quand l’électron passe de n = 2 à n = 1 ?',
        vrai: function () { return P.ryM(1, 'H') * 0.75; }, apres: '13,6 × (1 − 1/4) = 10,2 eV, soit 121,6 nm : la raie Lyman α, dans l’ultraviolet.' },
      { k: 'faire', texte: 'Observe Lyman α : envoie l’électron 1s en 2p.', test: raie('H:1:2-1') },
      { k: 'faire', texte: 'Dans l’instrument Orbitales, affiche l’orbite de Bohr par-dessus le nuage 1s.', test: function (e) { return e.t === 'orb' && e.bohr && e.n === 1; } }
    ],
    modele: 'Eₙ = −Ry·Z²/n² et rₙ = n²·a₀/Z, avec Ry = 13,606 eV et a₀ = 52,9 pm. Chaque raie correspond à un saut entre deux niveaux : hν = E_haut − E_bas.',
    limite: 'Le modèle de Bohr échoue pour l’hélium. Il n’explique ni la structure fine des raies ni leurs intensités, et il prête à l’état fondamental un moment cinétique ħ alors que l’expérience donne zéro.',
    fiche: { enonce: 'L’énergie de l’atome est quantifiée ; un photon emporte la différence entre deux niveaux.', formule: 'Eₙ = −13,606 eV·Z²/n² ; hν = E_haut − E_bas', sources: ['bohr', 'codata', 'nistIE'] }
  });

  C.push({
    id: 'franckhertz', titre: 'Des chocs quantifiés', date: '1914', annee: 1914, qui: 'Franck, Hertz', instrument: 'franckhertz',
    intro: 'Bohr affirme que l’atome n’accepte que des paquets d’énergie précis. James Franck et Gustav Hertz le vérifient sans lumière : ils bombardent de la vapeur de mercure avec des électrons d’énergie croissante et mesurent le courant qui traverse le tube.',
    question: 'Un atome peut-il absorber n’importe quelle quantité d’énergie lors d’un choc ?',
    etapes: [
      { k: 'predire', id: 'fh-forme', type: 'choix', texte: 'Que devrait faire le courant quand la tension accélératrice augmente, si l’atome est quantifié ?', options: ['Il augmente régulièrement', 'Il chute à intervalles réguliers', 'Il reste nul'], bon: 1,
        apres: 'Chaque fois que les électrons atteignent l’énergie du premier niveau excité, ils la cèdent au mercure et ne passent plus la contre-tension : le courant s’effondre.' },
      { k: 'faire', texte: 'Dans l’instrument Franck-Hertz, balaie la tension de 0 à 30 V.', test: function (e) { return e.t === 'fh' && e.minima >= 3; } },
      { k: 'predire', id: 'fh-ecart', type: 'nombre', unite: 'V', tol: 0.03, texte: 'Le premier niveau excité du mercure atteint par choc est à 39 412 cm⁻¹ au-dessus du fondamental (1 cm⁻¹ = 1,2398·10⁻⁴ eV). Quel écart de tension attends-tu entre deux creux ?',
        vrai: function () { return 39412.300 * P.CM_EV; }, apres: '39 412 × 1,2398·10⁻⁴ ≈ 4,89 eV, donc 4,89 V. Franck et Hertz mesuraient environ 4,9 V.' },
      { k: 'predire', id: 'fh-uv', type: 'nombre', unite: 'nm', tol: 0.01, texte: 'En retombant, l’atome de mercure réémet cette énergie sous forme de lumière. Quelle longueur d’onde ? (λ = 1 239,84 / E, en nm si E est en eV)',
        vrai: function () { return P.nmAir(P.HC / (39412.300 * P.CM_EV)); }, apres: '1 239,84 / 4,887 ≈ 253,7 nm : de l’ultraviolet, que Franck et Hertz ont aussi observé.' }
    ],
    modele: 'Un électron ne cède son énergie à un atome que par paquets égaux à l’écart entre deux niveaux. L’écart entre les creux du courant mesure directement l’énergie du premier niveau excité.',
    limite: 'L’expérience prouve la quantification, mais ne dit rien de la forme du nuage électronique ni des niveaux qui ne sont pas atteints par choc.',
    fiche: { enonce: 'Les chocs entre électrons et atomes échangent l’énergie par paquets : les niveaux d’énergie existent aussi hors de la lumière.', formule: 'ΔU entre creux = E₁/e ≈ 4,9 V pour le mercure', sources: ['fh', 'mercure'] }
  });

  C.push({
    id: 'isotopes', titre: 'Le deutérium', date: '1931–1932', annee: 1932, qui: 'Urey, Brickwedde, Murphy', instrument: 'atome', elements: [1], isotopes: true,
    intro: 'En 1931, Harold Urey cherche un isotope lourd de l’hydrogène. Ferdinand Brickwedde concentre l’isotope de masse 2 en évaporant lentement de l’hydrogène liquide ; Urey le repère ensuite par spectroscopie.',
    question: 'Comment voir la masse du noyau dans la couleur d’une raie ?',
    etapes: [
      { k: 'predire', id: 'iso-dl', type: 'nombre', unite: 'nm', tol: 0.25, texte: 'Le noyau de deutérium est deux fois plus lourd que le proton. La constante de Rydberg dépend de la masse du noyau M : Ry_M = Ry∞/(1 + mₑ/M). De combien la raie Hα (656,28 nm) se décale-t-elle ? Indice : mₑ/M vaut 1/1836 pour H et 1/3670 pour D.',
        vrai: function () { return P.nmAir(P.HC / (P.ryM(1, 'H') * 5 / 36)) - P.nmAir(P.HC / (P.ryM(1, 'D') * 5 / 36)); }, apres: '656,28 × (1/1836 − 1/3670) ≈ 0,18 nm, vers le bleu.' },
      { k: 'faire', texte: 'Dans l’atome, au-dessus des cases, choisis l’isotope D (deutérium).', test: function (e) { return e.t === 'iso' && e.iso === 'D'; } },
      { k: 'faire', texte: 'Observe la raie Hα du deutérium, puis active la loupe du spectre pour la voir à côté de celle de l’hydrogène.', test: function (e, S) { return S.raies['H:1:3-2:D'] && S.raies['H:1:3-2'] && e.t === 'loupe'; } }
    ],
    modele: 'Le noyau n’est pas immobile : l’électron et le noyau tournent autour de leur centre de masse. Il faut remplacer la masse de l’électron par la masse réduite μ = mₑM/(mₑ + M). Les raies du deutérium sont décalées de 0,027 % vers le bleu.',
    limite: 'L’écart est minuscule : 0,18 nm sur 656 nm. Il faut un spectromètre très résolvant, et Urey a d’abord dû enrichir son échantillon.',
    fiche: { enonce: 'Les raies d’un atome dépendent légèrement de la masse de son noyau : on peut distinguer les isotopes par spectroscopie.', formule: 'Ry_M = Ry∞/(1 + mₑ/M)', sources: ['urey', 'codata'] }
  });

  C.push({
    id: 'orbitales', titre: 'Des orbites aux orbitales', date: '1926', annee: 1926, qui: 'Schrödinger', instrument: 'orbitales',
    intro: 'En 1926, Erwin Schrödinger remplace les orbites par des ondes. L’électron n’a plus de trajectoire : on ne connaît que la probabilité de le trouver en chaque point. Trois nombres entiers, n, l et m, fixent la forme de ce nuage.',
    question: 'À quoi ressemble l’électron de l’hydrogène, et que reste-t-il des orbites de Bohr ?',
    etapes: [
      { k: 'faire', texte: 'Dans l’instrument Orbitales, affiche l’orbitale 2s et repère la sphère sombre où l’électron ne se trouve jamais.', test: function (e) { return e.t === 'orb' && e.n === 2 && e.l === 0; } },
      { k: 'predire', id: 'orb-3s', type: 'nombre', unite: 'nœuds', tol: 0, texte: 'Combien de nœuds radiaux (sphères de probabilité nulle) l’orbitale 3s possède-t-elle ?', vrai: function () { return 2; }, apres: 'n − l − 1 = 3 − 0 − 1 = 2.' },
      { k: 'faire', texte: 'Vérifie avec l’orbitale 3s.', test: function (e) { return e.t === 'orb' && e.n === 3 && e.l === 0; } },
      { k: 'predire', id: 'orb-d', type: 'nombre', unite: 'nœuds', tol: 0, texte: 'Combien de nœuds angulaires (plans ou cônes de probabilité nulle) possède une orbitale d ?', vrai: function () { return 2; }, apres: 'Il y en a l = 2. Une orbitale 3d n’a donc aucun nœud radial.' },
      { k: 'faire', texte: 'Affiche une orbitale 3d.', test: function (e) { return e.t === 'orb' && e.n === 3 && e.l === 2; } },
      { k: 'predire', id: 'orb-r2p', type: 'nombre', unite: 'a₀', tol: 0.05, texte: 'Pour l’état n = 2, Bohr place l’électron sur une orbite de rayon 4 a₀. Selon Schrödinger, quelle est la distance moyenne ⟨r⟩ de l’électron 2p au noyau ?',
        vrai: function () { return P.rMoyen(2, 1, 1); }, apres: '⟨r⟩ = (3n² − l(l + 1))/2 = (12 − 2)/2 = 5 a₀. Le rayon le plus probable, lui, vaut 4 a₀.' },
      { k: 'faire', texte: 'Compare l’orbite de Bohr et le nuage 2p.', test: function (e) { return e.t === 'orb' && e.bohr && e.n === 2 && e.l === 1; } }
    ],
    modele: 'ψ(r, θ, φ) = R_nl(r)·Y_lm(θ, φ). L’orbitale compte n − l − 1 nœuds radiaux et l nœuds angulaires. La distance moyenne vaut ⟨r⟩ = a₀(3n² − l(l + 1))/(2Z). Les énergies restent celles de Bohr pour l’hydrogène.',
    limite: 'On ne sait résoudre exactement l’équation de Schrödinger que pour un seul électron. Dès l’hélium, il faut des approximations.',
    fiche: { enonce: 'L’électron est décrit par une fonction d’onde ; ses nombres quantiques n, l et m fixent l’énergie et la forme du nuage.', formule: 'ψ = R_nl(r)·Y_lm(θ, φ) ; nœuds : n − l − 1 radiaux, l angulaires', sources: ['schrodinger', 'codata'] }
  });

  C.push({
    id: 'spin', titre: 'Le spin', date: '1922–1925', annee: 1922, qui: 'Stern, Gerlach, Uhlenbeck, Goudsmit', instrument: 'magnetique', elements: [11],
    intro: 'La raie jaune du sodium est en réalité double. Et en 1922, Stern et Gerlach envoient un jet d’atomes d’argent dans un aimant non uniforme : le jet se sépare en deux. En 1925, Uhlenbeck et Goudsmit proposent que l’électron porte un moment cinétique propre, le spin, qui ne prend que deux orientations.',
    question: 'D’où vient ce dédoublement ?',
    etapes: [
      { k: 'faire', texte: 'Dans l’atome de sodium, envoie l’électron 3s en 3p et lis dans le journal les deux composantes de la raie D.', test: raie('M:11:3p-3s') },
      { k: 'predire', id: 'spin-h', type: 'choix', texte: 'Un jet d’atomes d’hydrogène dans leur état fondamental traverse l’aimant de Stern et Gerlach. Que voit-on sur l’écran ?', options: ['Une bande continue', 'Deux taches', 'Trois taches'], bon: 1,
        apres: 'Deux taches : l’électron 1s n’a pas de moment orbital, seul son spin ½ compte, avec deux orientations (Phipps et Taylor, 1927).' },
      { k: 'faire', texte: 'Dans l’instrument Champ B, mode Stern-Gerlach, envoie un jet d’hydrogène, puis compare avec la prévision classique.', test: function (e, S) { if (e.t === 'sg' && e.Z === 1 && e.classique) S.prog.sgc = 1; return e.t === 'sg' && e.Z === 1 && S.prog.sgc; } },
      { k: 'predire', id: 'spin-o', type: 'nombre', unite: 'taches', tol: 0, texte: 'Le niveau fondamental de l’oxygène est ³P₂ : J = 2. Combien de taches ?', vrai: function () { return 5; }, apres: '2J + 1 = 5 taches.' },
      { k: 'faire', texte: 'Vérifie avec l’oxygène, puis avec l’hélium (¹S₀).', test: function (e, S) { if (e.t === 'sg' && e.Z === 8) S.prog.sg8 = 1; return e.t === 'sg' && e.Z === 2 && S.prog.sg8; } }
    ],
    modele: 'L’électron possède un spin s = ½ dont la projection vaut ±½. Combiné au moment orbital, il donne un moment cinétique total J dont la projection ne prend que 2J + 1 valeurs. Le couplage spin-orbite sépare les niveaux 3p₁/₂ et 3p₃/₂ du sodium : d’où le doublet.',
    limite: 'Le spin n’a pas d’équivalent classique. Il n’apparaît pas dans l’équation de Schrödinger : il faut l’ajouter à la main, ou passer à l’équation relativiste de Dirac.',
    fiche: { enonce: 'L’électron porte un spin ½ ; la projection du moment cinétique total est quantifiée en 2J + 1 valeurs.', formule: 'm_J = −J … +J ; déviation ∝ g_J·m_J', sources: ['sg', 'spin', 'nistHB'] }
  });

  C.push({
    id: 'zeeman', titre: 'L’effet Zeeman', date: '1896', annee: 1896, qui: 'Zeeman, Lorentz', instrument: 'magnetique',
    intro: 'En 1896, Pieter Zeeman place une flamme entre les pôles d’un électroaimant. Les raies s’élargissent, puis se séparent en plusieurs composantes. Le nombre de composantes dépend de la raie.',
    question: 'Pourquoi certaines raies se séparent-elles en trois, d’autres en quatre ou six ?',
    etapes: [
      { k: 'faire', texte: 'Dans l’instrument Champ B, mode Effet Zeeman, observe la raie du calcium à 422,67 nm avec un champ de 1 T ou plus.', test: function (e) { return e.t === 'zeeman' && e.raie === 'Ca' && e.B >= 1; } },
      { k: 'predire', id: 'zee-d1', type: 'nombre', unite: 'composantes', tol: 0, texte: 'La raie D1 du sodium relie ²P₁/₂ (g = 2/3) à ²S₁/₂ (g = 2). Avec Δm = 0 ou ±1, combien de composantes ?', vrai: function () { return 4; }, apres: 'm passe de ±½ à ±½ : quatre combinaisons, toutes d’énergies différentes parce que les deux facteurs g diffèrent.' },
      { k: 'faire', texte: 'Vérifie avec la raie D1, puis observe la raie D2.', test: function (e, S) { if (e.t === 'zeeman' && e.raie === 'D1' && e.B > 0) S.prog.zd1 = 1; return e.t === 'zeeman' && e.raie === 'D2' && e.B > 0 && S.prog.zd1; } }
    ],
    modele: 'Dans un champ B, chaque niveau se divise en 2J + 1 sous-niveaux décalés de μ_B·B·g_J·m_J. Si les deux niveaux d’une raie ont le même g, on voit trois composantes (effet « normal ») ; sinon, davantage (effet « anormal »), signe du spin.',
    limite: 'En champ fort, le couplage entre spin et orbite se rompt et le motif change : c’est l’effet Paschen-Back, non simulé ici.',
    fiche: { enonce: 'Un champ magnétique sépare les raies en composantes qui révèlent le moment cinétique et le spin des niveaux.', formule: 'ΔE = μ_B·B·(g_haut·m_haut − g_bas·m_bas)', sources: ['zeeman', 'calcium', 'codata'] }
  });

  C.push({
    id: 'pauli', titre: 'Ranger les électrons', date: '1925–1936', annee: 1925, qui: 'Pauli, Hund, Madelung', instrument: 'atome', elements: [6, 7, 8], aussi: ['tableau'],
    intro: 'Comment se répartissent plusieurs électrons ? Pauli (1925) interdit à deux électrons d’avoir les quatre mêmes nombres quantiques : deux au plus par orbitale, de spins opposés. Hund (vers 1925) observe qu’ils occupent d’abord seuls les orbitales d’une sous-couche, spins parallèles. La règle n + l, énoncée par Madelung en 1936, donne l’ordre de remplissage.',
    question: 'Ces règles suffisent-elles à prévoir la configuration de chaque atome ?',
    etapes: [
      { k: 'predire', id: 'pauli-n', type: 'nombre', unite: 'électrons', tol: 0, texte: 'Combien d’électrons célibataires l’azote (Z = 7) possède-t-il dans son état fondamental ?', vrai: function () { return 3; }, apres: '1s² 2s² 2p³ : les trois électrons 2p occupent chacun une orbitale, spins parallèles.' },
      { k: 'faire', texte: 'Choisis l’azote dans l’onglet Éléments, retire ses cinq électrons de la couche n = 2 (garde le cœur 1s²), puis reconstruis-le case par case jusqu’à l’état fondamental.', test: function (e, S) { return e.t === 'etat' && e.Z === 7 && e.N === 7 && e.fond && (S.prog.nu7 || S.prog.co7); } },
      { k: 'predire', id: 'pauli-cr', type: 'choix', texte: 'La règle de Klechkowski donne [Ar] 4s² 3d⁴ pour le chrome (Z = 24). Que mesure-t-on ?', options: ['[Ar] 4s² 3d⁴, comme prévu', '[Ar] 4s¹ 3d⁵'], bon: 1,
        apres: 'Le NIST donne [Ar] 3d⁵ 4s, de terme ⁷S₃ : six électrons célibataires. Le cuivre fait de même : [Ar] 3d¹⁰ 4s.' },
      { k: 'faire', texte: 'Dans l’instrument Tableau, clique le chrome puis le cuivre pour lire leurs configurations mesurées.', test: function (e, S) { if (e.t === 'tabZ' && (e.Z === 24 || e.Z === 29)) S.prog['cfg' + e.Z] = 1; return S.prog.cfg24 && S.prog.cfg29; } }
    ],
    modele: 'Pauli : deux électrons au plus par orbitale, de spins opposés. Hund : dans une sous-couche, la multiplicité de spin la plus grande est la plus basse en énergie. Klechkowski : on remplit par n + l croissant, puis par n croissant.',
    limite: 'La règle de remplissage connaît des exceptions (chrome et cuivre parmi les 36 premiers éléments). Ces règles rangent les électrons mais ne donnent aucune énergie.',
    fiche: { enonce: 'Les électrons se rangent selon le principe de Pauli, la règle de Hund et l’ordre n + l, avec quelques exceptions.', formule: '2 e⁻ par orbitale ; 2(2l + 1) par sous-couche ; ordre n + l puis n', sources: ['pauli', 'hund', 'aufbau', 'nistIE'] }
  });

  C.push({
    id: 'slater', titre: 'L’écrantage', date: '1930', annee: 1930, qui: 'Slater', instrument: 'atome', elements: [6, 7, 8, 11],
    intro: 'Un électron externe ne voit pas toute la charge du noyau : les électrons plus internes l’écrantent. En 1930, John Slater propose des règles simples pour calculer la charge effective Z* = Z − σ et l’énergie de chaque électron.',
    question: 'Une règle aussi simple peut-elle prévoir les énergies d’ionisation ?',
    etapes: [
      { k: 'predire', id: 'slater-na', type: 'nombre', unite: '', tol: 0.02, texte: 'Pour l’électron 3s du sodium (Z = 11), les 8 électrons de la couche n = 2 écrantent chacun 0,85 et les 2 électrons 1s écrantent chacun 1. Que vaut Z* ?',
        vrai: function () { return 2.2; }, apres: 'σ = 8 × 0,85 + 2 × 1 = 8,8 ; Z* = 11 − 8,8 = 2,2.' },
      { k: 'faire', texte: 'Dans le sodium, sélectionne l’électron 3s et lis son calcul dans le bilan.', test: function (e) { return e.t === 'sel' && e.Z === 11 && e.id === '3s'; } },
      { k: 'predire', id: 'slater-no', type: 'choix', texte: 'D’après les mesures, qui retient le mieux son électron externe ?', options: ['L’azote', 'L’oxygène'], bon: 0,
        apres: 'L’azote : 14,53 eV contre 13,62 eV. Le quatrième électron 2p de l’oxygène doit partager une orbitale, ce qui le rend plus facile à arracher.' },
      { k: 'faire', texte: 'Ionise l’azote puis l’oxygène depuis leur état fondamental : le modèle de Slater les range dans l’ordre inverse.', test: function (e, S) { if (e.t === 'ionise' && e.neutreFond && (e.Z === 7 || e.Z === 8)) S.prog['no' + e.Z] = 1; return S.prog.no7 && S.prog.no8; } },
      { k: 'faire', texte: 'Dans le carbone, envoie un électron 2s en 2p : 2s¹ 2p³. Le modèle affiche 0 eV, parce qu’il confond 2s et 2p.', test: function (e) { return e.t === 'etat' && e.Z === 6 && e.conf === '1s² 2s¹ 2p³'; } }
    ],
    modele: 'Chaque électron porte l’énergie ε = −Ry·(Z*/n*)², avec Z* = Z − σ. L’écran σ compte 0,35 par électron du même groupe (0,30 pour 1s), 0,85 par électron de la couche n − 1 et 1 par électron plus interne.',
    limite: 'Slater confond ns et np, ignore les spins, rate l’inversion azote–oxygène et se trompe d’état fondamental dès le scandium. Pour aller plus loin, il faut résoudre l’équation de Schrödinger numériquement.',
    fiche: { enonce: 'Les électrons internes écrantent le noyau : un électron externe voit une charge effective Z* = Z − σ.', formule: 'ε = −Ry·(Z*/n*)²', sources: ['slater', 'nistIE'] }
  });

  C.push({
    id: 'periodicite', titre: 'La périodicité', date: '1869–1932', annee: 1869, qui: 'Mendeleïev, Pauling', instrument: 'tableau',
    intro: 'Le 6 mars 1869, Mendeleïev présente un tableau qui range les éléments par masse et par propriétés. Il y laisse des cases vides pour des éléments encore inconnus : le gallium est découvert en 1875, le germanium en 1886. La structure électronique explique ce classement.',
    question: 'Quelles propriétés reviennent périodiquement, et pourquoi ?',
    etapes: [
      { k: 'faire', texte: 'Dans l’instrument Tableau, colore les éléments par énergie d’ionisation.', test: function (e) { return e.t === 'tab' && e.prop === 'ei'; } },
      { k: 'predire', id: 'per-beb', type: 'choix', texte: 'Qui a la plus grande énergie de première ionisation ?', options: ['Le béryllium (Z = 4)', 'Le bore (Z = 5)'], bon: 0,
        apres: 'Le béryllium : 9,32 eV contre 8,30 eV. L’électron 2p du bore est plus éloigné et mieux écranté que les électrons 2s.' },
      { k: 'predire', id: 'per-r', type: 'choix', texte: 'Le long d’une période, de gauche à droite, comment évolue le rayon atomique ?', options: ['Il augmente', 'Il diminue'], bon: 1,
        apres: 'Il diminue : la charge effective augmente alors que les électrons restent dans la même couche.' },
      { k: 'faire', texte: 'Vérifie en colorant le tableau par rayon calculé.', test: function (e) { return e.t === 'tab' && e.prop === 'rcalc'; } },
      { k: 'predire', id: 'per-chi', type: 'choix', texte: 'Quel est l’élément le plus électronégatif ?', options: ['L’oxygène', 'Le fluor', 'Le chlore', 'L’azote'], bon: 1, apres: 'Le fluor, 3,98 sur l’échelle de Pauling.' },
      { k: 'faire', texte: 'Colore le tableau par électronégativité.', test: function (e) { return e.t === 'tab' && e.prop === 'chi'; } }
    ],
    modele: 'L’énergie d’ionisation, le rayon et l’électronégativité varient périodiquement. Ils suivent le remplissage des couches : la charge effective augmente le long d’une période et chute au début de la suivante.',
    limite: 'Des irrégularités (béryllium–bore, azote–oxygène) rappellent que les sous-couches et l’appariement des spins comptent aussi.',
    fiche: { enonce: 'Les propriétés des éléments reviennent périodiquement parce que la structure de la couche externe se répète.', formule: 'Z* croît le long d’une période ; une nouvelle couche fait chuter l’énergie d’ionisation', sources: ['mendeleev', 'nistIE', 'chi', 'rayons', 'pauling'] }
  });

  C.push({
    id: 'ions', titre: 'Les ions et l’octet', date: '1904–1919', annee: 1916, qui: 'Abegg, Kossel, Lewis, Langmuir', instrument: 'tableau', elements: [11, 12, 20],
    intro: 'Le sodium donne Na⁺, le magnésium Mg²⁺, le calcium Ca²⁺, mais jamais Na²⁺. Les énergies d’ionisation successives expliquent cette préférence pour la configuration des gaz nobles.',
    question: 'Pourquoi chaque élément perd-il un nombre précis d’électrons ?',
    etapes: [
      { k: 'faire', texte: 'Dans l’instrument Tableau, affiche les ionisations successives du sodium.', test: function (e) { return e.t === 'succ' && e.Z === 11; } },
      { k: 'predire', id: 'ions-mg', type: 'nombre', unite: 'ᵉ ionisation', tol: 0, texte: 'Pour le magnésium (1s² 2s² 2p⁶ 3s²), quelle ionisation (1, 2, 3…) marque le grand saut d’énergie ?', vrai: function () { return 3; }, apres: 'La 3ᵉ : 15,0 eV puis 80,1 eV. Il faut entamer la couche complète 2p⁶.' },
      { k: 'faire', texte: 'Vérifie sur le graphe du magnésium.', test: function (e) { return e.t === 'succ' && e.Z === 12; } },
      { k: 'faire', texte: 'Dans l’atome, transforme le sodium en Na⁺ : il prend la configuration du néon.', test: function (e) { return e.t === 'etat' && e.Z === 11 && e.N === 10 && e.fond; } },
      { k: 'faire', texte: 'Transforme le calcium en Ca²⁺, configuration de l’argon.', test: function (e) { return e.t === 'etat' && e.Z === 20 && e.N === 18 && e.fond; } }
    ],
    modele: 'Un saut brutal des énergies d’ionisation signale qu’on attaque une couche complète. Les ions les plus courants ont la configuration d’un gaz noble : c’est la règle de l’octet.',
    limite: 'La règle de l’octet est une tendance. Les métaux de transition forment des ions sans configuration de gaz noble, comme Fe²⁺ et Fe³⁺.',
    fiche: { enonce: 'Les éléments perdent ou gagnent des électrons jusqu’à la configuration du gaz noble voisin.', formule: 'Saut d’ionisation ⇔ couche complète', sources: ['nistASD', 'octet'] }
  });

  C.push({
    id: 'moseley', titre: 'Le numéro atomique', date: '1913–1914', annee: 1913, qui: 'Moseley', instrument: 'rayonsx', elements: [6, 8, 11],
    intro: 'Henry Moseley mesure les rayons X émis par une série d’éléments. La racine carrée de leur fréquence augmente d’un pas régulier d’un élément au suivant. Ce n’est pas la masse qui ordonne le tableau, c’est la charge du noyau.',
    question: 'D’où viennent ces rayons X, et que mesurent-ils ?',
    etapes: [
      { k: 'predire', id: 'mos-cu', type: 'nombre', unite: 'eV', tol: 0.03, texte: 'La loi de Moseley donne E(Kα) ≈ ¾·Ry·(Z − 1)², avec Ry = 13,6 eV. Estime l’énergie de la raie Kα du cuivre (Z = 29).',
        vrai: function () { return 8047.78; }, apres: '¾ × 13,6 × 28² ≈ 8 000 eV. La mesure donne 8 047,8 eV (raie Kα1).' },
      { k: 'faire', texte: 'Dans l’atome de carbone, d’oxygène ou de sodium, arrache un électron 1s. Un électron 2p comble le trou en émettant un photon X : c’est la raie Kα. Il faut une batterie assez grande (Atelier).', test: function (e) { return e.t === 'kalpha'; } },
      { k: 'faire', texte: 'Enregistre la raie Kα de trois éléments différents.', test: function (e, S) { return Object.keys(S.moseley).length >= 3; } },
      { k: 'faire', texte: 'Ouvre l’instrument Rayons X et compare tes points aux mesures.', test: vue('rayonsx') },
      { k: 'predire', id: 'mos-coni', type: 'choix', texte: 'Par la masse (cobalt 58,9 ; nickel 58,7), le nickel viendrait avant le cobalt. Les rayons X tranchent-ils ?', options: ['Oui : le cobalt passe avant le nickel', 'Non : l’ordre des masses est le bon'], bon: 0,
        apres: 'Les raies Kα donnent Z = 27 pour le cobalt et Z = 28 pour le nickel : le cobalt passe avant.' }
    ],
    modele: 'La raie Kα est émise quand un électron 2p comble un trou en 1s. Il voit le noyau écranté par l’électron 1s restant, soit une charge d’environ Z − 1 : E ≈ Ry·(Z − 1)²·(1 − 1/4).',
    limite: 'La loi est approchée : l’écran n’est pas exactement 1 et, pour les éléments lourds, les corrections relativistes deviennent sensibles.',
    fiche: { enonce: 'Le numéro atomique Z, charge du noyau, ordonne le tableau périodique.', formule: '√ν ∝ (Z − 1) ; E(Kα) ≈ ¾·Ry·(Z − 1)²', sources: ['moseley', 'xdb'] }
  });

  C.push({
    id: 'photoelectrons', titre: 'Les photoélectrons', date: '1905–1967', annee: 1905, qui: 'Einstein, Siegbahn', instrument: 'pes', elements: [10, 11],
    intro: 'En 1905, Einstein explique l’effet photoélectrique : la lumière arrive par grains d’énergie hν, et un électron n’est arraché que si un seul grain suffit. Soixante ans plus tard, Kai Siegbahn en fait un outil : mesurer l’énergie des électrons éjectés révèle chaque sous-couche de l’atome.',
    question: 'Peut-on voir directement les couches électroniques ?',
    etapes: [
      { k: 'predire', id: 'pe-seuil', type: 'choix', texte: 'Des photons de 4 eV éclairent du sodium (énergie d’ionisation 5,14 eV). Si on multiplie l’intensité de la lumière par mille ?', options: ['Les électrons finissent par sortir', 'Aucun électron ne sort'], bon: 1, apres: 'Chaque photon agit seul : à 4 eV, aucun ne peut arracher un électron, quelle que soit l’intensité.' },
      { k: 'faire', texte: 'Dans l’instrument Photoélectrons, choisis le sodium et une lampe UV de moins de 5 eV : rien ne sort. Monte ensuite au-dessus du seuil.', test: function (e, S) { if (e.t === 'pes' && e.Z === 11 && e.hv < 5.1) S.prog.pes0 = 1; return e.t === 'pes' && e.Z === 11 && e.hv > 5.2 && S.prog.pes0; } },
      { k: 'predire', id: 'pe-ke', type: 'nombre', unite: 'eV', tol: 0.03, texte: 'Avec des photons de 10 eV, quelle énergie cinétique pour l’électron 3s du sodium ?', vrai: function () { return 10 - P.EL[11].ei; }, apres: '10 − 5,14 = 4,86 eV.' },
      { k: 'predire', id: 'pe-ne', type: 'nombre', unite: 'pics', tol: 0, texte: 'Avec une source de rayons X, combien de pics la mesure montre-t-elle pour le néon (1s² 2s² 2p⁶) ?', vrai: function () { return 3; }, apres: 'Trois : 1s vers 870 eV, 2s vers 48 eV, 2p vers 22 eV.' },
      { k: 'faire', texte: 'Éclaire le néon avec la source Al Kα et compare les pics du modèle aux repères mesurés.', test: function (e) { return e.t === 'pes' && e.Z === 10 && e.src !== 'uv'; } }
    ],
    modele: 'E_cinétique = hν − E_liaison. Chaque sous-couche donne un pic dont l’aire suit le nombre d’électrons : la structure en couches se lit directement.',
    limite: 'Le modèle de Slater met 2s et 2p à la même énergie : il ne montre que deux pics pour le néon, la mesure trois. Il faut un calcul plus fin.',
    fiche: { enonce: 'Un photon arrache un électron si hν dépasse son énergie de liaison ; mesurer l’énergie des électrons révèle les sous-couches.', formule: 'E_c = hν − E_liaison', sources: ['einstein05', 'xps', 'xdb1'] }
  });

  C.push({
    id: 'spectres', titre: 'Lire la lumière des étoiles', date: '1814–1868', annee: 1859, qui: 'Fraunhofer, Kirchhoff, Bunsen, Janssen, Lockyer', instrument: 'spectres',
    intro: 'Vers 1814, Fraunhofer découvre des raies sombres dans le spectre du Soleil. En 1859, Kirchhoff montre qu’elles coïncident avec les raies brillantes des lampes : le Soleil contient du sodium. En 1868, pendant une éclipse, une raie jaune inconnue apparaît.',
    question: 'Peut-on savoir de quoi est fait un astre sans y aller ?',
    etapes: [
      { k: 'predire', id: 'sp-h', type: 'choix', texte: 'De la lumière blanche traverse de l’hydrogène froid. Voit-on les raies de Balmer en absorption ?', options: ['Oui, les quatre raies sombres', 'Non, aucune raie visible'], bon: 1, apres: 'Non : les raies de Balmer partent du niveau n = 2, vide dans un gaz froid.' },
      { k: 'faire', texte: 'Dans l’instrument Spectres, compare émission et absorption du sodium.', test: function (e, S) { if (e.t === 'spectre' && e.mode === 'emission' && e.lampe === 'Na') S.prog.spe = 1; return e.t === 'spectre' && e.mode === 'absorption' && e.lampe === 'Na' && S.prog.spe; } },
      { k: 'faire', texte: 'Dans le spectre du Soleil, identifie au moins six raies avec les lampes de comparaison.', test: function (e) { return e.t === 'soleil' && e.ident >= 6; } },
      { k: 'faire', texte: 'Mode Éclipse de 1868 : compare la raie jaune au sodium, puis à l’hélium.', test: function (e, S) { if (e.t === 'eclipse' && e.comp === 'Na') S.prog.ecna = 1; return e.t === 'eclipse' && e.comp === 'He' && S.prog.ecna; } },
      { k: 'faire', texte: 'Identifie trois échantillons mystères.', test: function (e) { return e.t === 'mystere' && e.reussis >= 3; } }
    ],
    modele: 'Un gaz chaud émet ses raies ; un gaz froid traversé par une lumière continue absorbe ces mêmes longueurs d’onde, à partir de son niveau fondamental. Chaque élément a sa signature.',
    limite: 'L’intensité et la largeur des raies dépendent aussi de la température, de la pression et du mouvement de la source : il faut toute l’astrophysique pour en tirer des abondances.',
    fiche: { enonce: 'Chaque élément émet et absorbe à des longueurs d’onde qui lui sont propres : la spectroscopie analyse la matière à distance.', formule: 'raie sombre (absorption) = raie brillante (émission), même λ', sources: ['kirchhoff', 'fraunhofer', 'helium', 'lampes'] }
  });

  C.push({
    id: 'laser', titre: 'Le laser', date: '1917–1960', annee: 1960, qui: 'Einstein, Maiman, Javan', instrument: 'laser',
    intro: 'En 1917, Einstein montre qu’un photon peut provoquer l’émission d’un photon identique par un atome excité : l’émission stimulée. Il faudra attendre 1960 pour que Theodore Maiman en tire le premier laser, avec un cristal de rubis.',
    question: 'Comment obliger des atomes à émettre tous la même lumière ?',
    etapes: [
      { k: 'predire', id: 'la-2', type: 'choix', texte: 'Avec seulement deux niveaux pompés par la lumière, peut-on mettre plus d’atomes en haut qu’en bas ?', options: ['Oui, en pompant assez fort', 'Non, jamais plus de la moitié'], bon: 1, apres: 'Non : la lumière de pompe stimule autant de descentes que de montées.' },
      { k: 'faire', texte: 'Dans l’instrument Laser, choisis 2 niveaux et pompe au maximum : aucune inversion.', test: function (e, S) { return e.t === 'laserReglage' && S.xp.laser && S.xp.laser.schema === 'deux' && S.xp.laser.W >= 3.9; } },
      { k: 'faire', texte: 'Passe au rubis (3 niveaux) et trouve le pompage qui déclenche l’effet laser.', test: function (e) { return e.t === 'laser' && e.schema === 'trois'; } },
      { k: 'predire', id: 'la-4', type: 'choix', texte: 'Avec quatre niveaux, le seuil de pompage sera-t-il plus haut ou plus bas ?', options: ['Plus haut', 'Plus bas'], bon: 1, apres: 'Plus bas : le niveau bas du laser reste vide, toute excitation compte comme inversion.' },
      { k: 'faire', texte: 'Fais fonctionner le laser à quatre niveaux avec un pompage inférieur à 0,5 / τ.', test: function (e) { return e.t === 'laser' && e.schema === 'quatre' && e.W < 0.5; } }
    ],
    modele: 'Gain = K·(N_haut − N_bas). Le laser démarre quand le gain compense les pertes du miroir de sortie. Il faut une inversion de population, impossible avec deux niveaux.',
    limite: 'La simulation ne décrit ni les modes de la cavité ni la cohérence de la lumière, qui font du laser une source si particulière.',
    fiche: { enonce: 'L’émission stimulée amplifie la lumière quand il y a plus d’atomes excités que d’atomes au niveau bas.', formule: 'seuil : K·(N_haut − N_bas)·τ_cavité = 1', sources: ['einstein17', 'maiman', 'hene'] }
  });

  C.push({
    id: 'liaison', titre: 'La liaison chimique', date: '1927–1932', annee: 1927, qui: 'Burrau, Heitler, London, Lennard-Jones, Mulliken', instrument: 'liaison',
    intro: 'Un an après l’équation de Schrödinger, Øyvind Burrau résout exactement l’ion H₂⁺, et Walter Heitler et Fritz London expliquent la liaison de H₂ par la mécanique quantique. En 1929, Lennard-Jones utilise les orbitales moléculaires et prévoit que l’oxygène a deux électrons célibataires.',
    question: 'Pourquoi deux atomes restent-ils collés ?',
    etapes: [
      { k: 'predire', id: 'li-courbe', type: 'choix', texte: 'Un électron partagé entre deux protons (H₂⁺). Quand on rapproche les noyaux, que fait l’énergie ?', options: ['Elle baisse toujours', 'Elle passe par un minimum', 'Elle monte toujours'], bon: 1,
        apres: 'Elle passe par un minimum : trop loin, rien ne lie les noyaux ; trop près, ils se repoussent. Le minimum fixe la longueur de la liaison.' },
      { k: 'faire', texte: 'Dans l’instrument Liaison, déplace les noyaux jusqu’au minimum de la courbe liante.', test: function (e) { return e.t === 'h2p' && e.min; } },
      { k: 'faire', texte: 'Affiche l’orbitale antiliante et observe le plan nodal entre les noyaux.', test: function (e) { return e.t === 'h2p' && e.anti; } },
      { k: 'predire', id: 'li-he2', type: 'nombre', unite: '', tol: 0, texte: 'Dans He₂, quatre électrons remplissent σ1s et σ*1s. Quel est l’ordre de liaison ?', vrai: function () { return 0; }, apres: '(2 − 2)/2 = 0 : He₂ n’existe pas comme molécule stable.' },
      { k: 'faire', texte: 'Vue Orbitales moléculaires : vérifie avec He₂.', test: function (e) { return e.t === 'om' && e.mol === 'He₂'; } },
      { k: 'predire', id: 'li-o2', type: 'nombre', unite: 'électrons', tol: 0, texte: 'Combien d’électrons célibataires la théorie des orbitales moléculaires prévoit-elle pour O₂ ?', vrai: function () { return 2; }, apres: 'Deux, dans les deux orbitales π*2p, selon la règle de Hund : O₂ est paramagnétique.' },
      { k: 'faire', texte: 'Vérifie avec O₂, puis compare avec N₂ (ordre 3).', test: function (e, S) { if (e.t === 'om' && e.mol === 'O₂') S.prog.omO2 = 1; return e.t === 'om' && e.mol === 'N₂' && S.prog.omO2; } }
    ],
    modele: 'Les orbitales atomiques se combinent : la somme accumule l’électron entre les noyaux (liante), la différence l’en chasse (antiliante). L’ordre de liaison vaut la moitié de la différence entre électrons liants et antiliants.',
    limite: 'La combinaison de deux orbitales 1s ne donne qu’environ deux tiers de l’énergie de liaison de H₂⁺. Les diagrammes d’orbitales moléculaires restent qualitatifs ; une chimie quantitative demande des calculs bien plus lourds.',
    fiche: { enonce: 'La liaison covalente vient du partage d’électrons dans des orbitales moléculaires liantes ; l’ordre de liaison et le magnétisme en découlent.', formule: 'ordre = (n_liants − n_antiliants)/2', sources: ['burrau', 'hl', 'om', 'webbook'] }
  });

  C.push({
    id: 'calcul', titre: 'Le calcul numérique', date: '1965', annee: 1965, qui: 'Kohn, Sham', instrument: 'atome', elements: [6, 21, 26],
    intro: 'En 1965, Walter Kohn et Lu Jeu Sham ramènent un atome à des électrons indépendants qui se déplacent dans un potentiel moyen, calculé à partir de la densité électronique. On résout alors l’équation de Schrödinger numériquement, électron par électron, jusqu’à la cohérence. C’est ce que fait le « calcul numérique » du simulateur.',
    question: 'Un vrai calcul fait-il mieux que les règles de Slater ?',
    etapes: [
      { k: 'predire', id: 'ca-sc', type: 'choix', texte: 'Pour le scandium (Z = 21), les règles de Slater placent [Ar] 4s² 4p¹ sous [Ar] 3d¹ 4s². Que donne la mesure ?', options: ['[Ar] 3d¹ 4s²', '[Ar] 4s² 4p¹'], bon: 0, apres: 'Le NIST donne [Ar] 3d 4s², de terme ²D₃/₂.' },
      { k: 'faire', texte: 'Dans le bilan de l’atome, choisis « Calcul numérique (LDA) ».', test: function (e) { return e.t === 'modele' && e.modele === 'lda'; } },
      { k: 'faire', texte: 'Excite le carbone en 1s² 2s¹ 2p³ : cette fois, l’excitation coûte de l’énergie.', test: function (e) { return e.t === 'etat' && e.Z === 6 && e.conf === '1s² 2s¹ 2p³' && e.modele === 'lda'; } },
      { k: 'faire', texte: 'Choisis le scandium et envoie l’électron 3d en 4p : le calcul confirme que 3d¹ 4s² est le plus bas.', test: function (e) { return e.t === 'excite' && e.Z === 21 && e.de === '3d' && e.vers === '4p'; } },
      { k: 'predire', id: 'ca-fe', type: 'nombre', unite: 'électrons 4s', tol: 0, texte: 'Le fer ([Ar] 3d⁶ 4s²) perd deux électrons pour donner Fe²⁺. Combien d’électrons 4s lui reste-t-il ?', vrai: function () { return 0; }, apres: 'Aucun : Fe²⁺ vaut [Ar] 3d⁶ (NIST). Les électrons 4s, remplis en premier, partent aussi en premier.' },
      { k: 'faire', texte: 'Dans le fer, ionise les deux électrons 4s.', test: function (e) { return e.t === 'etat' && e.Z === 26 && e.N === 24 && e.fond; } }
    ],
    modele: 'Équations de Kohn et Sham dans l’approximation locale (échange de Dirac-Slater, corrélation de Perdew et Zunger), résolues sur une grille radiale. Le calcul distingue 2s de 2p, place 3d et 4s dans le bon ordre et reproduit les exceptions du chrome et du cuivre. Pour la plupart des éléments, ses énergies d’ionisation s’écartent de moins de 15 % de la mesure (jusqu’à 22 % pour l’oxygène, le cobalt et le nickel).',
    limite: 'Sans polarisation de spin, le calcul ignore la règle de Hund : il rate encore l’inversion azote–oxygène et se trompe d’environ 20 % pour le cobalt et le nickel. La coupure de Latter, utilisée ici pour les états excités, est elle-même une approximation critiquée.',
    fiche: { enonce: 'On peut calculer un atome en résolvant numériquement l’équation de Schrödinger dans le potentiel moyen créé par tous les électrons.', formule: '[−½∇² + V_noyau + V_Hartree + v_xc]φᵢ = εᵢφᵢ', sources: ['ks', 'pz', 'latter', 'nistIons'] }
  });

  root.Parcours = C;
})(window);
