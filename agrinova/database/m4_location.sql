USE agrinova;
INSERT INTO equipement (nom, type, tarif_jour, caution, etat, id_vendeur) VALUES
('Tracteur Massey Ferguson 290',   'Tracteur',      180.00,  800.00, 'disponible',  3),
('Pulvérisateur tracté 600 L',     'Pulvérisateur',  60.00,  200.00, 'disponible',  3),
('Moissonneuse-batteuse Claas',    'Moissonneuse',  450.00, 3000.00, 'maintenance', 3),
('Motoculteur 7 CV',               'Motoculteur',    35.00,  100.00, 'disponible',  3);

-- Montant = tarif_jour × nombre de jours (jours de début et de fin compris), moins la remise dégressive éventuelle.
INSERT INTO reservation (id_equipement, id_agriculteur, date_debut, date_fin, montant, statut) VALUES
-- Drone (250 DT/j) : acceptée dans 3 jours, 3 jours → 750,00 DT  (teste le chevauchement : réserver J+4 doit échouer)
((SELECT id_equipement FROM equipement WHERE nom = 'Drone de pulvérisation T20' LIMIT 1),
 2, DATE_ADD(CURDATE(), INTERVAL 3 DAY),  DATE_ADD(CURDATE(), INTERVAL 5 DAY),  750.00, 'acceptee'),
-- Tracteur (180 DT/j) : en attente, 3 jours → 540,00 DT  (le vendeur peut l'accepter ou la refuser)
((SELECT id_equipement FROM equipement WHERE nom = 'Tracteur Massey Ferguson 290' LIMIT 1),
 2, DATE_ADD(CURDATE(), INTERVAL 10 DAY), DATE_ADD(CURDATE(), INTERVAL 12 DAY), 540.00, 'en_attente'),
-- Motoculteur (35 DT/j) : en attente, 8 jours → 280,00 − 10 % = 252,00 DT  (teste le tarif dégressif)
((SELECT id_equipement FROM equipement WHERE nom = 'Motoculteur 7 CV' LIMIT 1),
 2, DATE_ADD(CURDATE(), INTERVAL 1 DAY),  DATE_ADD(CURDATE(), INTERVAL 8 DAY),  252.00, 'en_attente'),
-- Historique : une location terminée et une annulée (comptent dans le chiffre d'affaires / le taux d'occupation)
((SELECT id_equipement FROM equipement WHERE nom = 'Pulvérisateur tracté 600 L' LIMIT 1),
 2, DATE_SUB(CURDATE(), INTERVAL 20 DAY), DATE_SUB(CURDATE(), INTERVAL 17 DAY), 240.00, 'terminee'),
((SELECT id_equipement FROM equipement WHERE nom = 'Tracteur Massey Ferguson 290' LIMIT 1),
 2, DATE_SUB(CURDATE(), INTERVAL 8 DAY),  DATE_SUB(CURDATE(), INTERVAL 6 DAY),  540.00, 'annulee');
