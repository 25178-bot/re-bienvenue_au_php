<?php
declare(strict_types=1);

/**
 * Table des routes du musée. Chaque contrôleur est une fonction PHP.
 */
return function (Router $r): void {

    /* ---------------- Données partagées ---------------- */
    $rooms = fn(): array => Database::all('SELECT r.*, COUNT(w.id) AS total FROM rooms r LEFT JOIN works w ON w.room_id = r.id GROUP BY r.id ORDER BY r.position');
    $work  = fn(string $slug): ?array => Database::one('SELECT w.*, r.slug AS room_slug, r.name AS room_name FROM works w JOIN rooms r ON r.id = w.room_id WHERE w.slug = ?', [$slug]);
    $worksSql = 'SELECT w.*, r.slug AS room_slug, r.name AS room_name FROM works w JOIN rooms r ON r.id = w.room_id';

    /* ---------------- Accueil ---------------- */
    $r->get('/', function () use ($rooms, $worksSql) {
        return page('accueil', [
            'title'    => 'Le musée des réussites de l\'Humanité',
            'rooms'    => $rooms(),
            'timeline' => Database::all("$worksSql ORDER BY w.year, w.id"),
            'featured' => Database::one("$worksSql WHERE w.year > 2026 ORDER BY (w.id * " . (int) date('z') . ") % 13 LIMIT 1"),
            'stats'    => Database::one('SELECT COUNT(*) AS works, SUM(year <= 2026) AS past, SUM(year > 2026) AS future FROM works'),
        ]);
    });

    /* ---------------- Salles ---------------- */
    $r->get('/salles', fn() => page('salles', ['title' => 'Plan du musée', 'rooms' => $rooms()]));

    $r->get('/salle/{slug}', function (array $p) use ($worksSql) {
        $room = Database::one('SELECT * FROM rooms WHERE slug = ?', [$p['slug']]) ?? throw new NotFound();
        $works = Database::all("$worksSql WHERE r.id = ? ORDER BY w.year", [$room['id']]);
        $next = Database::one('SELECT slug, name FROM rooms WHERE position > ? ORDER BY position LIMIT 1', [$room['position']])
             ?? Database::one('SELECT slug, name FROM rooms ORDER BY position LIMIT 1');
        return page('salle', ['title' => $room['name'], 'room' => $room, 'works' => $works, 'next' => $next]);
    });

    /* ---------------- Œuvre ---------------- */
    $r->get('/oeuvre/{slug}', function (array $p) use ($work, $worksSql) {
        $w = $work($p['slug']) ?? throw new NotFound();
        Database::run('UPDATE works SET views = views + 1 WHERE id = ?', [$w['id']]);
        $_SESSION['seen'][$w['slug']] = true;
        return page('oeuvre', [
            'title'   => $w['title'],
            'w'       => $w,
            'prev'    => Database::one("$worksSql WHERE (w.year, w.id) < (?, ?) ORDER BY w.year DESC, w.id DESC LIMIT 1", [$w['year'], $w['id']]),
            'next'    => Database::one("$worksSql WHERE (w.year, w.id) > (?, ?) ORDER BY w.year, w.id LIMIT 1", [$w['year'], $w['id']]),
            'related' => Database::all("$worksSql WHERE w.room_id = ? AND w.id <> ? ORDER BY ABS(w.year - ?) LIMIT 3", [$w['room_id'], $w['id'], $w['year']]),
        ]);
    });

    /* La grande galerie (accueil), calme si l'utilisateur refuse les animations */
    $r->get('/decor/galerie\.svg', function () {
        App::$headers = ['Content-Type' => 'image/svg+xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=86400'];
        return Svg::hall(qs('calme') === '1');
    });

    /* Image générée à la volée en SVG */
    $r->get('/svg/{slug}\.svg', function (array $p) use ($work) {
        $w = $work($p['slug']) ?? throw new NotFound();
        App::$headers = ['Content-Type' => 'image/svg+xml; charset=UTF-8', 'Cache-Control' => 'public, max-age=86400'];
        return Svg::artwork($w['slug'], $w['room_slug'], (int) $w['year']);
    });

    /* ---------------- Frise chronologique ---------------- */
    $r->get('/frise', fn() => page('frise', [
        'title' => 'La grande frise 2006 → 2046',
        'works' => Database::all("$worksSql ORDER BY w.year, w.id"),
    ]));

    /* ---------------- Visite guidée (progression en session) ---------------- */
    $r->get('/visite', function () use ($worksSql) {
        $stops = Database::all("$worksSql ORDER BY w.year, w.id");
        $n = count($stops);
        if ($n === 0) return page('erreur', ['title' => 'Visite guidée', 'code' => 0,
            'message' => 'Le musée n\'expose aucune œuvre pour le moment. Les conservateurs peuvent en ajouter depuis leur espace.']);
        $step = filter_var($_GET['etape'] ?? 1, FILTER_VALIDATE_INT) ?: 1;
        $step = max(1, min($n, $step));
        $_SESSION['visite_max'] = max($_SESSION['visite_max'] ?? 0, $step);
        return page('visite', ['title' => "Visite guidée — étape $step", 'stop' => $stops[$step - 1], 'step' => $step, 'total' => $n,
            'max' => $_SESSION['visite_max'], 'prev' => $stops[$step - 2] ?? null]);
    });

    /* ---------------- Recherche ---------------- */
    $r->get('/recherche', function () use ($rooms, $worksSql) {
        $q = mb_substr(trim(qs('q')), 0, 80);
        $salle = qs('salle');
        $epoque = qs('epoque');
        $type = qs('type');

        $where = []; $params = [];
        if ($q !== '') {
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $where[] = "(w.title LIKE ? ESCAPE '\\' OR w.summary LIKE ? ESCAPE '\\' OR w.inventor LIKE ? ESCAPE '\\' OR w.story LIKE ? ESCAPE '\\')";
            array_push($params, $like, $like, $like, $like);
        }
        if ($salle !== '') { $where[] = 'r.slug = ?'; $params[] = $salle; }
        if ($epoque === 'passe') $where[] = 'w.year <= 2026';
        if ($epoque === 'futur') $where[] = 'w.year > 2026';
        if (in_array($type, ['invention', 'découverte', 'aventure'], true)) { $where[] = 'w.kind = ?'; $params[] = $type; }

        $sql = $worksSql . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY w.year';
        return page('recherche', ['title' => 'Chercher dans les collections', 'q' => $q, 'salle' => $salle, 'epoque' => $epoque,
            'type' => $type, 'rooms' => $rooms(), 'results' => Database::all($sql, $params), 'searched' => $where !== []]);
    });

    /* ---------------- Guide (IA maison + Claude en option) ---------------- */
    $r->get('/guide', function () {
        $q = mb_substr(trim(qs('q')), 0, 200);
        $picks = []; $answer = ''; $source = 'local';
        if ($q !== '') {
            $works = Database::all('SELECT w.*, r.slug AS room_slug, r.name AS room_name, r.verb AS room_verb, r.tagline AS room_tagline FROM works w JOIN rooms r ON r.id = w.room_id');
            $picks = Guide::recommend($q, $works);
            $answer = Guide::intro($q, $picks);
            // Claude raconte le parcours : 8 appels max par visiteur, réponses mises en cache dans la session
            $cacheKey = md5(mb_strtolower($q));
            $cached = $_SESSION['guide_ia'][$cacheKey] ?? null;
            if (is_string($cached)) { $answer = $cached; $source = 'claude'; }
            elseif ($picks !== [] && Claude::enabled() && ($_SESSION['guide_ia_calls'] ?? 0) < 8) {
                $_SESSION['guide_ia_calls'] = ($_SESSION['guide_ia_calls'] ?? 0) + 1;
                $text = Claude::ask($q, $picks);
                if ($text !== null) { $answer = $text; $source = 'claude'; $_SESSION['guide_ia'][$cacheKey] = $text; }
            }
        }
        return page('guide', ['title' => 'Demander au guide', 'q' => $q, 'picks' => $picks, 'answer' => $answer,
            'source' => $source, 'iaOn' => Claude::enabled()]);
    });

    /* ---------------- Exposition éphémère (change chaque mois) ---------------- */
    $r->get('/ephemere', function () use ($worksSql) {
        $month = (int) date('n');
        $night = Night::isOn(time()); // la Nuit de l'Info !
        if ($night) {
            $expo = ['name' => 'La Nuit des curiosités', 'verb' => 'Veiller', 'slug' => 'nuit',
                     'tagline' => 'Exposition d\'une seule nuit : visible jusqu\'au lever du soleil, le 4 décembre à 8 h 01.'];
            $works = Database::all("$worksSql WHERE w.curio = 1 ORDER BY w.year");
        } else {
            $expo = Database::one('SELECT * FROM rooms WHERE position = ?', [$month % 6]);
            $works = Database::all("$worksSql WHERE r.id = ? ORDER BY w.year", [$expo['id']]);
        }
        $end = $night ? Night::end(time()) : (int) strtotime(date('Y-m-t 23:59'));
        $left = max(0, $end - time());
        return page('ephemere', ['title' => 'Exposition éphémère', 'expo' => $expo, 'works' => $works, 'night' => $night,
            'left' => $left, 'end' => $end]);
    });

    /* ---------------- Cabinet des curiosités ---------------- */
    $r->get('/curiosites', fn() => page('curiosites', [
        'title' => 'Cabinet des curiosités',
        'works' => Database::all("$worksSql WHERE w.curio = 1 ORDER BY w.year"),
        'popular' => Database::all("$worksSql ORDER BY w.views DESC, w.year LIMIT 5"),
    ]));

    /* ---------------- Souvenirs (quiz qui restaure la mémoire) ---------------- */
    $r->get('/souvenirs', function () {
        $all = Database::all('SELECT q.*, w.slug AS work_slug, w.title AS work_title FROM quiz q LEFT JOIN works w ON w.id = q.work_id ORDER BY q.id');
        $i = ($_SESSION['quiz_i'] ?? 0) % max(1, count($all));
        return page('souvenirs', ['title' => 'Restaurer mes souvenirs', 'q' => $all[$i] ?? null,
            'num' => $i + 1, 'total' => count($all), 'elapsed' => Memory::elapsed(),
            'clarity' => Memory::clarity(), 'in10' => Memory::clarityIn(600), 'in30' => Memory::clarityIn(1800),
            'restored' => $_SESSION['restored'] ?? 0, 'score' => $_SESSION['quiz_score'] ?? [0, 0]]);
    });

    $r->post('/souvenirs', function () {
        Csrf::guard();
        $q = Database::one('SELECT * FROM quiz WHERE id = ?', [(int) input('qid')]) ?? throw new NotFound();
        $score = $_SESSION['quiz_score'] ?? [0, 0];
        $score[1]++;
        if (input('choix') === $q['answer']) {
            $score[0]++;
            Memory::restore();
            flash('Bonne réponse ! Vos souvenirs du futur redeviennent nets.', 'succes');
        } else {
            flash('Ce n\'était pas ça. La bonne réponse était : « ' . $q[$q['answer']] . ' ».', 'erreur');
        }
        $_SESSION['quiz_score'] = $score;
        $_SESSION['quiz_i'] = ($_SESSION['quiz_i'] ?? 0) + 1;
        redirect('/souvenirs');
    });

    /* ---------------- Livre d'or ---------------- */
    $r->get('/livre-or', fn() => page('livre-or', [
        'title' => 'Livre d\'or',
        'entries' => Database::all('SELECT * FROM guestbook ORDER BY created_at DESC LIMIT 50'),
        'old' => $_SESSION['old_livre'] ?? [], 'errors' => $_SESSION['errors_livre'] ?? [],
    ] + (function () { unset($_SESSION['old_livre'], $_SESSION['errors_livre']); return []; })()));

    $r->post('/livre-or', function () {
        Csrf::guard();
        $author = mb_substr(input('author'), 0, 60);
        $message = str_replace("\r\n", "\n", input('message')); // un saut de ligne = 1 caractère, comme le navigateur
        $era = in_array(input('era'), ['2026', '2046'], true) ? input('era') : '2026';
        $errors = [];
        if ($author === '') $errors['author'] = 'Indiquez un nom ou un pseudonyme.';
        if ($message === '') $errors['message'] = 'Écrivez un message avant de signer.';
        elseif (mb_strlen($message) > 500) $errors['message'] = 'Votre message dépasse 500 caractères (' . mb_strlen($message) . ').';
        if (time() - ($_SESSION['last_post'] ?? 0) < 20) $errors['message'] = 'Vous venez de signer. Attendez quelques secondes avant un nouveau message.';

        if ($errors) {
            $_SESSION['errors_livre'] = $errors;
            $_SESSION['old_livre'] = ['author' => $author, 'message' => $message, 'era' => $era];
            redirect('/livre-or#signer');
        }
        Database::run('INSERT INTO guestbook(author, message, era) VALUES (?, ?, ?)', [$author, $message, $era]);
        $_SESSION['last_post'] = time();
        flash('Merci ! Votre message est gravé dans le livre d\'or.', 'succes');
        redirect('/livre-or');
    });

    /* ---------------- Accessibilité ---------------- */
    $r->get('/accessibilite', fn() => page('accessibilite', ['title' => 'Accessibilité', 'prefs' => Prefs::current()]));

    $r->post('/accessibilite', function () {
        Csrf::guard();
        Prefs::save($_POST);
        flash('Vos réglages sont enregistrés pour toutes les salles.', 'succes');
        redirect('/accessibilite');
    });

    /* ---------------- À propos ---------------- */
    $r->get('/a-propos', fn() => page('a-propos', ['title' => 'À propos du musée',
        'files' => count(glob(ROOT . '/src/*.php')) + count(glob(ROOT . '/views/*.php')) + 1]));

    /* ---------------- Espace conservateur ---------------- */
    $r->get('/conservateur', function () use ($worksSql) {
        if (!Auth::check()) return page('admin-login', ['title' => 'Espace conservateur']);
        return page('admin-liste', ['title' => 'Réserves du musée', 'works' => Database::all("$worksSql ORDER BY w.year DESC")]);
    });

    $r->post('/conservateur', function () {
        Csrf::guard();
        if (Auth::attempt(input('login'), input('password'))) {
            flash('Bienvenue dans les réserves, ' . Auth::user() . '.', 'succes');
        } else {
            flash('Identifiant ou mot de passe incorrect.', 'erreur');
        }
        redirect('/conservateur');
    });

    $r->get('/conservateur/oeuvre', function () use ($rooms) {
        Auth::require();
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT);
        $w = $id ? Database::one('SELECT * FROM works WHERE id = ?', [$id]) : null;
        if ($id && !$w) throw new NotFound();
        $old = $_SESSION['old_oeuvre'] ?? null; $errors = $_SESSION['errors_oeuvre'] ?? [];
        unset($_SESSION['old_oeuvre'], $_SESSION['errors_oeuvre']);
        return page('admin-form', ['title' => $w ? 'Modifier une œuvre' : 'Nouvelle œuvre', 'w' => $old ?? $w ?? [],
            'rooms' => $rooms(), 'errors' => $errors]);
    });

    $r->post('/conservateur/oeuvre', function () {
        Auth::require();
        Csrf::guard();
        $id = filter_var(input('id'), FILTER_VALIDATE_INT) ?: null;
        if ($id && !Database::one('SELECT 1 FROM works WHERE id = ?', [$id])) throw new NotFound();
        $d = [
            'title' => mb_substr(input('title'), 0, 120), 'year' => input('year'), 'room_id' => (int) input('room_id'),
            'inventor' => mb_substr(input('inventor'), 0, 160), 'summary' => mb_substr(input('summary'), 0, 240),
            'story' => mb_substr(input('story'), 0, 3000), 'kind' => input('kind'), 'curio' => input('curio') === '1' ? 1 : 0,
        ];
        $errors = [];
        if ($d['title'] === '') $errors['title'] = 'Le titre est obligatoire.';
        $year = filter_var($d['year'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 2006, 'max_range' => 2046]]);
        if ($year === false) $errors['year'] = 'L\'année doit être comprise entre 2006 et 2046.';
        if (!Database::one('SELECT id FROM rooms WHERE id = ?', [$d['room_id']])) $errors['room_id'] = 'Choisissez une salle.';
        if (!in_array($d['kind'], ['invention', 'découverte', 'aventure'], true)) $errors['kind'] = 'Type inconnu.';
        foreach (['inventor' => 'Indiquez qui est à l\'origine de cette réussite.', 'summary' => 'Le résumé est obligatoire.', 'story' => 'Racontez l\'histoire de l\'œuvre.'] as $k => $msg) {
            if ($d[$k] === '') $errors[$k] = $msg;
        }
        if ($errors) {
            $_SESSION['errors_oeuvre'] = $errors; $_SESSION['old_oeuvre'] = $d + ['id' => $id];
            redirect(url('/conservateur/oeuvre', ['id' => $id]));
        }
        $d['year'] = $year;
        if ($id) {
            Database::run('UPDATE works SET title=?, year=?, room_id=?, inventor=?, summary=?, story=?, kind=?, curio=? WHERE id=?',
                [...array_values($d), $id]);
            flash('Œuvre « ' . $d['title'] . ' » mise à jour.', 'succes');
        } else {
            $slug = slugify($d['title']); $base = $slug; $i = 2;
            while (Database::one('SELECT 1 FROM works WHERE slug = ?', [$slug])) $slug = $base . '-' . $i++;
            Database::run('INSERT INTO works(title, year, room_id, inventor, summary, story, kind, curio, slug) VALUES (?,?,?,?,?,?,?,?,?)',
                [...array_values($d), $slug]);
            flash('Œuvre « ' . $d['title'] . ' » ajoutée aux collections.', 'succes');
        }
        redirect('/conservateur');
    });

    $r->post('/conservateur/supprimer', function () {
        Auth::require();
        Csrf::guard();
        $w = Database::one('SELECT title FROM works WHERE id = ?', [(int) input('id')]);
        if ($w) {
            Database::run('DELETE FROM works WHERE id = ?', [(int) input('id')]);
            flash('Œuvre « ' . $w['title'] . ' » retirée des collections.', 'succes');
        }
        redirect('/conservateur');
    });

    $r->post('/conservateur/sortie', function () {
        Csrf::guard();
        Auth::logout();
        flash('Vous avez quitté les réserves.', 'info');
        redirect('/');
    });
};
