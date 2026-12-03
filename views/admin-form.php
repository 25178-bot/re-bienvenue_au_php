<?php /** @var array $w @var array $rooms @var array $errors */
$err = fn(string $k) => isset($errors[$k]) ? '<p class="error" id="err-' . $k . '">' . e($errors[$k]) . '</p>' : '';
$inv = fn(string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="err-' . $k . '"' : '';
?>
<section class="wrap section narrow">
  <p class="crumbs"><a href="/conservateur">Réserves</a> / <?= e($title) ?></p>
  <h1 class="page-title"><?= e($title) ?></h1>
  <?php if ($errors): ?><p class="flash flash--erreur" role="alert">L'œuvre n'est pas enregistrée : corrigez les champs signalés.</p><?php endif ?>

  <form class="form" method="post" action="/conservateur/oeuvre">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= e((string) ($w['id'] ?? '')) ?>">
    <div class="field"><label for="title">Titre</label>
      <input id="title" name="title" maxlength="120" required value="<?= e($w['title'] ?? '') ?>"<?= $inv('title') ?>><?= $err('title') ?></div>
    <div class="row">
      <div class="field"><label for="year">Année (2006 – 2046)</label>
        <input id="year" name="year" type="number" min="2006" max="2046" required value="<?= e((string) ($w['year'] ?? '')) ?>"<?= $inv('year') ?>><?= $err('year') ?></div>
      <div class="field"><label for="room_id">Salle</label>
        <select id="room_id" name="room_id"<?= $inv('room_id') ?>>
          <?php foreach ($rooms as $r): ?>
            <option value="<?= (int) $r['id'] ?>"<?= (int) ($w['room_id'] ?? 0) === (int) $r['id'] ? ' selected' : '' ?>><?= e($r['name']) ?></option>
          <?php endforeach ?>
        </select><?= $err('room_id') ?></div>
      <div class="field"><label for="kind">Type</label>
        <select id="kind" name="kind"<?= $inv('kind') ?>>
          <?php foreach (['invention', 'découverte', 'aventure'] as $k): ?>
            <option value="<?= e($k) ?>"<?= ($w['kind'] ?? '') === $k ? ' selected' : '' ?>><?= e(ucfirst($k)) ?></option>
          <?php endforeach ?>
        </select><?= $err('kind') ?></div>
    </div>
    <div class="field"><label for="inventor">Par qui ?</label>
      <input id="inventor" name="inventor" maxlength="160" required value="<?= e($w['inventor'] ?? '') ?>"<?= $inv('inventor') ?>><?= $err('inventor') ?></div>
    <div class="field"><label for="summary">Résumé en une phrase</label>
      <input id="summary" name="summary" maxlength="240" required value="<?= e($w['summary'] ?? '') ?>"<?= $inv('summary') ?>><?= $err('summary') ?></div>
    <div class="field"><label for="story">Histoire</label>
      <textarea id="story" name="story" rows="7" maxlength="3000" required<?= $inv('story') ?>><?= e($w['story'] ?? '') ?></textarea><?= $err('story') ?></div>
    <label class="choice"><input type="checkbox" name="curio" value="1"<?= !empty($w['curio']) ? ' checked' : '' ?>> Exposer aussi dans le cabinet des curiosités</label>
    <p><button class="btn" type="submit"><?= empty($w['id']) ? 'Ajouter l\'œuvre' : 'Enregistrer les modifications' ?></button>
      <a href="/conservateur">Annuler</a></p>
  </form>
</section>
