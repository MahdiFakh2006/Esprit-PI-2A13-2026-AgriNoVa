# Module 2 – Fonctionnalités avancées : Stock intelligent, Promotions automatiques, Avis et notation

> Ce document explique simplement les 3 fonctionnalités ajoutées au Marketplace d'AgriNoVa, leurs règles métier,
> la base de données, les fichiers Model / Controller / View et un exemple de fonctionnement.
> L'architecture MVC du projet est respectée : **les Models n'ont aucun SQL, tout le SQL et toute la logique sont dans les Controllers, les Views n'affichent que du HTML.**

---

## 0. Installation (3 étapes)

1. **Base de données** : dans phpMyAdmin → base `agrinova` → onglet **SQL**, exécuter **une fois** les 3 fichiers (dans n'importe quel ordre) :
   `database/m2_stock_intelligent.sql`, `database/m2_promotions.sql`, `database/m2_avis.sql`.
   (Prérequis : `agrinova.sql` et `m2_marketplace.sql` déjà importés.)
2. **Fichiers** : copier le dossier du projet (ou seulement les fichiers listés au §5) dans `htdocs`.
3. **Comptes de test** (mot de passe `Agri@2026`) : vendeur `amel@agrinova.tn`, agriculteur `karim@agrinova.tn`, admin `admin@agrinova.tn`.

> Les trois fonctionnalités partagent la requête du catalogue (`ProduitController::SELECT`) : exécutez bien les **3** scripts SQL.

---

## 1. Gestion intelligente du stock

### Principe simple
Chaque produit a un stock. À la commande, le système vérifie que la quantité demandée existe, refuse sinon, et diminue le stock quand la commande est enregistrée. Le vendeur est alerté quand il lui reste 5 exemplaires ou moins.

### Règles métier
| # | Règle | Où elle est appliquée |
|---|-------|----------------------|
| 1 | Chaque produit possède un stock (`produit.stock`) | Colonne déjà présente |
| 2 | À la commande, on vérifie que la quantité demandée est disponible | `CommandeController::placeOrder()` (ligne verrouillée `FOR UPDATE`) |
| 3 | Stock insuffisant → commande **refusée** + message explicatif | `StockController::messageInsuffisant()` |
| 4 | Commande enregistrée → le stock **diminue automatiquement** (même transaction : tout ou rien) | `StockController::decrementer()` |
| 5 | Stock ≤ 5 → **alerte au vendeur** (« Mon espace » et « Mes produits ») | `StockController::alertesVendeur()` + `_stock_alertes.php` |
| 6 | **Stock jamais négatif** | 4 protections : contrôle PHP, `UPDATE … WHERE stock >= :q`, `CHECK (stock >= 0)`, trigger SQL |

> **À savoir :** dans votre projet, le stock diminue au moment où le client **valide** sa commande (statut « en attente »), et il est **remis** si la commande est annulée ou supprimée (code déjà existant). Cela évite de vendre deux fois le dernier exemplaire. Cette logique n'a pas été changée.

### Base de données
Aucune nouvelle table : `produit.stock INT NOT NULL DEFAULT 0 CHECK (stock >= 0)` existe déjà. Le script `m2_stock_intelligent.sql` ajoute seulement 2 **triggers** (INSERT/UPDATE) qui refusent un stock négatif même sur un serveur qui ignorerait les `CHECK` (MySQL 5.7) ou lors d'une modification manuelle dans phpMyAdmin.

### Fichiers
| Couche | Fichier | Action |
|--------|---------|--------|
| Model | `models/ProduitModel.php` | + `SEUIL_STOCK_BAS = 5` et `isStockBas()` |
| Controller | `controllers/StockController.php` | **nouveau** (alertes, baisse sécurisée, message de refus) |
| Controller | `controllers/CommandeController.php` | `placeOrder()` appelle `StockController` |
| View | `views/_stock_alertes.php` | **nouveau** (encadré d'alerte) |
| View | `views/user_space.php`, `views/mes_produits.php` | affichent l'alerte ; badge « stock bas » dans la liste |

### Exemple
Le drone AgriFly a **4** en stock (vendeur Amel).
- Amel ouvre « Mon espace » → encadré orange : « AgriFly — plus que 4 en stock ».
- Karim met 5 drones dans son panier → refusé dès l'ajout : « Stock insuffisant : il reste seulement 4 exemplaire(s) ».
- Karim commande 4 drones → commande enregistrée, stock = 0 → l'alerte d'Amel devient « rupture de stock ».
- Si Karim annule la commande, le stock revient à 4.

---

## 2. Promotions automatiques

### Principe simple
Le vendeur choisit un de ses produits, un pourcentage (1 à 50 %) et une période. Pendant cette période le client voit le prix barré, le prix réduit et le pourcentage, **et paie le prix réduit**. Après la date de fin, le prix normal revient tout seul : aucune tâche planifiée (cron) et le prix de base n'est jamais modifié.

### Règles métier
1. Un vendeur ne peut créer une promotion que sur **ses** produits.
2. Pourcentage **entier de 1 à 50**.
3. Prix promotionnel = `prix × (100 − %) / 100`, arrondi à 2 décimales (formule unique : `ProduitModel::calculerPrixPromo()`).
4. Date de début (pas dans le passé) et date de fin (≥ début).
5. La promotion est **active du jour de début au jour de fin inclus** (comparaison avec `CURDATE()` de MySQL).
6. Le lendemain de la fin, la requête ne la trouve plus → prix normal.
7. Deux promotions d'un même produit ne peuvent pas se chevaucher.
8. Le client voit : prix normal barré, prix promo, « −X % » (et, sur la fiche : l'économie et la date de fin).
9. Le panier et la commande sont facturés au **prix promotionnel** (copié dans `ligne_commande.prix_unitaire`, donc l'historique reste juste).

### Base de données — table `promotion`
| Colonne | Type | Rôle |
|---------|------|------|
| `id_promotion` | INT AUTO_INCREMENT | clé primaire |
| `id_produit` | INT | clé étrangère → `produit` (`ON DELETE CASCADE`) |
| `pourcentage` | TINYINT UNSIGNED | `CHECK (pourcentage BETWEEN 1 AND 50)` |
| `date_debut`, `date_fin` | DATE | `CHECK (date_fin >= date_debut)` |
| `date_creation` | DATETIME | automatique |

### Fichiers
| Couche | Fichier | Action |
|--------|---------|--------|
| Model | `models/PromotionModel.php` | **nouveau** |
| Model | `models/ProduitModel.php` | + `promoPourcentage`, `hasPromo()`, `getPrixFinal()`, `calculerPrixPromo()` |
| Controller | `controllers/PromotionController.php` | **nouveau** (créer, lister, supprimer, validation) |
| Controller | `controllers/ProduitController.php` | la requête `SELECT` ajoute la promotion active |
| Controller | `controllers/CommandeController.php` | panier et commande au prix promo |
| View | `views/mes_promotions.php` | **nouveau** (formulaire + liste du vendeur) |
| View | `views/_produit_card.php`, `produit_detail.php`, `panier.php`, `commande_form.php`, `mes_produits.php` | affichage prix normal / promo / % |
| Autres | `config/helpers_avance.php` (`prixProduitHtml()`), `assets/css/avance.css`, `assets/js/avance.js` | **nouveaux** |

### Exemple
Amel crée −20 % sur le capteur (189,00 DT) du 5 au 8 décembre.
- Catalogue : ~~189,00 DT~~ **151,20 DT** −20 %.
- Karim commande 2 capteurs : total **302,40 DT** (stocké ainsi dans la commande).
- Le 9 décembre : le capteur est de nouveau à 189,00 DT, sans aucune action.

---

## 3. Système d'avis et de notation

### Principe simple
Un agriculteur qui a **acheté et reçu** un produit peut le noter de 1 à 5 étoiles et écrire un commentaire. La moyenne est calculée automatiquement et affichée sur la page du produit. L'administrateur supprime les avis inappropriés.

### Règles métier
1. Seul un **agriculteur** peut noter, et seulement un produit présent dans **une de ses commandes reçues**.
2. « Reçue » = commande au statut **`confirmee`** (le projet n'a pas de statut « livrée ») → défini à **un seul endroit** : `AvisController::STATUT_RECU`.
3. Note entière de **1 à 5**.
4. Commentaire facultatif, 1000 caractères maximum (affiché échappé : pas de XSS).
5. **Un seul avis par produit et par commande** (contrainte SQL `UNIQUE (id_commande, id_produit)` + vérification PHP). Un même produit commandé deux fois peut recevoir deux avis.
6. La moyenne est **recalculée** à chaque affichage (`AVG`) : jamais stockée, donc toujours juste (même après suppression d'un avis).
7. Avis et moyenne visibles sur la page produit ; la carte du catalogue affiche aussi la note.
8. L'**administrateur** supprime un avis (Back Office → « Avis clients »).

### Base de données — table `avis`
| Colonne | Type | Rôle |
|---------|------|------|
| `id_avis` | INT AUTO_INCREMENT | clé primaire |
| `id_produit` | INT | FK → `produit` (`CASCADE`) |
| `id_commande` | INT | FK → `commande` (`CASCADE`) |
| `id_agriculteur` | INT | FK → `utilisateur` (`CASCADE`) |
| `note` | TINYINT UNSIGNED | `CHECK (note BETWEEN 1 AND 5)` |
| `commentaire` | VARCHAR(1000) NULL | facultatif |
| `date_avis` | DATETIME | automatique |
| — | `UNIQUE (id_commande, id_produit)` | un avis par produit et par commande |

### Fichiers
| Couche | Fichier | Action |
|--------|---------|--------|
| Model | `models/AvisModel.php` | **nouveau** |
| Model | `models/ProduitModel.php` | + `noteMoyenne`, `nbAvis` |
| Controller | `controllers/AvisController.php` | **nouveau** (lecture, éligibilité, création, modération) |
| View | `views/_avis_section.php` | **nouveau** (moyenne, répartition, liste, formulaire) |
| View | `views/admin_avis.php` | **nouveau** (modération, filtres, pagination) |
| View | `views/produit_detail.php`, `_produit_card.php`, `mes_commandes.php`, `layout_admin.php` | section avis, note, lien « Donner un avis », menu |

### Exemple
- Karim commande le capteur → commande « en attente » : **pas de formulaire** d'avis.
- L'admin confirme la commande → sur « Mes commandes » apparaît « ★ Donner un avis ».
- Karim donne 4 ★ « Très bon capteur » → visible avec « Karim B. », moyenne **4,0 / 5 (1 avis)**.
- Il ne peut pas noter une 2ᵉ fois la même commande ; une 2ᵉ commande confirmée lui permet un nouvel avis (2 ★ → moyenne 3,0).
- L'admin supprime l'avis à 2 ★ → moyenne de nouveau 4,0.

---

## 4. Routes ajoutées dans `index.php`

| Action | Rôle autorisé | Méthode | Fonction |
|--------|---------------|---------|----------|
| `mes_promotions` | vendeur | GET / POST | liste + création d'une promotion |
| `mes_promotion_delete` | vendeur | POST | supprimer une de ses promotions |
| `avis_ajouter` | agriculteur | POST | publier un avis |
| `admin_avis` | admin | GET | liste des avis |
| `admin_avis_delete` | admin | POST | supprimer un avis |

Toutes les actions POST sont protégées par le jeton **CSRF** et par `requireRole()`. Toutes les requêtes SQL sont préparées.

## 5. Fichiers partagés modifiés (modifications minimales, repérables par `[AgriNoVa+]`)

| Fichier | Changement |
|---------|-----------|
| `index.php` | 4 `require`, 3 instances, 5 routes, 4 variables passées aux vues (+82 lignes, rien de supprimé) |
| `controllers/ProduitController.php` | 2 `require` + colonnes promo/avis dans la requête `SELECT` |
| `controllers/CommandeController.php` | panier et commande au prix promo ; baisse de stock sécurisée ; message de refus |
| `models/ProduitModel.php` | attributs/getters ajoutés (rien de supprimé) |
| 8 vues | 1 à 11 lignes chacune : `_produit_card`, `produit_detail`, `panier`, `commande_form`, `mes_produits`, `mes_commandes`, `user_space`, `layout`, `layout_admin` |

**Non modifiés :** `style.css`, `helpers.php`, `validation.js`, `database/agrinova.sql`, tous les autres modules (diagnostic, formations, location, biométrie…).

## 6. Pour annuler une fonctionnalité
Les marqueurs `[AgriNoVa+]` indiquent chaque ligne ajoutée dans un fichier partagé. Les fichiers **nouveaux** peuvent simplement être supprimés ; les tables se retirent avec `DROP TABLE promotion;`, `DROP TABLE avis;` et `DROP TRIGGER trg_produit_stock_positif_insert/update;`.

## 7. Limites connues
- Le tri et le filtre par prix du catalogue portent sur le **prix normal** (pas sur le prix promo).
- La page « Comparer deux produits » affiche le prix normal.
- Les commandes déjà passées gardent leur prix (par conception).
