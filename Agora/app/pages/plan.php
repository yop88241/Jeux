<?php
/* L'Agora : plan du site pour les moteurs de recherche (protocole sitemaps.org), à la manière des grands réseaux :
   un index (./?p=sitemap) qui renvoie vers des plans partiels (pages, débats, billets), chacun de 10 000 adresses au plus.
   N'y figure que ce qu'un visiteur non connecté peut lire : messages relus, passions relues, images relues.
   Les profils n'y sont pas : leurs pages portent « noindex », pour que le nom d'un membre ne mène pas à lui par un moteur. */
if (!defined('AGORA')) { http_response_code(404); exit; }

const PLAN_PAR_FICHIER = 10000;

function plan_date(int $t): string
{
    return date('c', $t ?: time());
}

function plan_url(string $loc, int $quand = 0, array $images = []): string
{
    $x = '<url><loc>' . e($loc) . '</loc>' . ($quand ? '<lastmod>' . plan_date($quand) . '</lastmod>' : '');
    foreach (array_slice($images, 0, 1000) as $img) { $x .= '<image:image><image:loc>' . e($img) . '</image:loc></image:image>'; }
    return $x . "</url>\n";
}

function page_sitemap(): void
{
    $base = rtrim((string) reglage('url_base'), '/') . '/';
    $partie = champ('partie', 12, $_GET);
    $n = max(1, entier('n'));
    header('Content-Type: application/xml; charset=utf-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";

    $debats = "FROM debats d WHERE d.genre = 'debat' AND " . sql_debat_visible(null);
    $billets = "FROM debats d WHERE d.genre = 'billet' AND " . sql_debat_visible(null);

    if ($partie === '') {                                     // l'index
        echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        $plan = function (string $partie, int $n, int $quand) use ($base) {
            echo '<sitemap><loc>' . e($base . '?' . http_build_query(['p' => 'sitemap', 'partie' => $partie] + ($n > 1 ? ['n' => $n] : []))) . '</loc>'
               . ($quand ? '<lastmod>' . plan_date($quand) . '</lastmod>' : '') . "</sitemap>\n";
        };
        $plan('pages', 1, (int) valeur('SELECT MAX(d.actif_le) ' . $billets));
        foreach (['debats' => $debats, 'billets' => $billets] as $nom => $sql) {
            $total = (int) valeur('SELECT COUNT(*) ' . $sql);
            $quand = (int) valeur('SELECT MAX(d.actif_le) ' . $sql);
            for ($i = 1; $i <= max(1, (int) ceil($total / PLAN_PAR_FICHIER)); $i++) { if ($total) { $plan($nom, $i, $quand); } }
        }
        echo '</sitemapindex>';
        exit;
    }

    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    if ($partie === 'pages') {
        $dernier = (int) valeur('SELECT MAX(d.actif_le) ' . $debats);
        echo plan_url($base, $dernier);
        echo plan_url($base . '?p=fil', (int) valeur('SELECT MAX(d.actif_le) ' . $billets));
        echo plan_url($base . '?p=passions');
        foreach (['charte', 'moderation', 'transparence', 'mentions', 'confidentialite'] as $p) { echo plan_url($base . '?p=' . $p); }
        foreach (lignes('SELECT t.id, (SELECT MAX(d.actif_le) FROM debats d WHERE d.theme_id = t.id AND ' . sql_debat_visible(null) . ') AS quand FROM themes t WHERE t.interne = 0 ORDER BY t.ordre, t.id') as $t) {
            echo plan_url($base . '?p=theme&id=' . (int) $t['id'], (int) $t['quand']);
        }
        foreach (lignes("SELECT p.id, (SELECT MAX(d.actif_le) FROM debats d WHERE d.passion_id = p.id AND d.genre = 'billet') AS quand FROM passions p
                         WHERE " . sql_passion_visible(null) . " AND (EXISTS (SELECT 1 FROM membres_passions mp JOIN membres a ON a.id = mp.membre_id WHERE mp.passion_id = p.id AND a.etat = 'actif')
                           OR EXISTS (SELECT 1 FROM debats d WHERE d.passion_id = p.id AND d.genre = 'billet' AND " . sql_debat_visible(null) . ')) ORDER BY p.id LIMIT ' . PLAN_PAR_FICHIER) as $p) {
            echo plan_url($base . '?p=passion&id=' . (int) $p['id'], (int) $p['quand']);
        }
    } elseif ($partie === 'debats' || $partie === 'billets') {
        $sql = $partie === 'debats' ? $debats : $billets;
        $liste = lignes('SELECT d.id, d.actif_le ' . $sql . ' ORDER BY d.id LIMIT ' . PLAN_PAR_FICHIER . ' OFFSET ' . (($n - 1) * PLAN_PAR_FICHIER));
        $images = [];
        if ($partie === 'billets' && $liste) {
            // images publiques d'un billet : relues, visibles, dans un message lui-même visible des visiteurs
            foreach (lignes("SELECT m.debat_id, i.id FROM images i JOIN messages m ON m.id = i.message_id
                             WHERE i.usage = 'billet' AND i.relu = 1 AND i.etat = 'visible' AND i.efface = 0 AND m.premier = 1 AND " . sql_lisible(null) . '
                               AND m.debat_id IN (' . implode(',', array_map(function ($d) { return (int) $d['id']; }, $liste)) . ') ORDER BY i.ordre') as $i) {
                $images[(int) $i['debat_id']][] = $base . '?p=image&id=' . (int) $i['id'] . '&t=g';
            }
        }
        foreach ($liste as $d) {
            echo plan_url($base . '?p=' . ($partie === 'debats' ? 'debat' : 'billet') . '&id=' . (int) $d['id'], (int) $d['actif_le'], $images[(int) $d['id']] ?? []);
        }
    }
    echo '</urlset>';
    exit;
}
