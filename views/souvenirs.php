<?php /** @var ?array $q @var int $num @var int $total */ ?>
<section class="wrap section"<?= !empty($embedded) ? ' id="souvenirs"' : '' ?>>
  <?php if (!empty($embedded)): ?><h2 class="section__title">Souvenirs et quiz</h2><?php else: ?><h1 class="page-title">Restaurer mes souvenirs</h1><?php endif ?>
  <p class="lede">Répondez aux questions pour faire progresser le quiz et restaurer les souvenirs du futur dans tout le musée.</p>

  <div class="memo memo--quiz-only">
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
