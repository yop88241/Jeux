<?php
/* L'Agora : thèmes, débats, messages. Qui voit quoi, qui peut écrire quoi. */
if (!defined('AGORA')) { http_response_code(404); exit; }

const POSITIONS = ['pour' => 'Pour', 'contre' => 'Contre', 'nuance' => 'Nuance', 'question' => 'Question', 'fait' => 'Fait, source'];

/* ------------------------------------------------------------------ visibilité
   Un message « visible » mais pas encore relu par la ronde se lit, selon le réglage « non_relus » :
   par tout le monde (tous), par les membres connectés (membres) ou seulement par son auteur (personne).
   Un message « attente » ne se lit que par son auteur et l'équipe ; « masque » de même, les autres en voient la trace. */
function sql_lisible(?array $moi, string $a = 'm'): string
{
    if (est_equipe($moi)) { return "$a.etat IN ('visible','attente','masque')"; }
    $politique = reglage('non_relus');
    if ($moi) {
        $id = (int) $moi['id'];
        if ($politique === 'personne') {
            return "(($a.etat = 'visible' AND $a.relu = 1) OR ($a.auteur_id = $id AND $a.etat IN ('visible','attente','masque')))";
        }
        return "($a.etat = 'visible' OR ($a.auteur_id = $id AND $a.etat IN ('attente','masque')))";
    }
    return $politique === 'tous' ? "$a.etat = 'visible'" : "($a.etat = 'visible' AND $a.relu = 1)";
}

/** Lisible, ou dont il reste une trace à montrer (masqué hors spam, retiré auquel on a répondu). */
function sql_present(?array $moi, string $a = 'm'): string
{
    return '(' . sql_lisible($moi, $a)
        . " OR ($a.etat = 'masque' AND $a.regle <> 'spam' AND $a.premier = 0)"
        . " OR ($a.etat = 'retire' AND $a.premier = 0 AND EXISTS (SELECT 1 FROM messages r WHERE r.reponse_a = $a.id AND r.etat = 'visible')))";
}

function sql_debat_visible(?array $moi): string
{
    return 'EXISTS (SELECT 1 FROM messages m WHERE m.debat_id = d.id AND m.premier = 1 AND ' . sql_lisible($moi) . ')';
}

/* ------------------------------------------------------------------ lectures */
function themes(): array
{
    return lignes('SELECT * FROM themes WHERE interne = 0 ORDER BY ordre, id');
}

function theme(int $id): ?array
{
    return ligne('SELECT * FROM themes WHERE id = ? AND interne = 0', [$id]);
}

function debats(?array $moi, int $themeId = 0, int $limite = 20, int $decalage = 0): array
{
    $lisible = sql_lisible($moi);
    $sql = "SELECT d.*, t.nom AS theme_nom, t.embleme, a.pseudo, a.role, a.etat AS etat_membre,
              (SELECT COUNT(*) FROM messages m WHERE m.debat_id = d.id AND $lisible) AS nb,
              (SELECT COUNT(*) FROM messages m WHERE m.debat_id = d.id AND m.etat = 'visible' AND m.relu = 0) AS nb_non_relus
            FROM debats d JOIN themes t ON t.id = d.theme_id JOIN membres a ON a.id = d.auteur_id
            WHERE d.genre = 'debat' AND " . sql_debat_visible($moi) . ($themeId ? ' AND d.theme_id = ' . (int) $themeId : '') . '
            ORDER BY ' . ($themeId ? 'd.epingle DESC, ' : '') . 'd.actif_le DESC, d.id DESC LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage;
    return lignes($sql);
}

function nombre_debats(?array $moi, int $themeId = 0): int
{
    return (int) valeur("SELECT COUNT(*) FROM debats d WHERE d.genre = 'debat' AND " . sql_debat_visible($moi) . ($themeId ? ' AND d.theme_id = ' . (int) $themeId : ''));
}

function debat(int $id, ?array $moi): ?array
{
    return ligne('SELECT d.*, t.nom AS theme_nom, t.embleme, t.ferme AS theme_ferme, t.interne AS theme_interne FROM debats d JOIN themes t ON t.id = d.theme_id WHERE d.id = ? AND ' . sql_debat_visible($moi), [$id]);
}

function messages_du_debat(int $debatId, ?array $moi, int $limite, int $decalage): array
{
    return lignes('SELECT m.*, a.pseudo, a.role, a.etat AS etat_membre, a.nb_relus AS auteur_relus, a.avatar
                   FROM messages m JOIN membres a ON a.id = m.auteur_id
                   WHERE m.debat_id = ? AND ' . sql_present($moi) . ' ORDER BY m.id LIMIT ' . (int) $limite . ' OFFSET ' . (int) $decalage, [$debatId]);
}

function nombre_presents(int $debatId, ?array $moi): int
{
    return (int) valeur('SELECT COUNT(*) FROM messages m WHERE m.debat_id = ? AND ' . sql_present($moi), [$debatId]);
}

/** Rang (à partir de 0) d'un message parmi ceux que ce spectateur voit dans le débat, ou -1. */
function rang_message(array $message, ?array $moi): int
{
    $present = valeur('SELECT 1 FROM messages m WHERE m.id = ? AND ' . sql_present($moi), [$message['id']]);
    if (!$present) { return -1; }
    return (int) valeur('SELECT COUNT(*) FROM messages m WHERE m.debat_id = ? AND m.id < ? AND ' . sql_present($moi), [$message['debat_id'], $message['id']]);
}

function message_brut(int $id): ?array
{
    return ligne('SELECT m.*, a.pseudo, a.role, a.etat AS etat_membre, d.genre, d.auteur_id AS sujet_auteur FROM messages m JOIN membres a ON a.id = m.auteur_id JOIN debats d ON d.id = m.debat_id WHERE m.id = ?', [$id]);
}

function notes_des_messages(array $ids): array
{
    if (!$ids) { return []; }
    $par = [];
    foreach (lignes('SELECT * FROM notes WHERE active = 1 AND message_id IN (' . implode(',', array_map('intval', $ids)) . ') ORDER BY id') as $n) {
        $par[(int) $n['message_id']][] = $n;
    }
    return $par;
}

/** Comment montrer ce message à ce spectateur : plein | masque | retire. */
function mode_message(array $m, ?array $moi): string
{
    if ($m['etat'] === 'retire') { return 'retire'; }
    if ($m['etat'] === 'masque' && !est_equipe($moi) && (!$moi || (int) $moi['id'] !== (int) $m['auteur_id'])) { return 'masque'; }
    return 'plein';
}

function liens_permis(array $m): bool
{
    return in_array($m['role'] ?? '', ['admin', 'moderateur', 'ia'], true) || (int) ($m['auteur_relus'] ?? 0) >= (int) reglage('liens_apres');
}

/* ------------------------------------------------------------------ écritures */
function etat_initial(array $auteur, string $texte): array
{
    if (est_admin($auteur)) { return ['visible', '', 1]; }
    if (filtre_trouver($texte) !== '') { return ['attente', 'filtre', 0]; }
    if ((int) $auteur['surveille']) { return ['attente', 'surveillance', 0]; }
    $quarantaine = (int) reglage('quarantaine');
    if ($quarantaine > 0 && (int) $auteur['nb_relus'] < $quarantaine) { return ['attente', 'quarantaine', 0]; }
    return ['visible', '', 0];
}

function defaut_texte(string $texte, bool $ouverture): string
{
    $n = mb_strlen($texte);
    if ($n < 2) { return 'Le message est vide.'; }
    if ($n > (int) reglage('longueur_max')) { return 'Le message dépasse ' . (int) reglage('longueur_max') . ' caractères : raccourcis-le ou coupe-le en deux.'; }
    if ($ouverture && $n < (int) reglage('ouverture_min')) {
        return 'Pour ouvrir un débat, pose le sujet en ' . (int) reglage('ouverture_min') . ' caractères au moins : que défends-tu ou que demandes-tu, et pourquoi ?';
    }
    return '';
}

/** '' si le membre peut publier maintenant, sinon la raison (pause, cadence, doublon). */
function empechement_publier(array $auteur, string $texte): string
{
    if (($e = empechement_ecrire($auteur)) !== '') { return $e; }
    if (est_equipe($auteur)) { return ''; }
    $cle = 'm' . (int) $auteur['id'];
    $nouveau = (int) $auteur['nb_relus'] < 3;
    $dernier = ligne('SELECT texte, cree_le FROM messages WHERE auteur_id = ? ORDER BY id DESC LIMIT 1', [$auteur['id']]);
    if ($dernier) {
        if ($dernier['texte'] === $texte && (int) $dernier['cree_le'] > time() - 900) { return 'Ce message vient déjà d’être envoyé.'; }
        $pause = $nouveau ? 60 : 15;
        if ((int) $dernier['cree_le'] > time() - $pause) { return 'Doucement : attends ' . $pause . ' secondes entre deux messages.'; }
    }
    if (compter_essais('message', $cle, 86400) >= ($nouveau ? 12 : 80)) {
        return $nouveau ? 'Tu as atteint la limite de 12 messages par jour des nouveaux comptes. Elle s’élargit dès que tes premiers messages ont été relus.' : 'Tu as atteint la limite de 80 messages par jour.';
    }
    return '';
}

function creer_debat(array $auteur, int $themeId, string $titre, string $texte): int
{
    [$etat, $regle, $relu] = etat_initial($auteur, $titre . "\n" . $texte);
    $id = transaction(function () use ($auteur, $themeId, $titre, $texte, $etat, $regle, $relu) {
        $t = time();
        $debatId = inserer('debats', ['theme_id' => $themeId, 'auteur_id' => $auteur['id'], 'titre' => $titre, 'cree_le' => $t, 'actif_le' => $t]);
        $mid = inserer('messages', ['debat_id' => $debatId, 'auteur_id' => $auteur['id'], 'premier' => 1, 'texte' => $texte, 'cree_le' => $t,
            'etat' => $etat, 'regle' => $regle, 'relu' => $relu, 'relu_par' => $relu ? 'auteur' : '', 'relu_le' => $relu ? $t : 0]);
        q('UPDATE membres SET nb_messages = nb_messages + 1 WHERE id = ?', [$auteur['id']]);
        tracer((int) $auteur['id'], 'debat', $mid);
        return $debatId;
    });
    noter_essai('message', 'm' . (int) $auteur['id']);
    return $id;
}

function ajouter_message(array $auteur, array $debat, string $texte, int $reponseA, string $position): int
{
    [$etat, $regle, $relu] = etat_initial($auteur, $texte);
    $id = transaction(function () use ($auteur, $debat, $texte, $reponseA, $position, $etat, $regle, $relu) {
        $t = time();
        $mid = inserer('messages', ['debat_id' => $debat['id'], 'auteur_id' => $auteur['id'], 'reponse_a' => $reponseA, 'position' => $position, 'texte' => $texte,
            'cree_le' => $t, 'etat' => $etat, 'regle' => $regle, 'relu' => $relu, 'relu_par' => $relu ? 'auteur' : '', 'relu_le' => $relu ? $t : 0]);
        q('UPDATE debats SET actif_le = ? WHERE id = ?', [$t, $debat['id']]);
        q('UPDATE membres SET nb_messages = nb_messages + 1 WHERE id = ?', [$auteur['id']]);
        tracer((int) $auteur['id'], 'message', $mid);
        return $mid;
    });
    noter_essai('message', 'm' . (int) $auteur['id']);
    notifier_message($id);
    return $id;
}

function modifiable(array $m, ?array $moi): bool
{
    return $moi && (int) $moi['id'] === (int) $m['auteur_id'] && in_array($m['etat'], ['visible', 'attente'], true)
        && (int) $m['cree_le'] > time() - 60 * (int) reglage('delai_modification') && empechement_ecrire($moi) === '';
}

function modifier_message(array $m, array $auteur, string $texte): void
{
    [$etat, $regle] = etat_initial($auteur, $texte);
    if ($m['etat'] === 'attente' && $etat === 'visible') { $etat = 'attente'; $regle = $m['regle']; }   // une attente ne se lève pas en modifiant
    $relu = est_admin($auteur) ? 1 : 0;
    q('UPDATE messages SET texte = ?, modifie_le = ?, etat = ?, regle = ?, relu = ?, doute = 0 WHERE id = ?', [$texte, time(), $etat, $regle, $relu, $m['id']]);
    if ((int) $m['premier'] && valeur("SELECT 1 FROM debats WHERE id = ? AND genre = 'billet'", [$m['debat_id']])) {
        q('UPDATE debats SET titre = ? WHERE id = ?', [titre_billet($texte), $m['debat_id']]);
    }
    tracer((int) $auteur['id'], 'modification', (int) $m['id']);
}

function retirer_message(array $m, array $auteur): void
{
    q("UPDATE messages SET etat = 'retire' WHERE id = ? AND auteur_id = ?", [$m['id'], $auteur['id']]);
    journaliser('membre', 'message-retire', 'message', (int) $m['id']);
}

/* ------------------------------------------------------------------ recherche */
function chercher(string $termes, ?array $moi, int $limite = 40): array
{
    $mots = array_slice(array_filter(preg_split('/\s+/u', $termes) ?: [], function ($w) { return mb_strlen($w) >= 2; }), 0, 6);
    if (!$mots) { return []; }
    $cond = [];
    $p = [];
    foreach ($mots as $w) {
        $cond[] = "(m.texte LIKE ? ESCAPE '\\' OR d.titre LIKE ? ESCAPE '\\')";
        $motif = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $w) . '%';
        $p[] = $motif;
        $p[] = $motif;
    }
    return lignes('SELECT m.id, m.texte, m.cree_le, m.premier, m.relu, d.id AS debat_id, d.titre, d.genre, a.pseudo, a.role, a.etat AS etat_membre, m.auteur_id
                   FROM messages m JOIN debats d ON d.id = m.debat_id JOIN membres a ON a.id = m.auteur_id
                   WHERE ' . implode(' AND ', $cond) . " AND m.etat = 'visible' AND " . sql_lisible($moi) . ' AND ' . sql_debat_visible($moi) . '
                   ORDER BY m.id DESC LIMIT ' . (int) $limite, $p);
}
