# Suivi — TP Webservices REST avec versions

**Binôme** : ETU 004014 ET ETU 4162
**Classe / promotion** : P18
**Dépôt Git** : https://github.com/johanejohane/BINOME-FLIGHT-2

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire |fait | 5|
| 1 | Isoler le modèle | fait |15|hash f5d16d8|
| 2 | Première route API v1 | fait |20 |hash 1630f08|
| 3 | Codes HTTP et erreurs JSON | fait |15| hash f39e372|
| 4 | POST, PUT, DELETE | fait | 30|hash 658527e |
| 5 | Validation et format d'erreur v1 | fait |30 |hash 3702c0d|
| 6 | Pourquoi versionner (exercice) | Fait | | |
| 7 | Version 2 | Fait | 35 | 52bd942…9647291 |
| 8 | Dépréciation de la v1 | Fait | 15 | 2be04d0…7168321 |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
(commande + réponse)
curl -i http://localhost:8000/api/v1/commandes + HTTP/1.1 200 OK
Content-Type: application/json
```

### Partie 3 — 404 JSON

```
(commande + réponse)
 curl -i http://localhost:8000/api/v1/commandes/99999 + HTTP/1.1 404 Not Found
 Content-Type: application/json
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
# POST
curl -i -X POST http://localhost:8000/api/v1/commandes \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}' + HTTP/1.1 201 Created,Content-Type: application/json

## PUT 
curl -i -X PUT http://localhost:8000/api/v1/commandes/5 \
  -H "Content-Type: application/json" \
  -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}' + HTTP/1.1 200 OK, Content-Type: application/json

## DELETE
curl -i -X DELETE http://localhost:8000/api/v1/commandes/5  + HTTP/1.1 204 No Content , Content-type: text/html; charset=UTF-8

```

### Partie 5 — Validation (400)

```
# POST invalide
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
HTTP/1.1 400 Bad Request
Content-Type: application/json
{"erreur":"client : obligatoire ; montant : entier positif attendu ; date_cmd : date attendue au format AAAA-MM-JJ"}

# POST statut interdit
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client":"Rakoto","montant":15000,"statut":"zzz","date_cmd":"2026-12-15"}'
HTTP/1.1 400 Bad Request
Content-Type: application/json
{"erreur":"statut : valeur autorisée : en_attente, payee, livree, annulee"}

# POST date invalide
curl -i -X POST http://localhost:8000/api/v1/commandes -H "Content-Type: application/json" -d '{"client":"Rakoto","montant":15000,"statut":"payee","date_cmd":"15/12/2026"}'
HTTP/1.1 400 Bad Request
Content-Type: application/json
{"erreur":"date_cmd : date attendue au format AAAA-MM-JJ"}

# PUT invalide
curl -i -X PUT http://localhost:8000/api/v1/commandes/1 -H "Content-Type: application/json" -d '{"client":"","montant":-5}'
HTTP/1.1 400 Bad Request
Content-Type: application/json
{"erreur":"client : obligatoire ; montant : entier positif attendu ; date_cmd : date attendue au format AAAA-MM-JJ"}

# PUT sur une commande inexistante
curl -i -X PUT http://localhost:8000/api/v1/commandes/99999 -H "Content-Type: application/json" -d '{"client":"Rakoto","montant":18000,"statut":"payee","date_cmd":"2026-12-15"}'
HTTP/1.1 404 Not Found
Content-Type: application/json
{"erreur":"Commande introuvable"}

# POST valide : toujours 201
HTTP/1.1 201 Created
Location: /api/v1/commandes/6
Content-Type: application/json
```

### Partie 7 — Liste v2 avec pagination et filtre

```
$ curl -i 'http://localhost:8000/api/v2/commandes?page=1&limite=2&statut=en_attente'
HTTP/1.1 200 OK
Content-Type: application/json

{"data":[{"id":2,"client":"Rabe","montant":{"valeur":32000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-14"},{"id":6,"client":"Rakoto","montant":{"valeur":15000,"devise":"MGA"},"statut":"en_attente","date_commande":"2026-12-15"}],"meta":{"page":1,"limite":2,"total":2,"total_pages":1}}
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
$ curl -i -sS http://localhost:8000/api/v1/commandes | sed -n '/^HTTP\/\|^Content-Type:\|^Deprecation:\|^Sunset:\|^Link:/p'
HTTP/1.1 200 OK
Deprecation: true
Sunset: Wed, 30 Jun 2027 23:59:59 GMT
Link: </api/v2/commandes>; rel="successor-version"
Content-Type: application/json

$ curl -i -sS http://localhost:8000/api/v2/commandes | sed -n '/^HTTP\/\|^Content-Type:\|^Deprecation:\|^Sunset:\|^Link:/p'
HTTP/1.1 200 OK
Content-Type: application/json
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | Compatible | Les clients existants peuvent ignorer ce nouveau champ et continuer à lire les champs déjà présents. |
| 2 | Renommer `date_cmd` en `date_commande` | Cassant | Les clients qui attendent `date_cmd` ne trouveront plus ce champ dans la réponse. |
| 3 | Passer `montant` à un objet `{valeur, devise}` | Cassant | Le type de `montant` passe d'une valeur simple à un objet, ce qui invalide le traitement des clients existants. |
| 4 | Ajouter le paramètre facultatif `?statut=` | Compatible | Le paramètre étant facultatif, les appels existants sans filtre conservent le même comportement. |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | Cassant | La racine de la réponse passe d'un tableau à un objet, ce qui change sa structure. |
| 6 | Renvoyer 404 au lieu d'une liste vide | Cassant | Les clients qui traitent une liste vide avec un code 200 doivent désormais gérer un code d'erreur 404. |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**
la table vide API renvoie [],oui c'est du json valide 
…

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

Les deux versions utilisent le même `CommandeModel`, qui centralise les requêtes SQL. Les contrôleurs et les presenters ne changent que le contrat HTTP et la forme du JSON renvoyé.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

La règle doit être ajoutée dans `CommandeModel::valider()`. Un seul fichier est concerné, `app/models/CommandeModel.php`, puis les contrôleurs qui appellent cette méthode profitent de la règle partagée.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Le filtre facultatif `?statut=` aurait pu être ajouté à la v1 sans casser les appels existants, car une requête sans ce paramètre aurait conservé le même résultat. Il a été réservé à la v2 afin de garder le contrat v1 figé et de regrouper les nouvelles fonctionnalités dans la nouvelle version.

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | oui | — |
| Un élément | oui | — |
| Élément inexistant (404) | oui | — |
| Création | oui | — |
| Validation (400) | oui | — |
| Suppression | oui | — |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| | | |
| | | |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| | | | | |
| | | | | |
| | | | | |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

…

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées | Parties relues ou testées pour l'autre |
|--------|----------------------------------|----------------------------------------|
| | | |
| | | |

---

## 9. Bilan

**Trois notions retenues :**

1. …sur flight model -> controller -> view   webservice model -> controller->json
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


