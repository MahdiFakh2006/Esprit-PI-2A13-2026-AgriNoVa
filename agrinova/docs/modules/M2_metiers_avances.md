# Module 2 — Marketplace : 3 métiers avancés

1. **Notifications SMS intelligentes** (API Twilio, numéros tunisiens +216)
2. **Facturation automatique** avec génération de factures **PDF**
3. **Traduction multilingue des produits avec IA** (français, arabe, anglais — API Claude d'Anthropic)

Les fichiers ajoutés ou modifiés portent la mention `[AgriNoVa+]`. Les fonctionnalités existantes du Marketplace
(catalogue, panier, commandes, stock, promotions, avis, favoris) gardent exactement le même comportement : les
nouveautés s'ajoutent après coup, et chaque appel est protégé (une table manquante ou une erreur Twilio/IA
ne bloque jamais une commande ni une page existante).

---

## 1. Analyse de l'existant (avant modification)

| Table existante | Colonnes utilisées | Usage par les nouveaux métiers |
|---|---|---|
| `utilisateur` | id_utilisateur, nom, prenom, email, telephone | destinataire SMS, client de la facture |
| `categorie` | id_categorie, nom | inchangée (le catalogue la lit toujours) |
| `produit` | id_produit, nom, description, prix, stock, id_categorie, id_vendeur | traductions liées par clé étrangère ; **jamais modifiée** |
| `commande` | id_commande, id_agriculteur, total, statut (`en_attente`/`confirmee`/`annulee`), adresse, ville, code_postal, telephone, mode_paiement, statut_paiement | SMS, facture, suivi de livraison |
| `ligne_commande` | id_commande, id_produit, nom_produit, prix_unitaire, quantite | lignes et montants de la facture |

Constats qui ont guidé la conception :

- Le statut de commande ne connaît que `en_attente / confirmee / annulee`, et les avis, la modification et la
  suppression reposent dessus. Pour « expédiée » et « livrée », on **n'a pas modifié** cette énumération : une
  colonne séparée `commande.statut_livraison` (NULL par défaut) suit la livraison d'une commande confirmée.
- Une commande confirmée n'est plus modifiable : c'est donc le bon moment pour **figer la facture**.
- Les modèles du projet ne contiennent **aucun SQL** (getters/setters seulement) ; le SQL est dans les contrôleurs.
  Les nouveaux `SMSModel`, `FactureModel`, `TraductionModel` respectent cette règle ; les services
  (`SMSService`, `PDFService`, `TraductionAIService`) sont placés dans `controllers/`, comme `Mailer.php`.
- La politique CSP (`index.php`) interdit les scripts dans la page : le JavaScript est dans `assets/js/traduction.js`.

## 2. Fichiers

### Nouveaux

```
config/.htaccess                     bloque l'accès web au dossier des secrets
config/sms_config.example.php        modèle de configuration Twilio (copier en sms_config.php)
config/ai_config.example.php         modèle de configuration IA (copier en ai_config.php)
composer.json                        dépendance : SDK officiel Anthropic (anthropic-ai/sdk)
database/m2_sms_notifications.sql    tables sms_notification, sms_consentement + colonne commande.statut_livraison
database/m2_factures.sql             tables facture, ligne_facture + déclencheurs de protection
database/m2_traductions.sql          table traduction_produit (UNIQUE id_produit + langue)
models/SMSModel.php  models/FactureModel.php  models/TraductionModel.php
controllers/SMSController.php        déclencheurs, anti-doublon, consentement, historique
controllers/SMSService.php           appel HTTP à l'API Twilio, validation des numéros, erreurs
controllers/FactureController.php    génération, numérotation, statuts, autorisations
controllers/PDFService.php           mise en page de la facture PDF
controllers/TraductionController.php demandes de traduction, enregistrement, affichage multilingue
controllers/TraductionAIService.php  appel à l'API Claude (SDK officiel, sortie JSON structurée)
lib/MiniPDF/MiniPDF.php              moteur PDF autonome (API compatible FPDF)
views/admin_sms.php  views/sms_preferences.php
views/admin_factures.php  views/mes_factures.php  views/facture_detail.php
views/traduction_produit.php  views/_traduction_champs.php
assets/css/metiers.css  assets/js/traduction.js
docs/modules/M2_metiers_avances.md   ce document
```

### Modifiés (ajouts uniquement)

| Fichier | Ajout |
|---|---|
| `index.php` | chargement des 3 contrôleurs, nouvelles routes, déclencheurs après `commande_valider`, `commande_annuler`, `admin_commande_statut`, `admin_commande_supprimer`, création/modification de produit, catalogue et fiche produit |
| `controllers/CommandeController.php` | 3 méthodes nouvelles : `changeDeliveryStatus()`, `deliveryStatuses()`, `livraisonLabel()` (aucune méthode existante modifiée) |
| `views/produit_form.php` | bloc « Traduire avec IA » + champs FR/AR/EN |
| `views/catalogue.php` | sélecteur de langue |
| `views/admin_commandes.php` | badges livraison/SMS, boutons « Marquer expédiée / livrée », lien facture |
| `views/mes_commandes.php` | lien facture + PDF, liens « Mes factures » et « Préférences SMS » |
| `views/layout.php`, `views/layout_admin.php` | liens de menu |
| `.gitignore` | `config/mail.php`, `config/sms_config.php`, `config/ai_config.php`, `vendor/` |

## 3. Installation

1. **SQL** — phpMyAdmin → base `agrinova` → onglet SQL, exécuter **une seule fois, dans cet ordre** :
   `database/m2_sms_notifications.sql`, `database/m2_factures.sql`, `database/m2_traductions.sql`.
2. **PHP** : extensions `curl`, `mbstring`, `openssl` et `zlib` activées dans `php.ini` (actives par défaut sous XAMPP).
3. **Twilio** : section 4. Sans configuration, le module SMS fonctionne en **mode simulation**.
4. **IA** : section 5 (`composer install` + clé API).

## 4. Configuration de Twilio (SMS réels)

1. Créer un compte sur <https://www.twilio.com/try-twilio> et vérifier votre propre numéro de mobile.
2. Console Twilio → **Account Info** : copier l'**Account SID** (`AC…`) et l'**Auth Token**.
3. **Phone Numbers → Buy a number** : choisir un numéro capable d'envoyer des SMS (« SMS » coché).
   Un numéro américain convient pour envoyer vers la Tunisie. Vous pouvez aussi créer un **Messaging Service** (`MG…`).
4. **Messaging → Settings → Geo permissions** : cocher **Tunisia** (sinon erreur Twilio 21408).
5. Copier `config/sms_config.example.php` en `config/sms_config.php`, puis renseigner :
   ```php
   const SMS_MODE = 'reel';
   const TWILIO_ACCOUNT_SID = 'AC...';
   const TWILIO_AUTH_TOKEN  = '...';
   const TWILIO_FROM        = '+1XXXXXXXXXX';   // ou TWILIO_MESSAGING_SERVICE_SID = 'MG...'
   const SMS_CA_BUNDLE      = 'C:/xampp/apache/bin/curl-ca-bundle.crt'; // si erreur de certificat SSL sous Windows
   ```
   Les variables d'environnement du même nom (`TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN`…) sont prioritaires (conseillé en production).
6. **Compte d'essai** : Twilio n'envoie qu'aux numéros vérifiés (*Verified Caller IDs*, sinon erreur 21608),
   et préfixe le texte par « Sent from your Twilio trial account ».

**Compatibilité Tunisie (+216)** : `SMSService::normaliserNumero()` accepte `22 123 456`, `+216 22 123 456`,
`0021622123456` ou `21622123456` et produit le format international E.164 `+21622123456` exigé par Twilio.
Seuls les **mobiles** sont acceptés (2x Ooredoo, 4x / 9x Tunisie Télécom, 5x Orange) ; les fixes (7x, 3x) et numéros
spéciaux (8x) sont refusés **avant** l'appel à l'API, avec un message clair. Le texte est translittéré en GSM-7
(`é` → `e`) pour tenir dans 160 caractères par SMS (au lieu de 70 en Unicode). La livraison effective dépend des
opérateurs tunisiens et des règles d'expéditeur : consultez la page *Twilio SMS Guidelines → Tunisia*.

**Sécurité des identifiants** : `config/sms_config.php` est ignoré par Git, `config/.htaccess` interdit l'accès web
au dossier, le jeton n'est jamais affiché (le Back Office montre un SID masqué) et la vérification SSL n'est jamais désactivée.

## 5. Configuration de l'IA de traduction (API Claude d'Anthropic)

1. Installer Composer (<https://getcomposer.org>) puis, à la racine du projet : `composer install`
   (installe le SDK officiel `anthropic-ai/sdk` dans `vendor/`).
2. Identifiants, au choix :
   - **local** : `ant auth login` (connexion par navigateur à un compte Claude Console) — le SDK lit ce profil
     automatiquement si Apache tourne sous votre compte Windows ;
   - **clé API** : créer une clé sur <https://console.anthropic.com> → *API Keys*, copier `config/ai_config.example.php`
     en `config/ai_config.php` et la coller dans `ANTHROPIC_API_KEY` (ou définir la variable d'environnement `ANTHROPIC_API_KEY`).
3. Paramètres de `config/ai_config.php` : `AI_MODEL` (`claude-opus-5-5`), `AI_EFFORT` (`medium`),
   `AI_MAX_APPELS` / `AI_FENETRE_SEC` (limite : 10 demandes par utilisateur toutes les 10 minutes).

Fonctionnement : un seul appel renvoie la langue détectée et les trois versions, sous forme de **JSON contraint
par un schéma** (structured outputs). Le prompt impose de ne rien inventer et de recopier à l'identique nombres,
dosages, unités, marques et références ; le serveur **revérifie** que chaque valeur numérique de l'original est
présente dans chaque traduction et affiche un avertissement sinon. Erreurs gérées : clé invalide, quota (429),
surcharge (529), délai, refus, réponse tronquée, SDK absent, connexion/SSL — toujours avec un message en français.

## 6. Règles métier implémentées

### SMS
- SMS automatique : commande reçue, confirmée, **expédiée**, **livrée**, annulée.
- Historique complet : destinataire, contenu, date, segments, statut `en_attente` → `envoye` / `echec`, mode réel/simulation, SID et statut Twilio, code et message d'erreur.
- **Anti-doublon** : `cle_unicite` UNIQUE (`cmd:12:statut_confirmee`) — rejouer une action ne renvoie jamais le même SMS ; un SMS en échec n'est renvoyé que par l'admin (même ligne, 5 tentatives max).
- **Consentement** : SMS promotionnels uniquement aux clients ayant coché l'option (opt-in, désactivé par défaut), mention de désinscription ajoutée ; les SMS de commande sont transactionnels.
- Mode simulation : aucun appel réseau ; un numéro finissant par `0000` simule une erreur Twilio (pratique pour la démo).

### Factures
- Générée automatiquement quand l'admin **confirme** la commande (la commande est alors figée) ; bouton « Générer les factures manquantes » pour les commandes confirmées avant l'installation.
- Numéro unique `FAC-2026-001` (UNIQUE `numero` et `(annee, sequence)`, séquence lue sous verrou, nouvel essai en cas de collision).
- Une seule facture par commande (UNIQUE `id_commande` + vérification sous verrou `FOR UPDATE`).
- Client et lignes lus en base, copiés dans la facture ; total recalculé depuis `ligne_commande` ; HT/TVA 19 % déduits du TTC.
- Statuts : `payee` dès la création si payée par carte ; sinon `en_attente`, puis `payee` à la livraison (espèces encaissées) ou par l'admin ; `annulee` par l'admin (motif obligatoire) ou si la commande est supprimée (facture conservée).
- Protection : une facture payée/annulée est définitive ; des **déclencheurs MySQL** interdisent toute modification des montants, du numéro, du client et des lignes.
- Autorisations : l'agriculteur n'accède qu'à SES factures (sinon « Facture introuvable »), l'admin à toutes.

### Traductions
- Une traduction par produit et par langue (UNIQUE `id_produit, langue`), liée au produit (clé étrangère, suppression en cascade).
- Le nom et la description originaux ne sont jamais modifiés ; prix, stock et caractéristiques restent ceux du produit.
- L'IA propose, le vendeur vérifie, corrige et **publie** (statut `valide`) ou garde en `brouillon` ; seule une traduction validée est affichée.
- Pas de nouvel appel IA si les trois traductions validées sont à jour (empreinte SHA-256 de l'original), sauf « Régénérer ».
- Traduction « à revoir » signalée quand l'original a changé depuis.
- Catalogue : sélecteur FR / AR / EN (mémorisé en session), arabe affiché de droite à gauche, texte original si aucune traduction.

## 7. Scénarios de test

Comptes (mot de passe `Agri@2026`) : admin@agrinova.tn, karim@agrinova.tn (agriculteur), amel@agrinova.tn (vendeur).

### A. SMS (en mode simulation, puis réel)
1. Karim : ajouter un produit au panier → **Valider la commande** avec le téléphone `22 123 456`.
2. Admin → **Notifications SMS** : une ligne « Commande · commande_creee », statut **Envoyé**, numéro `+21622123456`, mode simulation.
3. Admin → **Commandes** → **Confirmer** : SMS « statut_confirmee » ; puis **Marquer expédiée** et **Marquer livrée** : 2 SMS de plus, badges 📱 sur la commande.
4. Anti-doublon : renvoyer le même formulaire (F5 « Renvoyer ») → aucun 2e SMS identique dans l'historique.
5. Numéro invalide : envoyer un test au `71 123 456` → refusé avant l'envoi (« numéro fixe »). Test au `+216 20 000 000` → statut **Échec** (erreur simulée 21614) → bouton **Renvoyer**.
6. Consentement : Admin → Campagne → « 0 client consentant » ; Karim → Mes commandes → **Préférences SMS** → cocher → la campagne lui est envoyée, avec la mention de désinscription ; décocher → plus d'envoi.
7. Réel : configurer Twilio (section 4), vérifier votre numéro tunisien dans la console, envoyer un **SMS de test** → réception sur le téléphone ; **Actualiser** → statut Twilio `delivered`.

### B. Factures
1. Admin confirme une commande payée par carte → message de succès ; **Factures** : `FAC-2026-001`, statut **Payée**.
2. Commande en espèces confirmée → `FAC-2026-002` **En attente** ; **Marquer livrée** → la facture passe **Payée**.
3. Karim → **Mes factures** : seules ses factures ; **Télécharger (PDF)** → numéro, date, client, produits, quantités, prix unitaires, HT, TVA, TTC.
4. Sécurité : en Karim, ouvrir `index.php?action=facture_pdf&id=<facture d'un autre client>` → « Facture introuvable ».
5. Unicité : re-confirmer / « Générer les factures manquantes » → aucune 2e facture pour la même commande.
6. Protection : facture payée → pas de bouton « Annuler » ; dans phpMyAdmin, `UPDATE facture SET montant_ttc = 1 WHERE id_facture = 1;` → refusé par le déclencheur.
7. Annulation : facture en attente → Annuler avec un motif (< 5 caractères → erreur) → statut **Annulée**, cachet sur le PDF.

### C. Traduction IA (les 3 langues)
1. Amel → **Mes produits → Ajouter** : nom `Capteur d'humidité du sol 3 en 1`, description `Mesure l'humidité de 0 à 100 %, pile 9 V, autonomie 12 mois.`
2. **✨ Traduire avec IA** → langue détectée « Français », champs FR / AR (de droite à gauche) / EN remplis ; les valeurs 3, 0, 100, 9 et 12 sont conservées.
3. Corriger un mot de la version anglaise (source → « IA corrigée »), cocher « J'ai vérifié… les publier », **Ajouter le produit**.
4. Karim → **Catalogue** → **العربية** : nom et description en arabe, alignés à droite, mêmes prix et stock ; **English** : version anglaise ; un produit non traduit reste dans sa langue d'origine.
5. Saisir un produit en arabe ou en anglais → la langue détectée change en conséquence.
6. **Traductions IA** (vendeur ou admin) : filtre « Non traduits », page **Gérer** : modifier, **↻ Régénérer cette langue**, enregistrer en brouillon (disparaît du catalogue), **Supprimer AR** (le catalogue repasse à l'original).
7. Rouvrir le formulaire et recliquer « Traduire » sans rien changer → traductions rechargées **sans appel IA**.
8. Modifier le nom original du produit → badge **À revoir**.
9. Erreurs : clé API invalide → « Clé API Anthropic invalide… » ; 11 clics en 10 minutes → « Limite de traductions atteinte ».
