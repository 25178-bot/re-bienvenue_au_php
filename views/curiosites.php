<?php /** @var array $works @var array $popular */ ?>
<section class="wrap section"<?= !empty($embedded) ? ' id="curiosites"' : '' ?>>
  <?php if (!empty($embedded)): ?><h2 class="section__title">Curiosités</h2><?php else: ?><h1 class="page-title">Cabinet des curiosités</h1><?php endif ?>
  <p class="lede">Les réussites qu'on n'attendait pas : une comète, une chaussure, un hélicoptère de poche, des cachalots qui se donnent des noms.</p>
  <div class="curios">
    <?php foreach ($works as $i => $w): ?>
      <a class="curio curio--<?= $i % 3 ?>" href="/oeuvre/<?= e($w['slug']) ?>">
        <span class="frame"><img src="/svg/<?= e($w['slug']) ?>.svg" alt="" width="480" height="360" loading="lazy"></span>
        <span class="curio__year"><?= (int) $w['year'] ?></span>
        <span class="curio__title"><?= e($w['title']) ?></span>
        <span class="curio__sum<?= $w['year'] > 2026 ? ' souvenir' : '' ?>"><?= e($w['summary']) ?></span>
      </a>
    <?php endforeach ?>
  </div>
</section>

<?php if (empty($embedded)): ?><section class="wrap section">
  <h2 class="section__title">Les plus regardées par les visiteurs</h2>
  <ol class="ranking">
    <?php foreach ($popular as $w): ?>
      <li><a href="/oeuvre/<?= e($w['slug']) ?>"><?= e($w['title']) ?></a> <span class="muted"><?= (int) $w['views'] ?> visites</span></li>
    <?php endforeach ?>
  </ol>
</section><?php endif ?>
