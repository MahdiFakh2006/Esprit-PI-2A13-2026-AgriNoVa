-- ============================================================
-- AgriNoVa — Module 2 : Marketplace — MIGRATION « livraison + paiement »
-- À exécuter UNE SEULE FOIS (phpMyAdmin → base agrinova → onglet SQL)
-- UNIQUEMENT si la table `commande` existe déjà (ancienne version de m2_marketplace.sql).
-- Si vous installez le projet depuis zéro, m2_marketplace.sql contient déjà ces colonnes : ne lancez pas ce fichier.
-- Les anciennes commandes restent valides (valeurs par défaut : adresse vide, paiement en espèces).
-- ============================================================

ALTER TABLE commande
    ADD COLUMN IF NOT EXISTS adresse         VARCHAR(200) NOT NULL DEFAULT ''        AFTER statut,
    ADD COLUMN IF NOT EXISTS ville           VARCHAR(60)  NOT NULL DEFAULT ''        AFTER adresse,
    ADD COLUMN IF NOT EXISTS code_postal     VARCHAR(10)  NOT NULL DEFAULT ''        AFTER ville,
    ADD COLUMN IF NOT EXISTS telephone       VARCHAR(20)  NOT NULL DEFAULT ''        AFTER code_postal,
    ADD COLUMN IF NOT EXISTS mode_paiement   ENUM('carte', 'espece') NOT NULL DEFAULT 'espece'     AFTER telephone,
    ADD COLUMN IF NOT EXISTS statut_paiement ENUM('a_payer', 'paye', 'rembourse') NOT NULL DEFAULT 'a_payer' AFTER mode_paiement,
    ADD COLUMN IF NOT EXISTS carte_titulaire VARCHAR(60)  NULL AFTER statut_paiement,
    ADD COLUMN carte_derniers4 CHAR(4)      NULL AFTER carte_titulaire;
