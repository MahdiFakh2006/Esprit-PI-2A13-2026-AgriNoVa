-- ============================================================
-- AgriNoVa — Module 2 : « Promotions automatiques »
-- À exécuter UNE fois (phpMyAdmin → base agrinova → onglet SQL).
--
-- Un produit peut avoir plusieurs promotions (une seule à la fois : les périodes ne se chevauchent pas).
-- Aucune tâche planifiée n'est nécessaire : une promotion est « active » seulement quand
-- CURDATE() est compris entre date_debut et date_fin (inclus). Le lendemain de date_fin,
-- la requête ne la trouve plus et le produit retrouve tout seul son prix normal.
-- Le prix de base (produit.prix) n'est JAMAIS modifié.
-- ============================================================

CREATE TABLE IF NOT EXISTS promotion (
    id_promotion  INT AUTO_INCREMENT PRIMARY KEY,
    id_produit    INT NOT NULL,
    pourcentage   TINYINT UNSIGNED NOT NULL,
    date_debut    DATE NOT NULL,
    date_fin      DATE NOT NULL,
    date_creation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_promotion_pourcentage CHECK (pourcentage BETWEEN 1 AND 50),
    CONSTRAINT chk_promotion_dates       CHECK (date_fin >= date_debut),
    CONSTRAINT fk_promotion_produit FOREIGN KEY (id_produit) REFERENCES produit (id_produit) ON DELETE CASCADE,
    INDEX idx_promotion_produit_dates (id_produit, date_debut, date_fin)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
