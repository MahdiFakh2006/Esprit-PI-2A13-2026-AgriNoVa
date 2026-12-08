-- ============================================================
-- AgriNoVa — Module 2 : « Système intelligent de notifications SMS (API Twilio) »   [AgriNoVa+]
-- À exécuter UNE SEULE FOIS (phpMyAdmin → base agrinova → onglet SQL),
-- APRÈS m2_marketplace.sql (les tables commande et utilisateur doivent exister).
--
-- Tables existantes analysées :
--   utilisateur(id_utilisateur, nom, prenom, email, telephone, …)  → destinataire et consentement
--   commande(id_commande, id_agriculteur, statut ENUM('en_attente','confirmee','annulee'), telephone, …)
-- Rien n'est supprimé ni renommé : on AJOUTE 2 tables et 1 colonne facultative.
-- ============================================================

-- 1) Historique de TOUS les SMS (réels ou simulés)
CREATE TABLE IF NOT EXISTS sms_notification (
    id_sms          INT AUTO_INCREMENT PRIMARY KEY,
    id_utilisateur  INT NULL,                        -- client destinataire (NULL : SMS de test vers un numéro libre)
    id_commande     INT NULL,                        -- commande concernée (NULL : promotion / test)
    telephone       VARCHAR(20)  NOT NULL,           -- numéro au format international E.164 (+216XXXXXXXX)
    type_sms        ENUM('commande', 'statut', 'promotion', 'test') NOT NULL,
    evenement       VARCHAR(40)  NOT NULL,           -- ex. commande_creee, statut_confirmee, statut_expediee…
    message         VARCHAR(640) NOT NULL,
    nb_segments     TINYINT UNSIGNED NOT NULL DEFAULT 1,
    statut          ENUM('en_attente', 'envoye', 'echec') NOT NULL DEFAULT 'en_attente',
    mode_envoi      ENUM('reel', 'simulation') NOT NULL DEFAULT 'simulation',
    twilio_sid      VARCHAR(64)  NULL,               -- identifiant du message chez Twilio (SM…)
    statut_twilio   VARCHAR(20)  NULL,               -- queued, sent, delivered, undelivered, failed…
    code_erreur     VARCHAR(10)  NULL,               -- code d'erreur Twilio (ex. 21211, 21408…) ou interne (NUM, CURL…)
    message_erreur  VARCHAR(255) NULL,
    tentatives      TINYINT UNSIGNED NOT NULL DEFAULT 0,
    cle_unicite     VARCHAR(120) NOT NULL,           -- anti-doublon : « une action = un seul SMS »
    date_creation   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    date_envoi      DATETIME NULL,
    CONSTRAINT uq_sms_cle UNIQUE (cle_unicite),
    CONSTRAINT fk_sms_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE SET NULL,
    CONSTRAINT fk_sms_commande    FOREIGN KEY (id_commande)    REFERENCES commande (id_commande)       ON DELETE SET NULL,
    INDEX idx_sms_statut (statut),
    INDEX idx_sms_date (date_creation)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 2) Consentement aux SMS PROMOTIONNELS (opt-in explicite, désactivé par défaut).
--    Les SMS liés à une commande (confirmation, suivi) sont transactionnels : ils ne dépendent pas de ce choix.
CREATE TABLE IF NOT EXISTS sms_consentement (
    id_utilisateur     INT PRIMARY KEY,
    promo_sms          TINYINT(1) NOT NULL DEFAULT 0,
    date_consentement  DATETIME NULL,
    date_retrait       DATETIME NULL,
    CONSTRAINT fk_consentement_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 3) Suivi de livraison d'une commande CONFIRMÉE : expédiée → livrée.
--    Colonne séparée (NULL par défaut) : le statut existant en_attente / confirmee / annulee et toutes
--    les règles déjà codées (avis, modification, suppression) restent strictement identiques.
ALTER TABLE commande
    ADD COLUMN IF NOT EXISTS statut_livraison ENUM('expediee', 'livree') NULL DEFAULT NULL AFTER statut;
