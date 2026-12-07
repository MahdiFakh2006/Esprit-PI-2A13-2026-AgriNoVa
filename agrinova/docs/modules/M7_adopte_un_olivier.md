# M7 – Adopte un olivier (Olive Tree Sponsorship)

## Aperçu (Overview)

Le module **Adopte un olivier** fait partie d’**AgriNoVa**, une plateforme numérique agricole conçue pour soutenir l'agriculture durable en Tunisie.

Ce module permet à des citoyens, en Tunisie ou à l’étranger, de parrainer un olivier chez un agriculteur pour une saison donnée. L’agriculteur obtient ainsi un revenu stable pour cultiver de façon durable, tandis que le parrain suit l’évolution de son arbre et reçoit une part de la récolte.

## Objectifs

- Assurer un revenu stable aux agriculteurs pratiquant une agriculture durable.
- Permettre aux agriculteurs de proposer leurs oliviers au parrainage.
- Permettre aux parrains de découvrir et parrainer des oliviers selon la région et la variété.
- Assurer un suivi transparent de l’arbre à travers un journal (photos, saisons, récolte).
- Garantir la fiabilité des offres grâce à la validation des arbres par l'administrateur.
- Éviter les doublons grâce à la gestion d'un seul parrainage actif par arbre.

## Rôles des utilisateurs

### 1. Parrain

- Parcourir la carte et la liste des oliviers disponibles à l'adoption.
- Filtrer les oliviers par région et par variété.
- Consulter les détails et le journal d'un olivier.
- Parrainer un olivier (pour soi ou offert en cadeau).
- Consulter ses parrainages personnels et suivre son arbre.

### 2. Agriculteur

- Proposer ses oliviers au parrainage.
- Modifier ou gérer les informations de ses arbres proposés.
- Publier des photos et des mises à jour sur la récolte dans le journal de l'arbre.
- Consulter l'état de parrainage de ses oliviers.

### 3. Administrateur

- Valider les oliviers proposés par les agriculteurs avant leur publication.
- Superviser et gérer les parrainages actifs.
- Consulter les statistiques (revenus reversés aux agriculteurs, parrainages par région).
- Assurer le suivi global du module.

## Front Office

Le Front Office permet aux utilisateurs d'accéder aux fonctionnalités principales du module :

- Affichage de la carte et de la liste des oliviers validés à adopter.
- Filtrage des oliviers par région et par variété.
- Consultation des détails d'un olivier et de son journal (photos, saisons, récolte).
- Souscription d'un parrainage (ou parrainage offert en cadeau).
- Consultation de ses parrainages personnels (Parrain).
- Proposition d'oliviers et publication des suivis de récolte (Agriculteur).

## Back Office

Le Back Office permet la gestion administrative du module :

- Validation des oliviers proposés par les agriculteurs.
- Gestion et supervision des arbres enregistrés.
- Suivi des parrainages actifs.
- Consultation des statistiques : revenus reversés aux agriculteurs et parrainages par région.

## Structure de la base de données

### 1. Arbre (`arbre`)

| Champ | Description |
| --- | --- |
| `id_arbre` | Clé primaire |
| `id_agriculteur` | Identifiant de l'agriculteur (clé étrangère) |
| `variete` | Variété de l'olivier |
| `age_ans` | Âge de l'olivier en années |
| `region` | Région de culture de l'arbre |
| `prix_annuel` | Tarif annuel du parrainage |

### 2. Parrainage (`parrainage`)

| Champ | Description |
| --- | --- |
| `id_parrainage` | Clé primaire |
| `id_arbre` | Identifiant de l'olivier (clé étrangère) |
| `id_parrain` | Identifiant du parrain (clé étrangère) |
| `date_debut` | Date de début du parrainage |
| `duree_mois` | Durée du parrainage en mois |
| `statut` | Statut de la réservation / du parrainage |

## Règles de gestion et contrôles de saisie

- La variété et la région de l'olivier sont obligatoires.
- L'âge de l'arbre doit être supérieur ou égal à 0 (`age_ans >= 0`).
- Le prix annuel doit être strictement positif (`prix_annuel > 0`).
- Seuls les arbres validés par l’administrateur sont visibles sur la carte publique.
- Chaque parrainage doit être associé à un arbre validé et existant.
- La durée du parrainage doit être comprise entre 1 et 36 mois (`1 <= duree_mois <= 36`).
- La date de début du parrainage doit être valide.
- Un arbre ne peut avoir qu’un seul parrainage actif à la fois.
- Un parrain doit être authentifié avant d'effectuer un parrainage.
- Un agriculteur ne peut publier des photos et des informations de récolte que sur ses propres arbres.

## Accès selon le rôle (Role-Based Access)

| Fonctionnalité | Rôle autorisé |
| --- | --- |
| Consulter la carte des oliviers | Parrain |
| Parrainer un arbre | Parrain |
| Suivre le journal de son arbre | Parrain |
| Proposer ses arbres au parrainage | Agriculteur |
| Publier photos et récolte | Agriculteur |
| Valider les arbres proposés | Administrateur |
| Gérer les parrainages et statistiques | Administrateur |

## Exemple de requête SQL

Récupérer les parrainages actifs et les revenus générés par région :

```sql
SELECT a.region, COUNT(*) AS nb, SUM(a.prix_annuel) AS total
FROM parrainage p
JOIN arbre a
    ON p.id_arbre = a.id_arbre
WHERE p.statut = 'actif'
GROUP BY a.region;
```

## Structure des fichiers du module

```text
M7/
│
├── models/
│   ├── ArbreModel.php
│   └── ParrainageModel.php
│
├── controllers/
│   ├── ArbreController.php
│   └── ParrainageController.php
│
├── views/
│   ├── oliviers.php
│   ├── arbre_detail.php
│   ├── mes_parrainages.php
│   ├── mes_arbres.php
│   ├── admin_arbres.php
│   └── admin_parrainages.php
│
└── README.md
```

## Technologies utilisées

- **PHP** : Logique métier et gestion des fonctionnalités (architecture MVC, PDO).
- **MySQL** : Stockage et gestion des données.
- **HTML** : Structure des interfaces.
- **CSS** : Mise en forme des interfaces.
- **JavaScript** : Interactions dynamiques et validation côté client.

## Informations sur le module

| Détail | Information |
| --- | --- |
| **Projet** | AgriNoVa |
| **Module** | M7 – Adopte un olivier |
| **Responsable** | Amine Kochbati |
| **Entités principales** | Arbre, Parrainage |

---

*AgriNoVa – L’intelligence au service de la terre.*
## Outil IA : prévision de récolte + recommandation d’olivier

| Élément | Fichier |
|---|---|
| Modèle de prévision et recommandation | `controllers/OlivierIAController.php` |
| Bloc « Quel olivier vous correspond ? » + prévision sur chaque carte | `views/oliviers.php` |
| Carte « Prévision IA » et simulation du parrainage | `views/arbre_detail.php`, `assets/js/parrainage.js` |
| Oliviers de démonstration | `database/m7_ia_demo.sql` |

**Prévision de récolte** (modèle agronomique à plusieurs facteurs) :
- olives (kg) = production selon l’âge × facteur variété × pluie de la région × alternance ;
- **âge** : pas d’olives avant 4 ans, montée jusqu’à 35 kg/an à 16 ans, pleine production jusqu’à 60 ans, puis lente baisse ;
- **variété** : facteur de production et rendement en huile (Chemlali 21 %, Chetoui 18 %, Zalmati 22 %…) ;
- **région** : nord × 1,15 (plus de pluie), centre × 1, sud × 0,8, avec la période de récolte de chaque zone ;
- **alternance** : l’olivier produit beaucoup une année sur deux (× 1,12 / × 0,88) ;
- **apprentissage** : si le journal contient une récolte réelle (« Récolte 2025 : 31 kg »), le modèle corrige sa prévision pour cet arbre (moitié modèle, moitié réel). La confiance passe alors de « moyenne » à « élevée », et la fourchette se resserre de ±20 % à ±12 % ;
- huile (L) = olives × rendement ÷ 0,916.

**Recommandation pour le parrain** : objectif (le plus d’huile pour son budget, un jeune arbre ou un arbre ancien), région, budget maximum, et oliviers déjà parrainés exclus. Le score tient compte de l’huile par dinar, de l’objectif, de la région, d’une région nouvelle pour sa collection (jointure `parrainage ⨝ arbre`) et d’une récolte réelle publiée.

## Métier avancé : simulation du parrainage (travail d’Amine, V2)

- `Parrainage::calculerMontantTotal()` : remise de 5 % à partir de 12 mois, 15 % à partir de 24 mois.
- `Parrainage::calculerImpactEcologique()` : huile produite pendant le parrainage (prévision IA de l’arbre) et CO₂ absorbé.
- Le résultat se met à jour en direct quand la durée change. Il est affiché aussi dans « Mes parrainages » (total après remise et impact prévu).

| # | Scénario | Résultat attendu |
|---|---|---|
| 1 | Chetoui de Béja, durée 24 mois | 300 DT − 15 % = **255 DT** |
| 2 | Olivier avec « Récolte 2026 : 38 kg » dans son journal | « Le modèle a appris de la récolte publiée », confiance élevée |
| 3 | Objectif « ancien », centre, budget 200 DT | Chemlali de Sfax (120 ans) en premier |
| 4 | Budget 60 DT, région nord | « Aucun olivier libre ne correspond… » |

## Outil IA : carte intelligente des oliviers (carte réelle)

| Élément | Fichier |
|---|---|
| Carte réelle (fond OpenStreetMap, déplacement, zoom, clic) | `assets/js/carte-reelle.js` |
| Calculs (positions, Haversine, zone recommandée, contrôle des coordonnées) | `controllers/CarteOlivierController.php` |
| Carte du catalogue + zone recommandée + oliviers proches | `views/_carte_oliviers.php`, `assets/js/carte-oliviers.js` |
| Petite carte sur la fiche de l’olivier | `views/arbre_detail.php` |
| L’agriculteur place son olivier en cliquant sur la carte | `views/mes_arbres.php` (champs `latitude`, `longitude`) |
| Colonnes GPS + positions de démonstration | `database/m7_carte.sql` |

- **Deux fonds de carte**, au choix avec le bouton Satellite / Plan :
  - **Satellite** : l’**API MapTiler** (`https://api.maptiler.com/maps/hybrid/256/{z}/{x}/{y}.jpg?key=…`), avec les images satellite, les routes et les noms de lieux. La clé est dans `config/maps.php`, ignoré par git (modèle : `config/maps.example.php`). Dans MapTiler Cloud, elle est limitée à l’origine du site.
  - **Plan** : les tuiles OpenStreetMap, sans clé. Sans clé MapTiler, seul le plan est proposé.
- **Carte réelle** : écrite **sans bibliothèque** dans `carte-reelle.js`, avec la projection **Web Mercator** (celle de Google Maps et d’OpenStreetMap). Au zoom z, le monde mesure 256 × 2^z pixels : x = (longitude + 180) / 360 × taille et y = (1 − ln(tan φ + 1/cos φ) / π) / 2 × taille. La carte affiche les tuiles 256 × 256 visibles, se déplace à la souris ou au doigt, et zoome avec la molette ou les boutons.
- **Sécurité** : la politique CSP du site n’autorise que **deux** sources extérieures, et seulement pour les images : `https://api.maptiler.com` et `https://tile.openstreetmap.org`. Aucun script extérieur et aucun script dans la page : les données passent par des attributs `data-` et sont affichées avec `textContent`.
- **Hors ligne** : si aucune tuile ne charge, la carte **simplifiée en SVG** (dessinée par PHP) s’affiche à la place, avec les mêmes oliviers.
- **Position de l’olivier** : l’agriculteur clique sur la carte en proposant son olivier. Le serveur vérifie que les deux coordonnées sont fournies et qu’elles sont dans la Tunisie. Sans position, l’olivier est placé au chef-lieu de son gouvernorat (spirale, angle d’or), et la fiche l’indique comme « position approximative ».
- **Couleur = score de l’IA** : litres d’huile prévus (`OlivierIAController::prevoirRecolte`) par dinar payé, ramenés sur 100. Or ≥ 70, argent ≥ 40, bronze en dessous, violet si l’olivier est déjà parrainé. Un clic sur un olivier ouvre sa fiche résumée.
- **Zone recommandée** : le gouvernorat dont les oliviers **libres** ont le meilleur indice moyen est entouré sur la carte.
- **Oliviers proches** : le parrain choisit son gouvernorat. La distance réelle à chaque olivier libre est calculée avec la **formule de Haversine** :
  d = 2R · arcsin(√(sin²(Δφ/2) + cos φ₁ · cos φ₂ · sin²(Δλ/2))), avec R = 6 371 km.
  Les 5 plus proches sont listés ; ceux à moins de 120 km sont marqués « visite possible » et le cercle de 120 km est tracé.

## Métier avancé : calcul de l’investissement

`Parrainage::calculerInvestissement($prixAnnuel, $dureeMois, $huileAnnuelle, $prixHuile = 25)` :

| Grandeur | Formule |
|---|---|
| Coût net | (prix annuel ÷ 12) × durée × (1 − remise) ; remise 5 % dès 12 mois, 15 % dès 24 mois |
| Huile reçue | huile prévue par l’IA × durée ÷ 12 |
| Valeur de l’huile | huile reçue × prix du litre au marché (25 DT par défaut, modifiable) |
| Gain | valeur − coût net |
| Rendement | gain ÷ coût net × 100 |
| Coût par litre = seuil de rentabilité | coût net ÷ huile reçue |
| Économie par rapport au marché | (prix marché − coût par litre) ÷ prix marché × 100 |
| Retour | coût net ÷ (valeur de l’huile par mois), arrondi au mois supérieur |

Sur la fiche de l’olivier, tout se recalcule en direct quand la durée ou le prix de l’huile change. « Mes parrainages » affiche le rendement de chaque parrainage.

| # | Scénario | Résultat attendu |
|---|---|---|
| 5 | Parrain habitant Sousse | Oueslati de Kairouan à environ 60 km, « visite possible », cercle de 120 km sur la carte |
| 8 | Agriculteur clique en mer pour placer son olivier | « Cliquez sur la carte, à l’intérieur de la Tunisie… » |
| 9 | Pas d’internet | Carte simplifiée (SVG) avec les mêmes oliviers |
| 6 | Chetoui de Béja, 24 mois, huile à 25 DT/L | coût 255 DT, gain positif, rendement affiché |
| 7 | Même olivier, huile à 12 DT/L | gain négatif en rouge (−16,2 %) : pas rentable sous le seuil |
