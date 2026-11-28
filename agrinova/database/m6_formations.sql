-- ============================================================
-- AgriNoVa — Module 6 : Formations agricoles (Formation 1 — N Inscription)
-- À exécuter UNE fois dans phpMyAdmin (base agrinova → onglet SQL).
-- Les tables formation et inscription existent déjà dans agrinova.sql :
-- ce script ajoute le statut de validation et des données de démonstration.
-- ============================================================

-- Une formation proposée par un vendeur doit être validée par l'administrateur
ALTER TABLE formation
    ADD COLUMN IF NOT EXISTS statut ENUM('en_attente', 'validee', 'annulee') NOT NULL DEFAULT 'en_attente' AFTER support_cours;

-- La formation de démonstration d'agrinova.sql est déjà validée
UPDATE formation SET statut = 'validee' WHERE titre = 'Irrigation goutte à goutte connectée';

-- Formations de démonstration animées par Amel (vendeur) — ajoutées une seule fois
INSERT INTO formation (titre, theme, date_formation, places_max, id_formateur, statut)
SELECT t.titre, t.theme, t.date_formation, t.places_max, u.id_utilisateur, t.statut
FROM (
    SELECT 'Piloter un drone de surveillance' AS titre, 'Drones' AS theme, '2027-01-12 09:00:00' AS date_formation, 12 AS places_max, 'validee' AS statut
    UNION ALL SELECT 'Capteurs d’humidité : installer et lire les mesures', 'Capteurs', '2027-01-26 14:00:00', 2, 'validee'
    UNION ALL SELECT 'Diagnostic des maladies avec l’IA', 'Intelligence artificielle', '2027-02-09 09:30:00', 25, 'en_attente'
    UNION ALL SELECT 'Compost et engrais naturels', 'Agriculture biologique', '2026-11-10 09:00:00', 15, 'validee'
) AS t
JOIN utilisateur u ON u.email = 'amel@agrinova.tn'
WHERE NOT EXISTS (SELECT 1 FROM formation f WHERE f.titre = t.titre);

-- Karim a suivi la formation passée « Compost et engrais naturels » : il pourra donner son avis
INSERT IGNORE INTO inscription (id_formation, id_agriculteur, statut)
SELECT f.id_formation, u.id_utilisateur, 'present'
FROM formation f JOIN utilisateur u ON u.email = 'karim@agrinova.tn'
WHERE f.titre = 'Compost et engrais naturels';
