<?php /** @var array $works */ ?>
<section class="wrap section">
  <div class="admin-head">
    <h1 class="page-title">Réserves du musée</h1>
    <p>
      <a class="btn" href="/conservateur/oeuvre">Ajouter une œuvre</a>
    </p>
    <form method="post" action="/conservateur/sortie"><?= csrf_field() ?><button class="btn btn--ghost-dark" type="submit">Quitter les réserves</button></form>
  </div>
  <p class="muted">Connecté·e en tant que <?= e(Auth::user()) ?>. <?= count($works) ?> œuvres en collection.</p>

  <div class="table-wrap">
    <table class="admin-table">
      <thead><tr><th scope="col">Année</th><th scope="col">Titre</th><th scope="col">Salle</th><th scope="col">Visites</th><th scope="col"><span class="sr">Actions</span></th></tr></thead>
      <tbody>
        <?php foreach ($works as $w): ?>
          <tr>
            <td><?= (int) $w['year'] ?></td>
            <td><a href="/?an=<?= (int) $w['year'] ?>#voyage"><?= e($w['title']) ?></a></td>
            <td><?= e($w['room_name']) ?></td>
            <td><?= (int) $w['views'] ?></td>
            <td class="actions">
              <a href="<?= url('/conservateur/oeuvre', ['id' => $w['id']]) ?>">Modifier</a>
              <form method="post" action="/conservateur/supprimer">
                <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $w['id'] ?>">
                <button class="linkish" type="submit">Retirer<span class="sr"> « <?= e($w['title']) ?> »</span></button>
              </form>
            </td>
          </tr>
        <?php endforeach ?>
      </tbody>
    </table>
  </div>
</section>
