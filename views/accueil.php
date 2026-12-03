<?php /** @var array $rooms @var array $timeline @var ?array $featured @var array $stats */
$calme = Prefs::current()['motion'] === 'reduit';
?>
<section class="hero">
  <div class="wrap hero__grid">
    <div class="hero__text">
      <p class="hero__kicker">Revenus de 2046, nous avons ouvert ce musée avant d'oublier.</p>
      <h1 class="hero__title">Le musée des réussites de l'Humanité</h1>
      <p class="hero__span" aria-label="De 2006 à 2046"><span>2006</span><span class="hero__track" aria-hidden="true"><span class="hero__traveler"></span></span><span>2046</span></p>
      <p class="hero__lede">
        Quarante ans d'inventions, de découvertes et d'aventures humaines.
        Les <?= (int) $stats['past'] ?> premières ont vraiment eu lieu. Les <?= (int) $stats['future'] ?> suivantes,
        nous les avons vues de nos yeux en 2046 — mais ces souvenirs-là s'effacent déjà.
      </p>
      <p class="hero__actions">
        <a class="btn btn--light" href="/visite">Commencer la visite guidée</a>
        <a class="btn btn--ghost" href="/salles">Voir le plan des salles</a>
      </p>
    </div>
    <figure class="hero__hall">
      <img src="<?= url('/decor/galerie.svg', ['calme' => $calme ? '1' : null]) ?>" width="800" height="640"
           alt="La grande galerie du musée, la nuit : des arches s'enfoncent vers une porte lumineuse où se lève la lune.">
      <span class="warp" aria-hidden="true">
        <?php foreach ([2006, 2014, 2022, 2030, 2038, 2046] as $i => $y): ?>
          <span class="warp__ring<?= $y > 2026 ? ' warp__ring--futur' : '' ?>" style="--i: <?= $i ?>" data-year="<?= $y ?>"></span>
        <?php endforeach ?>
      </span>
      <figcaption class="voyage" aria-hidden="true">
        <span class="voyage__year"></span>
        <span class="voyage__era"><span class="voyage__past">Histoire vraie</span><span class="voyage__future">Souvenir du futur</span></span>
      </figcaption>
    </figure>
  </div>
  <div class="wrap">
    <?= view('_frise', ['timeline' => $timeline, 'big' => true]) ?>
  </div>
</section>

<section class="wrap section">
  <div class="section__head">
    <h2 class="section__title">Six salles, six façons de changer le monde</h2>
    <a href="/salles">Voir le plan complet</a>
  </div>
  <ul class="doors">
    <?php foreach ($rooms as $room): ?>
      <li class="door door--<?= e($room['slug']) ?>">
        <a href="/salle/<?= e($room['slug']) ?>">
          <span class="door__verb"><?= e($room['verb']) ?></span>
          <span class="door__name"><?= e($room['name']) ?></span>
          <span class="door__count"><?= (int) $room['total'] ?> œuvres</span>
        </a>
      </li>
    <?php endforeach ?>
  </ul>
</section>

<?php if ($featured): ?>
<section class="gallery-band">
  <div class="wrap feature">
    <div class="frame frame--lit">
      <img src="/svg/<?= e($featured['slug']) ?>.svg" alt="" width="480" height="360">
    </div>
    <div class="feature__text">
      <h2 class="feature__kicker">Le souvenir du jour</h2>
      <p class="feature__year"><?= (int) $featured['year'] ?></p>
      <h3 class="feature__name"><a href="/oeuvre/<?= e($featured['slug']) ?>"><?= e($featured['title']) ?></a></h3>
      <p class="souvenir"><?= e($featured['summary']) ?></p>
      <p class="feature__note">Ce souvenir change chaque jour, et il n'est déjà plus net qu'à <?= Memory::clarity() ?> %.
        <a href="/souvenirs">Le restaurer avec le quiz</a></p>
    </div>
  </div>
</section>
<?php endif ?>

<section class="wrap section ways">
  <h2 class="section__title">Trois manières de visiter</h2>
  <div class="ways__grid">
    <a class="way" href="/visite"><strong>La visite guidée</strong><span>De 2006 à 2046, œuvre par œuvre, avec une guide qui retient où vous en êtes.</span></a>
    <a class="way" href="/ephemere"><strong>L'exposition éphémère</strong><span>Elle change chaque mois. Pendant la Nuit de l'Info, elle ne dure qu'une nuit.</span></a>
    <a class="way" href="/curiosites"><strong>Le cabinet des curiosités</strong><span>Une chaussure qui recharge le téléphone, un robot coincé sur une comète…</span></a>
  </div>
</section>
