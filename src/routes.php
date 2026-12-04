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
    $renderHome = function (array $quizFeedback = []) use ($rooms, $worksSql) {
        $allWorks = Database::all("$worksSql ORDER BY w.year, w.id");

        $guideQ = mb_substr(trim(qs('guide')), 0, 200);
        $picks = [];
        $answer = '';
        $source = 'local';
        if ($guideQ !== '') {
            $guideWorks = Database::all('SELECT w.*, r.slug AS room_slug, r.name AS room_name, r.verb AS room_verb, r.tagline AS room_tagline FROM works w JOIN rooms r ON r.id = w.room_id');
            $picks = Guide::recommend($guideQ, $guideWorks);
            $answer = Guide::intro($guideQ, $picks);
            $cacheKey = md5(mb_strtolower($guideQ));
            $cached = $_SESSION['guide_ia'][$cacheKey] ?? null;
            if (is_string($cached)) {
                $answer = $cached;
                $source = 'claude';
            } elseif ($picks !== [] && Claude::enabled() && ($_SESSION['guide_ia_calls'] ?? 0) < 8) {
                $_SESSION['guide_ia_calls'] = ($_SESSION['guide_ia_calls'] ?? 0) + 1;
                $text = Claude::ask($guideQ, $picks);
                if ($text !== null) {
                    $answer = $text;
                    $source = 'claude';
                    $_SESSION['guide_ia'][$cacheKey] = $text;
                }
            }
        }

        $quiz = Database::all('SELECT q.*, w.slug AS work_slug, w.title AS work_title, w.year AS work_year FROM quiz q LEFT JOIN works w ON w.id = q.work_id ORDER BY q.id');
        $quizTotal = count($quiz);
        $quizAnswered = (int) ($_SESSION['quiz_i'] ?? 0);
        $quizIndex = $quizAnswered % max(1, $quizTotal);
        $quizProgress = $quizTotal > 0 ? (int) floor(($quizAnswered % $quizTotal) * 100 / $quizTotal) : 0;
        $guestbookOld = $_SESSION['old_livre'] ?? [];
        $guestbookErrors = $_SESSION['errors_livre'] ?? [];
        unset($_SESSION['old_livre'], $_SESSION['errors_livre']);

        return page('one-page', [
            'title' => 'Le musée des réussites de l\'Humanité',
            'rooms' => $rooms(),
            'timeline' => $allWorks,
            'stats' => Database::one('SELECT COUNT(*) AS works, SUM(year <= 2026) AS past, SUM(year > 2026) AS future FROM works'),
            'guide' => ['q' => $guideQ, 'picks' => $picks, 'answer' => $answer, 'source' => $source, 'iaOn' => Claude::enabled()],
            'quizProgress' => $quizProgress,
            'guestbook' => ['entries' => Database::all('SELECT * FROM guestbook ORDER BY created_at DESC LIMIT 50'),
                'old' => $guestbookOld, 'errors' => $guestbookErrors],
            'souvenirs' => [
                'q' => $quiz[$quizIndex] ?? null,
                'num' => $quizIndex + 1,
                'total' => count($quiz),
                'score' => $_SESSION['quiz_score'] ?? [0, 0],
                'elapsed' => Memory::elapsed(),
                'clarity' => Memory::clarity(),
                'in10' => Memory::clarityIn(600),
                'in30' => Memory::clarityIn(1800),
                'restored' => $_SESSION['restored'] ?? 0,
                'feedback' => $quizFeedback,
            ],
        ]);
    };
    $r->get('/', $renderHome);

    /* ---------------- Ressources visuelles ---------------- */
    /* La grande galerie, calme si l'utilisateur refuse les animations */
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

    /* ---------------- Livre d'or ---------------- */
    $saveGuestbook = function (): void {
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
            return;
        }
        Database::run('INSERT INTO guestbook(author, message, era) VALUES (?, ?, ?)', [$author, $message, $era]);
        $_SESSION['last_post'] = time();
        flash('Merci ! Votre message est gravé dans le livre d\'or.', 'succes');
    };

    $saveQuiz = function (): array {
        Csrf::guard();
        $q = Database::one('SELECT * FROM quiz WHERE id = ?', [(int) input('qid')]) ?? throw new NotFound();
        $score = $_SESSION['quiz_score'] ?? [0, 0];
        $score[1]++;
        $correct = input('choix') === $q['answer'];
        if ($correct) {
            $score[0]++;
            Memory::restore();
        }
        $_SESSION['quiz_score'] = $score;
        $_SESSION['quiz_i'] = ($_SESSION['quiz_i'] ?? 0) + 1;
        return ['correct' => $correct, 'answer' => $q[$q['answer']]];
    };

    $r->post('/', function () use ($saveGuestbook, $saveQuiz, $renderHome) {
        $quizFeedback = [];
        if (input('action') === 'quiz') $quizFeedback = $saveQuiz();
        elseif (input('action') === 'guestbook') $saveGuestbook();
        else throw new NotFound();
        return $renderHome($quizFeedback);
    });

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
