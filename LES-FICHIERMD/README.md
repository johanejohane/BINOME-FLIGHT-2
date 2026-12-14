# Hierarchie

Application web de gestion de produits, de commandes et d'utilisateurs, réalisée en binôme (niveau 2) avec **FlightPHP 3** et **SQLite**.

Fonctions principales : connexion et création de comptes par un administrateur (mots de passe hachés), trois rôles (`user`, `manager`, `admin`), produits et catégories, commandes avec plusieurs lignes, tri / recherche / filtres côté serveur, suppression logique et définitive, tableau de bord avec graphique, profil, design responsive.

Dépôt : https://github.com/johanejohane/BINOME-FLIGHT-2

## Ce qu'il faut installer

PHP n'a pas de compilation : il suffit d'installer l'interpréteur et ses extensions, puis de lancer le serveur intégré.

| Outil | Version | Pourquoi |
|---|---|---|
| PHP | 8.0 ou plus récent | exécuter l'application |
| Extensions PHP | `pdo_sqlite`, `sqlite3`, `mbstring`, `xml` | base de données et textes UTF-8 |
| Composer | 2.x | installer FlightPHP et Tracy (dossier `vendor/`) |

Sur Ubuntu / Debian :

```bash
sudo apt update
sudo apt install php-cli php-sqlite3 php-mbstring php-xml unzip composer
php -v          # doit afficher PHP 8.x
php -m | grep -i -E "pdo_sqlite|mbstring"
```

## Installation

Depuis la racine du projet (le dossier qui contient `composer.json`) :

```bash
# 1. Cloner le dépôt
git clone https://github.com/johanejohane/BINOME-FLIGHT-2.git
cd BINOME-FLIGHT-2

# 2. Installer les dépendances
composer install

# 3. Créer la base SQLite (schema.sql + seed.sql + 30 utilisateurs de test)
php app/init_database.php
```

Le fichier `app/database.sqlite` est créé par la commande 3. Il n'est pas dans le dépôt : pour repartir d'une base neuve, supprimez-le puis relancez la commande 3.

## Lancement

```bash
composer start
```

Cette commande lance `php -S localhost:8000 -t public`. Ouvrez ensuite http://localhost:8000 dans le navigateur.

Si le port 8000 est occupé : `php -S localhost:8080 -t public`.

Avec Docker : `docker compose up -d`, puis http://localhost:8080 (lancez `php app/init_database.php` avant).

### Mode développement

Par défaut, aucune trace technique n'est affichée (erreurs écrites dans `app/log/`). Pour voir les détails des erreurs pendant le développement :

```bash
APP_DEBUG=1 php -S localhost:8000 -t public
```

## Comptes de démonstration

Tous les comptes ont le même mot de passe : **`Demo1234!`**

| Nom d'utilisateur | Rôle | Ce que le compte permet |
|---|---|---|
| `demo_user` | user | Voir les produits, créer et modifier ses propres commandes |
| `demo_manager` | manager | Écrire les produits, voir toutes les commandes, les livrer ou les annuler, désactiver des utilisateurs |
| `demo_admin` | admin | Tout, y compris créer des comptes, promouvoir un utilisateur, le réactiver et le supprimer définitivement |
| `user1` à `user30` | user | Comptes de test (créés par `init_database.php`) |

## Base de données

| Fichier | Rôle |
|---|---|
| `app/schema.sql` | Tables `users`, `categories`, `products`, `orders`, `order_lines`, contraintes et index |
| `app/seed.sql` | 3 comptes de démonstration, 4 catégories, 12 produits, 5 commandes (un exemple par statut) |
| `app/init_database.php` | Applique le schéma, vérifie les tables, charge le jeu de données et ajoute `user1` à `user30` |
| `app/seed_large.php` | Facultatif : génère un grand jeu de données (10 000 commandes) pour tester le tri et les filtres |

Pour tester avec beaucoup de données :

```bash
cp app/database.sqlite app/database.backup.sqlite   # sauvegarde
php app/seed_large.php                              # 10 000 commandes, 2 000 produits
cp app/database.backup.sqlite app/database.sqlite   # retour à la base d'origine
```

## Règles métier à connaître

- Les prix sont stockés en centimes ; le prix unitaire est copié dans chaque ligne de commande, donc modifier un produit ne change pas les anciennes commandes.
- Le total d'une commande est recalculé à chaque changement de ses lignes.
- Statuts d'une commande : `draft` → `validated` → `delivered`, ou `cancelled`.
- Un utilisateur supprimé est d'abord **désactivé** (suppression logique, `deleted_at`). Seul l'admin peut le supprimer définitivement, et seulement s'il n'a aucune commande.
- Une catégorie qui contient des produits ne peut pas être supprimée.

## Structure du projet

```
app/
├── config/        configuration, services (base de données), routes
├── controllers/   AuthController, ProductController, OrderController, DashboardController
├── middlewares/   AuthUser (connecté ?), Role (droits), en-têtes de sécurité
├── models/        User, Category, Product, Order, OrderLine
├── utils/         Csrf, Flash, Breadcrumb, ListQuery (tri/filtres), Money, LineChart
├── views/         pages HTML (PHP)
├── schema.sql, seed.sql, init_database.php
public/            point d'entrée (index.php), CSS, JavaScript, logo
docs/              charte graphique, maquettes, scénario de démonstration
tests/             contrast.php (contrastes), test_profile_role.sh (rôle non modifiable)
```

## Tests rapides

```bash
php tests/contrast.php                 # contrastes de la charte (WCAG)
bash tests/test_profile_role.sh        # serveur lancé : le rôle ne peut pas être modifié depuis le profil
```

## Documents

- [Charte graphique](docs/charte.md)
- [Maquettes](docs/maquettes.md)
- [Scénario de démonstration](docs/scenario-demo.md)

## Problèmes fréquents

| Message | Cause | Solution |
|---|---|---|
| `Base SQLite introuvable` | la base n'est pas créée | `php app/init_database.php` |
| `vendor/autoload.php` introuvable | dépendances absentes | `composer install` |
| `could not find driver` | extension SQLite absente | `sudo apt install php-sqlite3` |
| `Address already in use` | port 8000 occupé | lancer sur un autre port (8080) |