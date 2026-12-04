<?php
/**
 * Mini-runner de tests maison — aucune dépendance (pas de PHPUnit).
 * Lancer : php tests/run.php
 */
declare(strict_types=1);

$tmpDb = sys_get_temp_dir() . '/musee_test_' . getmypid() . '.sqlite';
@unlink($tmpDb);
putenv('MUSEE_DB=' . $tmpDb);
ini_set('error_log', sys_get_temp_dir() . '/musee_test_errors.log'); // le test « page 500 » journalise une erreur volontaire

require __DIR__ . '/../src/bootstrap.php';

$_SESSION = [];
$GLOBALS['__tests'] = [];
$pass = 0; $fail = 0;

function test(string $name, callable $fn): void { $GLOBALS['__tests'][$name] = $fn; }
function ok(bool $cond, string $msg = ''): void { if (!$cond) throw new RuntimeException($msg ?: 'assertion échouée'); }
function eq(mixed $a, mixed $b): void { if ($a !== $b) throw new RuntimeException('attendu ' . var_export($b, true) . ', obtenu ' . var_export($a, true)); }

/** Simule une requête HTTP complète via l'application. Retourne [status, body]. */
function request(string $method, string $uri, array $post = []): array {
    $_POST = $post;
    $_GET = [];
    $q = parse_url($uri, PHP_URL_QUERY);
    if ($q) parse_str($q, $_GET);
    return App::handle($method, $uri);
}

/* ---------- Task 1 : noyau ---------- */
test('e() échappe le HTML', fn() => eq(e('<a href="x">\'</a>'), '&lt;a href=&quot;x&quot;&gt;&#039;&lt;/a&gt;'));
test('e(null) renvoie une chaîne vide', fn() => eq(e(null), ''));

test('Router capture {slug}', function () {
    $r = new Router();
    $r->get('/oeuvre/{slug}', fn(array $p) => 'oeuvre:' . $p['slug']);
    eq($r->dispatch('GET', '/oeuvre/crispr-cas9?x=1'), 'oeuvre:crispr-cas9');
});
test('Router lève NotFound sur route inconnue', function () {
    $r = new Router();
    try { $r->dispatch('GET', '/nulle-part'); ok(false, 'pas de NotFound'); } catch (NotFound) { ok(true); }
});
test('Router distingue GET et POST', function () {
    $r = new Router();
    $r->post('/x', fn() => 'post');
    try { $r->dispatch('GET', '/x'); ok(false); } catch (NotFound) { ok(true); }
    eq($r->dispatch('POST', '/x'), 'post');
});

test('Router traite HEAD comme GET', function () {
    $r = new Router();
    $r->get('/', fn() => 'accueil');
    eq($r->dispatch('HEAD', '/'), 'accueil');
});
test('Csrf refuse un faux jeton', fn() => eq(Csrf::check('faux'), false));
test('Csrf refuse null', fn() => eq(Csrf::check(null), false));
test('Csrf accepte son propre jeton', fn() => eq(Csrf::check(Csrf::token()), true));

test('Memory::fade(0) vaut 0', fn() => eq(Memory::fade(0), 0.0));
test('Memory::fade est plafonné à 0.85', fn() => ok(Memory::fade(999999) <= 0.85 && Memory::fade(999999) > 0.8));
test('Memory::fade croît avec le temps', fn() => ok(Memory::fade(60) < Memory::fade(600)));
test('Memory::restore remet l\'oubli à zéro', function () {
    $_SESSION['memory_start'] = time() - 5000;
    ok(Memory::level() > 0.3);
    Memory::restore();
    ok(Memory::level() < 0.01);
});

test('Svg::artwork est déterministe', fn() => eq(Svg::artwork('crispr', 'sante'), Svg::artwork('crispr', 'sante')));
test('Svg::artwork diffère selon la graine', fn() => ok(Svg::artwork('a', 'sante') !== Svg::artwork('b', 'sante')));
test('Svg::artwork produit un SVG sans script', function () {
    $s = Svg::artwork('x', 'espace');
    ok(str_starts_with($s, '<svg'));
    ok(stripos($s, 'script') === false);
});

test('Svg::hall en mode calme n\'anime rien', fn() => ok(!str_contains(Svg::hall(true), '@keyframes')));
test('Svg::hall anime les étoiles par défaut', fn() => ok(str_contains(Svg::hall(), '@keyframes')));
test('Theme::css déclare chaque salle', fn() => ok(str_contains(Theme::css(), '.door--esprit{--room:#3D2A5C')));

/* ---------- Task 2 : données ---------- */
test('Seed : au moins 24 œuvres', fn() => ok((int) Database::pdo()->query('SELECT COUNT(*) FROM works')->fetchColumn() >= 24));
test('Seed : 6 salles', fn() => eq((int) Database::pdo()->query('SELECT COUNT(*) FROM rooms')->fetchColumn(), 6));
test('Seed : chaque œuvre a une salle', fn() => eq((int) Database::pdo()->query('SELECT COUNT(*) FROM works w LEFT JOIN rooms r ON r.id=w.room_id WHERE r.id IS NULL')->fetchColumn(), 0));
test('Seed : années entre 2006 et 2046', fn() => eq((int) Database::pdo()->query('SELECT COUNT(*) FROM works WHERE year<2006 OR year>2046')->fetchColumn(), 0));
test('Seed : au moins 8 questions de quiz', fn() => ok((int) Database::pdo()->query('SELECT COUNT(*) FROM quiz')->fetchColumn() >= 8));

/* ---------- Task 3 : pages publiques ---------- */
$pages = ['/', '/conservateur'];
foreach ($pages as $p) {
    test("Page $p répond 200 sans <script>", function () use ($p) {
        [$s, $b] = request('GET', $p);
        eq($s, 200);
        ok(stripos($b, '<script') === false, 'balise script trouvée');
        ok(!preg_match('/\son[a-z]+\s*=/i', $b), 'attribut on* trouvé');
    });
}
$retiredPages = ['/salles', '/frise', '/visite', '/recherche?q=a', '/ephemere', '/curiosites', '/souvenirs',
    '/livre-or', '/accessibilite', '/a-propos', '/guide'];
foreach ($retiredPages as $p) {
    test("Page publique séparée $p indisponible", fn() => eq(request('GET', $p)[0], 404));
}
test('Fiche de salle séparée indisponible', function () {
    $slug = Database::pdo()->query('SELECT slug FROM rooms LIMIT 1')->fetchColumn();
    eq(request('GET', "/salle/$slug")[0], 404);
});
test('Fiche d’œuvre séparée indisponible', function () {
    $slug = Database::pdo()->query('SELECT slug FROM works LIMIT 1')->fetchColumn();
    [$s] = request('GET', "/oeuvre/$slug");
    eq($s, 404);
});
test('Les anciens POST du quiz et du livre d’or sont indisponibles', function () {
    $token = Csrf::token();
    eq(request('POST', '/souvenirs', ['_csrf' => $token])[0], 404);
    eq(request('POST', '/livre-or', ['_csrf' => $token])[0], 404);
});
test('Livre d\'or : POST sans CSRF → 403', fn() => eq(request('POST', '/', ['action' => 'guestbook', 'author' => 'a', 'message' => 'b'])[0], 403));
test('Livre d\'or : message vide refusé', function () {
    $before = (int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn();
    $_SESSION['last_post'] = 0;
    [$status, $b] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'guestbook', 'author' => 'Ada', 'message' => '   ', 'era' => '2026']);
    eq($status, 200);
    eq((int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn(), $before);
    ok(str_contains($b, 'Écrivez un message avant de signer.'));
});
test('Livre d\'or : message > 500 refusé', function () {
    $before = (int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn();
    $_SESSION['last_post'] = 0;
    [$status, $b] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'guestbook', 'author' => 'Ada', 'message' => str_repeat('a', 501), 'era' => '2026']);
    eq($status, 200);
    eq((int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn(), $before);
    ok(str_contains($b, 'Votre message dépasse 500 caractères'));
});
test('Livre d\'or : HTML injecté est échappé', function () {
    $_SESSION['last_post'] = 0;
    [, $b] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'guestbook', 'author' => 'Zed', 'message' => '<img src=x>bonjour', 'era' => '2046']);
    ok(str_contains($b, '&lt;img src=x&gt;bonjour'), 'message absent ou non échappé');
});
test('Livre d\'or : envoi depuis l’accueil reste sur la page sans redirection', function () {
    $_SESSION['last_post'] = 0;
    [$status, $b] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'guestbook', 'author' => 'Mina', 'message' => 'Je reste sur la page.', 'era' => '2026']);
    eq($status, 200);
    ok(str_contains($b, 'Je reste sur la page.'), 'le message envoyé n’apparaît pas');
    ok(str_contains($b, 'Merci ! Votre message est gravé dans le livre d&#039;or.'), 'la confirmation n’apparaît pas');
    ok(str_contains($b, 'action="/#livre-or"'), 'le formulaire ne renvoie pas vers l’accueil');
});
test('Accessibilité : page et endpoint séparés indisponibles', function () {
    eq(request('GET', '/accessibilite')[0], 404);
    eq(request('POST', '/accessibilite', ['_csrf' => Csrf::token(), 'theme' => 'contraste'])[0], 404);
});
test('Quiz : bonne réponse restaure la mémoire', function () {
    $_SESSION['memory_start'] = time() - 5000;
    $q = Database::pdo()->query('SELECT id, answer FROM quiz LIMIT 1')->fetch();
    [$status] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'quiz', 'qid' => $q['id'], 'choix' => $q['answer']]);
    eq($status, 200);
    ok(Memory::level() < 0.01);
});
test('SVG d\'œuvre servi', function () {
    $slug = Database::pdo()->query('SELECT slug FROM works LIMIT 1')->fetchColumn();
    [$s, $b] = request('GET', "/svg/$slug.svg");
    eq($s, 200);
    ok(str_starts_with($b, '<svg'));
});

test('Galerie SVG servie', function () {
    [$s, $b, $h] = request('GET', '/decor/galerie.svg');
    eq($s, 200);
    ok(str_starts_with($b, '<svg') && str_contains($h['Content-Type'], 'svg'));
});
test('Galerie SVG calme quand l\'utilisateur refuse les animations', function () {
    [, $b] = request('GET', '/decor/galerie.svg?calme=1');
    ok(!str_contains($b, '@keyframes'));
});
test('L\'accueil affiche la galerie', fn() => ok(str_contains(request('GET', '/')[1], '/decor/galerie.svg')));

test('Chaque œuvre du musée a sa propre illustration', function () {
    $missing = [];
    foreach (Database::all('SELECT slug FROM works') as $w) if (!Motifs::has($w['slug'])) $missing[] = $w['slug'];
    eq($missing, []);
});
test('Deux œuvres de la même salle ont des images différentes dans leur motif', function () {
    ok(Motifs::draw('le-velo-en-libre-service', '#fff', '#f90', '#999') !== Motifs::draw('l-ordinateur-a-35-dollars', '#fff', '#f90', '#999'));
});
test('L\'image affiche l\'année de l\'œuvre', fn() => ok(str_contains(Svg::artwork('philae-se-pose-sur-une-comete', 'espace', 2014), '>2014<')));
test('Une œuvre du futur a un trait de souvenir (pointillés)', function () {
    ok(str_contains(Svg::artwork('premier-equipage-sur-mars', 'espace', 2036), 'stroke-dasharray'));
    ok(!str_contains(Svg::artwork('curiosity-se-pose-sur-mars', 'espace', 2012), 'souvenir-du-futur'));
});
test('Une œuvre ajoutée sans motif garde une image de salle', fn() => ok(str_starts_with(Svg::artwork('oeuvre-inconnue', 'climat', 2031), '<svg')));
test('Quiz intégré : la question est numérotée', fn() => ok(str_contains(request('GET', '/')[1], 'Question ')));
test('Quiz intégré : le bilan et la question sont affichés côte à côte', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, 'class="memo__state"'), 'panneau du bilan absent');
    ok(str_contains($b, 'de souvenirs encore nets'), 'indicateur de clarté absent');
    ok(str_contains($b, 'class="quiz"'), 'carte de question absente');
});
test('Quiz intégré : une bonne réponse affiche les félicitations et le bilan', function () {
    $previousScore = $_SESSION['quiz_score'] ?? null;
    $_SESSION['quiz_score'] = [0, 0];
    try {
        $q = Database::pdo()->query('SELECT id, answer FROM quiz LIMIT 1')->fetch();
        [$status, $b] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'quiz', 'qid' => $q['id'], 'choix' => $q['answer']]);
        eq($status, 200);
        ok(str_contains($b, 'Bravo, bonne réponse !'), 'félicitations absentes');
        ok((bool) preg_match('/Votre score :\s*1 bonne réponse sur 1\./', $b), 'bilan du quiz absent');
        ok(str_contains($b, 'quiz__feedback--correct'), 'félicitations hors du style du quiz');
        ok(strpos($b, 'quiz__feedback--correct') < strpos($b, 'class="quiz"'), 'félicitations hors du panneau de bilan');
    } finally {
        if ($previousScore === null) unset($_SESSION['quiz_score']);
        else $_SESSION['quiz_score'] = $previousScore;
    }
});
test('Quiz intégré : une mauvaise réponse affiche la correction et le bilan', function () {
    $previousScore = $_SESSION['quiz_score'] ?? null;
    $_SESSION['quiz_score'] = [0, 0];
    try {
        $q = Database::pdo()->query('SELECT id, answer, a, b, c FROM quiz LIMIT 1')->fetch();
        $wrongChoice = current(array_diff(['a', 'b', 'c'], [$q['answer']]));
        [$status, $b] = request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'quiz', 'qid' => $q['id'], 'choix' => $wrongChoice]);
        eq($status, 200);
        ok(str_contains($b, 'Pas tout à fait.'), 'message de correction absent');
        ok(str_contains($b, 'La bonne réponse était : « ' . e($q[$q['answer']]) . ' ».'), 'bonne réponse absente');
        ok((bool) preg_match('/Votre score :\s*0 bonne réponse sur 1\./', $b), 'bilan du quiz absent');
        ok(str_contains($b, 'quiz__feedback--wrong'), 'correction hors du style du quiz');
        ok(strpos($b, 'quiz__feedback--wrong') < strpos($b, 'class="quiz"'), 'correction hors du panneau de bilan');
    } finally {
        if ($previousScore === null) unset($_SESSION['quiz_score']);
        else $_SESSION['quiz_score'] = $previousScore;
    }
});

/* ---------- Task 4 : conservateur ---------- */
test('Login : mauvais mot de passe refusé', function () {
    request('POST', '/conservateur', ['_csrf' => Csrf::token(), 'login' => 'conservateur', 'password' => 'mauvais']);
    eq(Auth::check(), false);
});
test('Login : bon mot de passe accepté', function () {
    request('POST', '/conservateur', ['_csrf' => Csrf::token(), 'login' => 'conservateur', 'password' => 'Nuit2046!']);
    eq(Auth::check(), true);
});
test('Conservateur : ajout d\'une œuvre', function () {
    $room = (int) Database::pdo()->query('SELECT id FROM rooms LIMIT 1')->fetchColumn();
    request('POST', '/conservateur/oeuvre', ['_csrf' => Csrf::token(), 'title' => 'Test Machine', 'year' => '2031', 'room_id' => $room, 'inventor' => 'Équipe test', 'summary' => 'Résumé', 'story' => 'Histoire', 'kind' => 'invention']);
    eq((int) Database::pdo()->query("SELECT COUNT(*) FROM works WHERE title='Test Machine'")->fetchColumn(), 1);
});
test('Conservateur : année invalide refusée', function () {
    $room = (int) Database::pdo()->query('SELECT id FROM rooms LIMIT 1')->fetchColumn();
    request('POST', '/conservateur/oeuvre', ['_csrf' => Csrf::token(), 'title' => 'Hors temps', 'year' => '1900', 'room_id' => $room, 'inventor' => 'x', 'summary' => 'x', 'story' => 'x', 'kind' => 'invention']);
    eq((int) Database::pdo()->query("SELECT COUNT(*) FROM works WHERE title='Hors temps'")->fetchColumn(), 0);
});
test('Conservateur : suppression', function () {
    $id = (int) Database::pdo()->query("SELECT id FROM works WHERE title='Test Machine'")->fetchColumn();
    request('POST', '/conservateur/supprimer', ['_csrf' => Csrf::token(), 'id' => $id]);
    eq((int) Database::pdo()->query("SELECT COUNT(*) FROM works WHERE title='Test Machine'")->fetchColumn(), 0);
});
test('Déconnexion', function () {
    request('POST', '/conservateur/sortie', ['_csrf' => Csrf::token()]);
    eq(Auth::check(), false);
});
test('Page admin protégée après déconnexion', function () {
    [$s, $b] = request('GET', '/conservateur/oeuvre');
    ok($s === 302 || str_contains($b, 'name="password"'));
});

/* ---------- Relecture finale : entrées hostiles et cas limites ---------- */
set_error_handler(function (int $no, string $msg) { throw new ErrorException($msg, 0, $no); });

test('Paramètre guide en tableau ignoré sans avertissement', fn() => eq(request('GET', '/?guide[]=x')[0], 200));
test('Cookie de préférences en tableau ignoré', function () {
    $_COOKIE['musee_prefs'] = ['a' => 1];
    try { eq(Prefs::current()['theme'], 'sombre'); } finally { unset($_COOKIE['musee_prefs']); }
});
test('Erreur inattendue → page 500 propre', function () {
    App::router()->get('/__boom', fn() => throw new LogicException('boom'));
    [$s, $b] = request('GET', '/__boom');
    eq($s, 500);
    ok(!str_contains($b, 'boom'), 'message interne exposé');
});
test('Livre d\'or : sauts de ligne CRLF comptés comme 1 caractère', function () {
    $_SESSION['last_post'] = 0;
    $before = (int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn();
    request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'guestbook', 'author' => 'Léa', 'message' => str_repeat("abcdefghi\r\n", 50), 'era' => '2026']);
    eq((int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn(), $before + 1);
});
test('Erreurs du livre d\'or n\'apparaissent pas dans le formulaire conservateur', function () {
    unset($_SESSION['errors_oeuvre'], $_SESSION['old_oeuvre']); // état laissé par « année invalide refusée »
    $_SESSION['last_post'] = 0;
    request('POST', '/', ['_csrf' => Csrf::token(), 'action' => 'guestbook', 'author' => '', 'message' => 'x', 'era' => '2026']);
    request('POST', '/conservateur', ['_csrf' => Csrf::token(), 'login' => 'conservateur', 'password' => 'Nuit2046!']);
    [, $b] = request('GET', '/conservateur/oeuvre');
    ok(!str_contains($b, 'n\'est pas enregistrée'), 'erreurs partagées entre formulaires');
    unset($_SESSION['errors_livre'], $_SESSION['old_livre']);
});
test('Modifier une œuvre inexistante → 404', function () {
    $room = (int) Database::pdo()->query('SELECT id FROM rooms LIMIT 1')->fetchColumn();
    [$s] = request('POST', '/conservateur/oeuvre', ['_csrf' => Csrf::token(), 'id' => 99999, 'title' => 'T', 'year' => '2030', 'room_id' => $room, 'inventor' => 'x', 'summary' => 'x', 'story' => 'x', 'kind' => 'invention']);
    eq($s, 404);
});
test('La frise dédiée a été retirée au profit de l’accueil', fn() => eq(request('GET', '/frise')[0], 404));
test('Expo de la Nuit : active le 3 déc. au soir, finie le 4 déc. à 9 h', function () {
    ok(Night::isOn(strtotime('2026-12-03 22:00')));
    ok(Night::isOn(strtotime('2026-12-04 07:59')));
    ok(!Night::isOn(strtotime('2026-12-04 09:00')));
    ok(!Night::isOn(strtotime('2026-12-03 10:00')));
});
test('Visite guidée dédiée indisponible', fn() => eq(request('GET', '/visite')[0], 404));
test('Hash factice d\'Auth est un vrai hash (temps constant)', fn() => ok(password_get_info(Auth::DUMMY_HASH)['algoName'] !== 'unknown'));

/* ---------- Guide IA ---------- */
putenv('MUSEE_IA=off'); // jamais d'appel réseau pendant les tests
$guideWorks = fn() => Database::all('SELECT w.*, r.slug AS room_slug, r.name AS room_name, r.verb AS room_verb, r.tagline AS room_tagline FROM works w JOIN rooms r ON r.id = w.room_id');

test('Guide::tokens retire accents, mots vides et pluriels', function () {
    $t = Guide::tokens('Les vaccins pour la Santé !');
    ok(in_array('vaccin', $t, true), implode(',', $t));
    ok(in_array('sante', $t, true));
    ok(!in_array('les', $t, true) && !in_array('pour', $t, true) && !in_array('la', $t, true));
});
test('Guide : « santé » propose des œuvres de la Salle Hippocrate', function () use ($guideWorks) {
    $picks = Guide::recommend('je veux voir des choses sur la santé', $guideWorks());
    ok(count($picks) >= 3, 'trop peu de propositions');
    foreach ($picks as $p) eq($p['work']['room_slug'], 'sante');
});
test('Guide : « Mars » trouve les œuvres martiennes', function () use ($guideWorks) {
    $titles = array_map(fn($p) => $p['work']['title'], Guide::recommend('Mars', $guideWorks()));
    ok(in_array('Curiosity se pose sur Mars', $titles, true), implode(' | ', $titles));
    ok(in_array('Premier équipage sur Mars', $titles, true));
});
test('Guide : « futur » + « espace » ne garde que des souvenirs du futur', function () use ($guideWorks) {
    $picks = Guide::recommend('l\'espace dans le futur', $guideWorks());
    ok($picks !== []);
    foreach ($picks as $p) ok($p['work']['year'] > 2026 && $p['work']['room_slug'] === 'espace', $p['work']['title']);
});
test('Guide : une année citée remonte l\'œuvre de cette année', function () use ($guideWorks) {
    $picks = Guide::recommend('que s\'est-il passé en 2015 ?', $guideWorks());
    ok($picks !== []);
    ok(in_array(2015, array_map(fn($p) => (int) $p['work']['year'], $picks), true));
});
test('Guide : question vide ou incompréhensible → aucune proposition', function () use ($guideWorks) {
    eq(Guide::recommend('', $guideWorks()), []);
    eq(Guide::recommend('zzqx wvb', $guideWorks()), []);
});
test('Guide : chaque proposition explique pourquoi', function () use ($guideWorks) {
    foreach (Guide::recommend('énergie et climat', $guideWorks()) as $p) ok($p['why'] !== '', $p['work']['title']);
});
test('Guide : parcours rangé par année, 5 œuvres max', function () use ($guideWorks) {
    $years = array_map(fn($p) => (int) $p['work']['year'], Guide::recommend('climat', $guideWorks()));
    ok(count($years) <= 5 && count($years) > 0);
    $sorted = $years; sort($sorted); eq($years, $sorted);
});
test('Claude::payload utilise Opus 5.5 et ne parle que des œuvres choisies', function () use ($guideWorks) {
    $picks = Guide::recommend('Mars', $guideWorks());
    $p = Claude::payload('Parle-moi de Mars', $picks);
    eq($p['model'], 'claude-opus-5-5');
    eq($p['fallbacks'], 'default');
    $user = $p['messages'][0]['content'];
    ok(str_contains($user, 'Parle-moi de Mars') && str_contains($user, 'Curiosity se pose sur Mars'));
});
test('Claude::parse lit le texte, refuse un refus ou un JSON cassé', function () {
    eq(Claude::parse('{"stop_reason":"end_turn","content":[{"type":"thinking","thinking":""},{"type":"text","text":"Bonjour"}]}'), 'Bonjour');
    eq(Claude::parse('{"stop_reason":"refusal","content":[]}'), null);
    eq(Claude::parse('pas du json'), null);
    eq(Claude::parse('{"stop_reason":"end_turn","content":[]}'), null);
});
test('Claude::ask sans clé → null (repli local, aucun réseau)', fn() => eq(Claude::ask('Mars', []), null));
test('Le guide intégré affiche le formulaire, sans JavaScript', function () {
    [$s, $b] = request('GET', '/');
    eq($s, 200);
    ok(str_contains($b, 'name="guide"') && !str_contains($b, '<script'));
});
test('Le guide intégré propose des œuvres, source locale', function () {
    [$s, $b] = request('GET', '/?guide=' . urlencode('les vaccins'));
    eq($s, 200);
    ok(str_contains($b, '/?an=') && str_contains($b, '#voyage'), 'lien vers l’année de l’œuvre manquant');
    ok(str_contains($b, 'Guide local'), 'source non indiquée');
});
test('Une question du guide contenant du HTML reste échappée', function () {
    [, $b] = request('GET', '/?guide=' . urlencode("%'<b>x"));
    ok(!str_contains($b, "<b>x"), 'HTML non échappé');
});
test('Le paramètre du guide en tableau ne fait pas planter l’accueil', fn() => eq(request('GET', '/?guide[]=x')[0], 200));

/* ---------- Machine à voyager (accueil) ---------- */
test('Accueil : le voyage attend le bouton et le cadran contient chaque année', function () {
    $b = request('GET', '/')[1];
    $years = array_map('intval', Database::pdo()->query('SELECT DISTINCT year FROM works ORDER BY year')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($years as $y) ok(str_contains($b, 'id="an-' . $y . '"'), "année $y absente");
    ok(!str_contains($b, 'id="an-2007x"'));
    ok(!preg_match('/id="an-auto" checked/', $b), 'le voyage ne doit pas démarrer automatiquement');
    ok((bool) preg_match('/id="an-' . $years[0] . '" checked/', $b), 'une année doit être sélectionnée au repos');
    ok(str_contains($b, 'Lancer le voyage'), 'le bouton de lancement est absent');
    ok(str_contains($b, 'action="/#voyage"') && str_contains($b, 'name="voyage" value="1"')
        && (bool) preg_match('/name="run" value="[a-f0-9]{16}"/', $b), 'le bouton ne relance pas le voyage');
    ok(str_contains($b, 'Arrêter le voyage'), 'le bouton d’arrêt est absent');
    $started = request('GET', '/?voyage=1')[1];
    ok((bool) preg_match('/id="an-auto" checked/', $started), 'le bouton ne lance pas le voyage');
    ok(str_contains($started, '<details class="dial__toggle" open>'), 'le bouton ne bascule pas en mode arrêt');
});
test('Accueil : la capsule 2015 montre ses œuvres avec un lien', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, 'class="capsule capsule--2015"'), 'capsule 2015 absente');
    ok(str_contains($b, 'href="/?an=2015#voyage"'), 'lien vers l’année 2015 absent');
});
test('Accueil : choisir 2015 règle le tunnel sur 2015 (CSS généré)', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, 'body:has(#an-2015:checked)') && str_contains($b, '--an: 2015'), 'règle CSS absente');
    ok((bool) preg_match('/id="an-2015" checked/', request('GET', '/?an=2015')[1]), 'le lien ne sélectionne pas 2015');
});
test('Accueil : le voyage passe par chaque année (keyframes générées)', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, '@keyframes tour-t'));
    $years = Database::pdo()->query('SELECT DISTINCT year FROM works')->fetchAll(PDO::FETCH_COLUMN);
    preg_match('/@keyframes tour-t \{(.*?)\n\}/s', $b, $m);
    foreach ($years as $y) ok(str_contains($m[1] ?? '', '--an: ' . $y . ';'), "étape $y absente");
});
test('Accueil : le bouton arrête et met en pause le voyage', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, 'Arrêter le voyage'), 'le bouton d’arrêt est absent');
    ok(str_contains($b, 'class="dial__toggle-stop">Arrêter le voyage</span>'), 'le texte d’arrêt ne possède pas sa classe dédiée');
    ok(str_contains($b, 'class="dial__resume">Lancer le voyage</span>'), 'le bouton de reprise est absent');
    ok(str_contains($b, 'body:has(#an-auto:checked):has(.dial__toggle:not([open]))'), 'l’arrêt ne met pas le voyage en pause');
    ok(!str_contains($b, 'Continuer le voyage'), 'un contrôle séparé de reprise est présent');
});
test('Thème sombre appliqué par défaut au site', function () {
    $saved = $_COOKIE['musee_prefs'] ?? null;
    unset($_COOKIE['musee_prefs']);
    try {
        foreach (['/', '/conservateur'] as $path) {
            $b = request('GET', $path)[1];
            ok(str_contains($b, 'data-theme="sombre"'), "thème clair sur $path");
        }
    } finally {
        if ($saved === null) unset($_COOKIE['musee_prefs']);
        else $_COOKIE['musee_prefs'] = $saved;
    }
});
test('Accueil : le menu mène aux sections de la page unique', function () {
    $b = request('GET', '/')[1];
    $sections = ['salles', 'voyage', 'souvenirs', 'guide', 'livre-or'];
    foreach ($sections as $section) {
        ok(str_contains($b, 'href="/#' . $section . '"'), "lien vers $section absent");
        ok(str_contains($b, 'id="' . $section . '"'), "section $section absente");
    }
    $positions = array_map(fn(string $section): int => strpos($b, 'href="/#' . $section . '"'), $sections);
    $sortedPositions = $positions;
    sort($sortedPositions);
    ok($positions === $sortedPositions, 'ordre du menu incorrect');
    $sectionPositions = array_map(fn(string $section): int => strpos($b, 'id="' . $section . '"'), $sections);
    $sortedSectionPositions = $sectionPositions;
    sort($sortedSectionPositions);
    ok($sectionPositions === $sortedSectionPositions, 'ordre des sections incorrect');
    foreach (['Accessibilité', 'Recherche', 'role="search"'] as $removed) {
        ok(!str_contains($b, $removed), "élément supprimé encore affiché : $removed");
    }
    foreach (['Visite guidée', 'Éphémère', 'Curiosités'] as $removed) {
        ok(!str_contains($b, $removed), "rubrique supprimée encore affichée : $removed");
    }
});
test('Accueil : l’avancement du quiz suit les réponses traitées sur 100', function () {
    $previous = $_SESSION['quiz_i'] ?? null;
    $_SESSION['quiz_i'] = 3;
    try {
        $b = request('GET', '/')[1];
        ok(str_contains($b, 'Avancement du quiz : 25 %'), 'le pourcentage du quiz est incorrect');
        ok((bool) preg_match('/class="quiz__num">Question 4 sur 12/', $b), 'la question courante ne correspond pas à l’avancement');
    } finally {
        if ($previous === null) unset($_SESSION['quiz_i']);
        else $_SESSION['quiz_i'] = $previous;
    }
});
test('Accueil : toujours aucun JavaScript', fn() => ok(!preg_match('/<script|javascript:|\son[a-z]+=/i', request('GET', '/')[1])));

/* ---------- exécution ---------- */
foreach ($GLOBALS['__tests'] as $name => $fn) {
    try { $fn(); $pass++; echo "  \u{2713} $name\n"; }
    catch (Throwable $t) { $fail++; echo "  \u{2717} $name\n      → " . $t->getMessage() . "\n"; }
}
echo "\n$pass réussis, $fail échoués\n";
restore_error_handler();
Database::close();
@unlink($tmpDb);
exit($fail ? 1 : 0);
