# Connexion biométrique : visage + geste secret

Deuxième étape de connexion, après le mot de passe :

1. **Visage** : l'IA reconnaît le visage de l'utilisateur (empreinte de 1024 nombres).
2. **Sourire** : il faut passer d'un visage neutre à un sourire. Une photo ne peut pas changer
   d'expression : c'est la preuve de vie.
3. **Geste secret** : 3 gestes de la main dans le bon ordre, parmi ✋ ✊ ✌️ 👍 ☝️.

Si la caméra ne fonctionne pas, un **code à 6 chiffres par e-mail** permet quand même de se connecter.

## Installation

1. **Base de données** : phpMyAdmin → base `agrinova` → onglet **SQL** → coller le contenu de
   `database/migration_biometrie.sql` → **Exécuter** (une seule fois).
2. Ouvrir le site avec **http://localhost/...** (la caméra n'est autorisée qu'en `localhost` ou en HTTPS).
3. Se connecter → **Mon profil** → **Activer la connexion biométrique**.
4. Autoriser la caméra quand le navigateur la demande (Chrome, Edge ou Firefox récent).

## Fichiers

| Fichier | Rôle |
|---|---|
| `database/migration_biometrie.sql` | Table `biometrie` (jointure 1-1 avec `utilisateur`, suppression en cascade) |
| `models/BiometrieModel.php` | Modèle : attributs privés, getters/setters, `fromArray()` |
| `controllers/BiometrieController.php` | Enrôlement, vérification, comparaison des visages, secours par e-mail |
| `controllers/AuthController.php` | `login()` en 2 étapes, `completeLogin()`, `hasBiometrie()` |
| `views/biometrie_setup.php` | Page d'activation (visage + choix des gestes + mot de passe) |
| `views/face_login.php` | Page de connexion biométrique + secours par e-mail |
| `views/profile.php` | Bloc « Connexion biométrique » (activer, modifier, désactiver) |
| `assets/js/biometrie.js` | Caméra, IA, reconnaissance du sourire et des gestes |
| `assets/css/biometrie.css` | Mise en page |
| `assets/js/human/` + `assets/models/human/` | Bibliothèque d'IA [Human](https://github.com/vladmandic/human) (licence MIT) et ses modèles, stockés dans le projet : **aucune connexion Internet nécessaire** |

## Règles de sécurité

| Règle | Où |
|---|---|
| Aucune photo envoyée ni stockée : seulement 1024 nombres | `biometrie.js`, table `biometrie` |
| La comparaison des visages est faite par le **serveur** (le navigateur ne décide jamais) | `BiometrieController::similarity()` |
| Séquence de gestes **hachée** (`password_hash`), comme un mot de passe | `BiometrieController::enroll()` |
| Mot de passe redemandé pour activer ou modifier | `enroll()` |
| Anti-photo : modèles *antispoof* et *liveness*, et passage neutre → sourire | `biometrie.js` |
| 3 essais maximum, puis code par e-mail obligatoire (refusé aussi côté serveur) | `verify()` |
| 5 minutes maximum pour terminer la 2e étape | `MFA_TIMEOUT` |
| Message d'erreur général : on ne dit pas si c'est le visage ou le geste qui est faux | `verify()` |
| Gestes en liste blanche, empreinte contrôlée (1024 nombres finis) | `parseGestures()`, `parseDescriptor()` |
| Jeton CSRF sur tous les formulaires, nouvel ID de session à la connexion | partout, `completeLogin()` |

## Limites (esprit critique)

- La reconnaissance faciale par webcam est un **complément** du mot de passe, pas un remplacement :
  une très bonne vidéo de la personne pourrait tromper le contrôle anti-photo.
- Le calcul se fait dans le navigateur : un attaquant expert pourrait envoyer une empreinte fabriquée.
  Il lui faudrait l'empreinte exacte du visage de la victime, qui n'est jamais affichée. Il lui faudrait aussi son mot de passe.
- Il n'existe que 125 combinaisons de 3 gestes : c'est un petit secret, protégé par la limite de 3 essais.
- Une bonne lumière est nécessaire. En cas de problème, le code par e-mail prend le relais.

## Réglages

Dans `assets/js/biometrie.js` (objet `SEUILS`) : seuils du sourire, de l'anti-photo, durée de maintien d'un geste.
Dans `controllers/BiometrieController.php` : `SIMILARITY_MIN` (0.55 par défaut, plus haut = plus strict),
`MAX_ATTEMPTS`, `MFA_TIMEOUT`.
