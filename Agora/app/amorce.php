<?php
/* L'Agora : amorce. Chemins, réglages de PHP, en-têtes de sécurité, session, petits outils. */
if (!defined('AGORA')) { http_response_code(404); exit; }

const AGORA_VERSION = '1.1';
define('AGORA_RACINE', dirname(__DIR__));

error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Europe/Paris');
if (function_exists('mb_internal_encoding')) { mb_internal_encoding('UTF-8'); }

/* PHP 7.4 n'a pas ces trois fonctions */
if (!function_exists('str_contains')) {
    function str_contains($botte, $aiguille) { return $aiguille === '' || strpos($botte, $aiguille) !== false; }
}
if (!function_exists('str_starts_with')) {
    function str_starts_with($botte, $aiguille) { return strncmp($botte, $aiguille, strlen($aiguille)) === 0; }
}
if (!function_exists('str_ends_with')) {
    function str_ends_with($botte, $aiguille) { return $aiguille === '' || substr($botte, -strlen($aiguille)) === $aiguille; }
}

/* ------------------------------------------------------------------ données
   La base et les fichiers privés vivent, par ordre de préférence :
   1. là où le dit config.local.php (facultatif) ;
   2. à côté de la racine web, hors d'atteinte d'un navigateur (« <dossier>-donnees ») ;
   3. dans donnees/, à l'intérieur du forum, protégé par .htaccess et un nom de fichier imprévisible. */
function agora_candidats_donnees(): array
{
    $c = [];
    $local = AGORA_RACINE . '/config.local.php';
    if (is_file($local)) {
        $conf = include $local;
        if (is_array($conf) && !empty($conf['donnees']) && is_string($conf['donnees'])) {
            $c[] = rtrim($conf['donnees'], '/\\');
        }
    }
    $racineWeb = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($racineWeb && $racineWeb !== '/' && strpos(AGORA_RACINE, $racineWeb) === 0) {
        $c[] = dirname($racineWeb) . '/' . basename(AGORA_RACINE) . '-donnees';
    }
    $c[] = AGORA_RACINE . '/donnees';
    return array_values(array_unique($c));
}

function agora_fichier_base(string $dossier): ?string
{
    $f = glob($dossier . '/agora*.sqlite');
    return $f ? $f[0] : null;
}

/** Dossier de données d'une installation existante, ou null. */
function agora_donnees(bool $relire = false): ?string
{
    static $d = false;
    if ($d !== false && !$relire) { return $d; }
    foreach (agora_candidats_donnees() as $c) {
        if (is_dir($c) && agora_fichier_base($c)) { return $d = $c; }
    }
    return $d = null;
}

/* ------------------------------------------------------------------ requête */
function agora_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);
}

function agora_chemin(): string
{
    $c = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim($c, '/') . '/';
}

function ip_client(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function est_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Texte d'un champ de formulaire : toujours une chaîne UTF-8 valide, sans octets nuls. */
function champ(string $nom, int $max = 20000, ?array $source = null): string
{
    $source = $source ?? $_POST;
    $v = $source[$nom] ?? '';
    if (!is_string($v)) { return ''; }
    if (!mb_check_encoding($v, 'UTF-8')) { $v = mb_convert_encoding($v, 'UTF-8', 'UTF-8'); }
    $v = str_replace(["\0", "\r\n", "\r"], ['', "\n", "\n"], $v);
    $v = preg_replace('/[\x{202A}-\x{202E}\x{2066}-\x{2069}\x{200B}\x{FEFF}]/u', '', $v) ?? $v; // marques de sens d'écriture, invisibles
    if (mb_strlen($v) > $max) { $v = mb_substr($v, 0, $max); }
    return trim($v);
}

function entier(string $nom, ?array $source = null): int
{
    $source = $source ?? $_GET;
    $v = $source[$nom] ?? 0;
    return is_scalar($v) && preg_match('/^\d{1,12}$/', (string) $v) ? (int) $v : 0;
}

/* ------------------------------------------------------------------ sortie */
function e($t): string
{
    return htmlspecialchars((string) $t, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = '', array $params = [], string $ancre = ''): string
{
    $q = ($page !== '' && $page !== 'accueil') ? (['p' => $page] + $params) : $params;
    return './' . ($q ? '?' . http_build_query($q) : '') . ($ancre !== '' ? '#' . $ancre : '');
}

function url_absolue(string $page = '', array $params = [], string $ancre = ''): string
{
    $base = rtrim((string) reglage('url_base'), '/') . '/';
    return $base . substr(url($page, $params, $ancre), 2);
}

function rediriger(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}

function annonce(string $texte, string $type = 'ok'): void
{
    agora_session(true);
    $_SESSION['annonces'][] = [$type, $texte];
}

function annonces_prendre(): array
{
    if (session_status() !== PHP_SESSION_ACTIVE || empty($_SESSION['annonces'])) { return []; }
    $a = $_SESSION['annonces'];
    unset($_SESSION['annonces']);
    return $a;
}

function agora_entetes(): void
{
    header_remove('X-Powered-By');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'none'; style-src 'self'; script-src 'self'; img-src 'self' data:; font-src 'self'; connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
    header('Cache-Control: no-store, private');
}

/* ------------------------------------------------------------------ session */
function agora_session(bool $forcer = false): void
{
    static $regle = false;
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    $nom = 'agora';
    if (!$forcer && empty($_COOKIE[$nom])) { return; }
    if (!$regle) {
        $regle = true;
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.gc_maxlifetime', (string) (30 * 86400));
        ini_set('session.gc_probability', '1');
        ini_set('session.gc_divisor', '100');
        session_name($nom);
        session_set_cookie_params([
            'lifetime' => 0, 'path' => agora_chemin(), 'secure' => agora_https(),
            'httponly' => true, 'samesite' => 'Lax',
        ]);
    }
    $d = agora_donnees();
    if ($d) {
        $s = $d . '/sessions';
        if (!is_dir($s)) { @mkdir($s, 0700, true); }
        if (is_dir($s) && is_writable($s)) { session_save_path($s); }
    }
    session_start();
}

/* ------------------------------------------------------------------ dates */
const AGORA_MOIS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

function date_longue(int $t, bool $heure = true): string
{
    $j = (int) date('j', $t);
    $s = ($j === 1 ? '1er' : $j) . ' ' . AGORA_MOIS[(int) date('n', $t)] . ' ' . date('Y', $t);
    return $heure ? $s . ' à ' . date('H\hi', $t) : $s;
}

function quand(int $t): string
{
    $d = time() - $t;
    if ($d < 60) { return 'à l’instant'; }
    if ($d < 3600) { return 'il y a ' . (int) floor($d / 60) . ' min'; }
    if ($d < 86400 && date('Ymd', $t) === date('Ymd')) { return 'aujourd’hui à ' . date('H\hi', $t); }
    if (date('Ymd', $t) === date('Ymd', time() - 86400)) { return 'hier à ' . date('H\hi', $t); }
    if ($d < 6 * 86400) { return 'il y a ' . (int) floor($d / 86400) . ' jours'; }
    return 'le ' . date_longue($t, false);
}

function balise_date(int $t): string
{
    return '<time datetime="' . date('c', $t) . '" title="' . e(date_longue($t)) . '">' . e(quand($t)) . '</time>';
}

function pluriel(int $n, string $un, string $plusieurs): string
{
    return $n . ' ' . ($n > 1 ? $plusieurs : $un);
}

/* ------------------------------------------------------------------ erreurs */
class Refus extends Exception
{
}

function page_erreur(int $code, string $titre, string $texte): void
{
    http_response_code($code);
    if (function_exists('page_debut') && agora_donnees()) {
        try {
            page_debut($titre, ['robots' => 'noindex']);
            echo '<section class="fiche etroite"><h1>' . e($titre) . '</h1><p>' . e($texte) . '</p>'
               . '<p><a class="bouton" href="' . e(url()) . '">Revenir à l’accueil</a></p></section>';
            page_fin();
            exit;
        } catch (Throwable $x) {
            // on retombe sur la page nue ci-dessous
        }
    }
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>' . e($titre) . '</title><p>' . e($texte) . '</p>';
    exit;
}

set_exception_handler(function (Throwable $x) {
    error_log('[agora] ' . get_class($x) . ' : ' . $x->getMessage() . ' (' . basename($x->getFile()) . ':' . $x->getLine() . ')');
    if (!headers_sent()) { http_response_code(500); }
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Petit incident</title>'
       . '<p>Un incident est survenu. Il a été noté ; réessaie dans un instant.</p>';
});
