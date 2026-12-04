<?php
/** @var string $content @var string $title */
$prefs = Prefs::current();
$fade = Memory::level();
$quizProgress = max(0, min(100, (int) ($quizProgress ?? 0)));
$flash = flash();
$styleVersion = filemtime(dirname(__DIR__) . '/public/assets/style.css');
$modernVersion = filemtime(dirname(__DIR__) . '/public/assets/modern.css');
$nav = [
    '/#salles' => 'Salles', '/#voyage' => 'Voyage dans le temps', '/#souvenirs' => 'Quiz',
    '/#guide' => 'Guide', '/#livre-or' => 'Livre d\'or',
];
?><!DOCTYPE html>
<html lang="fr" data-theme="<?= e($prefs['theme']) ?>" data-taille="<?= e($prefs['taille']) ?>" data-police="<?= e($prefs['police']) ?>" data-motion="<?= e($prefs['motion']) ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title ?? APP_NAME) ?> — <?= APP_NAME ?></title>
<meta name="description" content="Le musée des réussites de l'Humanité, de 2006 à 2046. Un site entièrement écrit en PHP, sans JavaScript.">
<link rel="stylesheet" href="/assets/style.css?v=<?= $styleVersion ?>">
<link rel="stylesheet" href="/assets/modern.css?v=<?= $modernVersion ?>">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<style><?= Theme::css() ?></style>
</head>
<body style="--fade: <?= $fade ?>; --gallery-background: url(&quot;<?= e(url('/decor/galerie.svg', ['v' => filemtime(dirname(__DIR__) . '/src/Svg.php'), 'calme' => $prefs['motion'] === 'reduit' ? '1' : null])) ?>&quot;)">
<a class="skip" href="#contenu">Aller au contenu</a>

<header class="masthead">
  <div class="wrap masthead__row">
    <a class="brand" href="/" aria-label="Musée 2046, accueil">
      <svg class="brand__mark" viewBox="0 0 40 40" aria-hidden="true"><path d="M6 36V16a14 14 0 0 1 28 0v20" fill="none" stroke="currentColor" stroke-width="3"/><path class="brand__lamp" d="M14 36V18a6 6 0 0 1 12 0v18" fill="none" stroke="var(--sodium)" stroke-width="3"/><path d="M2 37h36" stroke="currentColor" stroke-width="3"/></svg>
      <span class="brand__name">Musée 2046</span>
    </a>

    <?php $links = ''; foreach ($nav as $href => $label) $links .= '<li><a href="' . $href . '">' . e($label) . '</a></li>'; ?>
    <nav class="menu menu--wide" aria-label="Navigation principale"><ul><?= $links ?></ul></nav>
    <details class="menu menu--mobile">
      <summary>Menu</summary>
      <nav aria-label="Navigation principale (mobile)"><ul><?= $links ?></ul></nav>
    </details>

    <a class="memory" href="/#souvenirs" title="Avancement du quiz : <?= $quizProgress ?> % des questions traitées.">
      <span class="memory__bar" aria-hidden="true"><span style="width: <?= $quizProgress ?>%"></span></span>
      <span>Quiz <strong><?= $quizProgress ?> %</strong><span class="sr"> de progression</span></span>
    </a>
  </div>
  <span class="timeline" aria-hidden="true" title="2006 → 2046"><span class="timeline__past"></span><span class="timeline__future"></span><span class="timeline__now"></span></span>
</header>

<?php if ($flash): ?>
  <div class="wrap"><p class="flash flash--<?= e($flash['type']) ?>" role="status"><?= e($flash['msg']) ?></p></div>
<?php endif ?>

<main id="contenu" tabindex="-1">
<?= $content ?>
</main>

<footer class="foot">
  <div class="wrap foot__grid">
    <div>
      <p class="foot__title">Musée 2046</p>
      <p>Un musée ouvert à toutes et tous, imaginé pour la 20<sup>e</sup> Nuit de l'Info.</p>
    </div>
    <ul class="foot__links">
      <li><a href="/#souvenirs">Restaurer mes souvenirs</a></li>
      <li><a href="/conservateur">Espace conservateur</a></li>
    </ul>
    <p class="foot__proof">
      Page générée par PHP <?= PHP_VERSION ?> en <?= number_format((microtime(true) - ($_SERVER['REQUEST_TIME_FLOAT'] ?? microtime(true))) * 1000, 1, ',', ' ') ?> ms.
      JavaScript utilisé : aucun.
    </p>
  </div>
</footer>
</body>
</html>
