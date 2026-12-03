<?php
/**
 * La frise 2006 → 2046 : chaque œuvre est placée à sa date, calculée en PHP.
 * @var array $timeline  @var bool $big
 */
$byYear = [];
foreach ($timeline as $t) $byYear[(int) $t['year']][] = $t;
$nowPos = year_pos((int) date('Y'));
?>
<div class="frise<?= !empty($big) ? ' frise--big' : '' ?>" style="--now: <?= $nowPos ?>%">
  <div class="frise__line" aria-hidden="true"><span class="frise__past"></span><span class="frise__future"></span></div>
  <ol class="frise__points">
    <?php foreach ($byYear as $year => $items): ?>
      <?php foreach ($items as $k => $t): ?>
        <li class="frise__pt<?= $year > 2026 ? ' frise__pt--futur' : '' ?>" style="--x: <?= year_pos($year) ?>%; --row: <?= $k ?>">
          <a href="/oeuvre/<?= e($t['slug']) ?>" title="<?= $year ?> : <?= e($t['title']) ?>">
            <span class="sr"><?= $year ?> : </span><span class="frise__label"><?= e($t['title']) ?></span>
          </a>
        </li>
      <?php endforeach ?>
    <?php endforeach ?>
  </ol>
  <p class="frise__now"><span>Vous êtes ici</span> <?= date('Y') ?></p>
  <div class="frise__scale" aria-hidden="true">
    <?php for ($y = 2006; $y <= 2046; $y += 10): ?><span style="--x: <?= year_pos($y) ?>%"><?= $y ?></span><?php endfor ?>
  </div>
</div>
