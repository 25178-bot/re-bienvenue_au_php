<?php /** @var array $prefs */
$legends = ['theme' => 'Couleurs', 'taille' => 'Taille du texte', 'police' => 'Police', 'motion' => 'Mouvements'];
?>
<section class="wrap section narrow"<?= !empty($embedded) ? ' id="accessibilite"' : '' ?>>
  <?php if (!empty($embedded)): ?><h2 class="section__title">Accessibilité</h2><?php else: ?><h1 class="page-title">Un musée ouvert à toutes et tous</h1><?php endif ?>
  <p class="lede">Réglez le musée selon vos besoins. Vos choix sont gardés dans un cookie et s'appliquent à toutes les salles,
    sans aucun script : c'est le serveur PHP qui adapte chaque page.</p>

  <form class="form prefs" method="post" action="<?= !empty($embedded) ? '/accessibilite?retour=accueil' : '/accessibilite' ?>">
    <?= csrf_field() ?>
    <?php foreach (Prefs::OPTIONS as $key => $opts): ?>
      <fieldset class="field">
        <legend><?= e($legends[$key]) ?></legend>
        <?php foreach ($opts as $val => $label): ?>
          <label class="choice choice--inline"><input type="radio" name="<?= e($key) ?>" value="<?= e($val) ?>"<?= $prefs[$key] === $val ? ' checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach ?>
      </fieldset>
    <?php endforeach ?>
    <button class="btn" type="submit">Enregistrer mes réglages</button>
  </form>

  <h2 class="section__title">Ce que le musée fait déjà pour vous</h2>
  <ul class="checks">
    <li>Toutes les pages fonctionnent au clavier, avec un lien pour aller directement au contenu.</li>
    <li>Les contrastes respectent les recommandations WCAG AA, et un thème à contraste élevé est disponible.</li>
    <li>Les images décoratives sont ignorées par les lecteurs d'écran ; les autres ont un texte alternatif.</li>
    <li>Le site fonctionne sans JavaScript, même sur un vieux téléphone ou une connexion lente.</li>
    <li>Les animations respectent le réglage « réduire les animations » de votre appareil.</li>
  </ul>
</section>
