<?php
/* L'Agora : base de données (SQLite par PDO), schéma et réglages. */
if (!defined('AGORA')) { http_response_code(404); exit; }

const AGORA_SCHEMA = 2;

function bd(): PDO
{
    static $pdo = null;
    if ($pdo) { return $pdo; }
    $d = agora_donnees();
    $f = $d ? agora_fichier_base($d) : null;
    if (!$f) { throw new RuntimeException('forum non installé'); }
    $pdo = new PDO('sqlite:' . $f);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->exec('PRAGMA foreign_keys = ON');
    $pdo->exec('PRAGMA busy_timeout = 6000');
    ini_set('error_log', $d . '/erreurs.log');
    return $pdo;
}

function q(string $sql, array $p = []): PDOStatement
{
    $s = bd()->prepare($sql);
    $s->execute($p);
    return $s;
}

function ligne(string $sql, array $p = []): ?array
{
    $r = q($sql, $p)->fetch();
    return $r === false ? null : $r;
}

function lignes(string $sql, array $p = []): array
{
    return q($sql, $p)->fetchAll();
}

function valeur(string $sql, array $p = [])
{
    $r = q($sql, $p)->fetchColumn();
    return $r === false ? null : $r;
}

function inserer(string $table, array $champs): int
{
    $cols = array_keys($champs);
    q('INSERT INTO ' . $table . ' (' . implode(',', $cols) . ') VALUES (' . implode(',', array_fill(0, count($cols), '?')) . ')', array_values($champs));
    return (int) bd()->lastInsertId();
}

function transaction(callable $f)
{
    static $profondeur = 0;                       // PDO ne voit pas un BEGIN lancé par exec : on compte nous-mêmes
    $pdo = bd();
    if ($profondeur > 0) { return $f(); }
    $pdo->exec('BEGIN IMMEDIATE');
    $profondeur++;
    try {
        $r = $f();
        $profondeur--;
        $pdo->exec('COMMIT');
        return $r;
    } catch (Throwable $x) {
        $profondeur--;
        $pdo->exec('ROLLBACK');
        throw $x;
    }
}

/* ------------------------------------------------------------------ schéma */
function agora_schema(): string
{
    return <<<'SQL'
CREATE TABLE reglages (cle TEXT PRIMARY KEY, valeur TEXT NOT NULL);

CREATE TABLE membres (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  pseudo TEXT NOT NULL,
  pseudo_cle TEXT NOT NULL UNIQUE,
  courriel TEXT NOT NULL,
  courriel_cle TEXT NOT NULL UNIQUE,
  passe TEXT NOT NULL,
  role TEXT NOT NULL DEFAULT 'membre',
  etat TEXT NOT NULL DEFAULT 'actif',
  pause_jusqua INTEGER NOT NULL DEFAULT 0,
  surveille INTEGER NOT NULL DEFAULT 0,
  motif TEXT NOT NULL DEFAULT '',
  cree_le INTEGER NOT NULL,
  confirme_le INTEGER NOT NULL DEFAULT 0,
  vu_le INTEGER NOT NULL DEFAULT 0,
  nb_messages INTEGER NOT NULL DEFAULT 0,
  nb_relus INTEGER NOT NULL DEFAULT 0,
  nb_masques INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE jetons (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  type TEXT NOT NULL,
  hache TEXT NOT NULL UNIQUE,
  cree_le INTEGER NOT NULL,
  expire_le INTEGER NOT NULL DEFAULT 0,
  utilise_le INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE themes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL,
  embleme TEXT NOT NULL DEFAULT '',
  description TEXT NOT NULL DEFAULT '',
  ordre INTEGER NOT NULL DEFAULT 0,
  ferme INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE debats (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  theme_id INTEGER NOT NULL REFERENCES themes(id),
  auteur_id INTEGER NOT NULL REFERENCES membres(id),
  titre TEXT NOT NULL,
  cree_le INTEGER NOT NULL,
  actif_le INTEGER NOT NULL,
  clos INTEGER NOT NULL DEFAULT 0,
  epingle INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX debats_theme ON debats(theme_id, actif_le);

CREATE TABLE messages (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  debat_id INTEGER NOT NULL REFERENCES debats(id) ON DELETE CASCADE,
  auteur_id INTEGER NOT NULL REFERENCES membres(id),
  premier INTEGER NOT NULL DEFAULT 0,
  reponse_a INTEGER NOT NULL DEFAULT 0,
  position TEXT NOT NULL DEFAULT '',
  texte TEXT NOT NULL,
  cree_le INTEGER NOT NULL,
  modifie_le INTEGER NOT NULL DEFAULT 0,
  etat TEXT NOT NULL DEFAULT 'visible',
  relu INTEGER NOT NULL DEFAULT 0,
  relu_par TEXT NOT NULL DEFAULT '',
  relu_le INTEGER NOT NULL DEFAULT 0,
  regle TEXT NOT NULL DEFAULT '',
  motif TEXT NOT NULL DEFAULT '',
  doute INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX messages_debat ON messages(debat_id, id);
CREATE INDEX messages_relu ON messages(relu, etat);
CREATE INDEX messages_auteur ON messages(auteur_id, id);

CREATE TABLE notes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  message_id INTEGER NOT NULL REFERENCES messages(id) ON DELETE CASCADE,
  type TEXT NOT NULL,
  texte TEXT NOT NULL,
  auteur TEXT NOT NULL,
  cree_le INTEGER NOT NULL,
  active INTEGER NOT NULL DEFAULT 1
);
CREATE INDEX notes_message ON notes(message_id);

CREATE TABLE signalements (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  message_id INTEGER NOT NULL REFERENCES messages(id) ON DELETE CASCADE,
  membre_id INTEGER NOT NULL DEFAULT 0,
  courriel TEXT NOT NULL DEFAULT '',
  regle TEXT NOT NULL,
  detail TEXT NOT NULL DEFAULT '',
  cree_le INTEGER NOT NULL,
  ouvert INTEGER NOT NULL DEFAULT 1,
  traite_par TEXT NOT NULL DEFAULT '',
  traite_le INTEGER NOT NULL DEFAULT 0,
  suite TEXT NOT NULL DEFAULT ''
);
CREATE INDEX signalements_ouverts ON signalements(ouvert, message_id);

CREATE TABLE recours (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  message_id INTEGER NOT NULL REFERENCES messages(id) ON DELETE CASCADE,
  note_id INTEGER NOT NULL DEFAULT 0,
  membre_id INTEGER NOT NULL,
  texte TEXT NOT NULL,
  cree_le INTEGER NOT NULL,
  ouvert INTEGER NOT NULL DEFAULT 1,
  issue TEXT NOT NULL DEFAULT '',
  reponse TEXT NOT NULL DEFAULT '',
  traite_le INTEGER NOT NULL DEFAULT 0
);

CREATE TABLE journal (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  quand INTEGER NOT NULL,
  acteur TEXT NOT NULL,
  action TEXT NOT NULL,
  cible TEXT NOT NULL DEFAULT '',
  cible_id INTEGER NOT NULL DEFAULT 0,
  detail TEXT NOT NULL DEFAULT ''
);
CREATE INDEX journal_quand ON journal(quand);

CREATE TABLE traces (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  quand INTEGER NOT NULL,
  membre_id INTEGER NOT NULL,
  action TEXT NOT NULL,
  cible_id INTEGER NOT NULL DEFAULT 0,
  ip TEXT NOT NULL,
  port INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX traces_quand ON traces(quand);

CREATE TABLE tentatives (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  quand INTEGER NOT NULL,
  quoi TEXT NOT NULL,
  cle TEXT NOT NULL
);
CREATE INDEX tentatives_cle ON tentatives(quoi, cle, quand);

CREATE TABLE archives (
  membre_id INTEGER PRIMARY KEY,
  pseudo TEXT NOT NULL DEFAULT '',
  courriel TEXT NOT NULL DEFAULT '',
  cree_le INTEGER NOT NULL,
  clos_le INTEGER NOT NULL
);

CREATE TABLE rondes (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  debut INTEGER NOT NULL,
  fin INTEGER NOT NULL DEFAULT 0,
  acteur TEXT NOT NULL,
  relus INTEGER NOT NULL DEFAULT 0,
  masques INTEGER NOT NULL DEFAULT 0,
  notes INTEGER NOT NULL DEFAULT 0,
  doutes INTEGER NOT NULL DEFAULT 0,
  pauses INTEGER NOT NULL DEFAULT 0,
  resume TEXT NOT NULL DEFAULT ''
);
SQL;
}

/* ------------------------------------------------------------------ migrations
   Le schéma d'origine (agora_schema) est celui de la version 1. Chaque version suivante
   ajoute ce qui lui manque, une seule fois, à la première requête après la mise à jour. */
function agora_migrations(): array
{
    return [
        2 => <<<'SQL'
ALTER TABLE membres ADD COLUMN bio TEXT NOT NULL DEFAULT '';
ALTER TABLE membres ADD COLUMN avatar INTEGER NOT NULL DEFAULT 0;
ALTER TABLE membres ADD COLUMN profil_etat TEXT NOT NULL DEFAULT 'visible';
ALTER TABLE membres ADD COLUMN profil_relu INTEGER NOT NULL DEFAULT 1;
ALTER TABLE membres ADD COLUMN profil_doute INTEGER NOT NULL DEFAULT 0;
ALTER TABLE membres ADD COLUMN profil_regle TEXT NOT NULL DEFAULT '';
ALTER TABLE membres ADD COLUMN profil_motif TEXT NOT NULL DEFAULT '';
ALTER TABLE membres ADD COLUMN profil_le INTEGER NOT NULL DEFAULT 0;
ALTER TABLE membres ADD COLUMN mp_qui TEXT NOT NULL DEFAULT 'suivis';
ALTER TABLE themes ADD COLUMN interne INTEGER NOT NULL DEFAULT 0;
ALTER TABLE debats ADD COLUMN genre TEXT NOT NULL DEFAULT 'debat';
ALTER TABLE debats ADD COLUMN passion_id INTEGER NOT NULL DEFAULT 0;
CREATE INDEX debats_genre ON debats(genre, actif_le);
CREATE INDEX debats_auteur ON debats(auteur_id, genre);

CREATE TABLE passions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  nom TEXT NOT NULL,
  cle TEXT NOT NULL UNIQUE,
  cree_par INTEGER NOT NULL DEFAULT 0,
  cree_le INTEGER NOT NULL,
  relu INTEGER NOT NULL DEFAULT 0,
  masque INTEGER NOT NULL DEFAULT 0
);
CREATE TABLE membres_passions (
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  passion_id INTEGER NOT NULL REFERENCES passions(id) ON DELETE CASCADE,
  ordre INTEGER NOT NULL DEFAULT 0,
  PRIMARY KEY (membre_id, passion_id)
);
CREATE INDEX membres_passions_passion ON membres_passions(passion_id);

CREATE TABLE abonnements (
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  suivi_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  cree_le INTEGER NOT NULL,
  PRIMARY KEY (membre_id, suivi_id)
);
CREATE INDEX abonnements_suivi ON abonnements(suivi_id);
CREATE TABLE abonnements_passions (
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  passion_id INTEGER NOT NULL REFERENCES passions(id) ON DELETE CASCADE,
  cree_le INTEGER NOT NULL,
  PRIMARY KEY (membre_id, passion_id)
);
CREATE TABLE blocages (
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  bloque_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  cree_le INTEGER NOT NULL,
  PRIMARY KEY (membre_id, bloque_id)
);
CREATE INDEX blocages_bloque ON blocages(bloque_id);

CREATE TABLE reactions (
  message_id INTEGER NOT NULL REFERENCES messages(id) ON DELETE CASCADE,
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  type TEXT NOT NULL,
  cree_le INTEGER NOT NULL,
  PRIMARY KEY (message_id, membre_id, type)
);

CREATE TABLE images (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  membre_id INTEGER NOT NULL,
  message_id INTEGER NOT NULL DEFAULT 0,
  usage TEXT NOT NULL DEFAULT 'billet',
  fichier TEXT NOT NULL,
  format TEXT NOT NULL,
  largeur INTEGER NOT NULL,
  hauteur INTEGER NOT NULL,
  poids INTEGER NOT NULL,
  empreinte TEXT NOT NULL DEFAULT '',
  ordre INTEGER NOT NULL DEFAULT 0,
  etat TEXT NOT NULL DEFAULT 'visible',
  relu INTEGER NOT NULL DEFAULT 0,
  relu_par TEXT NOT NULL DEFAULT '',
  doute INTEGER NOT NULL DEFAULT 0,
  regle TEXT NOT NULL DEFAULT '',
  motif TEXT NOT NULL DEFAULT '',
  efface INTEGER NOT NULL DEFAULT 0,
  cree_le INTEGER NOT NULL
);
CREATE INDEX images_message ON images(message_id);
CREATE INDEX images_relu ON images(relu, etat);

CREATE TABLE conversations (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  a_id INTEGER NOT NULL REFERENCES membres(id),
  b_id INTEGER NOT NULL REFERENCES membres(id),
  cree_le INTEGER NOT NULL,
  actif_le INTEGER NOT NULL,
  a_lu INTEGER NOT NULL DEFAULT 0,
  b_lu INTEGER NOT NULL DEFAULT 0,
  UNIQUE (a_id, b_id)
);
CREATE TABLE prives (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  conversation_id INTEGER NOT NULL REFERENCES conversations(id) ON DELETE CASCADE,
  auteur_id INTEGER NOT NULL REFERENCES membres(id),
  texte TEXT NOT NULL,
  cree_le INTEGER NOT NULL,
  etat TEXT NOT NULL DEFAULT 'visible'
);
CREATE INDEX prives_conversation ON prives(conversation_id, id);

CREATE TABLE signalements_divers (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  genre TEXT NOT NULL,
  cible_id INTEGER NOT NULL,
  membre_id INTEGER NOT NULL DEFAULT 0,
  regle TEXT NOT NULL,
  detail TEXT NOT NULL DEFAULT '',
  cree_le INTEGER NOT NULL,
  ouvert INTEGER NOT NULL DEFAULT 1,
  traite_par TEXT NOT NULL DEFAULT '',
  traite_le INTEGER NOT NULL DEFAULT 0,
  suite TEXT NOT NULL DEFAULT ''
);
CREATE INDEX signalements_divers_ouverts ON signalements_divers(genre, ouvert, cible_id);

CREATE TABLE notifications (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  membre_id INTEGER NOT NULL REFERENCES membres(id) ON DELETE CASCADE,
  type TEXT NOT NULL,
  acteur_id INTEGER NOT NULL DEFAULT 0,
  cible_id INTEGER NOT NULL DEFAULT 0,
  detail TEXT NOT NULL DEFAULT '',
  cree_le INTEGER NOT NULL,
  lue INTEGER NOT NULL DEFAULT 0
);
CREATE INDEX notifications_membre ON notifications(membre_id, lue, id);

INSERT INTO themes (nom, embleme, description, ordre, ferme, interne) VALUES ('Billets', '✍️', 'Rangement technique des billets du fil : n’apparaît pas dans la liste des thèmes.', 999, 1, 1);
SQL
    ];
}

/** Met la base à niveau si le code est plus récent qu'elle. Sans effet le reste du temps. */
function agora_migrer(): void
{
    $lire = function () { return (int) (valeur("SELECT valeur FROM reglages WHERE cle = 'schema'") ?? 1); };
    if ($lire() >= AGORA_SCHEMA) { return; }
    transaction(function () use ($lire) {
        $v = $lire();                                   // relu sous verrou : une autre requête a peut-être déjà migré
        foreach (agora_migrations() as $cible => $sql) {
            if ($cible <= $v || $cible > AGORA_SCHEMA) { continue; }
            foreach (array_filter(array_map('trim', explode(";\n", $sql))) as $instruction) { bd()->exec($instruction); }
            q("INSERT OR REPLACE INTO reglages (cle, valeur) VALUES ('schema', ?)", [(string) $cible]);
            journaliser('systeme', 'migration', 'schema', $cible);
        }
    });
    reglages_tous(true);
}

/* ------------------------------------------------------------------ réglages */
function reglages_defaut(): array
{
    return [
        'schema' => '1',                     // la migration l'élève (voir agora_migrer)
        'nom' => 'L’Agora',
        'devise' => 'On y parle de tout. Sans haine, et sur le fond.',
        'url_base' => '',
        'sel' => '',
        'inscriptions' => 'ouvertes',        // ouvertes | fermees
        'confirmation_courriel' => '1',
        'courriel_mode' => 'mail',           // mail | fichier | aucun
        'courriel_expediteur' => '',
        'courriel_admin' => '',
        'non_relus' => 'membres',            // tous | membres | personne
        'quarantaine' => '0',                // premiers messages d'un compte mis en attente
        'seuil_signalements' => '2',
        'age_minimum' => '15',
        'longueur_max' => '8000',
        'ouverture_min' => '100',
        'liens_apres' => '3',
        'delai_modification' => '30',
        'filtre' => '',
        'ronde_max_masques' => '15',
        'ronde_max_pauses' => '5',
        'prevenir_auteur' => '1',
        'conservation_traces' => '365',
        'charte' => '',
        'charte_version' => '1',
        'charte_date' => '0',
        'editeur' => '',
        'hebergeur' => '',
        'contact' => '',
        'entrainement_coupe' => '0',
        'dialogues_publies' => '{}',
        'voisin_nom' => 'Les Récréations',
        'voisin_url' => '../Recreations/',
        'entretien_le' => '0',
        'reseau_images' => '1',              // images dans les billets et photos de profil
        'reseau_mp' => '1',                  // messages privés
        'billet_max' => '3000',
        'images_par_billet' => '4',
    ];
}

function reglages_tous(bool $relire = false): array
{
    static $r = null;
    if ($r !== null && !$relire) { return $r; }
    $r = reglages_defaut();
    foreach (lignes('SELECT cle, valeur FROM reglages') as $l) { $r[$l['cle']] = $l['valeur']; }
    return $r;
}

function reglage(string $cle, $defaut = '')
{
    $r = reglages_tous();
    return array_key_exists($cle, $r) ? $r[$cle] : $defaut;
}

function regler(string $cle, string $valeur): void
{
    q('INSERT OR REPLACE INTO reglages (cle, valeur) VALUES (?, ?)', [$cle, $valeur]);
    reglages_tous(true);
}

/** Purges régulières : essais, jetons périmés, journal technique et archives au-delà des durées légales, inscriptions jamais confirmées. */
function entretien(): void
{
    $t = time();
    q('DELETE FROM tentatives WHERE quand < ?', [$t - 2 * 86400]);
    q('DELETE FROM jetons WHERE expire_le > 0 AND expire_le < ?', [$t]);
    q('DELETE FROM traces WHERE quand < ?', [$t - max(30, (int) reglage('conservation_traces')) * 86400]);
    q("UPDATE archives SET pseudo = '' WHERE clos_le < ?", [$t - 365 * 86400]);          // pseudonyme : un an après la clôture
    q('DELETE FROM archives WHERE clos_le < ?', [$t - 5 * 365 * 86400]);                  // adresse : cinq ans après la clôture
    q("DELETE FROM membres WHERE etat = 'attente' AND cree_le < ? AND nb_messages = 0", [$t - 7 * 86400]);
    if ((int) valeur("SELECT valeur FROM reglages WHERE cle = 'schema'") >= 2) {
        q('DELETE FROM notifications WHERE cree_le < ? OR (lue = 1 AND cree_le < ?)', [$t - 120 * 86400, $t - 30 * 86400]);
        q("DELETE FROM passions WHERE NOT EXISTS (SELECT 1 FROM membres_passions mp WHERE mp.passion_id = passions.id) AND NOT EXISTS (SELECT 1 FROM debats d WHERE d.passion_id = passions.id) AND cree_le < ?", [$t - 86400]);
        images_orphelines();
    }
    regler('entretien_le', (string) $t);
}

function journaliser(string $acteur, string $action, string $cible = '', int $cibleId = 0, string $detail = ''): void
{
    inserer('journal', ['quand' => time(), 'acteur' => $acteur, 'action' => $action, 'cible' => $cible, 'cible_id' => $cibleId, 'detail' => mb_substr($detail, 0, 600)]);
}
