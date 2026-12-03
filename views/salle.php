<?php /** @var array $room @var array $works @var array $next */ ?>
<section class="room-head door--<?= e($room['slug']) ?>">
  <?php if ($works): ?><img class="room-head__art" src="/svg/<?= e($works[0]['slug']) ?>.svg" alt="" width="480" height="360"><?php endif ?>
  <div class="wrap">
    <p class="crumbs"><a href="/salles">Plan du musée</a> / <?= e($room['name']) ?></p>
    <p class="room-head__verb"><?= e($room['verb']) ?></p>
    <h1 class="room-head__name"><?= e($room['name']) ?></h1>
    <p class="room-head__tag"><?= e($room['tagline']) ?></p>
  </div>
</section>

<section class="wrap section">
  <?php if (!$works): ?>
    <p class="empty">Cette salle attend encore ses premières œuvres. <a href="/conservateur">Les conservateurs peuvent en ajouter.</a></p>
  <?php else: ?>
    <div class="grid">
      <?php foreach ($works as $w) echo view('_cartel', ['w' => $w]); ?>
    </div>
  <?php endif ?>

  <p class="next-room">Salle suivante : <a href="/salle/<?= e($next['slug']) ?>"><?= e($next['name']) ?></a></p>
</section>
