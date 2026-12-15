# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (nom, prénom) | … |
| ETU 1 (numéro étudiant du membre 1) | … |
| Membre 2 (nom, prénom) | NyHanja |
| ETU 2 (numéro étudiant du membre 2) | ETU004300 |
| Contexte choisi (gargote, papeterie, autre) | … |
| Nom du projet | … |
| Adresse du dépôt Git | … |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 3, partie 1 validée

- [ ] Mot de passe oublié fonctionnel (jeton expirant et à usage unique)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [ ] Journal des actions sensibles consultable par l'administrateur
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis

**Points de la partie 1 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | … |
| 2 | Alertes du tableau de bord | À faire | … |
| 3 | Préférences de l'utilisateur | À faire | … |
| 4 | Gestion de la perte de connexion | À faire | … |
| 5 | Contrôle qualité final | À faire | … |
| 6 | Jalon final du niveau 3 et démonstration | À faire | … |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [ ] | … | … |
| Restauration d'un élément | [ ] | … | … |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | … | … |
| Restauration et suppression définitive écrites dans le journal | [ ] | … | … |
| Règle appliquée aux données liées lors d'une restauration | [ ] | … | … |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

…

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

…

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [ ] | … | … |
| Alerte de commandes en retard | [ ] | … | … |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ] | … | … |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | … | … |
| Calcul des alertes réalisé côté base de données | [ ] | … | … |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : …
- Critère d'une commande en retard : …

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
…
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [x] | 15/12/26 | ETU 2 |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [X] | 15/12/26 | ETU 2 |
| Activation et désactivation des notifications | [X] | 15/12/26 | ETU 2 |
| Préférences enregistrées côté serveur | [X] | 14/12/26 | ETU 2 |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [X] | 15/12/26 | ETU 2 |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Un fichier PHP par langue (`app/lang/mg.php`) qui renvoie un tableau « texte français => traduction », et une fonction `t('Texte')` utilisée dans les vues. La clé est le texte français lui-même : les vues restent lisibles, pas besoin de fichier pour le français, et une traduction manquante affiche le français au lieu d'une page vide. La langue est choisie dans une liste blanche (fr, mg), enregistrée en base dans `user_preferences` et chargée à la connexion, donc retrouvée depuis n'importe quel navigateur. Les notifications désactivées masquent seulement les messages d'information non essentiels (bienvenue) ; les messages de succès et d'erreur restent toujours affichés.

…

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [x] | 15/12/26 | ETU 2 |
| Saisie du formulaire conservée après l'échec | [X] | 15/12/26 | ETU 2 |
| Bouton pour réessayer | [X] | 15/12/26 | ETU 2 |
| Détection de l'état en ligne ou hors ligne | [X] | 15/12/26 | ETU 2 |
| Aucun doublon créé lorsque l'utilisateur réessaie | [X] | 15/12/26 | ETU 2 |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Outils du navigateur (F12, onglet Réseau, mode « Hors ligne ») : le bandeau « Vous êtes hors ligne » apparaît aussitôt ; à l'envoi d'un formulaire, un message clair avec un bouton « Réessayer » s'affiche et la saisie reste dans les champs. Après le retour du réseau, « Réessayer » enregistre une seule fois. Doublon testé en envoyant deux fois le même formulaire (même clé) depuis la console : une seule modification, et le message « Cette action a déjà été prise en compte ». 

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**
1. La requête peut arriver au serveur et être traitée, mais la réponse se perdre en route : l'utilisateur croit à un échec et réessaie.
2. Sans protection, le serveur reçoit deux fois la même demande et crée deux lignes identiques (deux commandes, deux clients).
3. Chaque formulaire porte une clé unique (champ caché `_idem`) ; le serveur l'enregistre dans une colonne UNIQUE et refuse de traiter une seconde fois la même clé.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [ ] (Optionnel) Tests automatisés sur les parcours critiques

**Faiblesses connues du projet, expliquées honnêtement :** …

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses

**Scénario de démonstration du niveau 3 réalisé sans erreur :**

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Préférences | Claude | Choix de la langue (français, malgache) avec la fonction t(), notifications, préférences enregistrées en base et chargées à la connexion | Tests : langue et notifications retrouvées depuis un autre navigateur, langue inventée refusée, identifiant ajouté au formulaire ignoré | Les notifications ne masquent que les messages d'information, jamais les succès ni les erreurs ; traductions malgaches relues par … |
| Perte de connexion | Claude | Bandeau hors ligne, vérification du serveur avant l'envoi, message avec bouton Réessayer, clé d'idempotence contre les doublons | Tests dans un navigateur : mode hors ligne, serveur injoignable, réessai, même formulaire envoyé deux fois (une seule ligne créée) | Bouton désactivé après la construction des données envoyées (setTimeout), sinon sa valeur était perdue |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**
Au niveau 2, le code fourni désactivait le bouton d'envoi pendant l'évènement « submit ». En testant la perte de connexion dans un navigateur, on a vu que la valeur du bouton (name et value) n'arrivait plus au serveur : un bouton désactivé est exclu des données envoyées. La correction repousse la désactivation juste après l'envoi avec setTimeout(…, 0). C'était important pour les boutons de changement de statut des commandes.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

L'idempotence : une action est idempotente si la faire une ou plusieurs fois donne le même résultat. Un formulaire qui crée une commande ne l'est pas naturellement ; on le rend idempotent avec une clé unique par formulaire, que la base refuse d'enregistrer deux fois.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 14/12/2026 | … | Préférences : langue, notifications (ETU 2) | Perte de connexion (ETU 2) | – |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan final du projet

**Points réussis :** …

**Difficultés principales du projet :** …

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** …

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** …

**Points à reprendre avec l'enseignant :** …
