-- =====================================================================
-- M7 — Adopte un olivier : colonnes manquantes + données de démonstration
-- À exécuter UNE fois dans phpMyAdmin, base « agrinova » sélectionnée,
-- APRÈS database/agrinova.sql.
-- =====================================================================

-- Statut de validation par l'admin, description et journal de récolte de l'arbre
ALTER TABLE arbre
    ADD COLUMN statut          ENUM('en_attente', 'valide', 'refuse') NOT NULL DEFAULT 'en_attente' AFTER prix_annuel,
    ADD COLUMN description     VARCHAR(500) NULL DEFAULT NULL AFTER statut,
    ADD COLUMN journal_recolte VARCHAR(500) NULL DEFAULT NULL AFTER description;

-- Oliviers de démonstration, proposés par l'agriculteur Karim
INSERT INTO arbre (id_agriculteur, variete, age_ans, region, prix_annuel, statut, description, journal_recolte)
SELECT u.id_utilisateur, d.variete, d.age_ans, d.region, d.prix_annuel, d.statut, d.description, d.journal_recolte
FROM utilisateur u
JOIN (
    SELECT 'Chemlali' AS variete, 45 AS age_ans, 'Sfax' AS region, 120.00 AS prix_annuel, 'valide' AS statut,
           'Olivier centenaire de la région de Sfax, cultivé sans irrigation.' AS description,
           'Récolte 2026 : 38 kg d''olives, huile très fruitée.' AS journal_recolte
    UNION ALL
    SELECT 'Chetoui', 30, 'Béja', 150.00, 'valide', 'Variété du nord, huile ardente et riche en polyphénols.', NULL
    UNION ALL
    SELECT 'Zalmati', 12, 'Médenine', 90.00, 'en_attente', 'Jeune olivier du sud, résistant à la sécheresse.', NULL
) d
WHERE u.email = 'karim@agrinova.tn';

-- Un parrainage actif du parrain Youssef sur le premier olivier validé
INSERT INTO parrainage (id_arbre, id_parrain, date_debut, duree_mois, statut)
SELECT a.id_arbre, u.id_utilisateur, CURDATE(), 12, 'actif'
FROM arbre a, utilisateur u
WHERE a.variete = 'Chemlali' AND a.region = 'Sfax' AND u.email = 'youssef@agrinova.tn'
LIMIT 1;
