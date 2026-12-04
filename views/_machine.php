<?php
/**
 * La machine à voyager : un cadran d'années (boutons radio, aucun script).
 * Choisir une année y emmène le tunnel (transition CSS de --t et --an) et ouvre
 * sa capsule. Le voyage démarre uniquement après soumission du bouton dédié :
 * les étapes sont des @keyframes calculées ici en PHP (une par année).
 * @var array $timeline
 */
$byYear = [];
foreach ($timeline as $w) $byYear[(int) $w['year']][] = $w;
ksort($byYear);
$years = array_keys($byYear);
$auto = qs('voyage') === '1';
$selectedYear = (int) qs('an');
if (!isset($byYear[$selectedYear])) $selectedYear = $years[0];
$pos = fn(int $y): string => rtrim(rtrim(number_format(($y - 2006) / 40, 4, '.', ''), '0'), '.') ?: '0';

// Le voyage automatique : S secondes par année, dont G de glissement entre deux années
$S = 2.0; $G = 0.45; $n = count($years); $T = $n * $S;
$pct = fn(float $sec): string => rtrim(rtrim(number_format($sec / $T * 100, 3, '.', ''), '0'), '.') ?: '0';
?>
<style>
<?php foreach ($years as $i => $y): $jump = ['a', 'b', 'c'][$i % 3]; ?>
body:has(#an-<?= $y ?>:checked) { --t: <?= $pos($y) ?>; --an: <?= $y ?>; --jump: warp-jump-<?= $jump ?>; --burst: warp-burst-<?= $jump ?>; }
.machine:has(#an-<?= $y ?>:checked) .capsule--<?= $y ?> { display: grid; }
<?php endforeach ?>
body:has(#an-auto:checked) { animation: tour-t <?= $T ?>s linear infinite; }
.machine:has(#an-auto:checked) .capsule:not(.capsule--intro) { display: grid; animation: tour-show <?= $T ?>s linear calc(var(--n) * <?= $S ?>s) infinite both; }
.machine:has(#an-auto:checked) .capsule__year,
.machine:has(#an-auto:checked) .capsule__work { animation: tour-pop <?= $T ?>s linear calc(var(--n) * <?= $S ?>s + var(--k, 0) * .18s) infinite both; }
.machine:has(#an-auto:checked) .dial__stop label { animation: tour-dot <?= $T ?>s linear calc(var(--n) * <?= $S ?>s) infinite both; }
.machine:has(#an-auto:checked) .capsule__timer { animation: tour-timer <?= $T ?>s linear calc(var(--n) * <?= $S ?>s) infinite both; }
body:has(#an-auto:checked) .hero .warp__ring { animation: warp-tour <?= $S ?>s cubic-bezier(.5,0,.85,.4) calc(var(--i) * .12s) infinite both; }
body:has(#an-auto:checked):has(.dial__toggle:not([open])) { animation-play-state: paused; }
body:has(#an-auto:checked):has(.dial__toggle:not([open])) .hero *,
body:has(#an-auto:checked):has(.dial__toggle:not([open])) .machine * { animation-play-state: paused; }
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

<section class="machine" id="voyage" aria-labelledby="machine-titre">
  <div class="machine__head">
    <h2 class="machine__title" id="machine-titre">Voyage dans le temps</h2>
    <p class="machine__hint">Choisissez une année ou lancez le voyage avec le bouton.</p>
  </div>

  <fieldset class="dial">
    <legend class="sr">Année de destination</legend>
    <div class="dial__auto">
      <input class="dial__input" type="radio" name="an" id="an-auto"<?= $auto ? ' checked' : '' ?>>
      <details class="dial__toggle"<?= $auto ? ' open' : '' ?>>
        <summary class="btn btn--light">
          <span class="dial__resume">Lancer le voyage</span>
          <span class="dial__toggle-stop">Arrêter le voyage</span>
        </summary>
      </details>
      <form class="dial__launch" action="/#voyage" method="get">
        <input type="hidden" name="voyage" value="1">
        <input type="hidden" name="run" value="<?= bin2hex(random_bytes(8)) ?>">
        <button class="btn btn--light" type="submit">Lancer le voyage</button>
      </form>
    </div>
    <div class="dial__scroller">
      <div class="dial__track">
        <span class="dial__line" aria-hidden="true"></span>
        <span class="dial__needle" aria-hidden="true"></span>
        <?php foreach ($years as $i => $y): ?>
          <span class="dial__stop<?= $y > 2026 ? ' dial__stop--futur' : '' ?><?= $i % 2 ? ' dial__stop--bas' : '' ?>" style="--x: <?= year_pos($y) ?>%; --n: <?= $i ?>">
            <input class="dial__input" type="radio" name="an" id="an-<?= $y ?>"<?= !$auto && $y === $selectedYear ? ' checked' : '' ?>>
            <label for="an-<?= $y ?>"><span class="dial__dot" aria-hidden="true"></span><span class="dial__year"><?= $y ?></span><span class="sr"> (<?= count($byYear[$y]) ?> œuvre<?= count($byYear[$y]) > 1 ? 's' : '' ?>)</span></label>
          </span>
        <?php endforeach ?>
      </div>
    </div>
  </fieldset>

  <div class="capsules">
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
              <a class="capsule__img frame<?= $future ? ' frame--futur' : '' ?>" href="/?an=<?= (int) $w['year'] ?>#voyage" tabindex="-1" aria-hidden="true">
                <img src="/svg/<?= e($w['slug']) ?>.svg" alt="" width="480" height="360" loading="lazy">
              </a>
              <p class="capsule__room"><?= e($w['room_name']) ?></p>
              <h3 class="capsule__name"><a href="/?an=<?= (int) $w['year'] ?>#voyage"><?= e($w['title']) ?></a></h3>
              <p class="capsule__sum"><?= e($w['summary']) ?></p>
              <p class="capsule__by"><?= e($w['inventor']) ?></p>
            </li>
          <?php endforeach ?>
        </ul>
      </article>
    <?php endforeach ?>
  </div>
</section>
