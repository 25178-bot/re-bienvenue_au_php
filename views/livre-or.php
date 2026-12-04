<?php /** @var array $entries @var array $old @var array $errors */ ?>
<section class="wrap section book"<?= !empty($embedded) ? ' id="livre-or"' : '' ?>>
  <div>
    <?php if (!empty($embedded)): ?><h2 class="section__title">Livre d'or</h2><?php else: ?><h1 class="page-title">Livre d'or</h1><?php endif ?>
    <p class="lede">Laissez une trace de votre passage. Les visiteurs de 2046 la liront peut-être.</p>

    <form class="form" id="signer" method="post" action="/#livre-or" novalidate>
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="guestbook">
      <div class="field">
        <label for="author">Votre nom ou pseudonyme</label>
        <input id="author" name="author" maxlength="60" required value="<?= e($old['author'] ?? '') ?>"<?= isset($errors['author']) ? ' aria-invalid="true" aria-describedby="err-author"' : '' ?>>
        <?php if (isset($errors['author'])): ?><p class="error" id="err-author"><?= e($errors['author']) ?></p><?php endif ?>
      </div>
      <div class="field">
        <label for="message">Votre message <span class="muted">(500 caractères au plus)</span></label>
        <textarea id="message" name="message" rows="5" maxlength="500" required<?= isset($errors['message']) ? ' aria-invalid="true" aria-describedby="err-message"' : '' ?>><?= e($old['message'] ?? '') ?></textarea>
        <?php if (isset($errors['message'])): ?><p class="error" id="err-message"><?= e($errors['message']) ?></p><?php endif ?>
      </div>
      <fieldset class="field">
        <legend>Vous écrivez depuis</legend>
        <label class="choice choice--inline"><input type="radio" name="era" value="2026"<?= ($old['era'] ?? '2026') === '2026' ? ' checked' : '' ?>> 2026</label>
        <label class="choice choice--inline"><input type="radio" name="era" value="2046"<?= ($old['era'] ?? '') === '2046' ? ' checked' : '' ?>> 2046</label>
      </fieldset>
      <button class="btn" type="submit">Signer le livre d'or</button>
    </form>
  </div>

  <div>
    <h2 class="section__title"><?= count($entries) ?> message<?= count($entries) > 1 ? 's' : '' ?></h2>
    <?php if (!$entries): ?>
      <p class="empty">Personne n'a encore signé. Soyez la première ou le premier.</p>
    <?php endif ?>
    <ul class="entries">
      <?php foreach ($entries as $en): ?>
        <li class="entry entry--<?= e($en['era']) ?>">
          <blockquote><?= nl2br(e($en['message'])) ?></blockquote>
          <p class="entry__by"><?= e($en['author']) ?>, depuis <?= e($en['era']) ?> <span class="muted">(<?= e(date_fr($en['created_at'])) ?>)</span></p>
        </li>
      <?php endforeach ?>
    </ul>
  </div>
</section>
