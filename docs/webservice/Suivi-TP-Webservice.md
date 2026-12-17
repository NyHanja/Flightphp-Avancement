# Suivi — TP Webservices REST avec versions

**Binôme** : ………………………………………………
**Classe / promotion** : ………………………………………………
**Dépôt Git** : ………………………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé | Statut | Temps passé (min) | Commit (hash court) |
|--------|----------|--------|-------------------|---------------------|
| 0 | Préparation | À faire | | |
| 1 | Isoler le modèle | À faire | | |
| 2 | Première route API v1 | Fait | 60 | a1b2c3d |
| 3 | Codes HTTP et erreurs JSON | Fait | 60 | 0beead3 |
| 4 | POST, PUT, DELETE | À faire | | |
| 5 | Validation et format d'erreur v1 | À faire | | |
| 6 | Pourquoi versionner (exercice) | À faire | | |
| 7 | Version 2 | À faire | | |
| 8 | Dépréciation de la v1 | À faire | | |
| 9 | Documentation | À faire | | |
| 10 | Facultatif | À faire | | |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/commandes`

```
$ curl -i http://localhost:8080/api/v1/commandes/1
HTTP/1.1 200 OK
Content-Type: application/json

{"id":1,"client":"Coll\u00e8ge Saint-Michel Amparibe","montant":251000,"statut":"delivered","date_cmd":"2026-11-02"}

$ curl -i http://localhost:8080/api/v1/commandes
HTTP/1.1 200 OK
Content-Type: application/json

[{"id":12,"client":"Ancien Client Archiv\u00e9","montant":22900,"statut":"delivered","date_cmd":"2026-10-15"}, …]
```

### Partie 3 — 404 JSON

### Partie 3
```
GET /api/v1/commandes            (sans clé)  -> 401 {"erreur":"Clé d'API absente ou invalide"}
GET /api/v1/commandes/1          (avec clé)  -> 200 {"id":1,"client":"Collège Saint-Michel Amparibe","montant":251000,"statut":"delivered","date_cmd":"2026-11-02"}
GET /api/v1/commandes/99999      (avec clé)  -> 404 {"erreur":"Commande introuvable"}
GET /api/v1/inconnu              (avec clé)  -> 404 {"erreur":"Route introuvable"}
DELETE /api/v1/commandes         (avec clé)  -> 405 Allow: GET, HEAD, OPTIONS {"erreur":"Méthode non autorisée sur cette route"}
GET /nimporte                    (site)      -> 404 page HTML habituelle
```

### Partie 4 — POST / PUT / DELETE

```
(commandes + codes de statut obtenus)
```

### Partie 5 — Validation (400)

```
(commande + réponse)
```

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement | Compatible ou cassant | Justification (1 phrase) |
|---|------------|-----------------------|--------------------------|
| 1 | Ajouter le champ `email` | | |
| 2 | Renommer `date_cmd` en `date_commande` | | |
| 3 | Passer `montant` à un objet `{valeur, devise}` | | |
| 4 | Ajouter le paramètre facultatif `?statut=` | | |
| 5 | Entourer la liste d'un objet `{ "data": [...] }` | | |
| 6 | Renvoyer 404 au lieu d'une liste vide | | |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie `[]` avec le code 200 : `fetchAll()` donne un tableau PHP vide, que `Flight::json()` écrit `[]`. C'est du JSON valide (une liste vide) : un programme qui utilise l'API peut toujours la parcourir comme une liste, sans cas particulier.

Comparaison avec la page `/orders` : les données sont les mêmes (client, montant égal au « Total commande », statut, date), car elles viennent du même modèle. Seule la forme change : le JSON donne les valeurs brutes (montant 147000, statut "draft", date "2026-11-08", clés techniques comme date_cmd), la page les met en forme pour un humain (« 147 000 Ar », « Brouillon »). La page affiche aussi des données absentes du JSON v1 : le vendeur, les lignes et les catégories.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

…

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

…

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

…

---

## 5. Test de non-régression de la v1

| Appel testé | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
|-------------|-----------------------------------------------|-----------------------------|
| Liste | | |
| Un élément | | |
| Élément inexistant (404) | | |
| Création | | |
| Validation (400) | | |
| Suppression | | |

---

## 6. Difficultés rencontrées

| Partie | Difficulté | Solution trouvée (ou question restée ouverte) |
|--------|------------|-----------------------------------------------|
| 2 | La date des commandes était vide sur les pages web, alors que l'API l'affichait | Les vues lisaient `created_at` au lieu de la vraie colonne `date_commande` ; corrigé dans orders/index.php et orders/show.php |
| 3 | J'avais écrit $_SERVER['key'] : la clé envoyée était toujours vide, donc toujours 401 | PHP range l'en-tête X-API-Key dans $_SERVER['HTTP_X_API_KEY'] |
| 3 | Tests en 401 alors que le code était bon | J'avais laissé "votre_cle_ici" dans la variable K au lieu de ma vraie clé de config.local.php |
| | | |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé) | Réponse utilisée telle quelle, adaptée ou rejetée ? | Vérification faite (test, lecture, curl) |
|--------|---------------|---------------------------|------------------------------------------------------|-------------------------------------------|
| 2 | Claude | Squelette des méthodes lister() et trouver() du modèle et du contrôleur v1, à compléter | Adaptée : code complété par nous, puis corrigé après relecture | curl -i sur la liste, une commande et une commande inexistante |
| 3 | Squelette avec trous (Reponse, notFound, ApiAuth) ; j'ai complété les TODO | Correction de $_SERVER['key'] en $_SERVER['HTTP_X_API_KEY'] |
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

1. …
2. …
3. …

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

…


