-- ============================================================
-- AgriNoVa — Module 2 : « Gestion intelligente du stock »
-- À exécuter UNE fois (phpMyAdmin → base agrinova → onglet SQL).
--
-- Rappel : la colonne produit.stock existe déjà (agrinova.sql) avec CHECK (stock >= 0).
-- Ce script ajoute seulement une SÉCURITÉ SUPPLÉMENTAIRE : deux déclencheurs (triggers)
-- qui refusent tout stock négatif, même sur un serveur MySQL 5.7 qui ignore les CHECK
-- ou lors d'une modification directe dans phpMyAdmin.
-- Le script peut être relancé sans danger (DROP TRIGGER IF EXISTS).
-- ============================================================

DROP TRIGGER IF EXISTS trg_produit_stock_positif_insert;
DROP TRIGGER IF EXISTS trg_produit_stock_positif_update;

DELIMITER $$

CREATE TRIGGER trg_produit_stock_positif_insert
BEFORE INSERT ON produit FOR EACH ROW
BEGIN
    IF NEW.stock < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock negatif interdit';
    END IF;
END$$

CREATE TRIGGER trg_produit_stock_positif_update
BEFORE UPDATE ON produit FOR EACH ROW
BEGIN
    IF NEW.stock < 0 THEN
        SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Stock negatif interdit';
    END IF;
END$$

DELIMITER ;
