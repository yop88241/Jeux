<?php
/* L'Agora : le réseau. Passions, abonnements, blocages, réactions, notifications, billets, images, profils, messages privés.
   Les billets sont des « débats » d'un genre particulier (genre = 'billet') rangés dans un thème interne :
   leur texte et leurs commentaires sont des messages ordinaires, relus par la même ronde, signalables et contestables de la même façon. */
if (!defined('AGORA')) { http_response_code(404); exit; }

const REACTIONS = [
    'merci' => ['🙏', 'Merci'],
    'appris' => ['💡', 'J’ai appris quelque chose'],
    'bravo' => ['👏', 'Bravo'],
];
const PASSIONS_MAX = 8;
const BIO_MAX = 600;
const PRIVE_MAX = 2000;

function theme_billets(): int
{
    static $id = null;
    if ($id === null) { $id = (int) valeur('SELECT id FROM themes WHERE interne = 1 ORDER BY id LIMIT 1'); }
    return $id;
}

function url_sujet(int $debatId, string $genre, array $params = [], string $ancre = ''): string
{
    return url($genre === 'billet' ? 'billet' : 'debat', ['id' => $debatId] + $params, $ancre);
}

/* ------------------------------------------------------------------ blocages */
/** Vrai si l'un des deux a bloqué l'autre. */
function entre_bloques(int $a, int $b): bool
{
    return $a !== $b && (bool) valeur('SELECT 1 FROM blocages WHERE (membre_id = ? AND bloque_id = ?) OR (membre_id = ? AND bloque_id = ?)', [$a, $b, $b, $a]);
}

function a_bloque(int $a, int $b): bool
{
    return (bool) valeur('SELECT 1 FROM blocages WHERE membre_id = ? AND bloque_id = ?', [$a, $b]);
}

function bloquer(array $moi, int $id, bool $oui): void
{
    if ($oui) {
        transaction(function () use ($moi, $id) {
            q('INSERT OR IGNORE INTO blocages (membre_id, bloque_id, cree_le) VALUES (?, ?, ?)', [$moi['id'], $id, time()]);
            q('DELETE FROM abonnements WHERE (membre_id = ? AND suivi_id = ?) OR (membre_id = ? AND suivi_id = ?)', [$moi['id'], $id, $id, $moi['id']]);
            q('DELETE FROM notifications WHERE membre_id = ? AND acteur_id = ?', [$moi['id'], $id]);
        });
    } else {
        q('DELETE FROM blocages WHERE membre_id = ? AND bloque_id = ?', [$moi['id'], $id]);
    }
}

/* ------------------------------------------------------------------ passions */
function nom_passion(string $nom): string
{
    $nom = trim(preg_replace('/\s+/u', ' ', $nom) ?? '');
    return $nom === '' ? '' : mb_strtoupper(mb_substr($nom, 0, 1)) . mb_substr($nom, 1);
}

function cle_passion(string $nom): string
{
    return preg_replace('/[^a-z0-9]+/', '', sans_accents($nom)) ?? '';
}

function defaut_passion(string $nom): string
{
    if (mb_strlen($nom) < 2 || mb_strlen($nom) > 40) { return 'Une passion tient en 2 à 40 caractères.'; }
    if (!preg_match('/^[\p{L}0-9][\p{L}0-9 \'’&+.\-]*$/u', $nom) || strlen(cle_passion($nom)) < 2) { return 'Une passion s’écrit en lettres et en chiffres (« astronomie », « aquarelle », « mécanique auto »).'; }
    if (filtre_trouver($nom) !== '') { return 'Ce mot fait partie de la liste de vigilance du forum : choisis-en un autre.'; }
    return '';
}

/** Lit une liste de passions tapée par un membre (virgules ou retours à la ligne). Renvoie [noms, erreur]. */
function lire_passions(string $brut): array
{
    $noms = [];
    foreach (preg_split('/[,;\n]+/u', $brut) ?: [] as $morceau) {
        $n = nom_passion($morceau);
        if ($n === '') { continue; }
        if (($e = defaut_passion($n)) !== '') { return [[], '« ' . $n . ' » : ' . $e]; }
        $noms[cle_passion($n)] = $n;
    }
    if (count($noms) > PASSIONS_MAX) { return [[], PASSIONS_MAX . ' passions au plus : garde celles qui te tiennent le plus à cœur.']; }
    return [array_values($noms), ''];
}

function passion_obtenir(string $nom, int $membreId, bool $relue): int
{
    $cle = cle_passion($nom);
    $p = ligne('SELECT id FROM passions WHERE cle = ?', [$cle]);
    if ($p) { return (int) $p['id']; }
    return inserer('passions', ['nom' => $nom, 'cle' => $cle, 'cree_par' => $membreId, 'cree_le' => time(), 'relu' => $relue ? 1 : 0]);
}

function passion(int $id): ?array
{
    return ligne('SELECT * FROM passions WHERE id = ? AND masque = 0', [$id]);
}

/** Une passion pas encore relue n'apparaît qu'aux membres connectés (comme un message non relu). */
function sql_passion_visible(?array $moi, string $a = 'p'): string
{
    if (est_equipe($moi)) { return "$a.masque = 0"; }
    $politique = reglage('non_relus');
    if ($moi && $politique !== 'personne') { return "$a.masque = 0"; }
    if (!$moi && $politique === 'tous') { return "$a.masque = 0"; }
    return "($a.masque = 0 AND $a.relu = 1)";
}

function passions_de(int $membreId, ?array $moi): array
{
    return lignes('SELECT p.* FROM passions p JOIN membres_passions mp ON mp.passion_id = p.id WHERE mp.membre_id = ? AND ' . sql_passion_visible($moi) . ' ORDER BY mp.ordre, p.nom', [$membreId]);
}

function definir_passions(array $moi, array $noms): void
{
    transaction(function () use ($moi, $noms) {
        q('DELETE FROM membres_passions WHERE membre_id = ?', [$moi['id']]);
        foreach (array_values($noms) as $i => $n) {
            $pid = passion_obtenir($n, (int) $moi['id'], est_admin($moi));
            q('INSERT OR IGNORE INTO membres_passions (membre_id, passion_id, ordre) VALUES (?, ?, ?)', [$moi['id'], $pid, $i]);
        }
    });
}

function suit_passion(?array $moi, int $passionId): bool
{
    return $moi && (bool) valeur('SELECT 1 FROM abonnements_passions WHERE membre_id = ? AND passion_id = ?', [$moi['id'], $passionId]);
}

/* ------------------------------------------------------------------ abonnements */
function suit(?array $moi, int $id): bool
{
    return $moi && (bool) valeur('SELECT 1 FROM abonnements WHERE membre_id = ? AND suivi_id = ?', [$moi['id'], $id]);
}

/** '' si $moi peut suivre $cible, sinon la raison. */
function empechement_suivre(array $moi, array $cible): string
{
    if ((int) $moi['id'] === (int) $cible['id']) { return 'On ne se suit pas soi-même.'; }
    if ($cible['etat'] !== 'actif' || $cible['role'] === 'moderateur') { return 'Ce compte ne se suit pas.'; }
    if (entre_bloques((int) $moi['id'], (int) $cible['id'])) { return 'Impossible : l’un de vous a bloqué l’autre.'; }
    return '';
}

function suivre(array $moi, array $cible, bool $oui): void
{
    if ($oui) {
        $nouveau = q('INSERT OR IGNORE INTO abonnements (membre_id, suivi_id, cree_le) VALUES (?, ?, ?)', [$moi['id'], $cible['id'], time()])->rowCount() > 0;
        if ($nouveau) { notifier((int) $cible['id'], 'abonne', (int) $moi['id'], (int) $moi['id']); }
    } else {
        q('DELETE FROM abonnements WHERE membre_id = ? AND suivi_id = ?', [$moi['id'], $cible['id']]);
    }
}

function suivre_passion(array $moi, int $passionId, bool $oui): void
{
    if ($oui) { q('INSERT OR IGNORE INTO abonnements_passions (membre_id, passion_id, cree_le) VALUES (?, ?, ?)', [$moi['id'], $passionId, time()]); }
    else { q('DELETE FROM abonnements_passions WHERE membre_id = ? AND passion_id = ?', [$moi['id'], $passionId]); }
}

/** Membres qui partagent une passion avec $moi, qu'il ne suit pas encore : de quoi faire connaissance. */
function suggestions(array $moi, int $n = 5): array
{
    return lignes("SELECT a.id, a.pseudo, a.role, a.etat AS etat_membre, a.avatar, a.profil_etat, a.profil_relu, COUNT(*) AS communes, GROUP_CONCAT(p.nom, ', ') AS noms
                   FROM membres_passions mine JOIN membres_passions leurs ON leurs.passion_id = mine.passion_id AND leurs.membre_id <> mine.membre_id
                   JOIN membres a ON a.id = leurs.membre_id JOIN passions p ON p.id = mine.passion_id
                   WHERE mine.membre_id = ? AND a.etat = 'actif' AND a.role IN ('membre', 'admin') AND p.masque = 0
                     AND NOT EXISTS (SELECT 1 FROM abonnements s WHERE s.membre_id = mine.membre_id AND s.suivi_id = a.id)
                     AND NOT EXISTS (SELECT 1 FROM blocages b WHERE (b.membre_id = mine.membre_id AND b.bloque_id = a.id) OR (b.membre_id = a.id AND b.bloque_id = mine.membre_id))
                   GROUP BY a.id ORDER BY communes DESC, a.vu_le DESC LIMIT " . (int) $n, [$moi['id']]);
}

/* ------------------------------------------------------------------ notifications */
const NOTIFS = ['abonne', 'commentaire', 'reponse', 'reaction', 'masque', 'note', 'profil'];

function notifier(int $membreId, string $type, int $acteurId = 0, int $cibleId = 0, string $detail = ''): void
{
    if ($membreId <= 0 || ($acteurId && $acteurId === $membreId)) { return; }
    if ($acteurId && entre_bloques($membreId, $acteurId)) { return; }
    $dest = ligne('SELECT etat, role FROM membres WHERE id = ?', [$membreId]);
    if (!$dest || $dest['etat'] !== 'actif' || in_array($dest['role'], ['ia', 'moderateur'], true)) { return; }
    if ($acteurId && valeur('SELECT 1 FROM notifications WHERE membre_id = ? AND type = ? AND acteur_id = ? AND cible_id = ? AND detail = ? AND lue = 0', [$membreId, $type, $acteurId, $cibleId, $detail])) { return; }
    inserer('notifications', ['membre_id' => $membreId, 'type' => $type, 'acteur_id' => $acteurId, 'cible_id' => $cibleId, 'detail' => mb_substr($detail, 0, 300), 'cree_le' => time()]);
}

function nb_notifications(array $moi): int
{
    return (int) valeur('SELECT COUNT(*) FROM notifications WHERE membre_id = ? AND lue = 0', [$moi['id']]);
}

/** Prévient les personnes concernées par un message tout juste publié et visible (commentaire de billet, réponse à un message). */
function notifier_message(int $messageId): void
{
    $m = ligne('SELECT m.*, d.genre, d.auteur_id AS sujet_auteur FROM messages m JOIN debats d ON d.id = m.debat_id WHERE m.id = ?', [$messageId]);
    if (!$m || $m['etat'] !== 'visible' || (int) $m['premier']) { return; }
    $dejaPrevenu = [];
    if ((int) $m['reponse_a']) {
        $cible = (int) valeur('SELECT auteur_id FROM messages WHERE id = ?', [$m['reponse_a']]);
        if ($cible) { notifier($cible, 'reponse', (int) $m['auteur_id'], $messageId); $dejaPrevenu[$cible] = true; }
    }
    if ($m['genre'] === 'billet' && empty($dejaPrevenu[(int) $m['sujet_auteur']])) {
        notifier((int) $m['sujet_auteur'], 'commentaire', (int) $m['auteur_id'], $messageId);
    }
}

/* ------------------------------------------------------------------ réactions
   Pas de compteur public : l'auteur voit qui l'a remercié, les autres ne voient que leur propre geste. */
function reagir(array $moi, array $message, string $type): bool
{
    if (!isset(REACTIONS[$type]) || (int) $message['auteur_id'] === (int) $moi['id']) { return false; }
    $existe = valeur('SELECT 1 FROM reactions WHERE message_id = ? AND membre_id = ? AND type = ?', [$message['id'], $moi['id'], $type]);
    if ($existe) {
        q('DELETE FROM reactions WHERE message_id = ? AND membre_id = ? AND type = ?', [$message['id'], $moi['id'], $type]);
        q("DELETE FROM notifications WHERE type = 'reaction' AND acteur_id = ? AND cible_id = ? AND detail = ? AND lue = 0", [$moi['id'], $message['id'], $type]);
        return false;
    }
    q('INSERT INTO reactions (message_id, membre_id, type, cree_le) VALUES (?, ?, ?, ?)', [$message['id'], $moi['id'], $type, time()]);
    notifier((int) $message['auteur_id'], 'reaction', (int) $moi['id'], (int) $message['id'], $type);
    return true;
}

/** [message_id => [type => true]] pour les gestes de $moi. */
function mes_reactions(?array $moi, array $ids): array
{
    if (!$moi || !$ids) { return []; }
    $r = [];
    foreach (lignes('SELECT message_id, type FROM reactions WHERE membre_id = ? AND message_id IN (' . implode(',', array_map('intval', $ids)) . ')', [$moi['id']]) as $l) {
        $r[(int) $l['message_id']][$l['type']] = true;
    }
    return $r;
}

/** Pour l'auteur seulement : [message_id => [type => [pseudos]]]. */
function reactions_recues(array $ids): array
{
    if (!$ids) { return []; }
    $r = [];
    foreach (lignes("SELECT r.message_id, r.type, a.pseudo FROM reactions r JOIN membres a ON a.id = r.membre_id WHERE a.etat = 'actif' AND r.message_id IN (" . implode(',', array_map('intval', $ids)) . ') ORDER BY r.cree_le', []) as $l) {
        $r[(int) $l['message_id']][$l['type']][] = $l['pseudo'];
    }
    return $r;
}

/* ------------------------------------------------------------------ billets */
function defaut_billet(string $texte): string
{
    $n = mb_strlen($texte);
    if ($n < 2) { return 'Le billet est vide.'; }
    if ($n > (int) reglage('billet_max')) { return 'Un billet tient en ' . (int) reglage('billet_max') . ' caractères : pour un texte plus long, ouvre un débat.'; }
    return '';
}

function titre_billet(string $texte): string
{
    return extrait($texte, 90);
}

/** Crée un billet. $images : images déjà traitées (voir image_preparer). Renvoie l'identifiant du sujet. */
function creer_billet(array $auteur, string $texte, int $passionId, array $images = []): int
{
    [$etat, $regle, $relu] = etat_initial($auteur, $texte);
    $id = transaction(function () use ($auteur, $texte, $passionId, $images, $etat, $regle, $relu) {
        $t = time();
        $sujet = inserer('debats', ['theme_id' => theme_billets(), 'auteur_id' => $auteur['id'], 'titre' => titre_billet($texte), 'cree_le' => $t, 'actif_le' => $t, 'genre' => 'billet', 'passion_id' => $passionId]);
        $mid = inserer('messages', ['debat_id' => $sujet, 'auteur_id' => $auteur['id'], 'premier' => 1, 'texte' => $texte, 'cree_le' => $t,
            'etat' => $etat, 'regle' => $regle, 'relu' => $relu, 'relu_par' => $relu ? 'auteur' : '', 'relu_le' => $relu ? $t : 0]);
        foreach (array_values($images) as $i => $img) { image_enregistrer($img, (int) $auteur['id'], 'billet', $mid, $i, est_admin($auteur)); }
        q('UPDATE membres SET nb_messages = nb_messages + 1 WHERE id = ?', [$auteur['id']]);
        tracer((int) $auteur['id'], 'billet', $mid);
        return $sujet;
    });
    noter_essai('message', 'm' . (int) $auteur['id']);
    return $id;
}

/** Billets à afficher. $vue : tous | mien (abonnements) | passion | membre. */
function billets(?array $moi, string $vue, int $param, int $limite, int $decalage): array
{
    [$cond, $p] = billets_condition($moi, $vue, $param);
    return lignes("SELECT d.*, a.pseudo, a.role, a.etat AS etat_membre, a.avatar, a.profil_etat, a.profil_relu, pa.nom AS passion_nom, pa.id AS passion_ok,
                     (SELECT COUNT(*) FROM messages m WHERE m.debat_id = d.id AND m.premier = 0 AND " . sql_lisible($moi) . ") AS nb_commentaires
                   FROM debats d JOIN membres a ON a.id = d.auteur_id LEFT JOIN passions pa ON pa.id = d.passion_id AND " . sql_passion_visible($moi, 'pa') . "
                   WHERE $cond ORDER BY d.id DESC LIMIT " . (int) $limite . ' OFFSET ' . (int) $decalage, $p);
}

function nombre_billets(?array $moi, string $vue, int $param): int
{
    [$cond, $p] = billets_condition($moi, $vue, $param);
    return (int) valeur("SELECT COUNT(*) FROM debats d WHERE $cond", $p);
}

function billets_condition(?array $moi, string $vue, int $param): array
{
    $c = ["d.genre = 'billet'", sql_debat_visible($moi)];
    $p = [];
    if ($moi) {
        $c[] = 'NOT EXISTS (SELECT 1 FROM blocages b WHERE (b.membre_id = ? AND b.bloque_id = d.auteur_id) OR (b.membre_id = d.auteur_id AND b.bloque_id = ?))';
        $p[] = $moi['id'];
        $p[] = $moi['id'];
    }
    if ($vue === 'mien' && $moi) {
        $c[] = '(d.auteur_id = ? OR d.auteur_id IN (SELECT suivi_id FROM abonnements WHERE membre_id = ?) OR (d.passion_id > 0 AND d.passion_id IN (SELECT passion_id FROM abonnements_passions WHERE membre_id = ?)))';
        array_push($p, $moi['id'], $moi['id'], $moi['id']);
    } elseif ($vue === 'passion') {
        $c[] = 'd.passion_id = ?';
        $p[] = $param;
    } elseif ($vue === 'membre') {
        $c[] = 'd.auteur_id = ?';
        $p[] = $param;
    }
    return [implode(' AND ', $c), $p];
}

/** Débats ouverts récemment par les membres que $moi suit : le fil y renvoie. */
function debats_des_suivis(array $moi, int $n = 5): array
{
    return lignes("SELECT d.id, d.titre, d.cree_le, d.auteur_id, a.pseudo, a.role, a.etat AS etat_membre FROM debats d JOIN membres a ON a.id = d.auteur_id
                   WHERE d.genre = 'debat' AND d.cree_le > ? AND d.auteur_id IN (SELECT suivi_id FROM abonnements WHERE membre_id = ?) AND " . sql_debat_visible($moi) . '
                   ORDER BY d.id DESC LIMIT ' . (int) $n, [time() - 21 * 86400, $moi['id']]);
}

/* ------------------------------------------------------------------ images
   Chaque image envoyée est décodée puis réencodée par le serveur : seuls les pixels passent,
   sans les métadonnées (lieu de prise de vue, appareil, date). Elle est rangée avec la base, hors de portée
   d'un navigateur, et servie par le forum, qui vérifie à chaque fois qui a le droit de la voir.
   Une image n'est montrée aux autres qu'après relecture, sans exception : aucun filtre de mots ne la lit. */
const IMAGE_COTE_GRAND = 1600;
const IMAGE_COTE_VIGNETTE = 720;
const IMAGE_COTE_AVATAR = 256;
const IMAGE_POIDS_MAX = 12 * 1024 * 1024;
const IMAGE_PIXELS_MAX = 40000000;

function images_possibles(): bool
{
    return extension_loaded('gd') && function_exists('imagecreatefromjpeg') && function_exists('imagejpeg') && function_exists('imagecreatefrompng');
}

function images_actives(): bool
{
    return images_possibles() && reglage('reseau_images') === '1';
}

function dossier_images(): string
{
    return agora_donnees() . '/images';
}

/** Limite d'envoi de PHP, en octets (upload_max_filesize). */
function limite_envoi(): int
{
    $v = trim((string) ini_get('upload_max_filesize'));
    $n = (int) $v;
    $u = strtolower(substr($v, -1));
    if ($u === 'g') { $n *= 1024 * 1024 * 1024; } elseif ($u === 'm') { $n *= 1024 * 1024; } elseif ($u === 'k') { $n *= 1024; }
    return $n > 0 ? min($n, IMAGE_POIDS_MAX) : IMAGE_POIDS_MAX;
}

/** Liste des fichiers envoyés sous le nom $nom (simple ou multiple), sans les champs vides. */
function fichiers_envoyes(string $nom): array
{
    $f = $_FILES[$nom] ?? null;
    if (!$f || !isset($f['error'])) { return []; }
    $liste = [];
    if (is_array($f['error'])) {
        foreach ($f['error'] as $i => $err) {
            if ($err === UPLOAD_ERR_NO_FILE) { continue; }
            $liste[] = ['name' => (string) ($f['name'][$i] ?? ''), 'tmp_name' => (string) ($f['tmp_name'][$i] ?? ''), 'size' => (int) ($f['size'][$i] ?? 0), 'error' => (int) $err];
        }
    } elseif ($f['error'] !== UPLOAD_ERR_NO_FILE) {
        $liste[] = ['name' => (string) $f['name'], 'tmp_name' => (string) $f['tmp_name'], 'size' => (int) $f['size'], 'error' => (int) $f['error']];
    }
    return $liste;
}

/** Ouvre, vérifie et réencode une image envoyée. Renvoie ['ok' => true, ...] ou ['ok' => false, 'erreur' => ...].
    Les fichiers produits sont écrits dans un dossier temporaire du forum ; image_enregistrer les range. */
function image_preparer(array $f, string $usage): array
{
    $echec = function (string $t) { return ['ok' => false, 'erreur' => $t]; };
    if ($f['error'] === UPLOAD_ERR_INI_SIZE || $f['error'] === UPLOAD_ERR_FORM_SIZE) { return $echec('Image trop lourde : ' . (int) (limite_envoi() / 1048576) . ' Mo au plus.'); }
    if ($f['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($f['tmp_name'])) { return $echec('L’image n’est pas arrivée entière : réessaie.'); }
    if ($f['size'] > IMAGE_POIDS_MAX) { return $echec('Image trop lourde : 12 Mo au plus.'); }
    $info = @getimagesize($f['tmp_name']);
    $types = [IMAGETYPE_JPEG => 'jpeg', IMAGETYPE_PNG => 'png', IMAGETYPE_GIF => 'gif'];
    $webp = defined('IMAGETYPE_WEBP') && function_exists('imagecreatefromwebp');
    if ($webp) { $types[IMAGETYPE_WEBP] = 'webp'; }
    if (!$info || !isset($types[$info[2]])) { return $echec('Ce fichier n’est pas une image JPEG, PNG, GIF' . ($webp ? ' ou WebP' : '') . '.'); }
    [$l, $h] = $info;
    if ($l < 16 || $h < 16 || $l * $h > IMAGE_PIXELS_MAX || $l > 12000 || $h > 12000) { return $echec('Les dimensions de cette image sont hors limites (16 à 12 000 pixels de côté, 40 mégapixels au plus).'); }
    $type = $types[$info[2]];
    $source = @call_user_func('imagecreatefrom' . $type, $f['tmp_name']);
    if (!$source) { return $echec('Cette image est illisible.'); }
    // l'orientation d'une photo de téléphone vit dans ses métadonnées : on l'applique avant de les perdre
    if ($type === 'jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($f['tmp_name']);
        $o = (int) ($exif['Orientation'] ?? 1);
        $angles = [3 => 180, 6 => -90, 8 => 90];
        if (isset($angles[$o])) { $r = imagerotate($source, $angles[$o], 0); if ($r) { imagedestroy($source); $source = $r; } }
    }
    $l = imagesx($source);
    $h = imagesy($source);
    $transparente = in_array($type, ['png', 'gif', 'webp'], true) && image_a_transparence($source);
    $format = $transparente ? 'png' : 'jpg';
    $tmp = dossier_images() . '/tmp';
    if (!is_dir($tmp) && !@mkdir($tmp, 0700, true)) { imagedestroy($source); return $echec('Le forum ne peut pas ranger d’images (dossier non inscriptible).'); }
    $base = bin2hex(random_bytes(12));
    $sorties = [];
    $tailles = $usage === 'avatar' ? ['a' => IMAGE_COTE_AVATAR] : ['g' => IMAGE_COTE_GRAND, 'v' => IMAGE_COTE_VIGNETTE];
    foreach ($tailles as $suffixe => $cote) {
        $img = $usage === 'avatar' ? image_carre($source, $cote, $transparente) : image_reduite($source, $cote, $transparente);
        $chemin = $tmp . '/' . $base . '-' . $suffixe . '.' . $format;
        $ok = $format === 'png' ? imagepng($img, $chemin, 7) : imagejpeg($img, $chemin, 84);
        if ($suffixe === 'g' || $suffixe === 'a') { $dims = [imagesx($img), imagesy($img)]; }
        imagedestroy($img);
        if (!$ok) { imagedestroy($source); return $echec('L’image n’a pas pu être enregistrée.'); }
        $sorties[$suffixe] = $chemin;
    }
    imagedestroy($source);
    $principal = $sorties['g'] ?? $sorties['a'];
    return ['ok' => true, 'base' => $base, 'format' => $format, 'fichiers' => $sorties, 'largeur' => $dims[0], 'hauteur' => $dims[1],
            'poids' => (int) filesize($principal), 'empreinte' => hash_file('sha256', $principal)];
}

function image_a_transparence($img): bool
{
    $l = imagesx($img);
    $h = imagesy($img);
    $pas = max(1, (int) floor(sqrt($l * $h / 4000)));
    for ($y = 0; $y < $h; $y += $pas) {
        for ($x = 0; $x < $l; $x += $pas) {
            if (((imagecolorat($img, $x, $y) >> 24) & 0x7F) > 0) { return true; }
        }
    }
    return false;
}

function image_toile(int $l, int $h, bool $transparente)
{
    $t = imagecreatetruecolor($l, $h);
    if ($transparente) {
        imagealphablending($t, false);
        imagesavealpha($t, true);
        imagefill($t, 0, 0, imagecolorallocatealpha($t, 0, 0, 0, 127));
    } else {
        imagefill($t, 0, 0, imagecolorallocate($t, 255, 255, 255));
    }
    return $t;
}

function image_reduite($src, int $cote, bool $transparente)
{
    $l = imagesx($src);
    $h = imagesy($src);
    $k = min(1, $cote / max($l, $h));
    $nl = max(1, (int) round($l * $k));
    $nh = max(1, (int) round($h * $k));
    $t = image_toile($nl, $nh, $transparente);
    imagecopyresampled($t, $src, 0, 0, 0, 0, $nl, $nh, $l, $h);
    return $t;
}

function image_carre($src, int $cote, bool $transparente)
{
    $l = imagesx($src);
    $h = imagesy($src);
    $c = min($l, $h);
    $t = image_toile($cote, $cote, $transparente);
    imagecopyresampled($t, $src, 0, 0, (int) (($l - $c) / 2), (int) (($h - $c) / 2), $cote, $cote, $c, $c);
    return $t;
}

/** Range une image préparée et l'inscrit dans la base. Renvoie son identifiant. */
function image_enregistrer(array $img, int $membreId, string $usage, int $messageId, int $ordre, bool $relue): int
{
    $rel = date('Y/m') . '/' . $img['base'];
    $dest = dossier_images() . '/' . date('Y/m');
    if (!is_dir($dest)) { @mkdir($dest, 0700, true); }
    foreach ($img['fichiers'] as $suffixe => $chemin) {
        if (!@rename($chemin, $dest . '/' . $img['base'] . '-' . $suffixe . '.' . $img['format'])) { throw new RuntimeException('image : rangement impossible'); }
    }
    return inserer('images', ['membre_id' => $membreId, 'message_id' => $messageId, 'usage' => $usage, 'fichier' => $rel, 'format' => $img['format'],
        'largeur' => $img['largeur'], 'hauteur' => $img['hauteur'], 'poids' => $img['poids'], 'empreinte' => $img['empreinte'], 'ordre' => $ordre,
        'relu' => $relue ? 1 : 0, 'relu_par' => $relue ? 'auteur' : '', 'cree_le' => time()]);
}

/** Jette les fichiers d'une image préparée mais jamais enregistrée (envoi refusé pour une autre raison). */
function image_abandonner(array $img): void
{
    foreach ($img['fichiers'] ?? [] as $chemin) { @unlink($chemin); }
}

function image_chemin(array $i, string $taille): string
{
    if ($i['usage'] === 'avatar') { $taille = 'a'; }
    elseif ($taille !== 'g') { $taille = 'v'; }
    return dossier_images() . '/' . $i['fichier'] . '-' . $taille . '.' . $i['format'];
}

/** Efface les fichiers d'une image (geste de l'administrateur, pour un contenu illégal grave). La ligne reste, comme trace. */
function image_effacer_fichiers(array $i): void
{
    foreach (['g', 'v', 'a'] as $t) { @unlink(dossier_images() . '/' . $i['fichier'] . '-' . $t . '.' . $i['format']); }
    q("UPDATE images SET efface = 1, etat = 'masque' WHERE id = ?", [$i['id']]);
}

function images_orphelines(): void
{
    foreach (glob(dossier_images() . '/tmp/*') ?: [] as $f) {
        if (is_file($f) && filemtime($f) < time() - 6 * 3600) { @unlink($f); }
    }
}

/** Qui peut voir cette image : l'auteur et l'équipe toujours (sauf fichier effacé) ; les autres, une fois relue et si le message qui la porte leur est lisible. */
function image_lisible(array $i, ?array $moi): bool
{
    if ((int) $i['efface'] || $i['etat'] === 'retire') { return false; }
    $aMoi = $moi && (int) $moi['id'] === (int) $i['membre_id'];
    if (est_equipe($moi)) { return true; }
    if ($i['etat'] !== 'visible' && !$aMoi) { return false; }
    if (!(int) $i['relu'] && !$aMoi) { return false; }
    if ($i['usage'] === 'avatar') {
        $p = ligne('SELECT avatar, profil_etat, etat FROM membres WHERE id = ?', [$i['membre_id']]);
        return $p && (int) $p['avatar'] === (int) $i['id'] && ($aMoi || ($p['profil_etat'] === 'visible' && $p['etat'] === 'actif'));
    }
    return (bool) valeur('SELECT 1 FROM messages m JOIN debats d ON d.id = m.debat_id WHERE m.id = ? AND ' . sql_lisible($moi) . ' AND ' . sql_debat_visible($moi), [$i['message_id']]);
}

function images_des_messages(array $ids): array
{
    if (!$ids) { return []; }
    $par = [];
    foreach (lignes("SELECT * FROM images WHERE usage = 'billet' AND efface = 0 AND etat <> 'retire' AND message_id IN (" . implode(',', array_map('intval', $ids)) . ') ORDER BY ordre, id') as $i) {
        $par[(int) $i['message_id']][] = $i;
    }
    return $par;
}

function url_image(int $id, string $taille = 'v'): string
{
    return url('image', ['id' => $id, 't' => $taille]);
}

/* ------------------------------------------------------------------ profils */
/** Ce que $moi peut voir du profil de $p : [bio, avatar (id ou 0), passions visibles ?]. */
function profil_visible(array $p, ?array $moi): bool
{
    if ($moi && ((int) $moi['id'] === (int) $p['id'] || est_equipe($moi))) { return true; }
    if (($p['profil_etat'] ?? 'visible') !== 'visible') { return false; }
    if ((int) ($p['profil_relu'] ?? 1)) { return true; }
    $politique = reglage('non_relus');
    return $politique === 'tous' || ($moi && $politique === 'membres');
}

function avatar_visible(array $p, ?array $moi): int
{
    static $vu = [];
    $id = (int) ($p['avatar'] ?? 0);
    if (!$id) { return 0; }
    if (!array_key_exists($id, $vu)) {
        $i = ligne('SELECT * FROM images WHERE id = ?', [$id]);
        $vu[$id] = ($i && image_lisible($i, $moi)) ? $id : 0;
    }
    return $vu[$id];
}

/** Pastille ronde : la photo du membre si on peut la voir, sinon son initiale sur une couleur tirée de son pseudo. */
function avatar_html(array $p, ?array $moi, string $taille = ''): string
{
    $pseudo = (string) ($p['pseudo'] ?? '?');
    if (($p['etat_membre'] ?? $p['etat'] ?? '') === 'supprime') { $pseudo = '?'; }
    $classe = 'avatar' . ($taille !== '' ? ' ' . $taille : '');
    $img = $pseudo !== '?' ? avatar_visible(['id' => $p['auteur_id'] ?? $p['id'] ?? 0, 'avatar' => $p['avatar'] ?? 0], $moi) : 0;
    if ($img) { return '<img class="' . $classe . '" src="' . e(url_image($img, 'a')) . '" alt="" loading="lazy">'; }
    $teintes = ['t1', 't2', 't3', 't4', 't5', 't6'];
    $t = $teintes[hexdec(substr(md5(cle_pseudo($pseudo)), 0, 2)) % count($teintes)];
    return '<span class="' . $classe . ' initiale ' . $t . '" aria-hidden="true">' . e(mb_strtoupper(mb_substr($pseudo, 0, 1))) . '</span>';
}

/** Enregistre une modification de profil. Elle repasse par la relecture du soir (sauf pour l'administrateur). */
function modifier_profil(array $moi, string $bio, array $passions, ?array $nouvelAvatar, bool $retirerAvatar): void
{
    transaction(function () use ($moi, $bio, $passions, $nouvelAvatar, $retirerAvatar) {
        $admin = est_admin($moi);
        $avatar = (int) $moi['avatar'];
        if ($retirerAvatar || $nouvelAvatar) {
            if ($avatar) { q("UPDATE images SET etat = 'retire' WHERE id = ?", [$avatar]); }
            $avatar = 0;
        }
        if ($nouvelAvatar) { $avatar = image_enregistrer($nouvelAvatar, (int) $moi['id'], 'avatar', 0, 0, $admin); }
        $etat = $moi['profil_etat'] === 'masque' ? 'attente' : $moi['profil_etat'];
        if (!$admin && filtre_trouver($bio) !== '') { $etat = 'attente'; }
        if ($admin) { $etat = 'visible'; }
        q('UPDATE membres SET bio = ?, avatar = ?, profil_etat = ?, profil_relu = ?, profil_doute = 0, profil_le = ? WHERE id = ?',
            [$bio, $avatar, $etat, $admin ? 1 : 0, time(), $moi['id']]);
        definir_passions($moi, $passions);
        tracer((int) $moi['id'], 'profil');
    });
}

/* ------------------------------------------------------------------ messages privés
   Ils ne passent pas par la ronde : Claude ne les lit pas. Seul un message signalé par son destinataire
   est montré à l'administrateur, avec ce qui l'entoure. */
function mp_actifs(): bool
{
    return reglage('reseau_mp') === '1';
}

/** '' si $moi peut écrire à $dest maintenant (dans une conversation nouvelle ou existante), sinon la raison. */
function empechement_ecrire_a(array $moi, array $dest, ?array $conv = null): string
{
    if (!mp_actifs()) { return 'Les messages privés sont fermés sur ce forum.'; }
    if (($e = empechement_ecrire($moi)) !== '') { return $e; }
    if ((int) $moi['id'] === (int) $dest['id']) { return 'On ne s’écrit pas à soi-même.'; }
    if ($dest['etat'] !== 'actif' || in_array($dest['role'], ['ia', 'moderateur'], true)) { return 'On ne peut pas écrire à ce compte.'; }
    if (entre_bloques((int) $moi['id'], (int) $dest['id'])) { return 'Impossible : l’un de vous a bloqué l’autre.'; }
    if (est_admin($moi)) { return ''; }
    if ($conv && valeur('SELECT 1 FROM prives WHERE conversation_id = ? AND auteur_id = ?', [$conv['id'], $dest['id']])) { return ''; }   // il t'a écrit : tu peux répondre
    $qui = $dest['mp_qui'];
    if ($qui === 'personne') { return $dest['pseudo'] . ' ne reçoit pas de messages privés.'; }
    if ($qui === 'suivis' && !suit($dest, (int) $moi['id'])) { return $dest['pseudo'] . ' ne reçoit de messages privés que des membres qu’il ou elle suit.'; }
    return '';
}

function conversation_entre(int $a, int $b, bool $creer): ?array
{
    [$x, $y] = $a < $b ? [$a, $b] : [$b, $a];
    $c = ligne('SELECT * FROM conversations WHERE a_id = ? AND b_id = ?', [$x, $y]);
    if (!$c && $creer) {
        $t = time();
        $id = inserer('conversations', ['a_id' => $x, 'b_id' => $y, 'cree_le' => $t, 'actif_le' => $t]);
        $c = ligne('SELECT * FROM conversations WHERE id = ?', [$id]);
    }
    return $c;
}

function conversation_pour(int $id, array $moi): ?array
{
    return ligne('SELECT * FROM conversations WHERE id = ? AND (a_id = ? OR b_id = ?)', [$id, $moi['id'], $moi['id']]);
}

function autre_de(array $conv, array $moi): int
{
    return (int) $conv['a_id'] === (int) $moi['id'] ? (int) $conv['b_id'] : (int) $conv['a_id'];
}

/** '' si l'envoi peut partir, sinon la raison (cadence, doublon, limite du jour). */
function empechement_prive(array $moi, array $conv, string $texte, bool $nouvelle): string
{
    $n = mb_strlen($texte);
    if ($n < 1) { return 'Le message est vide.'; }
    if ($n > PRIVE_MAX) { return 'Un message privé tient en ' . PRIVE_MAX . ' caractères.'; }
    if (est_equipe($moi)) { return ''; }
    $dernier = ligne('SELECT texte, cree_le FROM prives WHERE auteur_id = ? ORDER BY id DESC LIMIT 1', [$moi['id']]);
    if ($dernier && (int) $dernier['cree_le'] > time() - 3) { return 'Doucement : quelques secondes entre deux messages.'; }
    if ($dernier && $dernier['texte'] === $texte && (int) $dernier['cree_le'] > time() - 600) { return 'Ce message vient déjà d’être envoyé.'; }
    $nouveauCompte = (int) $moi['nb_relus'] < 3;
    if ($nouvelle && compter_essais('conversation', 'm' . (int) $moi['id'], 86400) >= ($nouveauCompte ? 3 : 20)) {
        return $nouveauCompte ? 'Les nouveaux comptes ouvrent trois conversations par jour au plus.' : 'Tu as ouvert beaucoup de conversations aujourd’hui : reprends demain.';
    }
    if (compter_essais('prive', 'm' . (int) $moi['id'], 86400) >= ($nouveauCompte ? 60 : 300)) { return 'Tu as atteint la limite de messages privés pour aujourd’hui.'; }
    return '';
}

function envoyer_prive(array $moi, array $conv, string $texte): int
{
    $id = transaction(function () use ($moi, $conv, $texte) {
        $id = inserer('prives', ['conversation_id' => $conv['id'], 'auteur_id' => $moi['id'], 'texte' => $texte, 'cree_le' => time()]);
        $champ = (int) $conv['a_id'] === (int) $moi['id'] ? 'a_lu' : 'b_lu';
        q("UPDATE conversations SET actif_le = ?, $champ = ? WHERE id = ?", [time(), $id, $conv['id']]);
        tracer((int) $moi['id'], 'prive', $id);
        return $id;
    });
    noter_essai('prive', 'm' . (int) $moi['id']);
    return $id;
}

function marquer_lu(array $conv, array $moi): void
{
    $champ = (int) $conv['a_id'] === (int) $moi['id'] ? 'a_lu' : 'b_lu';
    $dernier = (int) valeur('SELECT MAX(id) FROM prives WHERE conversation_id = ?', [$conv['id']]);
    if ($dernier > (int) $conv[$champ]) { q("UPDATE conversations SET $champ = ? WHERE id = ?", [$dernier, $conv['id']]); }
}

function conversations_de(array $moi): array
{
    return lignes("SELECT c.*, CASE WHEN c.a_id = ? THEN c.b_id ELSE c.a_id END AS autre_id,
                     CASE WHEN c.a_id = ? THEN c.a_lu ELSE c.b_lu END AS mon_lu,
                     (SELECT COUNT(*) FROM prives p WHERE p.conversation_id = c.id AND p.auteur_id <> ? AND p.etat = 'visible' AND p.id > CASE WHEN c.a_id = ? THEN c.a_lu ELSE c.b_lu END) AS non_lus,
                     (SELECT p.texte FROM prives p WHERE p.conversation_id = c.id AND p.etat = 'visible' ORDER BY p.id DESC LIMIT 1) AS dernier,
                     (SELECT p.auteur_id FROM prives p WHERE p.conversation_id = c.id AND p.etat = 'visible' ORDER BY p.id DESC LIMIT 1) AS dernier_auteur
                   FROM conversations c WHERE (c.a_id = ? OR c.b_id = ?) AND EXISTS (SELECT 1 FROM prives p WHERE p.conversation_id = c.id)
                   ORDER BY c.actif_le DESC LIMIT 100", [$moi['id'], $moi['id'], $moi['id'], $moi['id'], $moi['id'], $moi['id']]);
}

function nb_prives_non_lus(array $moi): int
{
    if (!mp_actifs()) { return 0; }
    return (int) valeur("SELECT COUNT(*) FROM prives p JOIN conversations c ON c.id = p.conversation_id
                         WHERE (c.a_id = ? OR c.b_id = ?) AND p.auteur_id <> ? AND p.etat = 'visible'
                           AND p.id > CASE WHEN c.a_id = ? THEN c.a_lu ELSE c.b_lu END
                           AND NOT EXISTS (SELECT 1 FROM blocages b WHERE b.membre_id = ? AND b.bloque_id = p.auteur_id)", [$moi['id'], $moi['id'], $moi['id'], $moi['id'], $moi['id']]);
}

/* ------------------------------------------------------------------ signalements de profils et de messages privés */
function signaler_divers(string $genre, int $cibleId, array $moi, string $regle, string $detail): string
{
    if (!isset(regles()[$regle])) { return 'Choisis un motif.'; }
    if (trop_d_essais('signalement', cle_ip(), 10, 86400)) { return 'Tu as envoyé beaucoup de signalements aujourd’hui. Pour un cas urgent, écris à l’administrateur.'; }
    if (valeur('SELECT 1 FROM signalements_divers WHERE genre = ? AND cible_id = ? AND membre_id = ? AND ouvert = 1', [$genre, $cibleId, $moi['id']])) {
        return 'Tu l’as déjà signalé : ce sera examiné.';
    }
    inserer('signalements_divers', ['genre' => $genre, 'cible_id' => $cibleId, 'membre_id' => $moi['id'], 'regle' => $regle, 'detail' => $detail, 'cree_le' => time()]);
    journaliser('membre', 'signalement', $genre, $cibleId, $regle);
    $quoi = $genre === 'prive' ? 'Un message privé' : 'Un profil';
    prevenir_admin('Signalement : ' . regles()[$regle][0], "$quoi vient d’être signalé (" . regles()[$regle][0] . ").\n\n" . ($detail !== '' ? "Précision du signalant : $detail\n\n" : '')
        . "File d’attente : " . url_absolue('admin', ['onglet' => 'file']));
    return '';
}

function clore_signalements_divers(string $genre, int $cibleId, string $acteur, string $suite): void
{
    q('UPDATE signalements_divers SET ouvert = 0, traite_par = ?, traite_le = ?, suite = ? WHERE genre = ? AND cible_id = ? AND ouvert = 1', [$acteur, time(), $suite, $genre, $cibleId]);
}
