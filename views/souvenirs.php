<?php
/** @var ?array $q @var int $num @var int $total @var array $score @var int $elapsed @var int $clarity @var int $in10 @var int $in30 @var int $restored @var array $feedback */
$min = intdiv($elapsed, 60);
if ($restored > 0 && $elapsed < 90) {
    $state = 'Vos souvenirs sont nets : vous venez de les restaurer en répondant juste. Ils recommencent déjà à s\'effacer, doucement.';
} elseif ($elapsed < 90) {
    $state = 'Vous venez d\'arriver : vos souvenirs de 2046 sont encore nets. Ils vont pâlir pendant votre visite.';
} else {
    $state = 'Votre dernière restauration date de ' . $min . ' minute' . ($min > 1 ? 's' : '') . '. Depuis, les textes sur 2027 – 2046 pâlissent dans tout le musée.';
}
?>
<section class="wrap section section--quiz"<?= !empty($embedded) ? ' id="souvenirs"' : '' ?>>
  <?php if (!empty($embedded)): ?><h2 class="section__title">Souvenirs et quiz</h2><?php else: ?><h1 class="page-title">Restaurer mes souvenirs</h1><?php endif ?>
  <p class="lede">Depuis notre retour de 2046, nos souvenirs du futur s'effacent un peu plus chaque minute.
    Une bonne réponse au quiz les rend de nouveau nets : la jauge revient à 100 %, puis redescend.</p>

  <div class="memo memo--quiz">
    <div class="memo__state">
      <p class="gauge__value"><?= $clarity ?> %</p>
      <p class="gauge__label">de souvenirs encore nets</p>
      <div class="progress progress--big" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= $clarity ?>" aria-label="Netteté des souvenirs"><span style="width: <?= $clarity ?>%"></span></div>
      <p><?= e($state) ?></p>
      <?php if (isset($feedback['correct'])): ?>
        <p class="quiz__feedback quiz__feedback--<?= $feedback['correct'] ? 'correct' : 'wrong' ?>" role="status" aria-live="polite">
          <?php if ($feedback['correct']): ?>
            <strong>Bravo, bonne réponse !</strong> Les souvenirs du futur sont restaurés.
          <?php else: ?>
            <strong>Pas tout à fait.</strong> La bonne réponse était : « <?= e($feedback['answer']) ?> ».
          <?php endif ?>
        </p>
      <?php endif ?>
      <dl class="memo__forecast">
        <dt>Dans 10 minutes</dt><dd><?= $in10 ?> %</dd>
        <dt>Dans 30 minutes</dt><dd><?= $in30 ?> %</dd>
        <dt>Au plus bas</dt><dd><?= (int) round((1 - Memory::MAX) * 100) ?> %</dd>
      </dl>
      <p class="souvenir demo">Ce paragraphe est un souvenir du futur. Il pâlit au même rythme que la jauge, et redevient net quand vous répondez juste.</p>
      <p class="muted quiz__summary">Votre score : <?= (int) $score[0] ?> bonne<?= $score[0] > 1 ? 's' : '' ?> réponse<?= $score[0] > 1 ? 's' : '' ?> sur <?= (int) $score[1] ?>.
        Mémoire restaurée <?= (int) $restored ?> fois.</p>
    </div>

    <?php if ($q): ?>
      <form class="quiz" method="post" action="/#souvenirs">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="quiz">
        <input type="hidden" name="qid" value="<?= (int) $q['id'] ?>">
        <p class="quiz__num">Question <?= $num ?> sur <?= $total ?></p>
        <fieldset>
          <legend><?= e($q['question']) ?></legend>
          <?php foreach (['a', 'b', 'c'] as $k): ?>
            <label class="choice choice--card"><input type="radio" name="choix" value="<?= $k ?>" required> <?= e($q[$k]) ?></label>
          <?php endforeach ?>
        </fieldset>
        <button class="btn" type="submit">Valider ma réponse</button>
        <?php if ($q['work_slug']): ?>
          <p class="muted quiz__hint">Un indice ? Retrouvez l'œuvre dans le voyage : <a href="/?an=<?= (int) $q['work_year'] ?>#voyage">« <?= e($q['work_title']) ?> »</a>.</p>
        <?php endif ?>
      </form>
    <?php endif ?>
  </div>
</section>
