# Cahier des charges

## Application web de gestion commerciale

**Technologies :** PHP, FlightPHP et SQLite\
**Année universitaire :** 2026--2027

## 1. Présentation du projet

L'application a pour objectif de faciliter la gestion quotidienne d'une
petite structure commerciale. Elle permettra de regrouper au même
endroit les informations sur les clients, les produits et les commandes,
tout en contrôlant l'accès aux différentes fonctionnalités selon le
profil de chaque utilisateur.

L'application sera développée avec PHP et le framework FlightPHP. Les
données seront enregistrées dans une base SQLite. Le projet dispose déjà
d'une première structure avec la connexion des utilisateurs, la gestion
des sessions et les contrôles d'accès. Le développement sera poursuivi à
partir de cette base.

## 2. Utilisateurs de l'application

L'application prévoit quatre profils :

-   **Visiteur :** peut accéder aux pages publiques, notamment à la page
    de connexion.
-   **Utilisateur :** peut consulter les informations nécessaires à son
    travail, enregistrer des clients et créer des commandes.
-   **Gestionnaire :** peut gérer les clients, les produits, les
    catégories et suivre les commandes.
-   **Administrateur :** gère les comptes utilisateurs, attribue les
    rôles et dispose des droits de gestion de l'application.

Les droits seront contrôlés côté serveur. Un utilisateur ne pourra pas
accéder à une page ou effectuer une opération qui ne correspond pas à
son rôle.

## 3. Fonctionnalités principales

### 3.1 Gestion des comptes et connexion

Chaque utilisateur autorisé pourra se connecter avec son adresse e-mail
et son mot de passe. Il pourra ensuite se déconnecter et modifier les
informations de son profil. L'administrateur pourra créer des comptes et
attribuer les rôles.

Les mots de passe seront enregistrés sous forme de hachage et ne seront
jamais conservés en clair. Les pages privées seront accessibles
uniquement après authentification.

### 3.2 Gestion des clients

L'application permettra de :

-   Ajouter un nouveau client.
-   Afficher la liste des clients.
-   Consulter les informations d'un client.
-   Modifier ses informations.
-   Désactiver ou supprimer un client après confirmation.
-   Rechercher un client à partir de son nom ou de ses coordonnées.

Les informations enregistrées comprendront notamment le nom, le
téléphone, l'adresse e-mail et l'adresse du client.

### 3.3 Gestion des catégories et des produits

Les gestionnaires pourront créer et modifier les catégories afin de
classer les produits. Chaque produit comportera un nom, une description,
un prix, une catégorie et, si nécessaire, une quantité en stock.

La liste des produits pourra être consultée, recherchée et filtrée par
catégorie ou disponibilité. Un produit déjà utilisé dans une commande ne
devra pas être supprimé d'une manière qui ferait perdre les informations
de cette commande.

### 3.4 Gestion des commandes

Un utilisateur pourra créer une commande en sélectionnant un client et
les produits concernés. Chaque commande pourra contenir plusieurs lignes
avec le produit, la quantité et le prix appliqué au moment de la
commande.

Le montant total sera calculé automatiquement à partir des lignes de
commande. Les commandes pourront être consultées et filtrées selon leur
date ou leur statut. Le gestionnaire pourra suivre leur évolution et
effectuer les opérations autorisées.

### 3.5 Tableau de bord

Une page d'accueil présentera les principales informations de
l'activité, notamment :

-   Le nombre de clients enregistrés.
-   Le nombre de produits disponibles.
-   Le nombre de commandes.
-   Le montant des commandes sur une période donnée.
-   La répartition des commandes selon leur statut.

Un graphique permettra de visualiser l'évolution des commandes ou des
montants sur une période.

### 3.6 Profil et paramètres

Chaque utilisateur connecté pourra consulter et modifier les
informations personnelles autorisées. Le changement du mot de passe
nécessitera la vérification de l'ancien mot de passe. La gestion des
rôles restera réservée à l'administrateur.

## 4. Organisation des pages

L'application comportera les pages suivantes :

  Page                Contenu
  ------------------- -------------------------------------------
  Connexion           Formulaire d'identification
  Tableau de bord     Résumé de l'activité
  Clients             Liste, recherche et filtres
  Détail client       Informations et commandes du client
  Formulaire client   Ajout ou modification
  Produits            Liste et recherche des produits
  Catégories          Gestion des catégories
  Commandes           Liste et suivi des commandes
  Nouvelle commande   Sélection du client et des produits
  Détail commande     Lignes, quantités et montant total
  Utilisateurs        Gestion des comptes et des rôles
  Mon profil          Informations personnelles et mot de passe

Chaque page disposera d'une adresse propre. Une adresse inconnue
affichera une page indiquant que la page demandée n'existe pas. Une
tentative d'accès non autorisée affichera un message adapté.

## 5. Structure de la base de données

La base SQLite sera organisée autour des tables suivantes :

  -----------------------------------------------------------------------
  Table                               Principales informations
  ----------------------------------- -----------------------------------
  `users`                             Identifiant, nom d'utilisateur,
                                      e-mail, mot de passe haché, rôle

  `customers`                         Identifiant, nom, téléphone,
                                      e-mail, adresse

  `categories`                        Identifiant, nom et description

  `products`                          Identifiant, catégorie, nom,
                                      description, prix et stock

  `orders`                            Identifiant, client, utilisateur,
                                      date, statut et montant total

  `order_lines`                       Identifiant, commande, produit,
                                      quantité et prix unitaire

  `audit_logs`                        Historique des actions importantes,
                                      si cette fonctionnalité est
                                      réalisée
  -----------------------------------------------------------------------

Un client pourra avoir plusieurs commandes. Une commande appartiendra à
un client et pourra contenir plusieurs lignes. Chaque ligne fera
référence à un produit. Une catégorie pourra regrouper plusieurs
produits.

Les identifiants seront utilisés comme clés primaires et les relations
entre les tables seront assurées par des clés étrangères. Les adresses
e-mail et les noms de catégories devront respecter les règles d'unicité
définies. Les prix et les quantités devront être validés avant leur
enregistrement.

Le prix enregistré dans une ligne de commande sera conservé afin que les
anciennes commandes gardent leur montant même si le prix du produit
change par la suite.

## 6. Sécurité et validation

Les données envoyées par les formulaires seront vérifiées côté serveur
avant leur enregistrement. Les requêtes SQL utiliseront des paramètres
préparés afin de limiter les risques d'injection SQL.

Les formulaires qui modifient les données seront protégés contre les
soumissions non autorisées. Les opérations sensibles, comme la
suppression, demanderont une confirmation.

Les erreurs affichées à l'utilisateur resteront simples et
compréhensibles. Les informations techniques ne seront pas exposées dans
les pages de l'application.

Les données liées aux commandes seront conservées. Pour les clients et
les produits déjà utilisés, la désactivation ou l'archivage sera
privilégié à la suppression définitive.

## 7. Présentation de l'interface

L'interface sera conçue pour être simple à comprendre et facile à
utiliser. Un menu permettra d'accéder rapidement aux différentes parties
de l'application. Les pages de liste utiliseront des tableaux avec des
fonctions de recherche, de tri et de pagination.

Les formulaires comporteront des libellés clairs et des indications en
cas d'erreur. Des messages informeront l'utilisateur lorsqu'une
opération a réussi ou lorsqu'un problème est survenu.

La présentation devra rester cohérente sur toutes les pages : mêmes
couleurs, mêmes styles de boutons, mêmes espacements et mêmes règles
typographiques. L'application devra également rester utilisable sur un
écran de téléphone.

## 8. Réalisation du projet

Le développement sera effectué progressivement.

**Première étape :** finaliser l'authentification et les rôles, puis
réaliser la gestion complète des clients avec les listes, les détails,
les formulaires et la suppression avec confirmation.

**Deuxième étape :** ajouter la gestion des catégories, des produits et
des commandes. Cette étape comprendra également la recherche, les
filtres, le tri, la pagination, le tableau de bord et la gestion du
profil.

**Troisième étape :** ajouter les fonctionnalités complémentaires, comme
la réinitialisation du mot de passe par e-mail, l'historique des actions
et une corbeille permettant de restaurer les éléments archivés.

## 9. Outils et technologies

-   **PHP :** langage utilisé pour développer la logique de
    l'application.
-   **FlightPHP :** framework utilisé pour gérer les routes et organiser
    les contrôleurs.
-   **SQLite :** système de base de données utilisé pour enregistrer les
    informations.
-   **Composer :** gestionnaire des dépendances PHP et de l'autoloading.
-   **HTML et CSS :** technologies utilisées pour construire et mettre
    en forme les pages.
-   **Git :** outil utilisé pour suivre les modifications et partager le
    travail entre les membres du binôme.

Ces technologies sont conservées car elles correspondent à la structure
déjà présente dans le projet.

## 10. Tests et validation

Avant la livraison, les principales fonctionnalités seront testées avec
différents profils d'utilisateurs.

Les tests porteront notamment sur la connexion, la déconnexion, les
droits d'accès, la création et la modification d'un client, la gestion
des produits, la création d'une commande et le calcul de son montant
total.

Les recherches et les filtres seront également vérifiés. Une tentative
d'accès à une fonction interdite devra être refusée. Les formulaires
devront afficher les erreurs lorsque les informations saisies sont
incorrectes.

L'application sera considérée comme prête lorsque les opérations
principales fonctionneront correctement, que les données seront
conservées dans SQLite et que les accès seront limités selon les rôles.

## 11. Livrables

À la fin du projet, les éléments suivants seront fournis :

-   Le code source de l'application dans un dépôt Git.
-   Un fichier README expliquant l'installation et le lancement du
    projet.
-   Le script de création de la base de données.
-   Un jeu de données pour effectuer les démonstrations.
-   Les maquettes des principales pages.
-   L'application fonctionnelle.
-   Une présentation du fonctionnement et une démonstration des
    principales fonctionnalités.

## 12. Éléments restant à préciser

Le contexte commercial exact, la devise utilisée, les règles de
modification d'une commande après validation et la politique définitive
de suppression des données devront être confirmés pendant la conception.
Ces décisions seront prises en fonction du fonctionnement réel de la
structure choisie.
