# Musée 2046 — le musée des réussites de l'Humanité

> **Nuit de l'Info 2026**, sujet n°1 : « le musée des réussites de l'Humanité (2006 → 2046) »
> **Défi « Re-bienvenue au PHP »** (UFA Schuman Dugny) : site **entièrement développé en PHP, from scratch**.

Revenus d'un voyage en 2046, nous avons ouvert ce musée pour partager ce que nous y avons vu… avant que nos souvenirs ne s'effacent.

## Ce qu'on peut faire dans le musée

Le musée se parcourt depuis **une seule page publique** : les salles, le voyage dans le temps, le quiz, le guide et le livre d'or sont réunis sur l'accueil. Les anciennes pages publiques séparées et les fiches détaillées de salles et d'œuvres ne sont plus accessibles. Seuls l'accueil et l'espace conservateur restent des pages HTML; les illustrations SVG sont des ressources internes. Le bandeau indique l'avancement des questions traitées; une bonne réponse restaure les souvenirs du futur dans tout le musée. Le site utilise le thème sombre par défaut. Le voyage reste à l'année sélectionnée jusqu'au clic sur **Lancer le voyage** ; il peut être arrêté puis repris au même endroit.

| Espace | Ce qu'il fait |
|---|---|
| **Accueil** | Une frise 2006 → 2046 qui place chaque œuvre à sa date, avec le repère « vous êtes ici ». |
| **6 salles thématiques** | Soigner, Réparer, Explorer, Comprendre, Partager, Bricoler. 33 œuvres. |
| **Voyage dans le temps** | Toutes les œuvres sont regroupées par année, de 2006 à 2046, dans la page d'accueil. |
| **Souvenirs qui s'effacent** | Plus la visite dure, plus les textes 2027-2046 pâlissent. Un quiz les restaure. |
| **Guide** | Une question en langage naturel propose un parcours d'œuvres, directement sur l'accueil. |
| **Livre d'or** | Signature « depuis 2026 » ou « depuis 2046 », avec validation et anti-flood. |
| **Espace conservateur** | Connexion, puis ajout, modification et retrait des œuvres. |

Les œuvres de **2006 à 2026 sont réelles** (CRISPR, ondes gravitationnelles, ARN messager, Ingenuity…). Celles de **2027 à 2046 sont des « souvenirs du futur »**, une fiction signalée comme telle dans le site.

## 100 % PHP : les preuves

- **0 fichier `.js`, 0 balise `<script>`, 0 attribut `on*`.** C'est vérifié par les tests.
- **En-tête `Content-Security-Policy: script-src 'none'`** : même si un script était injecté, le navigateur refuserait de l'exécuter.
- **Aucun framework, aucun Composer, aucun CDN.** Le routeur, l'autoloader, les vues, les tests et le générateur SVG sont écrits à la main.
- **Menu mobile sans JS** grâce à `<details>/<summary>`. Les préférences passent par un cookie et la progression par une session PHP.

## Lancer le site

Prérequis : PHP ≥ 8.1 avec l'extension `pdo_sqlite` (dans `php.ini` : `extension=pdo_sqlite`).

**Le plus simple (Windows) :** ce script recharge le PATH, vérifie PHP, lance les tests puis ouvre le serveur.

```powershell
.\lancer.ps1
```

**Mode PHP simple (sans Apache ni configuration de réécriture)** — depuis la racine :

```powershell
php -S localhost:8046 index.php
```

Cette commande utilise [index.php](index.php) comme routeur du serveur PHP intégré.
Il sert les fichiers statiques depuis `public/assets/` puis délègue toutes les routes dynamiques à
[public/index.php](public/index.php), sans modification du JavaScript ou du HTML côté navigateur.

> Si PowerShell répond « php n'est pas reconnu » juste après l'installation de PHP, c'est que le terminal était ouvert avant :
> fermez-le et rouvrez-le, ou utilisez `.\lancer.ps1`, qui recharge le PATH tout seul.

**À la main :**

```powershell
php -S localhost:8046 -t public public/index.php
```

Ouvrez ensuite http://localhost:8046. La base SQLite `data/musee.sqlite` se crée et se remplit toute seule au premier affichage. Pour repartir de zéro, il suffit de supprimer ce fichier.

**Compte conservateur de démonstration :** identifiant `conservateur`, mot de passe `Nuit2046!`

**Déploiement Apache :** pointez le DocumentRoot sur `public/`. Le fichier `.htaccess` redirige tout vers `index.php`. Le dossier `data/` doit être accessible en écriture.

## Tests

```powershell
php tests/run.php
```

Le mini-lanceur de tests est écrit en PHP, sans PHPUnit. Il vérifie le routeur, le CSRF, la courbe d'oubli, le SVG déterministe, le contenu de l'accueil, l'inaccessibilité des anciennes pages publiques séparées, l'injection HTML, les limites de formulaire, l'authentification, le CRUD et les entrées hostiles.

## Architecture

```
public/
  index.php        contrôleur frontal : session, en-têtes de sécurité, envoi de la réponse
  .htaccess        réécriture d'URL pour Apache
  assets/          style.css (thèmes, frise, salles) + favicon.svg
src/
  bootstrap.php    constantes + autoloader maison
  App.php          route la requête ; exceptions → 302 / 403 / 404
  Router.php       routeur avec prise en charge de chemins paramétrés
  routes.php       accueil, ressources SVG et espace conservateur
  Database.php     PDO SQLite, requêtes préparées, création + seed automatiques
  schema.sql       tables rooms, works, quiz, guestbook, curators
  seed.php         6 salles, 33 œuvres, 12 questions, livre d'or, conservateur
  Memory.php       oubli = 0,85 × (1 − e^(−t/900)), calculé depuis la session
  Svg.php          illustrations génératives déterministes par salle
  Csrf.php, Auth.php, Prefs.php, helpers.php (e(), view(), page(), slugify()…)
views/             gabarits PHP actifs pour l'accueil et l'espace conservateur
tests/run.php      tests
```

## Sécurité

- Requêtes préparées partout, avec `LIKE` échappé (`%`, `_`).
- Toute sortie passe par `htmlspecialchars` via `e()`.
- Jeton CSRF sur chaque POST, comparé avec `hash_equals`.
- Mots de passe `password_hash` / `password_verify`, avec `session_regenerate_id` à la connexion.
- Cookies `HttpOnly` et `SameSite=Lax`. En-têtes CSP, `nosniff` et `Referrer-Policy`.
- Validation serveur de tous les champs (années 2006-2046, longueurs, listes fermées).

## Le guide du musée (IA)

Section « Guide » sur la page d'accueil : le visiteur pose une question avec ses mots, le guide propose un parcours de 5 œuvres maximum, rangées par année.

- **Guide local (toujours actif)** : `src/Guide.php`, écrit à la main en PHP pur. Il découpe la question en mots, retire les accents, les mots vides et les pluriels, reconnaît les thèmes, les époques (« futur », « histoire ») et les années, puis note chaque œuvre (TF-IDF simplifié). Il fonctionne sans Internet.
- **Claude en option** : `src/Claude.php` appelle l'API Anthropic (modèle `claude-opus-5-5`) avec les flux HTTPS natifs de PHP, sans SDK, sans Composer et sans extension curl. Claude raconte le parcours déjà choisi par le guide, sans pouvoir en changer les œuvres. Limite : 8 appels par visiteur, réponses mises en cache dans la session. Si la clé manque, si l'API ne répond pas ou si elle refuse, le guide local répond.

Pour activer Claude, donnez une clé avant de lancer le serveur :

```powershell
$env:CLAUDE_API_KEY = "votre-cle"; .\lancer.ps1
```

Autre solution : créez `config/ia.local.php` (ignoré par git) contenant `<?php return ['key' => 'votre-cle'];`.
