# Module 6 – Formations agricoles

> Projet **AgriNoVa** – Projet Technologies Web 2A – **Esprit School of Engineering** (2026–2027)

**Responsable :** [Mahdi FakhFakh](https://github.com/MahdiFakh2006)
**Branche Git :** `Mahdi_Fakhfakh`

## Table des matières
- [Objectif](#objectif)
- [Entités et relation](#entités-et-relation)
- [Requêtes SQL principales](#requêtes-sql-principales)
- [Fonctionnalités](#fonctionnalités)
- [Routes du module](#routes-du-module)
- [Contrôles de saisie](#contrôles-de-saisie)
- [Sécurité et rôles](#sécurité-et-rôles)
- [Fichiers du module](#fichiers-du-module)
- [Scénarios de test](#scénarios-de-test)
- [Captures d’écran](#captures-décran)

## Objectif

Permettre aux agriculteurs d’apprendre à utiliser le matériel intelligent (capteurs, drones, IA) et à mieux gérer l’eau,
grâce à des formations proposées par les vendeurs (formateurs) et validées par l’administrateur.
Ce module contribue à l’**ODD 6** (eau propre) et à l’**ODD 9** (innovation accessible).

## Entités et relation

| Entité | Attribut | Type | Description |
|---|---|---|---|
| **Formation** | `id_formation` | INT, PK | Identifiant |
| | `titre` | VARCHAR(150) | Titre de la formation |
| | `theme` | VARCHAR(80) | Irrigation, drones, IA, agriculture biologique… |
| | `date_formation` | DATETIME | Date et heure de la séance |
| | `places_max` | INT | Nombre de places (1 à 200) |
| | `support_cours` | VARCHAR(255) | Fichier PDF du support (facultatif) |
| | `statut` | ENUM | `en_attente`, `validee`, `annulee` |
| | `id_formateur` | INT, FK → utilisateur | Vendeur qui anime la formation |
| **Inscription** | `id_inscription` | INT, PK | Identifiant |
| | `id_formation` | INT, FK → formation | Formation concernée |
| | `id_agriculteur` | INT, FK → utilisateur | Agriculteur inscrit |
| | `date_inscription` | DATETIME | Date de l’inscription |
| | `note_avis` | TINYINT | Avis de 1 à 5 (après la formation) |
| | `statut` | ENUM | `inscrit`, `present`, `absent`, `annule` |

**Relation :** une formation reçoit plusieurs inscriptions → **Formation 1 — 0..\* Inscription** (clé étrangère `id_formation`).
Contrainte `UNIQUE (id_formation, id_agriculteur)` : un agriculteur ne peut pas s’inscrire deux fois à la même formation.

```mermaid
classDiagram
    class Formation {
        -int id_formation PK
        -string titre
        -string theme
        -datetime date_formation
        -int places_max
        -string support_cours
        -enum statut
        -int id_formateur FK
    }
    class Inscription {
        -int id_inscription PK
        -int id_formation FK
        -int id_agriculteur FK
        -datetime date_inscription
        -int note_avis
        -enum statut
    }
    class Utilisateur {
        -int id_utilisateur PK
    }
    Formation "1" -- "0..*" Inscription : reçoit
    Utilisateur "1" -- "0..*" Formation : anime
    Utilisateur "1" -- "0..*" Inscription : s'inscrit
```

## Requêtes SQL principales

**Jointure – places restantes des formations validées à venir**
```sql
SELECT f.titre, f.theme, f.date_formation,
       f.places_max - COUNT(i.id_inscription) AS places_restantes
FROM formation f
LEFT JOIN inscription i
       ON i.id_formation = f.id_formation AND i.statut <> 'annule'
WHERE f.statut = 'validee' AND f.date_formation >= NOW()
GROUP BY f.id_formation
ORDER BY f.date_formation;
```

**Jointure – « Mes formations » d’un agriculteur**
```sql
SELECT f.titre, f.date_formation, f.support_cours, i.statut, i.note_avis
FROM inscription i
JOIN formation f ON i.id_formation = f.id_formation
WHERE i.id_agriculteur = :id
ORDER BY f.date_formation DESC;
```

**Statistiques Back Office – taux de remplissage et note moyenne**
```sql
SELECT f.titre,
       ROUND(COUNT(i.id_inscription) * 100 / f.places_max) AS taux_remplissage,
       ROUND(AVG(i.note_avis), 1) AS note_moyenne
FROM formation f
LEFT JOIN inscription i ON i.id_formation = f.id_formation AND i.statut <> 'annule'
GROUP BY f.id_formation;
```

## Fonctionnalités

### Front Office
| Fonctionnalité | Rôle |
|---|---|
| Calendrier des formations validées, filtre par thème et recherche par titre | agriculteur, vendeur |
| Fiche détaillée : date, formateur, places restantes | agriculteur |
| Inscription en un clic, annulation avant la date | agriculteur |
| « Mes formations » : historique, téléchargement du support, avis de 1 à 5 | agriculteur |
| Proposer une formation (statut `en_attente`) et voir ses inscrits | vendeur |

### Back Office
| Fonctionnalité | Rôle |
|---|---|
| CRUD complet des formations | admin |
| Validation ou annulation des formations proposées | admin |
| Liste des inscrits par formation, marquage présent / absent | admin |
| Statistiques : taux de remplissage, note moyenne, thèmes les plus demandés | admin |

## Routes du module

| Action (`index.php?action=...`) | Méthode | Rôle | Description |
|---|---|---|---|
| `formations` | GET | agriculteur, vendeur | Calendrier des formations |
| `formation_detail&id=` | GET | agriculteur, vendeur | Fiche d’une formation |
| `formation_inscrire` | POST | agriculteur | Inscription |
| `formation_annuler` | POST | agriculteur | Annulation d’une inscription |
| `mes_formations` | GET | agriculteur | Mes inscriptions |
| `formation_avis` | POST | agriculteur | Note de 1 à 5 |
| `formation_proposer` | GET / POST | vendeur | Proposer une formation |
| `admin_formations` | GET | admin | Liste et statistiques |
| `admin_formation_create` / `admin_formation_edit&id=` | GET / POST | admin | Ajout / modification |
| `admin_formation_delete` / `admin_formation_statut` | POST | admin | Suppression / validation |
| `formation_modifier&id=` / `formation_retirer` | GET / POST | vendeur | Modifier ou retirer sa formation (tant qu’elle est en attente) |
| `formation_inscrits&id=` | GET | vendeur | Inscrits de ses formations (e-mails masqués) |
| `formation_support&id=` | GET | admin, formateur, inscrits | Téléchargement du PDF après contrôle des droits |
| `admin_inscrits&id=` | GET | admin | Inscrits d’une formation |
| `admin_inscription_statut` | POST | admin | Marquer présent / absent (le jour de la formation ou après) |

## Contrôles de saisie

Chaque champ est vérifié **en JavaScript** (`data-rules`, fichier `assets/js/validation.js`) **et en PHP** (contrôleur).

| Champ | Règle JavaScript (`data-rules`) | Contrôle PHP |
|---|---|---|
| Titre | `required\|minlen:3\|maxlen:150` | longueur entre 3 et 150 |
| Thème | `required` | valeur dans la liste autorisée |
| Date | `required\|date\|futuredate` | date valide et future |
| Places | `required\|integer\|min:1\|max:200` | entier entre 1 et 200 |
| Support de cours | — | PDF uniquement, 5 Mo maximum |
| Note d’avis | `required\|integer\|min:1\|max:5` | entier entre 1 et 5, formation déjà passée |

**Règles métier vérifiées côté serveur**
- Inscription refusée si la formation est complète, passée, annulée ou non validée.
- Double inscription impossible (contrainte `UNIQUE` + vérification dans le contrôleur).
- Un vendeur ne voit et ne modifie que ses propres formations, et seulement tant qu’elles sont en attente.
- Une formation avec des inscrits ne se supprime pas : l’administrateur l’annule.
- Le nombre de places ne peut pas descendre sous le nombre d’inscrits.
- Une formation passée ne peut pas être validée ; les présences se marquent le jour même ou après.
- Inscription dans une transaction avec verrou (`FOR UPDATE`) : deux agriculteurs ne peuvent pas prendre la dernière place en même temps.
- Après une désinscription, l’agriculteur peut se réinscrire (la ligne existante est réactivée, contrainte `UNIQUE` respectée).

## Sécurité et rôles

- `AuthController::requireRole(...)` en première ligne de chaque action (voir tableau des routes).
- Jeton CSRF (`csrf_token`) dans tous les formulaires POST, vérifié avec `AuthController::verifyCsrfToken()`.
- Requêtes préparées PDO uniquement ; affichage avec `e()` (`htmlspecialchars`).
- L’identifiant de l’agriculteur vient de la session (`AuthController::currentUserId()`), jamais du formulaire.
- Support de cours : PDF vérifié par son contenu (`finfo` + signature `%PDF-`), 5 Mo maximum, nom aléatoire,
  dossier `uploads/formations/` fermé (`Require all denied`) : le fichier n’est servi que par `formation_support`
  après contrôle des droits (admin, formateur, agriculteur inscrit).

## Installation

1. phpMyAdmin → base `agrinova` → onglet **SQL** → coller le contenu de `database/m6_formations.sql` → **Exécuter**
   (ajoute la colonne `statut` et des formations de démonstration ; le script peut être relancé sans risque).
2. Comptes de test : `karim@agrinova.tn` (agriculteur), `amel@agrinova.tn` (vendeur), `admin@agrinova.tn`.

## Fichiers du module

```
models/FormationModel.php            # attributs privés + getters/setters + fromArray()
models/InscriptionModel.php
controllers/FormationController.php  # CRUD formations, validation, statistiques
controllers/InscriptionController.php# inscription, annulation, avis, présences
views/formations.php                 # Front Office : calendrier
views/formation_detail.php
views/mes_formations.php
views/formation_form.php             # proposition par le vendeur
views/admin_formations.php           # Back Office : liste + statistiques
views/admin_formation_form.php
views/formation_inscrits.php         # inscrits : vendeur (lecture) et admin (présences)
views/_formation_fields.php          # champs communs des formulaires
assets/css/formations.css
database/m6_formations.sql           # statut de validation + données de démonstration
uploads/formations/.htaccess         # dossier des PDF fermé au navigateur
```

## Scénarios de test

| # | Scénario | Résultat attendu |
|---|---|---|
| 1 | Agriculteur `karim@agrinova.tn` s’inscrit à une formation validée | Inscription enregistrée, places restantes −1 |
| 2 | Il tente de s’inscrire une 2ᵉ fois | Message « Vous êtes déjà inscrit » |
| 3 | Inscription à une formation complète | Refusée |
| 4 | Vendeur `amel@agrinova.tn` propose une formation avec une date passée | Erreur JavaScript puis PHP |
| 5 | La formation proposée n’apparaît qu’après validation par l’admin | Statut `en_attente` → `validee` |
| 6 | Agriculteur tape `index.php?action=admin_formations` | Page 403 |
| 7 | Formulaire envoyé sans `csrf_token` (F12) | « Jeton de sécurité invalide » |

## Captures d’écran

| Calendrier (Front Office) | Gestion (Back Office) |
|---|---|
| ![Calendrier des formations](../captures/m6-front.png) | ![Gestion des formations](../captures/m6-back.png) |

## Outil IA : assistant des formations (chatbot relié à la base)

Script SQL : `database/m6_chatbot_calendrier.sql` (à importer après `m6_formations.sql`).

| Élément | Fichier |
|---|---|
| Table `chatbot_message` (Utilisateur 1 — N Message), colonnes `formation.niveau` et `formation.programme` | `database/m6_chatbot_calendrier.sql` |
| Entité | `models/ChatbotMessageModel.php` |
| Logique (compréhension, recommandation, résumé) | `controllers/ChatbotFormationController.php` |
| Fenêtre de discussion | `views/_chatbot_formations.php`, `assets/js/chatbot-formations.js`, `assets/css/chatbot.css` |
| Routes | `formation_chatbot` (POST, JSON), `formation_chatbot_effacer` (POST) |

**Comment l’assistant « comprend »**
1. Le message est normalisé (minuscules, sans accents), puis chaque intention reçoit un score selon les mots-clés trouvés : recommander, résumer, calendrier, mes inscriptions, aide, salutation.
2. Il détecte le **niveau** annoncé (« je suis débutant », « expert »…) et les **thèmes** cités (drones, irrigation, compost…).
3. Sans niveau annoncé, il **estime le niveau depuis la base** : nombre de formations suivies et niveau le plus haut déjà suivi (jointure `inscription ⨝ formation`).

**Recommandation** : chaque formation validée à venir (non complète, pas déjà inscrit) reçoit un score : niveau identique +3, niveau voisin +1, thème demandé +4, thème déjà suivi +1, utilisation du Diagnostic IA (M3) +1 pour le thème IA, session dans moins de 30 jours +0,5, 3 places ou moins +0,5. Les 3 meilleures sont affichées avec leurs raisons.

**Résumé d’une formation passée** : résumé automatique par extraction. Chaque phrase du programme reçoit la fréquence moyenne de ses mots dans tout le texte (hors mots vides), et les 2 meilleures sont gardées dans leur ordre. On ajoute les mots-clés, le nombre de présents, la note moyenne, la note de l’agriculteur, et la suite logique (même thème, niveau supérieur ou égal).

**Sécurité** : réservé aux agriculteurs, jeton CSRF sur chaque message, 300 caractères au plus, 8 messages par minute au plus, texte affiché avec `textContent` (pas d’injection HTML).

## Métier avancé : calendrier mensuel

- Route `formations_calendrier&mois=AAAA-MM` : grille du lundi au dimanche, mois précédent / suivant, aujourd’hui en évidence, couleur par thème, formations « inscrit », « complet » ou « passée » distinguées. Sur téléphone, la grille devient une liste.
- `FormationController::calendrierMois()` : une requête sur le mois, formations regroupées par jour.
- Route `formation_ics&id=` : fichier `.ics` (iCalendar) pour ajouter la formation à l’agenda du téléphone.
- Les formulaires de formation (vendeur et admin) ont deux champs de plus : **niveau** (liste) et **programme** (facultatif, 30 à 3 000 caractères), contrôlés en JavaScript et en PHP.

| # | Scénario | Résultat attendu |
|---|---|---|
| 8 | Karim écrit « Je suis débutant, que me conseilles-tu ? » | 3 formations de niveau Débutant d’abord, avec leurs raisons |
| 9 | Karim écrit « Résume ma dernière formation » | Résumé de « Compost et engrais naturels » + suite logique |
| 10 | Message vide ou de plus de 300 caractères | Message d’erreur, rien n’est enregistré |
| 11 | Calendrier, mois de décembre 2026 | Formations le 15, le 17 et le 22 |
| 12 | Admin enregistre une formation avec le niveau « expert » (F12) | « Choisissez un niveau de la liste. » |
