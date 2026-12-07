-- ============================================================
-- AgriNoVa — Matériel à vendre (M2 Marketplace) et à louer (M4 Location), avec une photo chacun
-- À exécuter UNE fois dans phpMyAdmin (base agrinova → onglet Importer),
-- APRÈS agrinova.sql, m2_marketplace.sql et m4_location.sql. Peut être relancé sans créer de doublons.
-- Les photos de démonstration sont dans assets/img/materiel/ (voir LISEZMOI.txt de ce dossier).
-- ============================================================

-- 1) Une photo par équipement à louer (comme l'image d'un produit)
ALTER TABLE equipement
    ADD COLUMN IF NOT EXISTS photo VARCHAR(255) NULL AFTER etat;

-- 2) Deux catégories de plus pour le matériel à vendre
INSERT INTO categorie (nom, description)
SELECT t.nom, t.description FROM (
    SELECT 'Irrigation' AS nom, 'Goutte à goutte, électrovannes, programmateurs' AS description
    UNION ALL SELECT 'Outillage', 'Petit matériel pour la taille, la récolte et le traitement'
) AS t
WHERE NOT EXISTS (SELECT 1 FROM categorie c WHERE c.nom = t.nom);

-- 3) Photos des deux produits déjà en vente
UPDATE produit SET image = 'vente-capteur-humidite.jpg'   WHERE nom = 'Capteur d’humidité du sol' AND (image IS NULL OR image = '');
UPDATE produit SET image = 'vente-drone-surveillance.jpg' WHERE nom = 'Drone de surveillance AgriFly' AND (image IS NULL OR image = '');

-- 4) Matériel à vendre (vendeur : Amel)
INSERT INTO produit (nom, description, prix, stock, image, id_categorie, id_vendeur)
SELECT t.nom, t.description, t.prix, t.stock, t.image, c.id_categorie, u.id_utilisateur
FROM (
    SELECT 'Station météo connectée' AS nom, 'Température, pluie, vent et humidité de l’air, alertes gel sur le téléphone' AS description,
           1290.00 AS prix, 8 AS stock, 'vente-station-meteo.jpg' AS image, 'Stations météo' AS categorie
    UNION ALL SELECT 'Caméra de diagnostic IA', 'Caméra macro à fixer sur le téléphone : photos nettes des feuilles pour le Diagnostic IA',
           649.00, 12, 'vente-camera-ia.jpg', 'Kits IA'
    UNION ALL SELECT 'Kit goutte à goutte 1 ha', 'Tuyaux, goutteurs autorégulants, filtre et raccords pour un hectare',
           890.00, 15, 'vente-kit-goutte.jpg', 'Irrigation'
    UNION ALL SELECT 'Électrovanne connectée', 'Programmation de l’arrosage depuis le téléphone, compatible avec les capteurs d’humidité',
           145.00, 30, 'vente-electrovanne.jpg', 'Irrigation'
    UNION ALL SELECT 'Sécateur électrique sans fil', 'Coupe jusqu’à 30 mm, batterie pour une journée de taille des oliviers',
           520.00, 10, 'vente-secateur.jpg', 'Outillage'
    UNION ALL SELECT 'Peigne vibreur pour olives', 'Perche télescopique à batterie pour la récolte des olives',
           780.00, 6, 'vente-peigne-olives.jpg', 'Outillage'
    UNION ALL SELECT 'Pulvérisateur à dos 16 L', 'Pompe à pression, lance réglable, pour les petits traitements',
           95.00, 40, 'vente-pulverisateur-dos.jpg', 'Outillage'
) AS t
JOIN categorie c ON c.nom = t.categorie
JOIN utilisateur u ON u.email = 'amel@agrinova.tn'
WHERE NOT EXISTS (SELECT 1 FROM produit p WHERE p.nom = t.nom);

-- 5) Photos des équipements déjà à louer
UPDATE equipement SET photo = 'loc-drone-t20.jpg'       WHERE nom = 'Drone de pulvérisation T20'   AND photo IS NULL;
UPDATE equipement SET photo = 'loc-tracteur.jpg'        WHERE nom = 'Tracteur Massey Ferguson 290' AND photo IS NULL;
UPDATE equipement SET photo = 'loc-pulverisateur.jpg'   WHERE nom = 'Pulvérisateur tracté 600 L'   AND photo IS NULL;
UPDATE equipement SET photo = 'loc-moissonneuse.jpg'    WHERE nom = 'Moissonneuse-batteuse Claas'  AND photo IS NULL;
UPDATE equipement SET photo = 'loc-motoculteur.jpg'     WHERE nom = 'Motoculteur 7 CV'             AND photo IS NULL;

-- 6) Matériel à louer (vendeur : Amel)
INSERT INTO equipement (nom, type, tarif_jour, caution, etat, photo, id_vendeur)
SELECT t.nom, t.type, t.tarif, t.caution, 'disponible', t.photo, u.id_utilisateur
FROM (
    SELECT 'Remorque agricole 5 tonnes' AS nom, 'Remorque' AS type, 70.00 AS tarif, 300.00 AS caution, 'loc-remorque.jpg' AS photo
    UNION ALL SELECT 'Charrue à disques 3 corps', 'Charrue', 45.00, 150.00, 'loc-charrue.jpg'
    UNION ALL SELECT 'Vibreur de récolte d’olives', 'Autre', 120.00, 600.00, 'loc-vibreur-olives.jpg'
    UNION ALL SELECT 'Enrouleur d’irrigation 300 m', 'Irrigation', 90.00, 400.00, 'loc-enrouleur.jpg'
) AS t
JOIN utilisateur u ON u.email = 'amel@agrinova.tn'
WHERE NOT EXISTS (SELECT 1 FROM equipement e WHERE e.nom = t.nom);
