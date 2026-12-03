<?php /** @var int $files */ ?>
<section class="wrap section narrow prose">
  <h1 class="page-title">À propos du musée</h1>
  <p class="lede">En tapant n'importe quoi dans le prompt d'une obscure IA, nous nous sommes retrouvés en 2046.
    Revenus à quelques minutes de la 20<sup>e</sup> Nuit de l'Info, nous avons ouvert ce musée pour partager ce que nous avons vu,
    avant que nos souvenirs ne s'effacent.</p>

  <h2>Vrai ou souvenir du futur ?</h2>
  <p>Les œuvres datées de 2006 à 2026 sont de vraies réussites, avec leurs vraies équipes.
    Celles de 2027 à 2046 sont de la fiction : elles sont marquées « Souvenir du futur » et s'effacent pendant votre visite.</p>

  <h2>Les coulisses : un site 100 % PHP</h2>
  <p>Ce musée relève le défi « Re-bienvenue au PHP » : il est écrit entièrement en PHP, from scratch, sans framework,
    sans bibliothèque externe et sans une seule ligne de JavaScript. Son en-tête de sécurité interdit d'ailleurs à tout script de s'exécuter.</p>
  <table class="specs">
    <caption>Ce que fait PHP, et comment</caption>
    <tbody>
      <tr><th scope="row">Routage</th><td>Un contrôleur frontal unique et un routeur maison à expressions régulières.</td></tr>
      <tr><th scope="row">Données</th><td>SQLite via PDO, requêtes préparées. La base se crée et se remplit seule au premier lancement.</td></tr>
      <tr><th scope="row">Images</th><td>Chaque œuvre reçoit une illustration SVG générée par PHP, toujours la même pour une même œuvre.</td></tr>
      <tr><th scope="row">Mémoire qui s'efface</th><td>La session PHP retient l'heure d'arrivée ; une courbe exponentielle calcule à chaque page l'oubli appliqué aux textes.</td></tr>
      <tr><th scope="row">Visite guidée</th><td>La progression est gardée en session, et la guide adapte son commentaire à l'écart entre deux dates.</td></tr>
      <tr><th scope="row">Exposition éphémère</th><td>Choisie à partir de la date du serveur, avec un compte à rebours calculé à chaque affichage.</td></tr>
      <tr><th scope="row">Accessibilité</th><td>Préférences gardées dans un cookie et appliquées côté serveur.</td></tr>
      <tr><th scope="row">Sécurité</th><td>Jetons CSRF, échappement systématique, mots de passe hachés, limite d'envoi, en-tête CSP sans script.</td></tr>
      <tr><th scope="row">Menu mobile</th><td>Un élément HTML <code>&lt;details&gt;</code> : il s'ouvre sans JavaScript.</td></tr>
      <tr><th scope="row">Tests</th><td>Un mini-lanceur de tests écrit en PHP : <code>php tests/run.php</code>.</td></tr>
    </tbody>
  </table>
  <p class="muted">Cette page a été produite par PHP <?= PHP_VERSION ?> à partir de <?= $files ?> fichiers PHP.</p>
</section>
