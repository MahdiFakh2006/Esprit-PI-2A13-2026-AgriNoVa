-- ============================================================
-- AgriNoVa — Module 6 : assistant IA des formations + calendrier
-- À exécuter UNE fois dans phpMyAdmin (base agrinova → onglet Importer),
-- APRÈS agrinova.sql et m6_formations.sql.
-- ============================================================

-- 1) Niveau et programme d'une formation (utilisés par l'assistant pour recommander et résumer)
ALTER TABLE formation
    ADD COLUMN IF NOT EXISTS niveau ENUM('debutant', 'intermediaire', 'avance') NOT NULL DEFAULT 'debutant' AFTER theme,
    ADD COLUMN IF NOT EXISTS programme TEXT NULL AFTER niveau;

-- 2) Conversation avec l'assistant (Utilisateur 1 — N Message)
CREATE TABLE IF NOT EXISTS chatbot_message (
    id_message     INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur INT NOT NULL,
    auteur         ENUM('utilisateur', 'assistant') NOT NULL,
    texte          TEXT NOT NULL,
    donnees        TEXT NULL,               -- formations proposées (JSON), pour réafficher les cartes
    date_message   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_chatbot_utilisateur (id_utilisateur, date_message),
    CONSTRAINT fk_chatbot_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 3) Niveau et programme des formations de démonstration
UPDATE formation SET niveau = 'debutant', programme =
 'Cette formation présente le principe du goutte à goutte et ses avantages pour économiser l’eau. Les participants apprennent à dimensionner un réseau de goutteurs selon la culture et la surface. Une électrovanne connectée permet de programmer l’arrosage depuis le téléphone. La séance se termine par l’installation d’un kit sur une parcelle de démonstration et par la lecture des premiers relevés de débit.'
WHERE titre = 'Irrigation goutte à goutte connectée';

UPDATE formation SET niveau = 'intermediaire', programme =
 'Les participants découvrent la réglementation tunisienne sur le vol des drones agricoles. Ils préparent un plan de vol automatique au-dessus d’une parcelle. Le drone de surveillance prend des images de toute la parcelle pour repérer les zones de stress hydrique ou de maladie. Chaque participant pilote le drone en conditions réelles avec un formateur. La formation explique enfin comment lire la carte produite et décider où intervenir.'
WHERE titre = 'Piloter un drone de surveillance';

UPDATE formation SET niveau = 'debutant', programme =
 'La formation explique le rôle des capteurs d’humidité du sol et le choix de leur emplacement. Les participants installent un capteur sans fil et le relient à l’application. Ils apprennent à lire une courbe d’humidité et à reconnaître le bon moment pour arroser. Un exercice compare les mesures de plusieurs profondeurs. Les erreurs fréquentes d’installation sont présentées avec leurs solutions.'
WHERE titre = 'Capteurs d’humidité : installer et lire les mesures';

UPDATE formation SET niveau = 'intermediaire', programme =
 'Cette formation montre comment photographier une feuille pour obtenir un diagnostic fiable. Les participants analysent leurs propres photos avec le module Diagnostic IA de la plateforme. Ils apprennent à lire le taux d’atteinte et le niveau de confiance. Les limites de l’intelligence artificielle sont discutées avec des exemples de mauvaises photos. La séance se termine par le choix du traitement adapté et par la demande d’avis d’un agronome.'
WHERE titre = 'Diagnostic des maladies avec l’IA';

UPDATE formation SET niveau = 'debutant', programme =
 'Le compost transforme les déchets verts de l’exploitation en un engrais naturel riche. Les participants apprennent à équilibrer les matières vertes et les matières brunes. La formation explique comment surveiller la température et l’humidité du tas de compost. Un atelier pratique montre la préparation d’un purin d’ortie et d’un engrais à base de fumier. Les participants repartent avec un calendrier d’épandage adapté aux oliviers et aux cultures maraîchères.'
WHERE titre = 'Compost et engrais naturels';

-- Nouvelles formations validées pour remplir le calendrier (animées par Amel, vendeur)
INSERT INTO formation (titre, theme, niveau, programme, date_formation, places_max, id_formateur, statut)
SELECT t.titre, t.theme, t.niveau, t.programme, t.date_formation, t.places_max, u.id_utilisateur, 'validee'
FROM (
    SELECT 'Gérer l’eau en période de sécheresse' AS titre, 'Gestion de l’eau' AS theme, 'intermediaire' AS niveau,
           'La formation présente les méthodes pour réduire les pertes d’eau pendant les mois secs. Les participants calculent les besoins en eau de leurs cultures. Ils comparent le paillage, l’arrosage de nuit et le goutte à goutte. Un exercice apprend à planifier l’irrigation avec les prévisions météo.' AS programme,
           '2026-12-17 09:00:00' AS date_formation, 18 AS places_max
    UNION ALL SELECT 'Agriculture biologique : obtenir la certification', 'Agriculture biologique', 'intermediaire',
           'Les participants découvrent les étapes de la certification biologique en Tunisie. La formation détaille la période de conversion et les produits autorisés. Les documents à préparer pour le contrôle sont présentés un par un. Un témoignage d’agriculteur certifié termine la séance.',
           '2026-12-22 14:00:00', 15
    UNION ALL SELECT 'Drones : cartographie avancée des parcelles', 'Drones', 'avance',
           'Cette formation s’adresse aux agriculteurs qui pilotent déjà un drone. Les participants créent une carte NDVI de leur parcelle à partir des images multispectrales. Ils apprennent à découper la parcelle en zones et à moduler les doses d’engrais. La séance montre comment exporter la carte vers un pulvérisateur.',
           '2027-02-23 09:00:00', 10
) AS t
JOIN utilisateur u ON u.email = 'amel@agrinova.tn'
WHERE NOT EXISTS (SELECT 1 FROM formation f WHERE f.titre = t.titre);
