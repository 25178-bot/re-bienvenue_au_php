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
$pages = ['/', '/salles', '/frise', '/visite', '/recherche?q=a', '/ephemere', '/curiosites', '/souvenirs', '/livre-or', '/accessibilite', '/a-propos', '/conservateur'];
foreach ($pages as $p) {
    test("Page $p répond 200 sans <script>", function () use ($p) {
        [$s, $b] = request('GET', $p);
        eq($s, 200);
        ok(stripos($b, '<script') === false, 'balise script trouvée');
        ok(!preg_match('/\son[a-z]+\s*=/i', $b), 'attribut on* trouvé');
    });
}
test('Œuvre existante répond 200', function () {
    $slug = Database::pdo()->query('SELECT slug FROM works LIMIT 1')->fetchColumn();
    [$s] = request('GET', "/oeuvre/$slug");
    eq($s, 200);
});
test('Œuvre inexistante → 404', fn() => eq(request('GET', '/oeuvre/n-existe-pas')[0], 404));
test('Slug malformé → 404', fn() => eq(request('GET', '/oeuvre/%3Cscript%3E')[0], 404));
test('Salle inexistante → 404', fn() => eq(request('GET', '/salle/atlantide')[0], 404));
test('Visite : étape hors bornes ramenée', function () {
    [$s, $b] = request('GET', '/visite?etape=9999');
    eq($s, 200);
    ok(str_contains($b, 'data-etape="'), 'marqueur étape absent');
    [$s2, $b2] = request('GET', '/visite?etape=-4');
    ok(str_contains($b2, 'data-etape="1"'));
});
test('Recherche avec caractères spéciaux est échappée', function () {
    [$s, $b] = request('GET', '/recherche?q=' . urlencode("%'<b>x"));
    eq($s, 200);
    ok(!str_contains($b, "<b>x"), 'non échappé');
});
test('Recherche trouve CRISPR', function () {
    [, $b] = request('GET', '/recherche?q=CRISPR');
    ok(stripos($b, 'CRISPR') !== false);
});
test('Livre d\'or : POST sans CSRF → 403', fn() => eq(request('POST', '/livre-or', ['author' => 'a', 'message' => 'b'])[0], 403));
test('Livre d\'or : message vide refusé', function () {
    $before = (int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn();
    request('POST', '/livre-or', ['_csrf' => Csrf::token(), 'author' => 'Ada', 'message' => '   ', 'era' => '2026']);
    eq((int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn(), $before);
});
test('Livre d\'or : message > 500 refusé', function () {
    $before = (int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn();
    request('POST', '/livre-or', ['_csrf' => Csrf::token(), 'author' => 'Ada', 'message' => str_repeat('a', 501), 'era' => '2026']);
    eq((int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn(), $before);
});
test('Livre d\'or : HTML injecté est échappé', function () {
    $_SESSION['last_post'] = 0;
    request('POST', '/livre-or', ['_csrf' => Csrf::token(), 'author' => 'Zed', 'message' => '<img src=x>bonjour', 'era' => '2046']);
    [, $b] = request('GET', '/livre-or');
    ok(str_contains($b, '&lt;img src=x&gt;bonjour'), 'message absent ou non échappé');
});
test('Accessibilité : POST enregistre la préférence', function () {
    request('POST', '/accessibilite', ['_csrf' => Csrf::token(), 'theme' => 'contraste', 'taille' => 'grande', 'police' => 'lisible', 'motion' => 'reduit']);
    $p = Prefs::current();
    eq($p['theme'], 'contraste');
    eq($p['taille'], 'grande');
});
test('Accessibilité : valeur inconnue ignorée', function () {
    request('POST', '/accessibilite', ['_csrf' => Csrf::token(), 'theme' => '<evil>', 'taille' => 'xxl']);
    eq(Prefs::current()['theme'], 'clair');
});
test('Quiz : bonne réponse restaure la mémoire', function () {
    $_SESSION['memory_start'] = time() - 5000;
    $q = Database::pdo()->query('SELECT id, answer FROM quiz LIMIT 1')->fetch();
    request('POST', '/souvenirs', ['_csrf' => Csrf::token(), 'qid' => $q['id'], 'choix' => $q['answer']]);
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
test('Souvenirs : la question est numérotée', fn() => ok(str_contains(request('GET', '/souvenirs')[1], 'Question ')));
test('Souvenirs : après une bonne réponse, la page explique le 100 %', function () {
    Memory::restore();
    [, $b] = request('GET', '/souvenirs');
    ok(str_contains($b, 'vous venez de les restaurer'));
});
test('Souvenirs : la page annonce le rythme d\'oubli', function () {
    $_SESSION['memory_start'] = time() - 600;
    ok(str_contains(request('GET', '/souvenirs')[1], 'Dans 10 minutes'));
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

test('?q[]=x ne fait pas planter la page', fn() => eq(request('GET', '/salles?q[]=x')[0], 200));
test('Filtres en tableau ignorés sans avertissement', fn() => eq(request('GET', '/recherche?salle[]=x&epoque[]=y&type[]=z')[0], 200));
test('Cookie de préférences en tableau ignoré', function () {
    $_COOKIE['musee_prefs'] = ['a' => 1];
    try { eq(Prefs::current()['theme'], 'clair'); } finally { unset($_COOKIE['musee_prefs']); }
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
    request('POST', '/livre-or', ['_csrf' => Csrf::token(), 'author' => 'Léa', 'message' => str_repeat("abcdefghi\r\n", 50), 'era' => '2026']);
    eq((int) Database::pdo()->query('SELECT COUNT(*) FROM guestbook')->fetchColumn(), $before + 1);
});
test('Erreurs du livre d\'or n\'apparaissent pas dans le formulaire conservateur', function () {
    unset($_SESSION['errors_oeuvre'], $_SESSION['old_oeuvre']); // état laissé par « année invalide refusée »
    $_SESSION['last_post'] = 0;
    request('POST', '/livre-or', ['_csrf' => Csrf::token(), 'author' => '', 'message' => 'x', 'era' => '2026']);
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
test('Frise : pas de titre de décennie vide (2046 rangé avec 2036)', function () {
    [, $b] = request('GET', '/frise');
    ok(!str_contains($b, '<h2 class="decade"></h2>'));
});
test('Expo de la Nuit : active le 3 déc. au soir, finie le 4 déc. à 9 h', function () {
    ok(Night::isOn(strtotime('2026-12-03 22:00')));
    ok(Night::isOn(strtotime('2026-12-04 07:59')));
    ok(!Night::isOn(strtotime('2026-12-04 09:00')));
    ok(!Night::isOn(strtotime('2026-12-03 10:00')));
});
test('Visite guidée avec collection vide → page propre', function () {
    $pdo = Database::pdo();
    $pdo->exec('PRAGMA foreign_keys = OFF; BEGIN');
    $pdo->exec('DELETE FROM works');
    try { [$s, $b] = request('GET', '/visite'); eq($s, 200); ok(str_contains($b, 'aucune œuvre')); }
    finally { $pdo->exec('ROLLBACK; PRAGMA foreign_keys = ON'); }
});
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
test('GET /guide affiche le formulaire, sans JavaScript', function () {
    [$s, $b] = request('GET', '/guide');
    eq($s, 200);
    ok(str_contains($b, 'name="q"') && !str_contains($b, '<script'));
});
test('GET /guide?q=… propose des œuvres avec liens, source locale', function () {
    [$s, $b] = request('GET', '/guide?q=' . urlencode('les vaccins'));
    eq($s, 200);
    ok(str_contains($b, '/oeuvre/les-vaccins-a-arn-messager'), 'lien manquant');
    ok(str_contains($b, 'Guide local'), 'source non indiquée');
});
test('GET /guide?q[]=x ne plante pas', fn() => eq(request('GET', '/guide?q[]=x')[0], 200));

/* ---------- Machine à voyager (accueil) ---------- */
test('Accueil : un bouton par année, musée immobile au départ', function () {
    $b = request('GET', '/')[1];
    $years = array_map('intval', Database::pdo()->query('SELECT DISTINCT year FROM works ORDER BY year')->fetchAll(PDO::FETCH_COLUMN));
    foreach ($years as $y) ok(str_contains($b, 'id="an-' . $y . '"'), "année $y absente");
    ok(!str_contains($b, 'id="an-2007x"'));
    ok((bool) preg_match('/id="an-stop"[^>]*checked/', $b), 'le musée doit être immobile au départ');
    ok(str_contains($b, 'id="an-auto"') && !preg_match('/id="an-auto"[^>]*checked/', $b), 'bouton de voyage absent ou coché');
});
test('Accueil : la capsule 2015 montre ses œuvres avec un lien', function () {
    $b = request('GET', '/')[1];
    ok((bool) preg_match('/class="capsule capsule--2015".*?\/oeuvre\/les-ondes-gravitationnelles/s', $b), 'capsule 2015 incomplète');
});
test('Accueil : choisir 2015 règle le tunnel sur 2015 (CSS généré)', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, '.hero:has(#an-2015:checked)') && str_contains($b, '--an: 2015'), 'règle CSS absente');
});
test('Accueil : le voyage passe par chaque année (keyframes générées)', function () {
    $b = request('GET', '/')[1];
    ok(str_contains($b, '@keyframes tour-t'));
    $years = Database::pdo()->query('SELECT DISTINCT year FROM works')->fetchAll(PDO::FETCH_COLUMN);
    preg_match('/@keyframes tour-t \{(.*?)\n\}/s', $b, $m);
    foreach ($years as $y) ok(str_contains($m[1] ?? '', '--an: ' . $y . ';'), "étape $y absente");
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
