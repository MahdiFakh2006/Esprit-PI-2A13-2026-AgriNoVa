-- =====================================================================
-- M7 — Adopte un olivier : oliviers de démonstration pour l'outil IA (prévision de récolte + recommandation)
-- À exécuter UNE fois dans phpMyAdmin, APRÈS m7_oliviers.sql. Peut être relancé sans créer de doublons.
-- Aucune nouvelle table : la prévision et la recommandation sont calculées à partir de la table arbre.
-- =====================================================================
INSERT INTO arbre (id_agriculteur, variete, age_ans, region, prix_annuel, statut, description, journal_recolte)
SELECT u.id_utilisateur, d.variete, d.age_ans, d.region, d.prix_annuel, 'valide', d.description, d.journal_recolte
FROM utilisateur u
JOIN (
    SELECT 'Oueslati' AS variete, 8 AS age_ans, 'Kairouan' AS region, 70.00 AS prix_annuel,
           'Jeune olivier en pleine croissance, sa production augmente chaque année.' AS description, NULL AS journal_recolte
    UNION ALL SELECT 'Chetoui', 18, 'Bizerte', 95.00, 'Olivier du nord, bien arrosé par les pluies d’hiver.',
           'Récolte 2025 : 31 kg d’olives, huile verte et ardente.'
    UNION ALL SELECT 'Zarrazi', 85, 'Gabès', 110.00, 'Olivier ancien de l’oasis, cultivé en goutte à goutte.', NULL
    UNION ALL SELECT 'Chemlali', 120, 'Sfax', 180.00, 'Olivier plus que centenaire, témoin de l’histoire de l’huile de Sfax.',
           'Récolte 2025 : 30 kg d’olives.'
) d
WHERE u.email = 'karim@agrinova.tn'
  AND NOT EXISTS (SELECT 1 FROM arbre a WHERE a.variete = d.variete AND a.region = d.region AND a.age_ans = d.age_ans);
