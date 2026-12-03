/* Nuage — données mesurées et sources. Chaque tableau indique sa provenance. */
(function (root) {
  'use strict';
  var D = {};

  /* Éléments 21 à 36 : énergie de première ionisation (eV), terme fondamental, configuration.
     Source : NIST ASD, Ground Levels and Ionization Energies. */
  D.EL2 = [
    [21, 'Sc', 'Scandium', 45, 6.56149, '²D₃/₂'],
    [22, 'Ti', 'Titane', 48, 6.828120, '³F₂'],
    [23, 'V', 'Vanadium', 51, 6.746187, '⁴F₃/₂'],
    [24, 'Cr', 'Chrome', 52, 6.76651, '⁷S₃'],
    [25, 'Mn', 'Manganèse', 55, 7.4340380, '⁶S₅/₂'],
    [26, 'Fe', 'Fer', 56, 7.9024681, '⁵D₄'],
    [27, 'Co', 'Cobalt', 59, 7.88101, '⁴F₉/₂'],
    [28, 'Ni', 'Nickel', 58, 7.639878, '³F₄'],
    [29, 'Cu', 'Cuivre', 63, 7.726380, '²S₁/₂'],
    [30, 'Zn', 'Zinc', 64, 9.394197, '¹S₀'],
    [31, 'Ga', 'Gallium', 69, 5.9993020, '²P°₁/₂'],
    [32, 'Ge', 'Germanium', 74, 7.899435, '³P₀'],
    [33, 'As', 'Arsenic', 75, 9.78855, '⁴S°₃/₂'],
    [34, 'Se', 'Sélénium', 80, 9.752368, '³P₂'],
    [35, 'Br', 'Brome', 79, 11.81381, '²P°₃/₂'],
    [36, 'Kr', 'Krypton', 84, 13.9996055, '¹S₀']
  ];
  /* Configurations fondamentales qui s'écartent de la règle de Klechkowski (NIST). */
  D.EXCEPTIONS = { 24: { '3d': 5, '4s': 1 }, 29: { '3d': 10, '4s': 1 } };

  /* Électronégativité de Pauling, Z = 1 à 36 (null : pas de valeur).
     Source : Wikipedia, Electronegativities of the elements (data page). */
  D.CHI = [null, 2.20, null, 0.98, 1.57, 2.04, 2.55, 3.04, 3.44, 3.98, null,
    0.93, 1.31, 1.61, 1.90, 2.19, 2.58, 3.16, null, 0.82, 1.00,
    1.36, 1.54, 1.63, 1.66, 1.55, 1.83, 1.88, 1.91, 1.90, 1.65, 1.81, 2.01, 2.18, 2.55, 2.96, 3.00];

  /* Rayons atomiques (pm) : empirique, et calculé (Clementi, Raimondi, Reinhardt 1967).
     Source : Wikipedia, Atomic radii of the elements (data page). */
  D.R_EMP = [null, 25, 120, 145, 105, 85, 70, 65, 60, 50, 160, 180, 150, 125, 110, 100, 100, 100, 71, 220, 180,
    160, 140, 135, 140, 140, 140, 135, 135, 135, 135, 130, 125, 115, 115, 115, null];
  D.R_CALC = [null, 53, 31, 167, 112, 87, 67, 56, 48, 42, 38, 190, 145, 118, 111, 98, 88, 79, 71, 243, 194,
    184, 176, 171, 166, 161, 156, 152, 149, 145, 142, 136, 125, 114, 103, 94, 88];

  /* Raie Kα1 (eV), Z = 3 à 36. Source : X-Ray Data Booklet, LBNL, tableau 1-2. */
  D.KA1 = { 3: 54.3, 4: 108.5, 5: 183.3, 6: 277, 7: 392.4, 8: 524.9, 9: 676.8, 10: 848.6, 11: 1040.98, 12: 1253.60,
    13: 1486.70, 14: 1739.98, 15: 2013.7, 16: 2307.84, 17: 2622.39, 18: 2957.70, 19: 3313.8, 20: 3691.68,
    21: 4090.6, 22: 4510.84, 23: 4952.20, 24: 5414.72, 25: 5898.75, 26: 6403.84, 27: 6930.32, 28: 7478.15,
    29: 8047.78, 30: 8638.86, 31: 9251.74, 32: 9886.42, 33: 10543.72, 34: 11222.4, 35: 11924.2, 36: 12649 };

  /* Énergies d'ionisation successives (eV). Source : NIST ASD. Entre crochets ou
     parenthèses au NIST : valeurs semi-empiriques ou théoriques, marquées ici « c ». */
  D.EI_SUCC = {
    11: [[5.13907696], [47.28636], [71.6200, 'c'], [98.936, 'c'], [138.404], [172.23, 'c'], [208.504, 'c'], [264.192, 'c'], [299.856, 'c'], [1465.0992, 'c'], [1648.702285, 'c']],
    12: [[7.646236], [15.035271], [80.1436], [109.2654, 'c'], [141.33, 'c'], [186.76, 'c'], [225.02, 'c'], [265.924, 'c'], [327.99, 'c'], [367.489, 'c'], [1761.8049, 'c'], [1962.663889, 'c']],
    13: [[5.985769], [18.82855], [28.447642], [119.9924], [153.8252, 'c'], [190.49, 'c'], [241.76, 'c'], [284.64, 'c'], [330.21, 'c'], [398.65, 'c'], [442.005, 'c'], [2085.97693, 'c'], [2304.140359, 'c']],
    14: [[8.15168], [16.34585], [33.49300], [45.14179], [166.767], [205.279, 'c'], [246.57, 'c'], [303.59, 'c'], [351.28, 'c'], [401.38, 'c'], [476.273, 'c'], [523.415, 'c'], [2437.65805, 'c'], [2673.177958, 'c']]
  };

  /* Raies fortes de lampes, longueurs d'onde dans l'air (nm), intensité relative.
     Source : NIST Handbook of Basic Atomic Spectroscopic Data, tables « Strong Lines ». */
  D.LAMPES = {
    He: { nom: 'Hélium', raies: [[388.865, 300], [396.473, 20], [402.619, 50], [447.148, 200], [471.315, 30], [492.193, 20], [501.568, 100], [504.774, 10], [587.562, 500], [667.815, 200], [706.518, 100], [728.135, 50]] },
    Ne: { nom: 'Néon', raies: [[540.056, 200], [585.249, 200], [588.190, 100], [594.483, 50], [603.000, 100], [607.434, 100], [609.616, 30], [614.306, 100], [616.359, 100], [621.728, 100], [626.650, 100], [633.443, 100], [638.299, 100], [640.225, 200], [650.653, 150], [659.895, 100], [692.947, 1000], [703.241, 800], [717.394, 800], [724.517, 800], [748.887, 300]] },
    Hg: { nom: 'Mercure', raies: [[253.652, 1000], [296.728, 250], [365.015, 600], [404.656, 400], [435.833, 1000], [546.074, 500], [576.960, 50], [579.066, 60]] }
  };
  /* Raies de Fraunhofer (nm). Source : Wikipedia, Fraunhofer lines. */
  D.FRAUNHOFER = [
    ['A', 'O₂ (atmosphère)', 759.370], ['B', 'O₂ (atmosphère)', 686.719], ['C', 'H (Hα)', 656.281], ['a', 'O₂ (atmosphère)', 627.661],
    ['D1', 'Na', 589.592], ['D2', 'Na', 588.995], ['E2', 'Fe', 527.039], ['b1', 'Mg', 518.362], ['b2', 'Mg', 517.270],
    ['F', 'H (Hβ)', 486.134], ['d', 'Fe', 466.814], ['G′', 'H (Hγ)', 434.047], ['G', 'Fe', 430.790], ['h', 'H (Hδ)', 410.175],
    ['H', 'Ca⁺', 396.847], ['K', 'Ca⁺', 393.366]
  ];

  /* Mercure : niveaux utiles (cm⁻¹). Source : NIST Handbook, Energy Levels of Hg I. */
  D.HG = { '6s6p 3P0': 37645.080, '6s6p 3P1': 39412.300, '6s6p 3P2': 44042.977, '6s6p 1P1': 54068.781, limite: 84184.1 };

  /* Probabilités de transition des alcalins (s⁻¹), moyennes pondérées par 2J+1 sur les
     composantes de structure fine. Source : NIST Handbook, tables « Persistent Lines ». */
  D.A_ALC = {
    3: { '2p-2s': 3.69e7, '3d-2p': 6.86e7, '3s-2p': 3.49e7, '4d-2p': 2.23e7, '3p-3s': 3.8e6 },
    11: { '3p-3s': 6.153e7, '3d-3p': 5.41e7, '4s-3p': 2.66e7, '4p-3s': 2.81e6, '5p-3s': 5.54e5 },
    19: { '4p-4s': 3.773e7, '5p-4s': 1.13e6, '3d-4p': 2.61e7 }
  };

  /* Molécules. Sources : Wikipedia, Dihydrogen cation (H₂⁺ exact : Re = 2,00 a₀,
     E = −16,24519 eV) ; NIST Chemistry WebBook (re : H₂ 0,74144 Å, H₂⁺ 1,052 Å,
     O₂ 1,20752 Å ; D₀(H₂) = 36 118 cm⁻¹). */
  D.MOL = { H2p_E: -16.24519, H2p_Re_a0: 2.00, H2p_re_A: 1.052, H2_re_A: 0.74144, H2_D0_cm: 36118, O2_re_A: 1.20752 };

  /* Calcium : raie de résonance 4s4p ¹P°₁ → 4s² ¹S₀, 422,6727 nm (air). Source : NIST Handbook, Ca I. */
  D.CA_RES = 422.6727;
  /* Énergies de liaison des sous-couches des gaz rares néon et argon (eV), moyennées
     sur la structure fine (2J + 1). Source : X-Ray Data Booklet, tableau 1-1. */
  D.PES_MES = { 10: { '1s': 870.2, '2s': 48.5, '2p': 21.63 }, 18: { '1s': 3205.9, '2s': 326.3, '2p': 249.13, '3s': 29.3, '3p': 15.77 } };
  /* Sources de photons de la spectroscopie de photoélectrons (Wikipedia, XPS). */
  D.SOURCES_X = { Mg: 1253.7, Al: 1486.7 };
  /* Laser à rubis : 694,3 nm, durée de fluorescence ≈ 3 ms ; laser He-Ne : 632,8 nm (air). */
  D.LASERS = { rubis: { nm: 694.3, tau: 3e-3 }, hene: { nm: 632.81646 } };

  /* Valeurs calculées par le programme lui-même (lda.js, calcul LDA avec coupure de Latter) :
     1ʳᵉ énergie d'ionisation (eV, états fondamentaux NIST) et raie Kα (eV). */
  D.EI_LDA = [null,12.02,26.309,5.595,9.351,8.305,11.008,13.755,16.605,19.575,22.673,5.423,7.943,5.852,7.839,9.832,11.873,13.981,16.166,4.532,6.358,6.98,7.442,7.169,7.102,8.515,8.823,6.247,6.032,8.27,9.939,5.929,7.659,9.348,11.029,12.724,14.448];
  D.KA_LDA = {"5":196.5,"6":290.4,"7":402.8,"8":533.7,"9":683.1,"10":851,"11":1042.8,"12":1254.7,"13":1486.8,"14":1738.9,"15":2011.1,"16":2303.4,"17":2615.7,"18":2948,"19":3300.9,"20":3674,"21":4068.5,"22":4483.4,"23":4918.7,"24":5375.2,"25":5850.3,"26":6346.6,"27":6863.2,"28":7400.2,"29":7958.2,"30":8535.1,"31":9132.2,"32":9749.4,"33":10386.7,"34":11044.3,"35":11722.1,"36":12420.1};

  /* Masses atomiques citées par l'article « Moseley's law » (Wikipedia). */
  D.MASSES_CONi = { Co: 58.9, Ni: 58.7 };

  /* Sources citées dans l'application. */
  D.SRC = {
    nistIE: ['NIST, Ground Levels and Ionization Energies for the Neutral Atoms', 'https://www.nist.gov/pml/data/ion_energy'],
    nistASD: ['NIST Atomic Spectra Database', 'https://physics.nist.gov/PhysRefData/ASD/ionEnergy.html'],
    nistHB: ['NIST, Handbook of Basic Atomic Spectroscopic Data', 'https://physics.nist.gov/PhysRefData/Handbook/index.html'],
    codata: ['CODATA 2022, NIST', 'https://physics.nist.gov/cuu/Constants/Table/allascii.txt'],
    xdb: ['X-Ray Data Booklet, tableau 1-2 (LBNL)', 'https://xdb.lbl.gov/Section1/Table_1-2.pdf'],
    xdb1: ['X-Ray Data Booklet, tableau 1-1 : énergies de liaison', 'https://xdb.lbl.gov/Section1/Table_1-1.pdf'],
    calcium: ['NIST Handbook, raies de Ca I', 'https://physics.nist.gov/PhysRefData/Handbook/Tables/calciumtable3.htm'],
    mercure: ['NIST Handbook, niveaux de Hg I', 'https://physics.nist.gov/PhysRefData/Handbook/Tables/mercurytable5.htm'],
    lampes: ['NIST Handbook, raies fortes de He I, Ne I et Hg I', 'https://physics.nist.gov/PhysRefData/Handbook/Tables/neontable2.htm'],
    chi: ['Electronegativities of the elements (data page)', 'https://en.wikipedia.org/wiki/Electronegativities_of_the_elements_(data_page)'],
    rayons: ['Atomic radii of the elements (data page)', 'https://en.wikipedia.org/wiki/Atomic_radii_of_the_elements_(data_page)'],
    fraunhofer: ['Fraunhofer lines', 'https://en.wikipedia.org/wiki/Fraunhofer_lines'],
    webbook: ['NIST Chemistry WebBook', 'https://webbook.nist.gov/chemistry/'],
    rutherford: ['E. Rutherford, Phil. Mag. 21, 669–688 (1911)', 'https://en.wikipedia.org/wiki/Rutherford_scattering_experiments'],
    geiger: ['Expériences de Geiger et Marsden', 'https://en.wikipedia.org/wiki/Geiger%E2%80%93Marsden_experiment'],
    balmer: ['Série de Balmer', 'https://en.wikipedia.org/wiki/Balmer_series'],
    bohr: ['N. Bohr, Phil. Mag. 26, 1–25 (1913)', 'https://en.wikipedia.org/wiki/Bohr_model'],
    fh: ['J. Franck et G. Hertz, Verh. Dtsch. Phys. Ges. 16, 457 (1914)', 'https://en.wikipedia.org/wiki/Franck%E2%80%93Hertz_experiment'],
    urey: ['H. Urey, F. Brickwedde, G. Murphy, Phys. Rev. 39, 164 (1932)', 'https://en.wikipedia.org/wiki/Deuterium'],
    schrodinger: ['E. Schrödinger, Ann. Phys. 384, 361 (1926)', 'https://en.wikipedia.org/wiki/Schr%C3%B6dinger_equation'],
    spin: ['G. Uhlenbeck et S. Goudsmit, Naturwissenschaften 13, 953 (1925)', 'https://en.wikipedia.org/wiki/Spin_(physics)'],
    sg: ['W. Gerlach et O. Stern, Z. Phys. 9, 349 (1922)', 'https://en.wikipedia.org/wiki/Stern%E2%80%93Gerlach_experiment'],
    zeeman: ['Effet Zeeman (1896)', 'https://en.wikipedia.org/wiki/Zeeman_effect'],
    pauli: ['W. Pauli, Z. Phys. 31, 765 (1925)', 'https://en.wikipedia.org/wiki/Pauli_exclusion_principle'],
    hund: ['Règles de Hund', 'https://en.wikipedia.org/wiki/Hund%27s_rules'],
    aufbau: ['Principe de construction (Madelung, Klechkowski)', 'https://en.wikipedia.org/wiki/Aufbau_principle'],
    slater: ['J. C. Slater, Phys. Rev. 36, 57 (1930)', 'https://en.wikipedia.org/wiki/Slater%27s_rules'],
    mendeleev: ['D. Mendeleïev, tableau périodique (1869)', 'https://en.wikipedia.org/wiki/Dmitri_Mendeleev'],
    pauling: ['L. Pauling, J. Am. Chem. Soc. 54, 3570 (1932)', 'https://en.wikipedia.org/wiki/Electronegativity'],
    moseley: ['H. Moseley, Phil. Mag. 26, 1024 (1913) et 27, 703 (1914)', 'https://en.wikipedia.org/wiki/Moseley%27s_law'],
    einstein05: ['A. Einstein, Ann. Phys. 17 (1905), effet photoélectrique', 'https://en.wikipedia.org/wiki/Photoelectric_effect'],
    xps: ['Spectroscopie de photoélectrons X (Siegbahn)', 'https://en.wikipedia.org/wiki/X-ray_photoelectron_spectroscopy'],
    kirchhoff: ['G. Kirchhoff et R. Bunsen', 'https://en.wikipedia.org/wiki/Gustav_Kirchhoff'],
    helium: ['Découverte de l’hélium (1868)', 'https://en.wikipedia.org/wiki/Helium'],
    einstein17: ['A. Einstein, Phys. Z. 18, 121 (1917)', 'https://en.wikipedia.org/wiki/Stimulated_emission'],
    maiman: ['T. Maiman, Nature 187, 493 (1960)', 'https://en.wikipedia.org/wiki/Ruby_laser'],
    hene: ['Laser hélium-néon', 'https://en.wikipedia.org/wiki/Helium%E2%80%93neon_laser'],
    burrau: ['Ion moléculaire H₂⁺ (Burrau, 1927)', 'https://en.wikipedia.org/wiki/Dihydrogen_cation'],
    hl: ['W. Heitler et F. London, Z. Phys. 44, 455 (1927)', 'https://physics.duke.edu/publications-fritz-london'],
    om: ['Théorie des orbitales moléculaires', 'https://en.wikipedia.org/wiki/Molecular_orbital_theory'],
    octet: ['Règle de l’octet (Abegg 1904, Kossel et Lewis 1916, Langmuir 1919)', 'https://en.wikipedia.org/wiki/Octet_rule'],
    or: ['Or : masse volumique 19,283 g/cm³, masse atomique 196,97', 'https://en.wikipedia.org/wiki/Gold'],
    pz: ['J. P. Perdew et A. Zunger, Phys. Rev. B 23, 5048 (1981)', 'https://www.colorado.edu/faculty/zunger-matter-by-design/sites/default/files/attached-files/55.pdf'],
    latter: ['Limites de l’échange de Slater et de la coupure de Latter, Phys. Rev. 163, 54 (1967)', 'https://link.aps.org/doi/10.1103/PhysRev.163.54'],
    nistIons: ['NIST ASD, états fondamentaux des ions du bloc 3d', 'https://physics.nist.gov/cgi-bin/ASD/ie.pl?spectra=Sc-Zn+ii&units=1&at_num_out=on&sp_name_out=on&shells_out=on&level_out=on&e_out=0'],
    ks: ['W. Kohn et L. J. Sham, Phys. Rev. 140, A1133 (1965)', 'https://en.wikipedia.org/wiki/Kohn%E2%80%93Sham_equations']
  };

  root.Donnees = D;
  if (typeof module !== 'undefined' && module.exports) module.exports = D;
})(typeof window !== 'undefined' ? window : globalThis);
