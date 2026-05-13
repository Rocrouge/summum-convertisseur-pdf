# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Commandes de développement

**Lancer le serveur local** (nécessite PHP — installer via `brew install php` si absent) :
```bash
php -S localhost:8080 -t .
```
Accès : http://localhost:8080 → page de login → mot de passe dans `config.php`

## Architecture

Application web PHP/HTML/JS mono-répertoire, sans framework ni dépendances npm.

```
index.php     → Page de login (session PHP)
app.php       → Application protégée (vérif session en tête de fichier)
logout.php    → Destruction session + redirect
config.php    → Mot de passe + version (protégé par .htaccess)
.htaccess     → Désactive listing, protège config.php, redirect HTTPS (commenté)
```

### Flux d'authentification
PHP session classique : `index.php` valide le mot de passe contre `APP_PASSWORD` (défini dans `config.php`), pose `$_SESSION['summum_auth'] = true`, puis redirige vers `app.php`. Toute page protégée commence par vérifier cette session.

### Conversion PDF → JPEG (entièrement côté client)
Le PDF ne quitte jamais le navigateur — aucun upload serveur. Pipeline dans `app.php` :
1. **pdfjs-dist 3.11.174** (CDN jsdelivr) rend chaque page sur un `<canvas>` à 150 DPI (`scale = 150/72`)
2. Fond blanc appliqué avant le rendu (pour PDFs transparents)
3. `canvas.toBlob('image/jpeg', 0.85)` → Blob JPEG 85% qualité
4. **JSZip 3.10.1** (CDN cdnjs) bundle tous les Blobs → ZIP téléchargé avec `compression level 1` (JPEG déjà compressé)

### Gestion d'état (JS pur, sans framework)
Trois états exclusifs contrôlés par `setState(s)` qui affiche/masque les `div#state-idle`, `div#state-converting`, `div#state-done`. Les Blob URLs sont révoquées via `URL.revokeObjectURL()` au reset pour libérer la mémoire.

### Design system SUMMUM
Toutes les couleurs et espacements passent par des CSS custom properties dans `:root` au début de `<style>` dans chaque fichier :
- `--c-accent: #E8571A` (orange SUMMUM) — CTAs, focus, accents
- `--c-primary: #2C2C2C` — texte principal
- Police : **Raleway** (Google Fonts, weights 300/400/500/600)

## Déploiement cible
Hébergement partagé **Hostinger Premium** → sous-domaine `tools.summumimmo.com`.  
Uploader les 6 fichiers dans `public_html/tools/` via hPanel.  
Activer SSL Hostinger puis décommenter les lignes HTTPS dans `.htaccess`.

## Contraintes techniques
- Pas de Python, Node.js, ni build step — hébergement partagé PHP uniquement
- La conversion se fait dans le navigateur pour éviter les limites de timeout et d'upload serveur
- `config.php` est inaccessible directement (règle `.htaccess`) — ne jamais y mettre autre chose que des constantes de config
