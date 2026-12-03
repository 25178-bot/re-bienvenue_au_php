<?php
/**
 * La machine à voyager : un cadran d'années (boutons radio, aucun script).
 * Choisir une année y emmène le tunnel (transition CSS de --t et --an) et ouvre
 * sa capsule. « Lancer le voyage » parcourt toutes les années : les étapes sont
 * des @keyframes calculées ici en PHP (une par année).
 * @var array $timeline
 */
$byYear = [];
foreach ($timeline as $w) $byYear[(int) $w['year']][] = $w;
ksort($byYear);
$years = array_keys($byYear);
$pos = fn(int $y): string => rtrim(rtrim(number_format(($y - 2006) / 40, 4, '.', ''), '0'), '.') ?: '0';

// Le voyage automatique : S secondes par année, dont G de glissement entre deux années
$S = 6; $G = 1.4; $n = count($years); $T = $n * $S;
$pct = fn(float $sec): string => rtrim(rtrim(number_format($sec / $T * 100, 3, '.', ''), '0'), '.') ?: '0';
?>
<style>
<?php foreach ($years as $i => $y): $jump = ['a', 'b', 'c'][$i % 3]; ?>
.hero:has(#an-<?= $y ?>:checked) { --t: <?= $pos($y) ?>; --an: <?= $y ?>; --jump: warp-jump-<?= $jump ?>; --burst: warp-burst-<?= $jump ?>; }
.machine:has(#an-<?= $y ?>:checked) .capsule--<?= $y ?> { display: grid; }
<?php endforeach ?>
.hero:has(#an-auto:checked) { animation: tour-t <?= $T ?>s linear infinite; }
.machine:has(#an-auto:checked) .capsule:not(.capsule--intro) { display: grid; animation: tour-show <?= $T ?>s linear calc(var(--n) * <?= $S ?>s) infinite both; }
.machine:has(#an-auto:checked) .capsule__year,
.machine:has(#an-auto:checked) .capsule__work { animation: tour-pop <?= $T ?>s linear calc(var(--n) * <?= $S ?>s + var(--k, 0) * .18s) infinite both; }
.machine:has(#an-auto:checked) .dial__stop label { animation: tour-dot <?= $T ?>s linear calc(var(--n) * <?= $S ?>s) infinite both; }
.machine:has(#an-auto:checked) .capsule__timer { animation: tour-timer <?= $T ?>s linear calc(var(--n) * <?= $S ?>s) infinite both; }
.hero:has(#an-auto:checked) .warp__ring { animation: warp-tour <?= $S ?>s cubic-bezier(.5,0,.85,.4) calc(var(--i) * .12s) infinite both; }
@keyframes tour-t {
  0% { --t: <?= $pos($years[0]) ?>; --an: <?= $years[0] ?>; }
<?php foreach ($years as $i => $y): ?>
  <?= $pct($i * $S + ($i ? $G : 0)) ?>%, <?= $pct(($i + 1) * $S) ?>% { --t: <?= $pos($y) ?>; --an: <?= $y ?>; animation-timing-function: cubic-bezier(.65,0,.35,1); }
<?php endforeach ?>
}
@keyframes tour-show {
  0% { opacity: 0; visibility: visible; transform: translateY(16px) scale(.98); }
  <?= $pct($G * .8) ?>% { opacity: 1; transform: none; }
  <?= $pct($S - .5) ?>% { opacity: 1; visibility: visible; transform: none; }
  <?= $pct($S) ?>%, 100% { opacity: 0; visibility: hidden; transform: translateY(-10px); }
}
@keyframes tour-pop {
  0% { opacity: 0; transform: perspective(900px) translateZ(-380px) rotateX(18deg) scale(.65); filter: blur(10px) brightness(2); }
  <?= $pct($G + .5) ?>%, 100% { opacity: 1; transform: none; filter: none; }
}
@keyframes tour-dot {
  0% { scale: 1; filter: none; }
  <?= $pct(.25) ?>%, <?= $pct($S - .3) ?>% { scale: 1.35; filter: drop-shadow(0 0 8px rgb(233 162 59 / .95)) brightness(1.3); }
  <?= $pct($S) ?>%, 100% { scale: 1; filter: none; }
}
@keyframes tour-timer { 0% { transform: scaleX(0); } <?= $pct($S) ?>%, 100% { transform: scaleX(1); } }
</style>

<section class="machine" aria-labelledby="machine-titre">
  <div class="machine__head">
    <h2 class="machine__title" id="machine-titre">Voyager dans le temps</h2>
    <p class="machine__hint">Touchez une année pour vous y arrêter, ou lancez le voyage : le musée vous montre chaque année, l'une après l'autre.</p>
  </div>

  <fieldset class="dial">
    <legend class="sr">Année de destination</legend>
    <span class="dial__auto">
      <input class="dial__input" type="radio" name="an" id="an-stop" checked>
      <label class="dial__stopbtn" for="an-stop"><span class="dial__square" aria-hidden="true"></span>Arrêter le voyage</label>
      <input class="dial__input" type="radio" name="an" id="an-auto">
      <label class="dial__playbtn" for="an-auto"><span class="dial__play" aria-hidden="true"></span>Lancer le voyage</label>
    </span>
    <div class="dial__scroller">
      <div class="dial__track">
        <span class="dial__line" aria-hidden="true"></span>
        <span class="dial__needle" aria-hidden="true"></span>
        <?php foreach ($years as $i => $y): ?>
          <span class="dial__stop<?= $y > 2026 ? ' dial__stop--futur' : '' ?><?= $i % 2 ? ' dial__stop--bas' : '' ?>" style="--x: <?= year_pos($y) ?>%; --n: <?= $i ?>">
            <input class="dial__input" type="radio" name="an" id="an-<?= $y ?>">
            <label for="an-<?= $y ?>"><span class="dial__dot" aria-hidden="true"></span><span class="dial__year"><?= $y ?></span><span class="sr"> (<?= count($byYear[$y]) ?> œuvre<?= count($byYear[$y]) > 1 ? 's' : '' ?>)</span></label>
          </span>
        <?php endforeach ?>
      </div>
    </div>
  </fieldset>

  <div class="capsules">
    <div class="capsule capsule--intro">
      <p class="capsule__intro"><?= count($years) ?> années, <?= count($timeline) ?> œuvres, de <?= $years[0] ?> à <?= end($years) ?>.
        Choisissez une année sur le cadran, ou lancez le voyage pour les parcourir toutes.</p>
    </div>

    <?php foreach ($years as $i => $y): $works = $byYear[$y]; $future = $y > 2026; ?>
      <article class="capsule capsule--<?= $y ?><?= $future ? ' capsule--futur' : '' ?>" style="--n: <?= $i ?>" aria-label="Année <?= $y ?>">
        <span class="capsule__timer" aria-hidden="true"></span>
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
              <p class="capsule__sum"><?= e($w['summary']) ?></p>
              <p class="capsule__by"><?= e($w['inventor']) ?></p>
            </li>
          <?php endforeach ?>
        </ul>
      </article>
    <?php endforeach ?>
  </div>
</section>
