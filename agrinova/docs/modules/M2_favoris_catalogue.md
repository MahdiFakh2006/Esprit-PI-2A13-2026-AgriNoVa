# Module 2 – Favoris (Wishlist) et nouveau design du catalogue

## 1. Installation
Dans phpMyAdmin → base `agrinova` → onglet **SQL** : exécuter **une fois** `database/m2_favoris.sql`. Rien d'autre.

## 2. Favoris : l'idée
Un favori = « ce client a mis ce produit de côté ». Une ligne de la table `favoris` (client + produit + date).
La base garantit les règles les plus importantes elle-même :
| Règle | Comment elle est garantie |
|---|---|
| Pas deux fois le même produit | `UNIQUE (id_user, id_produit)` : même 2 clics simultanés = 1 seule ligne (testé avec 10 requêtes parallèles) |
| Produit supprimé du catalogue → disparaît des favoris | `ON DELETE CASCADE` + `JOIN` avec `produit` |
| Compte supprimé → sa liste disparaît | `ON DELETE CASCADE` sur l'utilisateur |
| Chaque client a sa propre liste | l'identifiant vient de la **session**, jamais du formulaire |
| Un client ne supprime que SES favoris | `DELETE … WHERE id_user = :session AND id_produit = :p` |
| Non connecté → invité à se connecter | route `favori_ajouter` : message + redirection vers la connexion |

> Nom réel des tables : la table des utilisateurs s'appelle **`utilisateur`** (clé `id_utilisateur`) dans ce projet.
> La colonne s'appelle bien `id_user` comme demandé et référence `utilisateur(id_utilisateur)`.

## 3. Fichiers
| Couche | Fichier | Rôle |
|---|---|---|
| Base | `database/m2_favoris.sql` (nouveau) | table `favoris` |
| Model | `models/FavorisModel.php` (nouveau) | données d'un favori, aucun SQL |
| Controller | `controllers/FavorisController.php` (nouveau) | tout le SQL (PDO préparé), validation, CSRF, recherche admin |
| View Front | `views/favoris.php` (nouveau) | « Mes favoris » + message si vide |
| View Back | `views/admin_favoris.php` (nouveau) | liste, recherche client/produit, suppression |
| Assets | `assets/js/favoris.js` (nouveau) | anti double-clic sur le bouton ♡ |
| Routes | `index.php` | `favoris`, `favori_ajouter`, `favori_retirer`, `admin_favoris`, `admin_favori_supprimer` |
| Navigation | `views/layout.php`, `views/layout_admin.php` | 1 ligne chacun : lien « ♥ Favoris » / « Favoris clients » |

## 4. Nouveau design du catalogue
Fichier **`assets/css/catalogue.css`** (chargé seulement par le catalogue, « Mes favoris » et le Back Office favoris).
Tout se règle en haut du fichier, dans la **ZONE À MODIFIER** :
```css
.product-image { width: 100%; height: 180px; object-fit: contain; }   /* taille des images */
.catalogue { --colonnes: 1; --ecart: 1.25rem; }                        /* produits par ligne, espacement */
@media (min-width: 480px)  { .catalogue { --colonnes: 2; } }
@media (min-width: 768px)  { .catalogue { --colonnes: 3; } }
@media (min-width: 1100px) { .catalogue { --colonnes: 4; } }
@media (min-width: 1450px) { .catalogue { --colonnes: 5; } }
```
Fichiers touchés : `catalogue.php` (lien CSS + conteneur `.catalogue`), `_produit_card.php` (nouvelle carte), `index.php` (12 cartes par page au lieu de 9 pour ne pas laisser de ligne incomplète ; pour revenir à 9, remettre `ProduitController::PER_PAGE_CATALOGUE`).
Le contrôleur Produit, les modèles et la base ne sont pas modifiés pour le design.

## 5. Scénarios de test
| # | Scénario | Résultat attendu |
|---|---|---|
| 1 | Non connecté : POST `favori_ajouter` | Redirigé vers la connexion + message |
| 2 | Client : « Ajouter aux favoris » | Message de confirmation, bouton devient « ♥ Retirer des favoris » |
| 3 | Ajouter deux fois le même produit | « déjà dans vos favoris », une seule ligne |
| 4 | Un autre client retire ce produit | Refusé, le favori reste |
| 5 | Liste vide | « Votre liste de favoris est vide » |
| 6 | Admin supprime un produit du catalogue | Il disparaît des favoris |
| 7 | Admin : recherche « Nour » par client, « Drone » par produit | Résultats filtrés |
| 8 | Agriculteur ouvre `admin_favoris` | 403 |
| 9 | Écran 1600 / 1280 / 900 / 600 / 375 px | 5 / 4 / 3 / 2 / 1 produits par ligne, cartes de même hauteur |
