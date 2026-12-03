<section class="wrap section narrow">
  <h1 class="page-title">Espace conservateur</h1>
  <p class="lede">Les conservateurs ajoutent, modifient et retirent les œuvres des collections.</p>
  <form class="form" method="post" action="/conservateur">
    <?= csrf_field() ?>
    <div class="field">
      <label for="login">Identifiant</label>
      <input id="login" name="login" autocomplete="username" required>
    </div>
    <div class="field">
      <label for="password">Mot de passe</label>
      <input id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn" type="submit">Entrer dans les réserves</button>
  </form>
  <p class="muted">Compte de démonstration pour le jury : voir le fichier README.</p>
</section>
