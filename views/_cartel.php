<?php
/** Cartel d'œuvre réutilisable. @var array $w  @var bool $showRoom */
$future = (int) $w['year'] > 2026;
?>
<article class="cartel<?= $future ? ' cartel--futur' : '' ?>">
  <a class="cartel__link" href="/oeuvre/<?= e($w['slug']) ?>">
    <span class="frame<?= $future ? ' frame--futur' : '' ?>"><img class="cartel__img" src="/svg/<?= e($w['slug']) ?>.svg" alt="" width="480" height="360" loading="lazy"></span>
    <span class="cartel__year"><?= (int) $w['year'] ?></span>
    <h3 class="cartel__title"><?= e($w['title']) ?></h3>
  </a>
  <p class="cartel__sum<?= $future ? ' souvenir' : '' ?>"><?= e($w['summary']) ?></p>
  <p class="cartel__meta">
    <?php if (!empty($showRoom)): ?><a href="/salle/<?= e($w['room_slug']) ?>"><?= e($w['room_name']) ?></a><?php endif ?>
    <?php if ($future): ?><span class="tag tag--futur">Souvenir du futur</span><?php endif ?>
    <?php if (!empty($w['curio'])): ?><span class="tag">Insolite</span><?php endif ?>
  </p>
</article>
