<?php
/**
 * La machine à voyager : un cadran d'années (boutons radio, aucun script).
 * Choisir une année arrête le voyage automatique du tunnel, l'y emmène
 * (transition CSS de --t et --an) et ouvre la capsule de cette année.
 * @var array $timeline
 */
$byYear = [];
foreach ($timeline as $w) $byYear[(int) $w['year']][] = $w;
ksort($byYear);
$years = array_keys($byYear);
$pos = fn(int $y): string => rtrim(rtrim(number_format(($y - 2006) / 40, 4, '.', ''), '0'), '.') ?: '0';
?>
<style>
<?php foreach ($years as $i => $y): $jump = ['a', 'b', 'c'][$i % 3]; ?>
.hero:has(#an-<?= $y ?>:checked) { --t: <?= $pos($y) ?>; --an: <?= $y ?>; --jump: warp-jump-<?= $jump ?>; --burst: warp-burst-<?= $jump ?>; }
.machine:has(#an-<?= $y ?>:checked) .capsule--<?= $y ?> { display: grid; }
<?php endforeach ?>
</style>

<section class="machine" aria-labelledby="machine-titre">
  <h2 class="machine__title" id="machine-titre">Choisissez une année, le musée vous y emmène</h2>

  <fieldset class="dial">
    <legend class="sr">Année de destination</legend>
    <span class="dial__auto">
      <input class="dial__input" type="radio" name="an" id="an-auto" checked>
      <label for="an-auto"><span class="dial__spin" aria-hidden="true"></span>Laisser voyager</label>
    </span>
    <div class="dial__scroller">
      <div class="dial__track">
        <span class="dial__line" aria-hidden="true"></span>
        <span class="dial__needle" aria-hidden="true"></span>
        <?php foreach ($years as $i => $y): ?>
          <span class="dial__stop<?= $y > 2026 ? ' dial__stop--futur' : '' ?><?= $i % 2 ? ' dial__stop--bas' : '' ?>" style="--x: <?= year_pos($y) ?>%">
            <input class="dial__input" type="radio" name="an" id="an-<?= $y ?>">
            <label for="an-<?= $y ?>"><span class="dial__dot" aria-hidden="true"></span><span class="dial__year"><?= $y ?></span><span class="sr"> (<?= count($byYear[$y]) ?> œuvre<?= count($byYear[$y]) > 1 ? 's' : '' ?>)</span></label>
          </span>
        <?php endforeach ?>
      </div>
    </div>
  </fieldset>

  <div class="capsules">
    <div class="capsule capsule--auto">
      <p>Le tunnel vous fait traverser quarante ans d'histoire, aller et retour. Touchez une année sur le cadran :
        le voyage s'arrête à cette date et ses œuvres sortent de la capsule.</p>
    </div>

    <?php foreach ($years as $i => $y): $works = $byYear[$y]; $future = $y > 2026; ?>
      <article class="capsule capsule--<?= $y ?><?= $future ? ' capsule--futur' : '' ?>" aria-label="Année <?= $y ?>">
        <div class="capsule__head">
          <p class="capsule__year"><?= $y ?></p>
          <p class="capsule__era"><?= $future ? 'Souvenir du futur' : 'Histoire vraie' ?></p>
          <p class="capsule__count"><?= count($works) ?> œuvre<?= count($works) > 1 ? 's' : '' ?> cette année-là</p>
          <p class="capsule__nav">
            <?php if ($i > 0): ?><label for="an-<?= $years[$i - 1] ?>">Revenir en <?= $years[$i - 1] ?></label><?php endif ?>
            <?php if ($i < count($years) - 1): ?><label for="an-<?= $years[$i + 1] ?>">Avancer en <?= $years[$i + 1] ?></label><?php endif ?>
          </p>
        </div>
        <ul class="capsule__works">
          <?php foreach ($works as $k => $w): ?>
            <li class="capsule__work" style="--k: <?= $k ?>">
              <a class="capsule__img frame<?= $future ? ' frame--futur' : '' ?>" href="/oeuvre/<?= e($w['slug']) ?>" tabindex="-1" aria-hidden="true">
                <img src="/svg/<?= e($w['slug']) ?>.svg" alt="" width="480" height="360" loading="lazy">
              </a>
              <p class="capsule__room"><?= e($w['room_name']) ?></p>
              <h3 class="capsule__name"><a href="/oeuvre/<?= e($w['slug']) ?>"><?= e($w['title']) ?></a></h3>
              <p class="capsule__sum<?= $future ? ' souvenir' : '' ?>"><?= e($w['summary']) ?></p>
              <p class="capsule__by"><?= e($w['inventor']) ?></p>
            </li>
          <?php endforeach ?>
        </ul>
      </article>
    <?php endforeach ?>
  </div>
</section>
