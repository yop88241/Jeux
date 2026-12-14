<?php
/* L'Agora : point d'entrée unique. Toutes les pages passent par ici (./?p=nom-de-page). */
define('AGORA', 1);
require __DIR__ . '/app/amorce.php';
foreach (['base', 'securite', 'texte', 'comptes', 'forum', 'moderation', 'reseau', 'vues'] as $f) {
    require __DIR__ . '/app/' . $f . '.php';
}

$p = (isset($_GET['p']) && is_string($_GET['p'])) ? $_GET['p'] : 'accueil';

if (!agora_donnees()) {                       // pas encore de base : on installe
    agora_entetes();
    require __DIR__ . '/app/pages/installation.php';
    page_installation();
    exit;
}

agora_migrer();                               // met la base à niveau après une mise à jour du code

$routes = [
    'accueil' => ['forum', 'page_accueil'],
    'theme' => ['forum', 'page_theme'],
    'debat' => ['forum', 'page_debat'],
    'nouveau' => ['forum', 'page_nouveau'],
    'message' => ['forum', 'page_message'],
    'modifier' => ['forum', 'page_modifier'],
    'retirer' => ['forum', 'page_retirer'],
    'recherche' => ['forum', 'page_recherche'],
    'fil' => ['reseau', 'page_fil'],
    'publier' => ['reseau', 'page_publier'],
    'billet' => ['reseau', 'page_billet'],
    'reagir' => ['reseau', 'page_reagir'],
    'suivre' => ['reseau', 'page_suivre'],
    'bloquer' => ['reseau', 'page_bloquer'],
    'profil' => ['reseau', 'page_profil'],
    'mon-profil' => ['reseau', 'page_mon_profil'],
    'relations' => ['reseau', 'page_relations'],
    'passions' => ['reseau', 'page_passions'],
    'passion' => ['reseau', 'page_passion'],
    'messages' => ['reseau', 'page_messages'],
    'conversation' => ['reseau', 'page_conversation'],
    'notifications' => ['reseau', 'page_notifications'],
    'image' => ['reseau', 'page_image'],
    'signaler-profil' => ['reseau', 'page_signaler_profil'],
    'signaler-prive' => ['reseau', 'page_signaler_prive'],
    'moderer-reseau' => ['moderation', 'page_moderer_reseau'],
    'inscription' => ['comptes', 'page_inscription'],
    'confirmer' => ['comptes', 'page_confirmer'],
    'connexion' => ['comptes', 'page_connexion'],
    'deconnexion' => ['comptes', 'page_deconnexion'],
    'oubli' => ['comptes', 'page_oubli'],
    'nouveau-passe' => ['comptes', 'page_nouveau_passe'],
    'compte' => ['comptes', 'page_compte'],
    'moderer' => ['moderation', 'page_moderer'],
    'signaler' => ['moderation', 'page_signaler'],
    'contester' => ['moderation', 'page_contester'],
    'ronde' => ['moderation', 'page_ronde'],
    'ronde-api' => ['moderation', 'page_ronde_api'],
    'charte' => ['textes', 'page_charte'],
    'moderation' => ['textes', 'page_moderation'],
    'transparence' => ['textes', 'page_transparence'],
    'mentions' => ['textes', 'page_mentions'],
    'confidentialite' => ['textes', 'page_confidentialite'],
    'admin' => ['admin', 'page_admin'],
    'sitemap' => ['plan', 'page_sitemap'],
];

agora_entetes();
if (!isset($routes[$p])) {
    page_erreur(404, 'Page introuvable', 'Cette page n’existe pas, ou plus.');
}
require_once __DIR__ . '/app/pages/' . $routes[$p][0] . '.php';
$routes[$p][1]();
