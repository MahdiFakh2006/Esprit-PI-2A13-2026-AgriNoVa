-- ============================================================
-- AgriNoVa — Module 2 : « Facturation automatique avec génération de factures PDF »   [AgriNoVa+]
-- À exécuter UNE SEULE FOIS (phpMyAdmin → base agrinova → onglet SQL),
-- APRÈS m2_marketplace.sql (et de préférence après m2_sms_notifications.sql : suivi de livraison).
--
-- Structures existantes analysées (aucune n'est modifiée) :
--   commande(id_commande, id_agriculteur → utilisateur, total, statut, adresse, ville, code_postal,
--            telephone, mode_paiement ENUM('carte','espece'), statut_paiement ENUM('a_payer','paye','rembourse'))
--   ligne_commande(id_ligne, id_commande → commande, id_produit → produit (SET NULL), nom_produit, prix_unitaire, quantite)
--   produit(id_produit, nom, prix, id_categorie → categorie, id_vendeur → utilisateur)
--
-- Règles :
--   * une facture par commande (UNIQUE id_commande), numéro unique FAC-AAAA-NNN (UNIQUE numero et (annee, sequence)) ;
--   * les informations client et les lignes sont COPIÉES : la facture reste juste même si le produit,
--     le client ou la commande changent ou disparaissent (historique conservé) ;
--   * déclencheurs : une facture émise ne peut plus être modifiée (montants, numéro, client, lignes).
-- ============================================================

CREATE TABLE IF NOT EXISTS facture (
    id_facture          INT AUTO_INCREMENT PRIMARY KEY,
    numero              VARCHAR(20)  NOT NULL,
    annee               SMALLINT UNSIGNED NOT NULL,
    sequence            INT UNSIGNED NOT NULL,
    id_commande         INT NULL,
    id_client           INT NULL,
    client_nom          VARCHAR(101) NOT NULL,
    client_email        VARCHAR(150) NOT NULL,
    client_telephone    VARCHAR(20)  NOT NULL DEFAULT '',
    adresse_facturation VARCHAR(300) NOT NULL DEFAULT '',
    mode_paiement       ENUM('carte', 'espece') NOT NULL DEFAULT 'espece',
    taux_tva            DECIMAL(5,2)  NOT NULL DEFAULT 19.00,
    montant_ht          DECIMAL(10,2) NOT NULL,
    montant_tva         DECIMAL(10,2) NOT NULL,
    montant_ttc         DECIMAL(10,2) NOT NULL,
    statut              ENUM('en_attente', 'payee', 'annulee') NOT NULL DEFAULT 'en_attente',
    date_facture        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_paiement       DATETIME NULL,
    date_annulation     DATETIME NULL,
    motif_annulation    VARCHAR(255) NULL,
    CONSTRAINT chk_facture_montants CHECK (montant_ttc >= 0 AND montant_ht >= 0 AND montant_tva >= 0),
    CONSTRAINT uq_facture_numero   UNIQUE (numero),
    CONSTRAINT uq_facture_sequence UNIQUE (annee, sequence),
    CONSTRAINT uq_facture_commande UNIQUE (id_commande),
    CONSTRAINT fk_facture_commande FOREIGN KEY (id_commande) REFERENCES commande (id_commande)       ON DELETE SET NULL,
    CONSTRAINT fk_facture_client   FOREIGN KEY (id_client)   REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL,
    INDEX idx_facture_statut (statut)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

CREATE TABLE IF NOT EXISTS ligne_facture (
    id_ligne_facture INT AUTO_INCREMENT PRIMARY KEY,
    id_facture       INT NOT NULL,
    id_produit       INT NULL,
    designation      VARCHAR(120)  NOT NULL,
    prix_unitaire    DECIMAL(10,2) NOT NULL,
    quantite         INT NOT NULL,
    montant          DECIMAL(10,2) NOT NULL,
    CONSTRAINT chk_ligne_facture CHECK (prix_unitaire > 0 AND quantite > 0),
    CONSTRAINT fk_lfacture_facture FOREIGN KEY (id_facture) REFERENCES facture (id_facture) ON DELETE CASCADE,
    CONSTRAINT fk_lfacture_produit FOREIGN KEY (id_produit) REFERENCES produit (id_produit) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- Protection des factures émises (déclencheurs)
-- phpMyAdmin : laissez ce fichier tel quel, la directive DELIMITER est comprise.
-- ------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_facture_protection;
DROP TRIGGER IF EXISTS trg_ligne_facture_protection;

DELIMITER $$
CREATE TRIGGER trg_facture_protection BEFORE UPDATE ON facture
FOR EACH ROW
BEGIN
    IF NEW.numero <> OLD.numero OR NEW.montant_ttc <> OLD.montant_ttc OR NEW.montant_ht <> OLD.montant_ht
       OR NEW.montant_tva <> OLD.montant_tva OR NEW.date_facture <> OLD.date_facture
       OR NEW.client_nom <> OLD.client_nom OR NEW.adresse_facturation <> OLD.adresse_facturation THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Facture protegee : son contenu ne peut pas etre modifie.';
    END IF;
    IF OLD.statut = 'annulee' AND NEW.statut <> 'annulee' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Une facture annulee est definitive.';
    END IF;
    IF OLD.statut = 'payee' AND NEW.statut = 'en_attente' THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Une facture payee ne peut pas redevenir en attente.';
    END IF;
END$$

CREATE TRIGGER trg_ligne_facture_protection BEFORE UPDATE ON ligne_facture
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Les lignes d une facture emise ne peuvent pas etre modifiees.';
END$$
DELIMITER ;
