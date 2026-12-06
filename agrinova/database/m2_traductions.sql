-- ============================================================
-- AgriNoVa — Module 2 : « Traduction multilingue des produits agricoles avec IA »   [AgriNoVa+]
-- À exécuter UNE SEULE FOIS (phpMyAdmin → base agrinova → onglet SQL).
--
-- Table existante analysée : produit(id_produit INT PK, nom VARCHAR(120), description TEXT, prix, stock, image,
--                                    id_categorie → categorie, id_vendeur → utilisateur)
-- Le nom et la description ORIGINAUX restent dans produit et ne sont jamais modifiés par l'IA.
-- Prix, stock, catégorie et caractéristiques ne sont pas traduits : ils restent lus dans produit.
-- ============================================================

CREATE TABLE IF NOT EXISTS traduction_produit (
    id_traduction        INT AUTO_INCREMENT PRIMARY KEY,
    id_produit           INT NOT NULL,
    langue               ENUM('fr', 'ar', 'en') NOT NULL,
    nom_traduit          VARCHAR(200) NOT NULL,
    description_traduite TEXT NULL,
    statut               ENUM('brouillon', 'valide') NOT NULL DEFAULT 'brouillon',   -- seul « valide » est publié
    source               ENUM('ia', 'ia_corrigee', 'manuel') NOT NULL DEFAULT 'ia',
    langue_source        ENUM('fr', 'ar', 'en') NULL,                                -- langue détectée de l'original
    hash_source          CHAR(64) NULL,          -- SHA-256 du nom + description originaux : détecte une traduction à revoir
    date_traduction      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_modification    DATETIME NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_traduction_produit_langue UNIQUE (id_produit, langue),
    CONSTRAINT fk_traduction_produit FOREIGN KEY (id_produit) REFERENCES produit (id_produit) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_unicode_ci;
