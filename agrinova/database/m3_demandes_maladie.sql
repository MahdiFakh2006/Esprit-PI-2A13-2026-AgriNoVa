-- ============================================================
-- AgriNoVa — Module 3 : demandes d'ajout de maladie (agriculteur → administrateur)
-- Un agriculteur propose une maladie absente du catalogue (souvent après une analyse « non identifiée ») ;
-- l'administrateur l'accepte (la maladie est alors créée dans la table maladie) ou la refuse avec un commentaire.
-- À exécuter UNE fois dans phpMyAdmin (base agrinova → onglet SQL), après m3_diagnostic.sql.
-- ============================================================
CREATE TABLE IF NOT EXISTS demande_maladie (
    id_demande        INT AUTO_INCREMENT PRIMARY KEY,
    id_agriculteur    INT NOT NULL,
    id_analyse        INT NULL,                         -- analyse à l'origine de la demande (facultatif)
    nom               VARCHAR(120) NOT NULL,
    culture           VARCHAR(80)  NOT NULL,
    symptomes         TEXT         NOT NULL,
    couleur_symptome  ENUM('jaune', 'brun', 'blanc', 'noir') NULL DEFAULT NULL,
    statut            ENUM('en_attente', 'acceptee', 'refusee') NOT NULL DEFAULT 'en_attente',
    commentaire_admin VARCHAR(255) NULL DEFAULT NULL,   -- motif du refus ou mot de l'administrateur
    id_maladie_creee  INT NULL,                         -- maladie créée quand la demande est acceptée
    date_demande      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_traitement   DATETIME NULL DEFAULT NULL,
    CONSTRAINT fk_demande_agriculteur FOREIGN KEY (id_agriculteur)   REFERENCES utilisateur(id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_demande_analyse     FOREIGN KEY (id_analyse)       REFERENCES analyse(id_analyse)         ON DELETE SET NULL,
    CONSTRAINT fk_demande_maladie     FOREIGN KEY (id_maladie_creee) REFERENCES maladie(id_maladie)         ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Données de test : une demande de Karim en attente
INSERT INTO demande_maladie (id_agriculteur, nom, culture, symptomes, couleur_symptome)
SELECT u.id_utilisateur, 'Tavelure', 'Olivier', 'Petites taches brun-olive sur les feuilles, qui tombent prématurément au printemps.', 'brun'
FROM utilisateur u
WHERE u.email = 'karim@agrinova.tn'
  AND NOT EXISTS (SELECT 1 FROM demande_maladie d WHERE d.nom = 'Tavelure' AND d.culture = 'Olivier');
