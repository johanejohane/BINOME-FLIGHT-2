# Charte graphique : Hierarchie

Charte d'une page. Elle s'applique à toutes les pages de l'application (feuilles `public/css/style.css` et `public/css/feedback.css`).

## Logo

![Logo](../public/img/logo.svg)

Fichier : `public/img/logo.svg`. Trois barres empilées sur un carré bleu : elles représentent la hiérarchie (le nom du projet). La barre du haut est en ambre (couleur d'accent). Le logo est affiché à gauche du nom « Hierarchie » dans la barre du haut de chaque page.

## Couleurs

| Rôle | Couleur | Utilisation | Contraste mesuré |
|---|---|---|---|
| Principale | `#1d4ed8` (bleu) | Liens, bouton principal, logo | 6,70:1 sur blanc |
| Principale (survol) | `#1e3a8a` | Survol des liens et du bouton principal | 10,36:1 sur blanc |
| Accent | `#f59e0b` (ambre) | Liseré sous la barre du haut, colonne triée, anneau de focus | 8,31:1 sur la barre `#0f172a` |
| Danger | `#b91c1c` (rouge) | Suppression et annulation | 6,47:1 avec du texte blanc |
| Texte | `#172033` | Texte courant | 16,27:1 sur blanc |
| Texte secondaire | `#475569` | Paragraphes, aide, fil d'Ariane | 7,58:1 sur blanc |
| Fond de page | `#f1f5f9` | Arrière-plan, en-têtes de tableau | 14,85:1 avec le texte |
| Barre du haut | `#0f172a` | Bandeau du logo | 17,85:1 avec le texte blanc |

Les contrastes sont calculés avec la formule WCAG 2.1 par `php tests/contrast.php`. Le plus faible est 4,76:1 (bordure de champ et texte désactivé), au-dessus du seuil AA de 4,5:1 pour le texte et de 3:1 pour les éléments d'interface.

## Typographie

Police du système (Inter si elle est installée, sinon la police de l'appareil). Titre de page : `h1` de 1,6 à 2,1 rem, gras. Texte : 1 rem, interligne 1,5. En-têtes de tableau : petites capitales grises.

## Composants

**Boutons (3 niveaux au maximum)**

| Niveau | Aspect | Utilisation |
|---|---|---|
| 1. Principal | Fond bleu, texte blanc | Action principale d'un formulaire (Se connecter, Créer, Valider) |
| 2. Secondaire | Contour bleu, fond blanc | Actions dans un tableau, bouton Filtrer, Mettre à jour |
| 3. Danger | Fond rouge (ou contour rouge dans un tableau) | Supprimer, retirer, annuler une commande |

Le niveau est choisi par le CSS selon l'action du formulaire (`/delete`, `/cancel`) et l'endroit où se trouve le bouton : aucune classe à ajouter dans les vues.

**Champs** : texte, e-mail, date, liste déroulante et zone de texte ont la même hauteur, la même bordure grise et le même arrondi. Un champ en erreur a une bordure rouge épaisse ET un message écrit « Erreur : … » juste en dessous.

**Tableaux** : en-tête grisé en petites capitales, lignes alternées, survol bleu pâle, colonne triée soulignée en ambre. Sur téléphone, le tableau défile dans son cadre.

**Messages** : cadre épais avec une icône et un mot (« Succès » ✔ ou « Erreur » ✖). La couleur n'est jamais le seul signal.

## Ton des messages

- Phrases courtes, à la forme active, en français, avec « vous ».
- Dire ce qui s'est passé, puis quoi faire : « Aucune commande pour le moment. Cliquez sur « Créer une commande » pour commencer. »
- Jamais de terme technique ni de trace d'erreur affichée à l'utilisateur.
- Pas de reproche : « Le mot de passe actuel est incorrect. » plutôt que « Vous avez mal saisi… ».

## Affichage sur téléphone

- Largeur minimale prise en charge : 320 px, sans défilement horizontal de la page.
- Cartes et formulaires en une colonne, boutons de formulaire pleine largeur, hauteur minimale de 44 px (facile à toucher).
- Les listes de filtres passent en une colonne.