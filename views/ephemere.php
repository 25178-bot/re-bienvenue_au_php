<?php /** @var array $expo @var array $works @var bool $night @var int $left @var string $end */
$h = intdiv($left, 3600); $m = intdiv($left % 3600, 60);
$d = intdiv($left, 86400);
?>
<section class="room-head door--<?= e($expo['slug']) ?><?= $night ? ' room-head--nuit' : '' ?>"<?= !empty($embedded) ? ' id="ephemere"' : '' ?>>
  <div class="wrap">
    <p class="crumbs">Exposition éphémère</p>
    <p class="room-head__verb"><?= e($expo['verb']) ?></p>
    <?php if (!empty($embedded)): ?><h2 class="room-head__name"><?= $night ? e($expo['name']) : 'Le mois ' . e($expo['name'] === 'Cabinet des choses ordinaires' ? 'des choses ordinaires' : 'de la ' . $expo['name']) ?></h2><?php else: ?><h1 class="room-head__name"><?= $night ? e($expo['name']) : 'Le mois ' . e($expo['name'] === 'Cabinet des choses ordinaires' ? 'des choses ordinaires' : 'de la ' . $expo['name']) ?></h1><?php endif ?>
    <p class="room-head__tag"><?= e($expo['tagline']) ?></p>
    <p class="countdown">
      <?php if ($night): ?>
        Fermeture dans <strong><?= $h ?> h <?= str_pad((string) $m, 2, '0', STR_PAD_LEFT) ?></strong>, au lever du soleil.
      <?php else: ?>
        Fermeture dans <strong><?= $d ?> jour<?= $d > 1 ? 's' : '' ?></strong>. Le mois prochain, une autre salle prendra sa place.
      <?php endif ?>
    </p>
  </div>
</section>

<section class="wrap section">
  <?php if (empty($embedded)): ?><p class="lede">Chaque mois, le musée met une salle à l'honneur. L'exposition est choisie par PHP à partir de la date du jour :
    revenez le mois prochain, elle aura changé. La nuit du 3 au 4 décembre, une exposition spéciale ne dure qu'une nuit.</p>
  <?php endif ?>
  <div class="grid"><?php foreach ($works as $w) echo view('_cartel', ['w' => $w, 'showRoom' => $night]); ?></div>
</section>
