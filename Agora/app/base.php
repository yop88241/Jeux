<?php
/* L'Agora : base de données (SQLite par PDO), schéma et réglages. */
if (!defined('AGORA')) { http_response_code(404); exit; }

const AGORA_SCHEMA = 1;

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
    $pdo = bd();
    if ($pdo->inTransaction()) { return $f(); }
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        $r = $f();
        $pdo->exec('COMMIT');
        return $r;
    } catch (Throwable $x) {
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

/* ------------------------------------------------------------------ réglages */
function reglages_defaut(): array
{
    return [
        'schema' => (string) AGORA_SCHEMA,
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
    regler('entretien_le', (string) $t);
}

function journaliser(string $acteur, string $action, string $cible = '', int $cibleId = 0, string $detail = ''): void
{
    inserer('journal', ['quand' => time(), 'acteur' => $acteur, 'action' => $action, 'cible' => $cible, 'cible_id' => $cibleId, 'detail' => mb_substr($detail, 0, 600)]);
}
