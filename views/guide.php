<?php /** @var string $q @var array $picks @var string $answer @var string $source @var bool $iaOn */
$examples = ['Les progrès de la santé', 'Tout sur Mars', 'L\'énergie de demain', 'Que s\'est-il passé en 2015 ?', 'Des objets insolites'];
?>
<section class="wrap section"<?= !empty($embedded) ? ' id="guide"' : '' ?>>
  <?php if (!empty($embedded)): ?><h2 class="section__title">Guide</h2><?php else: ?><h1 class="page-title">Demander au guide</h1><?php endif ?>
  <p class="lede">Dites ce qui vous intéresse, avec vos mots. Le guide choisit les œuvres et vous propose un parcours dans l'ordre des années.</p>

  <form class="ask" action="/#guide" method="get">
    <label for="guide-q">Votre question</label>
    <div class="ask__row">
      <input id="guide-q" name="guide" type="search" value="<?= e($q) ?>" maxlength="200" placeholder="Par exemple : je voudrais voir des inventions pour la santé" required>
      <button class="btn" type="submit">Demander</button>
    </div>
    <p class="ask__try">Essayez :
      <?php foreach ($examples as $ex): ?>
        <a href="/?guide=<?= e(urlencode($ex)) ?>#guide"><?= e($ex) ?></a>
      <?php endforeach ?>
    </p>
  </form>

  <?php if ($q !== ''): ?>
    <div class="guide-say" role="status">
      <p class="guide-say__who"><?= $source === 'claude' ? 'Guide augmenté par Claude' : 'Guide local' ?></p>
      <p class="guide-say__text"><?= nl2br(e($answer)) ?></p>
    </div>

    <?php if ($picks): ?>
      <h2 class="guide-route__title">Votre parcours</h2>
      <ol class="guide-route">
        <?php foreach ($picks as $p): $w = $p['work']; $future = (int) $w['year'] > 2026; ?>
          <li class="guide-step<?= $future ? ' guide-step--futur' : '' ?>">
            <a class="guide-step__img frame<?= $future ? ' frame--futur' : '' ?>" href="/?an=<?= (int) $w['year'] ?>#voyage" tabindex="-1" aria-hidden="true">
              <img src="/svg/<?= e($w['slug']) ?>.svg" alt="" width="480" height="360" loading="lazy">
            </a>
            <div>
              <p class="guide-step__year"><strong><?= (int) $w['year'] ?></strong>, en <?= e($w['room_name']) ?></p>
              <h3 class="guide-step__title"><a href="/?an=<?= (int) $w['year'] ?>#voyage"><?= e($w['title']) ?></a></h3>
              <p class="<?= $future ? 'souvenir' : '' ?>"><?= e($w['summary']) ?></p>
              <p class="guide-step__why"><?= e($p['why']) ?>.</p>
            </div>
          </li>
        <?php endforeach ?>
      </ol>
    <?php endif ?>
  <?php endif ?>

  <details class="guide-how">
    <summary>Comment fonctionne le guide ?</summary>
    <p>Le guide est une petite intelligence écrite à la main en PHP, sans bibliothèque. Il découpe votre question en mots,
      retire les accents et les mots vides, reconnaît les thèmes, les époques et les années, puis note chaque œuvre
      (un titre compte plus qu'une anecdote, un mot rare plus qu'un mot courant). Les cinq meilleures forment votre parcours.</p>
    <p><?= $iaOn
      ? 'Ici, Claude (Anthropic) est branché : il raconte le parcours choisi par le guide, sans pouvoir en changer les œuvres. S\'il ne répond pas, le guide local prend le relais.'
      : 'Le guide peut aussi demander à Claude (Anthropic) de raconter le parcours : il suffit de fournir une clé d\'API au serveur. Sans clé, tout fonctionne hors ligne.' ?></p>
  </details>
</section>
