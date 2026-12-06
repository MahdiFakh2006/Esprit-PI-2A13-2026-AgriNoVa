-- ============================================================
-- AgriNoVa — Module 2 : « Gestion des favoris (Wishlist) »
-- À exécuter UNE fois (phpMyAdmin → base agrinova → onglet SQL), après agrinova.sql.
--
-- Un favori = un client + un produit + la date d'ajout.
-- • UNIQUE (id_user, id_produit) : impossible d'ajouter deux fois le même produit,
--   même si deux requêtes arrivent en même temps (c'est MySQL qui tranche, pas PHP).
-- • ON DELETE CASCADE sur le produit : un produit supprimé du catalogue disparaît des favoris.
-- • ON DELETE CASCADE sur l'utilisateur : un compte supprimé emporte sa liste de favoris.
-- La table des utilisateurs de ce projet s'appelle « utilisateur » (clé id_utilisateur).
-- ============================================================

CREATE TABLE IF NOT EXISTS favoris (
    id_favori  INT AUTO_INCREMENT PRIMARY KEY,
    id_user    INT NOT NULL,
    id_produit INT NOT NULL,
    date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_favoris_user_produit UNIQUE (id_user, id_produit),
    CONSTRAINT fk_favoris_user    FOREIGN KEY (id_user)    REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_favoris_produit FOREIGN KEY (id_produit) REFERENCES produit (id_produit)         ON DELETE CASCADE,
    INDEX idx_favoris_produit (id_produit)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
