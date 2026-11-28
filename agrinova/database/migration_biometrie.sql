-- ============================================================
-- AgriNoVa — Module 1 : connexion biométrique « Visage + geste secret »
-- À exécuter UNE fois dans phpMyAdmin (base agrinova → onglet SQL)
-- ============================================================
-- Jointure : un utilisateur → au plus une configuration biométrique (relation 1 — 1).

CREATE TABLE IF NOT EXISTS biometrie (
    id_utilisateur       INT          NOT NULL PRIMARY KEY,
    descripteur_visage   MEDIUMTEXT   NOT NULL,          -- empreinte du visage : 1024 nombres (JSON), pas de photo
    gestes_hash          VARCHAR(255) NOT NULL,          -- séquence de 3 gestes, HACHÉE (password_hash)
    date_activation      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    derniere_utilisation DATETIME     NULL DEFAULT NULL,
    CONSTRAINT fk_biometrie_utilisateur
        FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur)
        ON DELETE CASCADE                                 -- supprimer le compte supprime sa biométrie
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;
