<?php /** @var array $w @var ?array $prev @var ?array $next @var array $related */
$future = (int) $w['year'] > 2026;
?>
<article class="work">
  <div class="gallery-band door--<?= e($w['room_slug']) ?>">
    <div class="wrap">
      <p class="crumbs crumbs--light"><a href="/salles">Plan du musée</a> / <a href="/salle/<?= e($w['room_slug']) ?>"><?= e($w['room_name']) ?></a> / <?= e($w['title']) ?></p>
      <div class="work__grid">
        <figure class="work__fig">
          <div class="frame frame--lit frame--big<?= $future ? ' frame--futur' : '' ?>">
            <img src="/svg/<?= e($w['slug']) ?>.svg" alt="Évocation graphique de l'œuvre « <?= e($w['title']) ?> »" width="480" height="360">
          </div>
          <figcaption>Évocation générée par le musée : un SVG produit en PHP, unique pour chaque œuvre.</figcaption>
        </figure>

        <div class="work__label">
          <p class="work__year"><?= (int) $w['year'] ?></p>
          <h1 class="work__title"><?= e($w['title']) ?></h1>
          <dl class="work__facts">
            <dt>Par</dt><dd><?= e($w['inventor']) ?></dd>
            <dt>Type</dt><dd><?= e(ucfirst($w['kind'])) ?></dd>
            <dt>Salle</dt><dd><a href="/salle/<?= e($w['room_slug']) ?>"><?= e($w['room_name']) ?></a></dd>
            <dt>Vue</dt><dd><?= (int) $w['views'] + 1 ?> fois</dd>
          </dl>
          <?php if ($future): ?>
            <p class="notice">Souvenir du futur : cette réussite n'a pas encore eu lieu. Elle n'est plus nette qu'à <?= Memory::clarity() ?> %
              dans notre mémoire. <a href="/souvenirs">La restaurer</a></p>
          <?php endif ?>
        </div>
      </div>
    </div>
  </div>

  <div class="wrap section">
    <div class="work__body">
      <p class="work__sum<?= $future ? ' souvenir' : '' ?>"><?= e($w['summary']) ?></p>
      <p class="<?= $future ? 'souvenir' : '' ?>"><?= nl2br(e($w['story'])) ?></p>
    </div>

    <nav class="pager" aria-label="Œuvres voisines dans le temps">
      <?php if ($prev): ?><a class="pager__prev" href="/oeuvre/<?= e($prev['slug']) ?>"><span><?= (int) $prev['year'] ?></span><?= e($prev['title']) ?></a><?php endif ?>
      <?php if ($next): ?><a class="pager__next" href="/oeuvre/<?= e($next['slug']) ?>"><span><?= (int) $next['year'] ?></span><?= e($next['title']) ?></a><?php endif ?>
    </nav>

    <?php if ($related): ?>
      <h2 class="section__title">Dans la même salle</h2>
      <div class="grid grid--3"><?php foreach ($related as $r) echo view('_cartel', ['w' => $r]); ?></div>
    <?php endif ?>
  </div>
</article>
