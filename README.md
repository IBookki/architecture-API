# Mini Symfony e‑commerce API

Ceci est un petit projet Symfony (API) avec un front statique minimal pour démontrer un mini e‑commerce.

Structure principale

- `api/` : projet Symfony minimal (squelette) contenant l'API et le front statique.
  - `api/public/` : fichiers publics (front `store.html`, `app.js`, `styles.css`).
  - `api/src/Controller` : contrôleurs pour l'API (produits, panier, commandes, etc.).
  - `api/var/` : stockage JSON utilisé par défaut (`products.json`, `cart.json`, `orders.json`, `books.json`).

But / fonctionnalités

- Catalogue de produits (JSON) — liste, recherche, affichage produit.
- Panier (JSON) — ajouter, supprimer, vider, checkout (création d'une commande JSON).
- Front statique minimal accessible sur `/store.html`.

Prérequis

- PHP >= 8.2 installé
- Composer (optionnel pour installer dépendances si vous voulez étendre le projet)
- (Optionnel) Symfony CLI si vous préférez l'utiliser pour le serveur local

Démarrer le serveur
Deux options — PowerShell :

- Option A — avec Symfony CLI (recommandé si installé) :

```
cd "C:\Users\jublo\OneDrive\Bureau\architecture-API\api"
symfony server:start --port=8000 --no-tls -d
```

Arrêter : `symfony server:stop`

- Option B — serveur PHP intégré (fonctionne sans Symfony CLI) :

```
cd "C:\Users\jublo\OneDrive\Bureau\architecture-API\api"
php -S 127.0.0.1:8000 -t public
```

Pour lancer en arrière-plan depuis PowerShell (nouvelle fenêtre) :

```
Start-Process php -ArgumentList '-S','127.0.0.1:8000','-t','public'
```

URLs utiles

- Front statique (navigateur) : `http://127.0.0.1:8000/` (redirection vers `/store.html`)
- Front : `http://127.0.0.1:8000/store.html`
- API Produits : `GET  /api/products`
- API Panier : `GET /api/cart`, `POST /api/cart` (ajout), `DELETE /api/cart/{productId}`
- Checkout : `POST /api/cart/checkout`
- Commandes : `GET /api/cart/orders`

Exemples de requêtes (PowerShell)

```
# Lister les produits
Invoke-RestMethod 'http://127.0.0.1:8000/api/products' | ConvertTo-Json -Depth 5

# Ajouter au panier (productId et quantity)
Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/cart' -Method POST -Body (ConvertTo-Json @{ productId=1; quantity=2 }) -ContentType 'application/json' | ConvertTo-Json -Depth 5

# Voir le panier
Invoke-RestMethod 'http://127.0.0.1:8000/api/cart' | ConvertTo-Json -Depth 5

# Checkout
Invoke-RestMethod -Uri 'http://127.0.0.1:8000/api/cart/checkout' -Method POST | ConvertTo-Json -Depth 5

# Voir les commandes
Invoke-RestMethod 'http://127.0.0.1:8000/api/cart/orders' | ConvertTo-Json -Depth 5
```

Nettoyer le dépôt Git (ignorer `vendor/` et fichiers générés)
Si `vendor/` ou d'autres fichiers ont déjà été commités, vous pouvez les retirer du suivi Git sans supprimer les fichiers locaux :

```
cd "C:\Users\jublo\OneDrive\Bureau\architecture-API"
# désindexer vendor/ et var/ (ne supprime pas localement)
git rm -r --cached vendor
git rm -r --cached api/vendor
git rm -r --cached var
git rm -r --cached api/var

# committer la mise à jour du .gitignore
git add .gitignore
git commit -m "Ignore vendor, var and env files"
git push
```

Remarques et évolutions possibles

- Passer le stockage JSON à une vraie base SQLite + Doctrine (je peux convertir les entités et ajouter migrations).
- Ajouter validation, gestion des stocks, authentification (API token ou JWT) et admin UI.
- Ajouter OpenAPI/Swagger et CORS si vous appelez l'API depuis un front séparé.

Fichier(s) principaux à modifier pour étendre le projet

- `api/src/Controller/ProductController.php`
- `api/src/Controller/CartController.php`
- `api/public/store.html`, `api/public/app.js`, `api/public/styles.css`

Si vous voulez que je :

- transforme le stockage JSON en SQLite/Doctrine — dites "Faire la migration vers SQLite".
- ajoute une interface admin ou authentification — dites quelle option vous préférez.

---

Fait par l'assistant — fichier ajouté dans `README.md` à la racine du repo.
