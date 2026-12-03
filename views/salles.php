<?php /** @var array $rooms */ ?>
<section class="wrap section">
  <h1 class="page-title">Plan du musée</h1>
  <p class="lede">Le musée est organisé par verbes : ce que l'Humanité a appris à faire mieux entre 2006 et 2046.
    Chaque porte ouvre une salle.</p>

  <div class="plan" role="list">
    <?php foreach ($rooms as $i => $room): ?>
      <a role="listitem" class="plan__room door--<?= e($room['slug']) ?>" href="/salle/<?= e($room['slug']) ?>">
        <span class="plan__num">Salle <?= $i + 1 ?></span>
        <span class="plan__verb"><?= e($room['verb']) ?></span>
        <span class="plan__name"><?= e($room['name']) ?></span>
        <span class="plan__tag"><?= e($room['tagline']) ?></span>
        <span class="plan__count"><?= (int) $room['total'] ?> œuvres</span>
      </a>
    <?php endforeach ?>
    <a role="listitem" class="plan__room plan__room--hall" href="/frise">
      <span class="plan__verb">Traverser</span>
      <span class="plan__name">La grande galerie du temps</span>
      <span class="plan__tag">Toutes les œuvres sur une seule frise, de 2006 à 2046.</span>
    </a>
  </div>
</section>
