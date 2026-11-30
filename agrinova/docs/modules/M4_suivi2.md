# M4 – Préparation du Suivi 2

## 1. Cartes du Project Board (À faire → En cours → En revue → Terminé)

| # | Carte | Livrable |
|---|---|---|
| M4-1 | Modèles `EquipementModel` et `ReservationModel` | attributs privés, getters/setters, `fromArray()` |
| M4-2 | `EquipementController` : CRUD + recherche, filtres, tri, pagination | requêtes préparées PDO |
| M4-3 | `ReservationController` : CRUD + jointure equipement ⨝ utilisateur | liste, création, modification, annulation |
| M4-4 | Règles simples : validation PHP (`Validator`) | RS1 → RS13 |
| M4-5 | Validation JavaScript (`data-rules` + règle `notbefore`) | formulaires équipement et réservation |
| M4-6 | Front Office agriculteur : catalogue, fiche, réservation, mes réservations | 4 vues |
| M4-7 | Front Office vendeur : mes équipements, réservations reçues | 3 vues |
| M4-8 | Back Office admin : équipements (CRUD + stats), réservations (supervision) | 2 vues |
| M4-9 | Menus : `layout.php`, `layout_admin.php`, `user_space.php` | liens du module |
| M4-10 | Règles avancées : tarif dégressif, calendrier, cycle de vie, annulation encadrée | RA1 → RA8 |
| M4-11 | Jeu de données `database/m4_donnees_test.sql` | scénarios de test |
| M4-12 | Documentation `docs/modules/M4_location.md` + captures d’écran README | |

## 2. Historique de commits conseillé (un commit = une idée, sur la branche `module4-location`)

```text
M4 : modèles Equipement et Reservation (attributs privés, fromArray)
M4 : EquipementController, CRUD avec requêtes préparées
M4 : ReservationController, création avec contrôle de chevauchement
M4 : jointure reservation/equipement/utilisateur pour les listes
M4 : validation PHP et JavaScript des formulaires (règle notbefore)
M4 : vues Front Office agriculteur (catalogue, fiche, réservation)
M4 : vues Front Office vendeur (mes équipements, réservations reçues)
M4 : vues Back Office (équipements, réservations, statistiques)
M4 : menus du module dans layout, layout_admin et user_space
M4 : règles avancées (tarif dégressif, cycle de vie, annulation encadrée)
M4 : jeu de données de test et documentation
```

## 3. Scénarios de test (après import de `agrinova.sql` puis `m4_donnees_test.sql`)

Mot de passe de tous les comptes : `Agri@2026`.

| Compte | Scénario | Résultat attendu |
|---|---|---|
| karim@agrinova.tn (agriculteur) | Réserver le drone pendant J+4 → J+6 | Refusé : chevauchement, la prochaine date libre est affichée |
| karim@agrinova.tn | Réserver le motoculteur sur 15 jours | Remise de 15 % affichée en direct et enregistrée |
| karim@agrinova.tn | Date de fin avant la date de début | Message d’erreur JS, puis PHP si le JS est désactivé |
| karim@agrinova.tn | Créer une 4ᵉ demande en attente | Refusé : 3 demandes en attente au maximum |
| amel@agrinova.tn (vendeur) | Accepter / refuser une demande en attente | Statut mis à jour ; une demande déjà traitée ne peut plus l’être |
| amel@agrinova.tn | Passer le drone en « maintenance » | Refusé : une réservation acceptée est à venir |
| amel@agrinova.tn | Supprimer le tracteur | Refusé : une demande en attente existe |
| admin@agrinova.tn | Back Office → Équipements | Taux d’occupation, chiffre d’affaires, CRUD |
| admin@agrinova.tn | Back Office → Réservations | Filtre par statut, annulation, suppression de l’historique |

## 4. Questions à poser au coach

1. Le tarif dégressif modifie la formule `tarif × jours` du cahier des charges : est-ce accepté comme règle avancée ?
2. La caution doit-elle être encaissée dans l’application, ou seulement affichée ?
3. Faut-il une notification (e-mail ou tableau de bord) quand le vendeur décide d’une demande ?
4. Faut-il un paiement en ligne simulé ou un contrat PDF pour la suite ?
