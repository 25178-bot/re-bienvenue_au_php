<?php /** @var array $stop @var int $step @var int $total @var int $max @var ?array $prev */
$future = (int) $stop['year'] > 2026;
$gap = $prev ? (int) $stop['year'] - (int) $prev['year'] : 0;
if ($step === 1) {
    $intro = 'Bienvenue ! Je suis votre guide. Nous partons de 2006 et nous remonterons le temps jusqu\'en 2046. Suivez-moi.';
} elseif ($future && (int) $prev['year'] <= 2026) {
    $intro = 'Attention, nous franchissons 2026. À partir d\'ici, tout ce que vous verrez vient de nos souvenirs du futur.';
} elseif ($gap === 0) {
    $intro = 'Restons en ' . (int) $stop['year'] . ' : cette année-là a été riche.';
} else {
    $intro = 'Avançons de ' . $gap . ' an' . ($gap > 1 ? 's' : '') . ', jusqu\'en ' . (int) $stop['year'] . '.';
}
$pct = (int) round($step / $total * 100);
?>
<section class="wrap section tour"<?= !empty($embedded) ? ' id="visite"' : '' ?> data-etape="<?= $step ?>">
  <div class="tour__head">
    <?php if (!empty($embedded)): ?><h2 class="section__title">Visite guidée</h2><?php else: ?><h1 class="page-title">Visite guidée</h1><?php endif ?>
    <p class="tour__progress">Étape <?= $step ?> sur <?= $total ?></p>
    <div class="progress" role="progressbar" aria-valuemin="1" aria-valuemax="<?= $total ?>" aria-valuenow="<?= $step ?>" aria-label="Progression de la visite"><span style="width: <?= $pct ?>%"></span></div>
  </div>

  <p class="guide"><span class="guide__who">La guide</span> <?= e($intro) ?></p>

  <div class="tour__stop">
    <div class="frame frame--lit<?= $future ? ' frame--futur' : '' ?>"><img src="/svg/<?= e($stop['slug']) ?>.svg" alt="" width="480" height="360"></div>
    <div>
      <p class="work__year"><?= (int) $stop['year'] ?></p>
      <h2 class="tour__title"><a href="/oeuvre/<?= e($stop['slug']) ?>"><?= e($stop['title']) ?></a></h2>
      <p class="muted"><?= e($stop['inventor']) ?>, <a href="/salle/<?= e($stop['room_slug']) ?>"><?= e($stop['room_name']) ?></a></p>
      <p class="<?= $future ? 'souvenir' : '' ?>"><?= e($stop['story']) ?></p>
    </div>
  </div>

  <nav class="tour__nav" aria-label="Étapes de la visite">
    <?php if ($step > 1): ?><a class="btn btn--ghost-dark" href="<?= url(!empty($embedded) ? '/' : '/visite', ['etape' => $step - 1]) ?><?= !empty($embedded) ? '#visite' : '' ?>">Étape précédente</a><?php endif ?>
    <?php if ($step < $total): ?>
      <a class="btn" href="<?= url(!empty($embedded) ? '/' : '/visite', ['etape' => $step + 1]) ?><?= !empty($embedded) ? '#visite' : '' ?>">Étape suivante</a>
    <?php else: ?>
      <a class="btn" href="<?= !empty($embedded) ? '/#livre-or' : '/livre-or' ?>">Fin de la visite : signer le livre d'or</a>
    <?php endif ?>
  </nav>

  <?php if ($max > $step): ?>
    <p class="muted">Vous étiez allé·e jusqu'à l'étape <?= $max ?>. <a href="<?= url(!empty($embedded) ? '/' : '/visite', ['etape' => $max]) ?><?= !empty($embedded) ? '#visite' : '' ?>">Y retourner</a></p>
  <?php endif ?>
</section>
