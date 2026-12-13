<?php
/* L'Agora : jetons de formulaire, limites de débit, jetons secrets, normalisation des textes. */
if (!defined('AGORA')) { http_response_code(404); exit; }

/* ------------------------------------------------------------------ formulaires */
function jeton_formulaire(): string
{
    agora_session(true);
    if (empty($_SESSION['jf'])) { $_SESSION['jf'] = bin2hex(random_bytes(24)); }
    return $_SESSION['jf'];
}

function champ_jeton(): string
{
    return '<input type="hidden" name="jf" value="' . e(jeton_formulaire()) . '">';
}

/** Arrête la requête si le formulaire ne vient pas de nos pages. */
function exiger_formulaire(): void
{
    if (!est_post()) { page_erreur(405, 'Méthode refusée', 'Cette action passe par un formulaire.'); }
    agora_session();
    $recu = $_POST['jf'] ?? '';
    $attendu = $_SESSION['jf'] ?? '';
    $ok = is_string($recu) && $attendu !== '' && hash_equals($attendu, $recu);
    $origine = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($ok && $origine !== '' && $origine !== 'null') {
        $hote = parse_url($origine, PHP_URL_HOST);
        $port = parse_url($origine, PHP_URL_PORT);
        $ici = $_SERVER['HTTP_HOST'] ?? '';
        if ($hote !== null && $hote . ($port ? ':' . $port : '') !== $ici && $hote !== $ici) { $ok = false; }
    }
    if (!$ok) {
        page_erreur(403, 'Formulaire expiré', 'Ce formulaire n’est plus valable (session expirée ou page ouverte depuis trop longtemps). Reviens en arrière, recharge la page et recommence.');
    }
}

/* ------------------------------------------------------------------ limites de débit */
function cle_ip(): string
{
    return substr(hash('sha256', reglage('sel') . '|' . ip_client()), 0, 32);
}

function compter_essais(string $quoi, string $cle, int $fenetre): int
{
    return (int) valeur('SELECT COUNT(*) FROM tentatives WHERE quoi = ? AND cle = ? AND quand > ?', [$quoi, $cle, time() - $fenetre]);
}

function noter_essai(string $quoi, string $cle): void
{
    inserer('tentatives', ['quand' => time(), 'quoi' => $quoi, 'cle' => $cle]);
    if (random_int(1, 50) === 1) { q('DELETE FROM tentatives WHERE quand < ?', [time() - 2 * 86400]); }
}

/** Vrai si la limite est atteinte. Sinon, compte cet essai. */
function trop_d_essais(string $quoi, string $cle, int $max, int $fenetre): bool
{
    if (compter_essais($quoi, $cle, $fenetre) >= $max) { return true; }
    noter_essai($quoi, $cle);
    return false;
}

/* ------------------------------------------------------------------ jetons secrets */
function nouveau_secret(): string
{
    return bin2hex(random_bytes(32));
}

function hache_secret(string $secret): string
{
    return hash('sha256', $secret);
}

function creer_jeton(int $membreId, string $type, int $duree): string
{
    $secret = nouveau_secret();
    q('DELETE FROM jetons WHERE membre_id = ? AND type = ?', [$membreId, $type]);
    inserer('jetons', ['membre_id' => $membreId, 'type' => $type, 'hache' => hache_secret($secret), 'cree_le' => time(), 'expire_le' => $duree ? time() + $duree : 0]);
    return $secret;
}

function lire_jeton(string $secret, string $type): ?array
{
    if (!preg_match('/^[0-9a-f]{64}$/', $secret)) { return null; }
    $j = ligne('SELECT * FROM jetons WHERE hache = ? AND type = ?', [hache_secret($secret), $type]);
    if (!$j || ((int) $j['expire_le'] && (int) $j['expire_le'] < time())) { return null; }
    return $j;
}

/* ------------------------------------------------------------------ textes */
/** Minuscules sans accents : sert de clé d'unicité et de base au filtre. */
function sans_accents(string $t): string
{
    $t = mb_strtolower($t, 'UTF-8');
    $de = ['à', 'á', 'â', 'ã', 'ä', 'å', 'æ', 'ç', 'è', 'é', 'ê', 'ë', 'ì', 'í', 'î', 'ï', 'ñ', 'ò', 'ó', 'ô', 'õ', 'ö', 'ø', 'œ', 'ù', 'ú', 'û', 'ü', 'ý', 'ÿ', 'ß'];
    $vers = ['a', 'a', 'a', 'a', 'a', 'a', 'ae', 'c', 'e', 'e', 'e', 'e', 'i', 'i', 'i', 'i', 'n', 'o', 'o', 'o', 'o', 'o', 'o', 'oe', 'u', 'u', 'u', 'u', 'y', 'y', 'ss'];
    $t = str_replace($de, $vers, $t);
    if (class_exists('Normalizer')) {
        $d = Normalizer::normalize($t, Normalizer::FORM_D);
        if (is_string($d)) { $t = preg_replace('/\p{Mn}+/u', '', $d) ?? $t; }
    }
    return $t;
}

function cle_pseudo(string $pseudo): string
{
    return preg_replace('/[^a-z0-9]+/', '', sans_accents($pseudo)) ?? '';
}

/** Règles d'un pseudo ; renvoie un message d'erreur ou ''. */
function defaut_pseudo(string $pseudo): string
{
    if (mb_strlen($pseudo) < 3 || mb_strlen($pseudo) > 24) { return 'Le pseudo doit faire entre 3 et 24 caractères.'; }
    if (!preg_match('/^[\p{Latin}0-9][\p{Latin}0-9 ._\'-]*[\p{Latin}0-9]$/u', $pseudo) || preg_match('/[ ._\'-]{2}/', $pseudo)) {
        return 'Le pseudo se compose de lettres et de chiffres, avec au besoin un espace, un point, un tiret ou une apostrophe entre deux.';
    }
    $cle = cle_pseudo($pseudo);
    if (strlen($cle) < 3) { return 'Le pseudo doit contenir au moins trois lettres ou chiffres.'; }
    if (strpos($cle, 'castor') === 0 || strpos($cle, 'pollux') === 0) { return 'Ce pseudo ressemble trop à celui d’un compte d’IA du forum (Castor, Pollux) : choisis-en un autre.'; }
    foreach (['claude', 'anthropic', 'moderat', 'admin', 'agora', 'systeme', 'equipe', 'anonyme', 'ancienmembre', 'support'] as $reserve) {
        if (strpos($cle, $reserve) !== false) { return 'Ce pseudo prête à confusion avec l’équipe du forum : choisis-en un autre.'; }
    }
    return '';
}

function defaut_passe(string $passe, string $pseudo = '', string $courriel = ''): string
{
    if (mb_strlen($passe) < 10) { return 'Le mot de passe doit faire au moins 10 caractères.'; }
    if (strlen($passe) > 200) { return 'Le mot de passe est trop long (200 caractères au plus).'; }
    $bas = mb_strtolower($passe);
    if (($pseudo !== '' && $bas === mb_strtolower($pseudo)) || ($courriel !== '' && $bas === mb_strtolower($courriel))) {
        return 'Le mot de passe ne peut pas être ton pseudo ou ton adresse.';
    }
    if (preg_match('/^(.)\1+$/u', $passe) || in_array($bas, ['1234567890', '0123456789', 'motdepasse', 'azertyuiop', 'qwertyuiop', 'password123', 'motdepasse1', 'azertyuiop123'], true)) {
        return 'Ce mot de passe est trop facile à deviner.';
    }
    return '';
}
