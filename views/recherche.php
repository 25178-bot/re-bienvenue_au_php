<?php /** @var string $q @var string $salle @var string $epoque @var string $type @var array $rooms @var array $results @var bool $searched */ ?>
<section class="wrap section"<?= !empty($embedded) ? ' id="recherche"' : '' ?>>
  <?php if (!empty($embedded)): ?><h2 class="section__title">Recherche</h2><?php else: ?><h1 class="page-title">Chercher dans les collections</h1><?php endif ?>

  <form class="filters" action="<?= !empty($embedded) ? '/#recherche' : '/recherche' ?>" method="get">
    <div class="field field--wide">
      <label for="q">Mot-clé</label>
      <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Mars, ADN, Einstein…" maxlength="80">
    </div>
    <div class="field">
      <label for="salle">Salle</label>
      <select id="salle" name="salle">
        <option value="">Toutes les salles</option>
        <?php foreach ($rooms as $r): ?>
          <option value="<?= e($r['slug']) ?>"<?= $salle === $r['slug'] ? ' selected' : '' ?>><?= e($r['name']) ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <div class="field">
      <label for="epoque">Époque</label>
      <select id="epoque" name="epoque">
        <option value="">2006 – 2046</option>
        <option value="passe"<?= $epoque === 'passe' ? ' selected' : '' ?>>Histoire (2006 – 2026)</option>
        <option value="futur"<?= $epoque === 'futur' ? ' selected' : '' ?>>Souvenirs du futur (2027 – 2046)</option>
      </select>
    </div>
    <div class="field">
      <label for="type">Type</label>
      <select id="type" name="type">
        <option value="">Tous</option>
        <?php foreach (['invention' => 'Inventions', 'découverte' => 'Découvertes', 'aventure' => 'Aventures'] as $k => $l): ?>
          <option value="<?= e($k) ?>"<?= $type === $k ? ' selected' : '' ?>><?= $l ?></option>
        <?php endforeach ?>
      </select>
    </div>
    <button class="btn" type="submit">Chercher</button>
  </form>

  <?php if ($searched): ?>
    <p class="count" role="status"><?= count($results) ?> œuvre<?= count($results) > 1 ? 's' : '' ?> trouvée<?= count($results) > 1 ? 's' : '' ?><?= $q !== '' ? ' pour « ' . e($q) . ' »' : '' ?>.</p>
  <?php endif ?>

  <?php if (!$results): ?>
    <p class="empty">Aucune œuvre ne correspond. Essayez un mot plus court, ou retirez un filtre.</p>
  <?php else: ?>
    <div class="grid"><?php foreach ($results as $w) echo view('_cartel', ['w' => $w, 'showRoom' => true]); ?></div>
  <?php endif ?>
</section>
