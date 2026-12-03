# Musée 2046 — Conception (défi « Re-bienvenue au PHP »)

## Intention
Sujet national NDI 2026 n°1 : « le musée des réussites de l'Humanité (2006 → 2046) ».
Défi UFA Schuman Dugny : site **entièrement en PHP, from scratch** — pas de framework, pas de JS.

## Objectifs
- Musée virtuel ouvert à toutes et tous : salles thématiques, œuvres, visite guidée, expo éphémère, collections insolites.
- Mécanique « souvenirs qui s'effacent » (thème du sujet), calculée côté serveur.
- Accessibilité gérée côté serveur (contraste, taille, police dyslexie, sans animation).
- Démontrer la richesse de PHP : routeur, PDO/SQLite, sessions, cookies, CSRF, password_hash, génération SVG, GD-free.

## Non-objectifs / anti-objectifs
- Aucun fichier .js, aucun attribut on*, aucun framework/composer. Échec si une ligne de JS est servie.
- Pas de dépendance externe (pas de CDN). Polices système.

## Approches considérées
1. **MVC maison + SQLite (choisi)** : structuré, montre PHP « pro », base embarquée zéro config.
2. Pages PHP plates + JSON : plus simple mais peu démonstratif.
3. MVC + MySQL : plus lourd à déployer pour le jury.

## Architecture
- `public/index.php` front controller ; `src/` Router, Database, View, Csrf, Auth, Memory, Svg, Prefs.
- `data/musee.sqlite` créé + seedé au premier lancement (salles, ~24 œuvres 2006-2046, quiz, livre d'or).
- Pages : accueil, salles, salle, œuvre, visite guidée (étapes en session), recherche/filtres, expo éphémère (dépend de la date), cabinet des curiosités, quiz de restauration, livre d'or, accessibilité, à propos, conservateur (login + CRUD), 404.
- Sécurité : requêtes préparées, `htmlspecialchars` partout, jetons CSRF, limite d'envoi livre d'or, en-têtes CSP `script-src 'none'`.

## Laissé au builder
Contenu des œuvres (fictions plausibles 2026-2046 + vraies réussites 2006-2026), direction visuelle.
