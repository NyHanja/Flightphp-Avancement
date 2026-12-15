# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | Osamu95|
| ETU 1 (numéro étudiant du membre 1) | ETU003902 |
| Membre 2 (user git) | NyHanja |
| ETU 2 (numéro étudiant du membre 2) | ETU004300 |
| Contexte choisi (gargote, papeterie, autre) | papeterie |
| Nom du projet | Flightphp-Avancement |
| Adresse du dépôt Git | https://github.com/NyHanja/Flightphp-Avancement |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [ ] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé
- [ ] Tri, recherche et filtres fonctionnent côté serveur
- [ ] La suppression logique (`deleted_at`) fonctionne
- [ ] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [ ] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** …

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | À faire | … |
| 2 | Vérification de l'adresse e-mail | À faire | … |
| 3 | Journal des actions sensibles | À faire | … |
| 4 | Historique des changements de statut des commandes | À faire | … |
| 5 | Tests de sécurité de la partie 1 | À faire | … |
| 6 | Jalon de la partie 1 | À faire | … |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 11/12/2026 | ETU 2 |
| Jeton aléatoire stocké avec une date d'expiration | [X] | 11/12/2026 | ETU 2 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [X] | 11/12/2026 | ETU 2 |
| Page de saisie du nouveau mot de passe | [X] | 11/12/2026 | ETU 2 |
| Jeton à usage unique, invalidé après emploi | [X] | 11/12/2026 | ETU 2 |
| Message identique que le compte existe ou non | [X] | 11/12/2026 | ETU 2 |
| Limite du nombre de demandes par adresse ou par période | [X] | 11/12/2026 | ETU 2 |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : 30 minutes. C'est assez long pour lire l'e-mail et changer son mot de passe, et assez court pour limiter le risque si le lien est vu ou volé.
- Jeton stocké en clair ou haché, avec la raison : haché. Si la base est volée, les empreintes ne permettent pas de reconstituer les liens.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : envoi simulé, dans le fichier storage/mail.log (classe Mailer)

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**


1. Le lien donne le droit de changer le mot de passe sans connaître l'ancien : c'est l'équivalent d'une clé.
2. S'il n'expirait pas, un lien oublié dans une boîte e-mail ou dans l'historique resterait utilisable des mois plus tard par quelqu'un d'autre.
3. S'il servait plusieurs fois, une personne qui le récupère après coup pourrait changer à nouveau le mot de passe et prendre le compte.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/2026 | ETU 2 |
| Lien de vérification envoyé à l'inscription | [X] | 11/12/2026 | ETU 2 |
| Renvoi possible du lien | [X] | 11/12/2026 | ETU 2 |
| Accès limité tant que l'adresse n'est pas vérifiée | [X] | 11/12/2026 | ETU 2 |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [X] | 11/12/2026 | ETU 2 |
| Ancienne adresse conservée jusqu'à la confirmation | [X] | 11/12/2026 | ETU 2 |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

Un compte non vérifié peut se connecter et consulter les pages, mais toute création ou modification (requêtes POST) est bloquée, sauf la déconnexion, le profil (pour corriger une adresse mal saisie) et la vérification elle-même. Un bandeau propose de renvoyer le lien. Ainsi, une personne qui s'inscrit avec l'adresse de quelqu'un d'autre ne peut rien faire dans l'application, mais un utilisateur honnête peut tout voir en attendant de confirmer. Le blocage est fait une seule fois, avant toutes les routes, pour qu'aucune route ne l'oublie.

…

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `AuditLog` ajoutée au schéma | [ ] | … | … |
| Connexions échouées enregistrées | [ ] | … | … |
| Suppressions (logiques et définitives) enregistrées | [ ] | … | … |
| Changements de rôle enregistrés | [ ] | … | … |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | … | … |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | … | … |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [ ] | … | … |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| … | … |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | … | … |
| Enregistrement automatique à chaque changement de statut | [ ] | … | … |
| Affichage chronologique dans le détail d'une commande | [ ] | … | … |
| Transitions de statut autorisées définies et contrôlées côté serveur | [ ] | … | … |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| draft (brouillon) | validated | vendeur auteur de la commande, gérant, administrateur |
| draft (brouillon) | cancelled | gérant, administrateur |
| validated (validée) | delivered | gérant, administrateur |
| validated (validée) | cancelled | gérant, administrateur |
| delivered (livrée) | aucun (statut final) | – |
| cancelled (annulée) | aucun (statut final) | – |

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Refusé : page « Lien expiré ou déjà utilisé » avec un bouton pour demander un nouveau lien |
| Jeton de réinitialisation déjà utilisé | Refusé | Refusé : même page ; tous les jetons du compte sont invalidés après le changement |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Même message affiché, aucun e-mail écrit dans storage/mail.log |
| Plusieurs demandes rapprochées | Limite appliquée | 5 demandes envoyées : seulement 3 e-mails écrits, le même message affiché (la limite ne révèle pas si l'adresse existe) |
| Accès au journal avec un compte non administrateur | Refus (403) | … |
| Changement de statut non autorisé par un utilisateur | Refus | … |

**Autres tests réalisés :** …

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible
- [ ] `README` à jour (installation, lancement, comptes de démonstration, méthode d'envoi des e-mails)
- [ ] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit : …**

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Phase 0 | Claude | Migration commune (vérification de l'e-mail, jetons de réinitialisation, journal, historique des statuts) et version provisoire de la classe Audit | Migration testée : tables créées, comptes existants marqués vérifiés, relance ignorée, clé étrangère vérifiée | Journal conservé si un compte est supprimé (ON DELETE SET NULL) |
| Mot de passe oublié | Claude | Demande de lien, jeton haché valable 30 minutes et à usage unique, limite de 3 demandes par heure, page de nouveau mot de passe | Tests : adresse inconnue, limite, lien réutilisé, lien expiré, jeton absent de la base en clair, connexion avec le nouveau mot de passe | Adresse du site prise dans la configuration plutôt que dans la requête, pour éviter un lien piégé |
| Vérification de l'e-mail | Claude | Lien de vérification à l'inscription, renvoi limité, modifications bloquées avant vérification, changement d'adresse confirmé avant remplacement | Tests : action bloquée puis permise, lien réutilisé et expiré refusés, ancienne adresse utilisable jusqu'à la confirmation, ancien lien invalidé, adresse prise entre-temps refusée | Anciens liens invalidés à chaque nouvel envoi, sinon un vieux lien pouvait confirmer une adresse abandonnée |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :**

Pour la classe Mailer, la première version écrite à partir des indices testait `if (!$dir)` : la variable contient toujours un texte, donc le dossier n'était jamais créé. En testant l'envoi, l'erreur est apparue (fichier introuvable). La correction utilise `is_dir()`, qui vérifie le dossier sur le disque.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | … | Classe Mailer, phase 0 : migration commune et version provisoire d'Audit (ETU 2) | Mot de passe oublié, vérification de l'e-mail (ETU 2) ; journal et historique (ETU 1) | Membre 1 absent : phase 0 faite par ETU 2, à relire par ETU 1 |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | … |
| Membre 2 (ETU 2) | … |

---

## Bilan de la partie 1

**Points réussis :** …

**Difficultés principales :** …

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** …

**Points à reprendre avec l'enseignant :** …
