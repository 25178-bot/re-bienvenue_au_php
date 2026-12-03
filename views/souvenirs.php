<?php /** @var ?array $q @var int $clarity @var int $restored @var array $score */ ?>
<section class="wrap section narrow">
  <h1 class="page-title">Restaurer mes souvenirs</h1>
  <p class="lede">Depuis notre retour de 2046, nos souvenirs du futur s'effacent un peu plus chaque minute.
    Dans tout le musée, les textes sur 2027 – 2046 pâlissent. Chaque bonne réponse les rend de nouveau nets.</p>

  <div class="gauge">
    <p class="gauge__value"><?= $clarity ?> %</p>
    <p class="gauge__label">de souvenirs encore nets</p>
    <div class="progress progress--big"><span style="width: <?= $clarity ?>%"></span></div>
    <p class="muted">Score : <?= (int) $score[0] ?> bonne<?= $score[0] > 1 ? 's' : '' ?> réponse<?= $score[0] > 1 ? 's' : '' ?> sur <?= (int) $score[1] ?>. Mémoire restaurée <?= (int) $restored ?> fois.</p>
  </div>

  <p class="souvenir demo">Ce paragraphe est un souvenir du futur. Regardez-le pâlir pendant votre visite, puis revenir quand vous répondez juste.</p>

  <?php if ($q): ?>
    <form class="quiz" method="post" action="/souvenirs">
      <?= csrf_field() ?>
      <input type="hidden" name="qid" value="<?= (int) $q['id'] ?>">
      <fieldset>
        <legend><?= e($q['question']) ?></legend>
        <?php foreach (['a', 'b', 'c'] as $k): ?>
          <label class="choice"><input type="radio" name="choix" value="<?= $k ?>" required> <?= e($q[$k]) ?></label>
        <?php endforeach ?>
      </fieldset>
      <button class="btn" type="submit">Valider ma réponse</button>
      <?php if ($q['work_slug']): ?>
        <p class="muted">Un indice ? Revoyez l'œuvre <a href="/oeuvre/<?= e($q['work_slug']) ?>">« <?= e($q['work_title']) ?> »</a>.</p>
      <?php endif ?>
    </form>
  <?php endif ?>
</section>
