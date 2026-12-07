-- =====================================================================
-- M7 — Carte intelligente : position GPS des oliviers
-- À exécuter UNE fois dans phpMyAdmin, APRÈS m7_oliviers.sql et m7_ia_demo.sql.
-- =====================================================================
ALTER TABLE arbre
    ADD COLUMN IF NOT EXISTS latitude  DECIMAL(9,6) NULL AFTER region,
    ADD COLUMN IF NOT EXISTS longitude DECIMAL(9,6) NULL AFTER latitude;

-- Positions de démonstration, dans des oliveraies de chaque région (seulement si l'olivier n'est pas encore placé)
UPDATE arbre SET latitude = 34.812300, longitude = 10.551800 WHERE region = 'Sfax'     AND variete = 'Chemlali' AND age_ans < 100 AND latitude IS NULL;
UPDATE arbre SET latitude = 34.663900, longitude = 10.617400 WHERE region = 'Sfax'     AND variete = 'Chemlali' AND age_ans >= 100 AND latitude IS NULL;
UPDATE arbre SET latitude = 36.684500, longitude = 9.262300  WHERE region IN ('Béja', 'Beja') AND latitude IS NULL;
UPDATE arbre SET latitude = 35.602100, longitude = 9.986700  WHERE region = 'Kairouan' AND latitude IS NULL;
UPDATE arbre SET latitude = 37.181900, longitude = 9.776200  WHERE region = 'Bizerte'  AND latitude IS NULL;
UPDATE arbre SET latitude = 33.871200, longitude = 10.043800 WHERE region IN ('Gabès', 'Gabes') AND latitude IS NULL;
