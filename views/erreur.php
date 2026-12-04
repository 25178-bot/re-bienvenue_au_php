<?php /** @var int $code @var string $message */ ?>
<section class="wrap section narrow error-page">
  <?php if ($code): ?><p class="error-page__code"><?= (int) $code ?></p><?php endif ?>
  <h1 class="page-title"><?= e($title) ?></h1>
  <p class="lede"><?= e($message) ?></p>
  <p><a class="btn" href="/#salles">Retourner au musée</a></p>
</section>
