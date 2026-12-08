-- ============================================================
-- AgriNoVa — Module 2 : « Système d'avis et de notation »
-- À exécuter UNE fois (phpMyAdmin → base agrinova → onglet SQL).
--
-- Un avis = une note (1 à 5) + un commentaire facultatif, donné par un agriculteur
-- pour UN produit d'UNE de ses commandes confirmées.
-- La contrainte UNIQUE (id_commande, id_produit) garantit « un seul avis par produit et par commande ».
-- La moyenne n'est pas stockée : elle est recalculée à chaque affichage (AVG), donc toujours juste.
-- ============================================================

CREATE TABLE IF NOT EXISTS avis (
    id_avis        INT AUTO_INCREMENT PRIMARY KEY,
    id_produit     INT NOT NULL,
    id_commande    INT NOT NULL,
    id_agriculteur INT NOT NULL,
    note           TINYINT UNSIGNED NOT NULL,
    commentaire    VARCHAR(1000) NULL,
    date_avis      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_avis_note CHECK (note BETWEEN 1 AND 5),
    CONSTRAINT uq_avis_commande_produit UNIQUE (id_commande, id_produit),
    CONSTRAINT fk_avis_produit     FOREIGN KEY (id_produit)     REFERENCES produit (id_produit)         ON DELETE CASCADE,
    CONSTRAINT fk_avis_commande    FOREIGN KEY (id_commande)    REFERENCES commande (id_commande)       ON DELETE CASCADE,
    CONSTRAINT fk_avis_agriculteur FOREIGN KEY (id_agriculteur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE,
    INDEX idx_avis_produit (id_produit)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
