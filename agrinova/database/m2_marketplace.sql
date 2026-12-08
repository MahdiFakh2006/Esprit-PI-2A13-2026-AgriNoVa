-- ============================================================
-- AgriNoVa — Module 2 : Marketplace (commandes)
-- À exécuter UNE fois dans phpMyAdmin (base agrinova → onglet SQL)
-- Les tables categorie et produit existent déjà dans agrinova.sql.
-- ============================================================

-- Une commande appartient à un agriculteur (1 — N)
CREATE TABLE IF NOT EXISTS commande (
    id_commande    INT AUTO_INCREMENT PRIMARY KEY,
    id_agriculteur INT NOT NULL,
    date_commande  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total          DECIMAL(10,2) NOT NULL DEFAULT 0 CHECK (total >= 0),
    statut         ENUM('en_attente', 'confirmee', 'annulee') NOT NULL DEFAULT 'en_attente',
    -- Livraison (saisie par l'agriculteur au moment de la commande)
    adresse        VARCHAR(200) NOT NULL DEFAULT '',
    ville          VARCHAR(60)  NOT NULL DEFAULT '',
    code_postal    VARCHAR(10)  NOT NULL DEFAULT '',
    telephone      VARCHAR(20)  NOT NULL DEFAULT '',
    -- Paiement : on ne stocke JAMAIS le numéro complet ni le CVV, seulement le titulaire et les 4 derniers chiffres
    mode_paiement   ENUM('carte', 'espece') NOT NULL DEFAULT 'espece',
    statut_paiement ENUM('a_payer', 'paye', 'rembourse') NOT NULL DEFAULT 'a_payer',
    carte_titulaire VARCHAR(60) NULL,
    carte_derniers4 CHAR(4) NULL,
    CONSTRAINT fk_commande_agriculteur
        FOREIGN KEY (id_agriculteur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- Commande 1 — N Ligne_commande ; Produit 1 — N Ligne_commande
-- nom_produit et prix_unitaire sont copiés : l'historique reste juste si le produit change ou disparaît
CREATE TABLE IF NOT EXISTS ligne_commande (
    id_ligne       INT AUTO_INCREMENT PRIMARY KEY,
    id_commande    INT NOT NULL,
    id_produit     INT NULL,
    nom_produit    VARCHAR(120) NOT NULL,
    prix_unitaire  DECIMAL(10,2) NOT NULL CHECK (prix_unitaire > 0),
    quantite       INT NOT NULL CHECK (quantite > 0),
    CONSTRAINT fk_ligne_commande FOREIGN KEY (id_commande) REFERENCES commande (id_commande) ON DELETE CASCADE,
    CONSTRAINT fk_ligne_produit  FOREIGN KEY (id_produit)  REFERENCES produit (id_produit)  ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
