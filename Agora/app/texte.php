<?php
/* L'Agora : mise en forme sûre des messages et filtre de mots.
   Un message est du texte brut. Seules marques reconnues : **gras**, *italique*,
   « > » en début de ligne pour citer, « - » pour une liste, les adresses https et « #12 » pour renvoyer à un message.
   Tout le reste est affiché tel quel, échappé : aucune balise d'un membre n'arrive jusqu'à la page. */
if (!defined('AGORA')) { http_response_code(404); exit; }

function texte_en_ligne(string $brut, bool $liens): string
{
    $morceaux = preg_split('~(https?://[^\s<>"]+)~iu', $brut, -1, PREG_SPLIT_DELIM_CAPTURE);
    if ($morceaux === false) { return e($brut); }
    $html = '';
    foreach ($morceaux as $i => $m) {
        if ($i % 2 === 1) {
            $suite = '';
            while ($m !== '' && preg_match('/[.,;:!?)\]»\'’]$/u', $m)) {
                $dernier = mb_substr($m, -1);
                if ($dernier === ')' && substr_count($m, '(') >= substr_count($m, ')')) { break; }
                $suite = $dernier . $suite;
                $m = mb_substr($m, 0, -1);
            }
            if (mb_strlen($m) > 2000 || !filter_var($m, FILTER_VALIDATE_URL) || !preg_match('~^https?://~i', $m)) {
                $html .= e($m . $suite);
                continue;
            }
            $affiche = mb_strlen($m) > 72 ? mb_substr($m, 0, 60) . '…' : $m;
            $html .= $liens
                ? '<a href="' . e($m) . '" rel="nofollow ugc noopener noreferrer" target="_blank">' . e($affiche) . '</a>'
                : '<span class="lien-inerte">' . e($m) . '</span>';
            $html .= e($suite);
        } else {
            $t = e($m);
            $t = preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/u', '<strong>$1</strong>', $t) ?? $t;
            $t = preg_replace('/(?<![*\w])\*(?=\S)([^*\n]+?)(?<=\S)\*(?![*\w])/u', '<em>$1</em>', $t) ?? $t;
            $t = preg_replace('/(?<![\w&#\/])#(\d{1,9})\b/u', '<a class="renvoi" href="./?p=message&amp;id=$1">#$1</a>', $t) ?? $t;
            $html .= $t;
        }
    }
    return $html;
}

function texte_html(string $brut, bool $liens = true): string
{
    $html = '';
    $para = [];
    $liste = [];
    $cite = [];
    $vider = function () use (&$html, &$para, &$liste, &$cite, $liens) {
        if ($para) {
            $html .= '<p>' . implode('<br>', array_map(function ($l) use ($liens) { return texte_en_ligne($l, $liens); }, $para)) . '</p>';
            $para = [];
        }
        if ($liste) {
            $html .= '<ul>';
            foreach ($liste as $l) { $html .= '<li>' . texte_en_ligne($l, $liens) . '</li>'; }
            $html .= '</ul>';
            $liste = [];
        }
        if ($cite) {
            $html .= '<blockquote>' . implode('<br>', array_map(function ($l) use ($liens) { return texte_en_ligne($l, $liens); }, $cite)) . '</blockquote>';
            $cite = [];
        }
    };
    foreach (explode("\n", $brut) as $l) {
        $l = rtrim($l);
        if (preg_match('/^\s*>\s?(.*)$/u', $l, $m)) {
            if ($para || $liste) { $vider(); }
            $cite[] = $m[1];
        } elseif (preg_match('/^\s*[-•]\s+(\S.*)$/u', $l, $m)) {
            if ($para || $cite) { $vider(); }
            $liste[] = $m[1];
        } elseif (trim($l) === '') {
            $vider();
        } else {
            if ($liste || $cite) { $vider(); }
            $para[] = $l;
        }
    }
    $vider();
    return $html;
}

function extrait(string $texte, int $n = 180): string
{
    $t = preg_replace('/^\s*>.*$/mu', '', $texte) ?? $texte;      // sans les citations
    $t = trim(preg_replace('/\s+/u', ' ', str_replace(['**', '*'], '', $t)) ?? $t);
    if ($t === '') { $t = trim(preg_replace('/\s+/u', ' ', $texte) ?? $texte); }
    return mb_strlen($t) > $n ? rtrim(mb_substr($t, 0, $n - 1)) . '…' : $t;
}

/* ------------------------------------------------------------------ filtre de mots
   Filet grossier entre deux rondes : un message qui contient un des termes de la liste
   n'est pas refusé, il attend la relecture (le terme peut être cité pour être critiqué). */
function filtre_normaliser(string $t): string
{
    $t = sans_accents($t);
    $t = strtr($t, ['0' => 'o', '1' => 'i', '3' => 'e', '4' => 'a', '5' => 's', '7' => 't', '@' => 'a', '$' => 's', '€' => 'e']);
    $t = preg_replace('/(?<=[a-z])[.\-_*·]+(?=[a-z])/', '', $t) ?? $t;   // n.e.g → neg
    $t = preg_replace('/([a-z])\1{2,}/', '$1', $t) ?? $t;                 // saaale → sale
    return $t;
}

function filtre_termes(): array
{
    $termes = [];
    foreach (explode("\n", (string) reglage('filtre')) as $l) {
        $l = trim($l);
        if ($l === '' || $l[0] === '#') { continue; }
        $n = trim(filtre_normaliser($l));
        if (strlen($n) >= 3) { $termes[$n] = $l; }
    }
    return $termes;
}

/** Renvoie le terme de la liste trouvé dans le texte, ou ''. */
function filtre_trouver(string $texte): string
{
    $termes = filtre_termes();
    if (!$termes) { return ''; }
    $n = filtre_normaliser($texte);
    $serre = preg_replace('/(?<=\b[a-z]) (?=[a-z]\b)/', '', $n) ?? $n;       // « s a l e » → « sale »
    foreach ($termes as $norme => $origine) {
        $motif = '/(?<![a-z0-9])' . preg_quote($norme, '/') . '(?:s|x|es)?(?![a-z0-9])/';
        if (preg_match($motif, $n) || preg_match($motif, $serre)) { return $origine; }
    }
    return '';
}
