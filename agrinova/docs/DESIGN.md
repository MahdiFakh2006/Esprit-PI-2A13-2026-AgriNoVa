# Charte graphique « AgriNoVa Pro »

Reprise de la maquette *AgriNoVa – Front & Back Office Premium* (Claude Design).

| Élément | Valeur |
|---|---|
| Vert profond (boutons, liens) | `#0F5132` |
| Menthe (accent) | `#86E3CE` |
| Vert nuit (accueil) | `#06120D` |
| Vert forêt (barre latérale BO) | `#0B1F15` |
| Texte | `#0B1410` |
| Bordures | `#E1E6E2` |
| Fond FO / BO | `#F4F6F4` · crème `#F4F1EA` (connexion) |
| Polices | Inter (texte), Inter Display (titres) — fichiers locaux dans `assets/fonts/` |

**Pourquoi des polices locales ?** L'en-tête `Content-Security-Policy` (`default-src 'self'`) interdit Google Fonts.

## Fichiers

| Fichier | Rôle |
|---|---|
| `assets/css/style.css` | Charte commune : variables, boutons, formulaires, tableaux, cartes, FO, BO, M2, M5 |
| `assets/css/accueil.css` | Page d'accueil publique (animations CSS uniquement) |
| `views/accueil.php` | Accueil visiteur (`index.php?action=accueil`), prochaines formations réelles (M6) |
| `views/layout.php` | En-tête FO : menu selon le rôle, page courante soulignée, panier, initiales |
| `views/layout_admin.php` | BO : barre latérale vert forêt avec icônes, fil d'Ariane |
| `assets/css/diagnostic.css`, `formations.css`, `oliviers.css`, `biometrie.css` | Ajustés à la charte |

Les noms de classes CSS des vues n'ont pas changé : chaque module garde ses vues telles quelles.
Aucun JavaScript ajouté : la CSP bloque les scripts en ligne, les effets sont en CSS
(et désactivés si le système demande « réduire les animations »).

## Écrans des modules (maquette « Front & Back Office Premium »)

| Écran | Fichiers | Ce qui vient de la maquette |
|---|---|---|
| FO · Marketplace (M2) | `views/catalogue.php` | Bandeau, choix Acheter / Louer, filtres sur le côté, conseil diagnostic |
| FO · Location (M4) | `views/equipements.php`, `assets/js/simulateur.js` | Bandeau sombre, **simulateur acheter ou louer**, frise des 4 étapes |
| FO · Diagnostic IA (M3) | `views/diagnostic.php` | Nouvelle analyse + carte « Dernier résultat », tableau « Mes analyses » |
| FO · Formations (M6) | `views/formations.php` | Bandeau, prochaine session avec compte à rebours, calendrier, attestation |
| FO · Adopte un olivier (M7) | `views/oliviers.php` | Bandeau violet en 3 étapes, cartes d’oliviers, « Ce que voit un parrain » |
| BO · Utilisateurs (M1) | `views/admin_users.php` | Indicateurs, filtre par rôle, fiche utilisateur à droite |
| BO · Produits (M2) | `views/admin_produits.php` | Indicateurs, filtre par catégorie, catégories et ruptures à droite |
| BO · Analyses IA (M3) | `views/admin_analyses.php` | Maladies les plus détectées, détail de l’analyse à droite |
| BO · Locations (M4) | `views/admin_reservations.php` | **Planning du mois**, demandes, occupation par équipement |
| BO · Réclamations (M5) | `views/admin_reclamations.php`, `views/admin_reclamation_detail.php` | Boîte de réception : tickets à gauche, conversation à droite |
| BO · Formations (M6) | `views/admin_formations.php` | Sessions planifiées, inscrits de la session à droite |
| BO · Parrainages (M7) | `views/admin_parrainages.php` | Arbres à valider, durée écoulée, revenus par région |

Les composants communs (bandeaux `fo-hero`, frise `steps4`, colonnes `bo-split`, puces `bo-chips`)
sont à la fin de `assets/css/style.css`. Le Back Office accepte `$subtitle` (sous le titre) et
`$topActions` (boutons en haut à droite) dans chaque vue.

## Un seul habillage pour tout le site
La page d'accueil (`views/accueil.php`) est ouverte à tous : visiteur ou compte connecté. Son en-tête
(`views/_site_header.php`) et son pied de page (`views/_site_footer.php`) sont repris par `views/layout.php`,
donc par toutes les pages des modules : menu des modules selon le rôle, panier, « Connecté · rôle », déconnexion.
Après la connexion, un agriculteur, un vendeur ou un parrain arrive sur la page d'accueil ; l'administrateur sur le Back Office.
Les liens de l'accueil passent par `lienModule()` (`config/helpers.php`) : inscription pour un visiteur, page du module pour un connecté.
