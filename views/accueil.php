<?php /** @var array $timeline @var array $stats */
$calme = Prefs::current()['motion'] === 'reduit';
?>
<section class="hero" id="accueil">
  <div class="wrap hero__grid">
    <div class="hero__text">
      <p class="hero__kicker">MUSÉE 2046 <span aria-hidden="true">/</span> ARCHIVES DU FUTUR</p>
      <h1 class="hero__title">Quarante ans d’idées qui changent le monde.</h1>
      <p class="hero__span" aria-label="De 2006 à 2046"><span>2006</span><span class="hero__track" aria-hidden="true"><span class="hero__traveler"></span></span><span>2046</span></p>
      <p class="hero__lede">Explorez les découvertes qui ont transformé notre quotidien et les souvenirs d’un futur possible.</p>
      <div class="hero__stats" aria-label="Les collections du musée">
        <p><strong><?= (int) $stats['works'] ?></strong><span>réussites</span></p>
        <p><strong><?= (int) $stats['past'] ?></strong><span>histoires vraies</span></p>
        <p><strong><?= (int) $stats['future'] ?></strong><span>souvenirs du futur</span></p>
      </div>
      <p class="hero__actions">
        <a class="btn btn--light" href="#salles">Explorer les collections <span aria-hidden="true">↘</span></a>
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
</section>
