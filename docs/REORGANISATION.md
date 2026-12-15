# Réorganisation du projet : modèles et contrôleurs

Le projet suit maintenant l'organisation de base de Flight : **modèles** (`app/models/`) et **contrôleurs** (`app/controllers/`), plus les vues (`app/views/`). Le dossier `app/core/` garde les outils techniques partagés (session, sécurité, traduction, envoi d'e-mails, journal).

Le comportement de l'application n'a pas changé : toutes les pages et actions ont été testées avant et après (mêmes réponses, même contenu de base).

## Fichiers déplacés

| Avant | Après |
|---|---|
| `app/repositories/AuditRepository.php` | `app/models/AuditModel.php` |
| `app/repositories/CategoryRepository.php` | `app/models/CategoryModel.php` |
| `app/repositories/DashboardRepository.php` | `app/models/DashboardModel.php` |
| `app/repositories/EmailVerificationRepository.php` | `app/models/EmailVerificationModel.php` |
| `app/repositories/OrderHistoryRepository.php` | `app/models/OrderHistoryModel.php` |
| `app/repositories/OrderRepository.php` | `app/models/OrderModel.php` |
| `app/repositories/PasswordResetRepository.php` | `app/models/PasswordResetModel.php` |
| `app/repositories/PreferenceRepository.php` | `app/models/PreferenceModel.php` |
| `app/repositories/ProductRepository.php` | `app/models/ProductModel.php` |
| `app/repositories/UserRepository.php` | `app/models/UserModel.php` |

## Services intégrés aux modèles

| Avant | Après |
|---|---|
| `UserService::register()` | `UserModel->register()` |
| `Validator::validateRegister()`, `validateProfile()`, `validatePassword()`, `normalizeTelephone()` | mêmes méthodes, statiques, dans `UserModel` |
| `EmailVerificationService::sendLink()` | `EmailVerificationModel::sendLink()` |
| `OrderWorkflow::validateTransition()` | `OrderModel::validateTransition()` |
| `app/services/Audit.php` (version réelle) | `app/core/Audit.php` (remplace la version provisoire) |

Dans les contrôleurs : `new XxxRepository(...)` devient `new XxxModel(...)`, et les variables `$repo` deviennent `$model`.

## Corrections faites au passage

- Deux classes `Audit` existaient (la version provisoire dans `core/` et la vraie dans `services/`) : Composer choisissait l'une ou l'autre selon l'ordre des dossiers. Il n'en reste qu'une, la vraie.
- Fil d'Ariane : les pages des catégories et les formulaires d'articles plantaient (« Array to string conversion ») à cause d'un format différent ; la fiche d'un article et la création d'une commande affichaient « Commande # » au lieu du bon chemin.
- Routes de test `/test-gerant` et `/test-connecte` supprimées.

## Après récupération

```bash
composer dump-autoload
composer db
```
