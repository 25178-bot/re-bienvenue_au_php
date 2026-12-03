<?php /** @var array $works */
$decades = [];
foreach ($works as $w) $decades[min(3, intdiv((int) $w['year'] - 2006, 10))][] = $w; // 2046 rejoint 2036 – 2046
$names = ['2006 – 2015 : les premiers pas', '2016 – 2025 : les grandes bascules', '2026 – 2035 : ce que nous avons vu venir', '2036 – 2046 : le monde que nous avons quitté'];
?>
<section class="wrap section">
  <h1 class="page-title">La grande galerie du temps</h1>
  <p class="lede">Toutes les œuvres du musée, placées à leur date. À gauche du repère « vous êtes ici », l'Histoire.
    À droite, nos souvenirs de 2046, en pointillés parce qu'ils s'effacent.</p>
  <?= view('_frise', ['timeline' => $works, 'big' => false]) ?>
</section>

<section class="wrap section">
  <?php foreach ($decades as $d => $list): ?>
    <h2 class="decade"><?= e($names[$d] ?? '') ?></h2>
    <ol class="chrono">
      <?php foreach ($list as $w): ?>
        <li class="chrono__item<?= $w['year'] > 2026 ? ' chrono__item--futur' : '' ?>">
          <span class="chrono__year"><?= (int) $w['year'] ?></span>
          <a class="chrono__title" href="/oeuvre/<?= e($w['slug']) ?>"><?= e($w['title']) ?></a>
          <span class="chrono__sum<?= $w['year'] > 2026 ? ' souvenir' : '' ?>"><?= e($w['summary']) ?></span>
        </li>
      <?php endforeach ?>
    </ol>
  <?php endforeach ?>
</section>
