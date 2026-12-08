-- ============================================================
-- AgriNoVa — Module 5 : fonctionnalités avancées des réclamations
-- À exécuter UNE fois (phpMyAdmin → base agrinova → onglet SQL), APRÈS agrinova.sql et m5_donnees_test.sql.
-- Ajoute : priorité et délai (SLA), date de résolution, analyse IA, traduction FR/AR, points de récompense,
-- date de naissance (statistique par âge), évaluations, notifications.
-- Les états passent à deux valeurs : « en cours » → « résolue » (ouverte devient en cours, clôturée devient résolue).
-- ============================================================

-- 1) Utilisateur : date de naissance facultative (statistique par tranche d'âge)
ALTER TABLE utilisateur
    ADD COLUMN IF NOT EXISTS date_naissance DATE NULL;

-- 2) Réclamation : priorité, SLA, résolution, langue, IA et points
ALTER TABLE reclamation
    ADD COLUMN IF NOT EXISTS priorite         ENUM('urgente', 'moyenne', 'faible') NOT NULL DEFAULT 'moyenne',
    ADD COLUMN IF NOT EXISTS date_limite      DATETIME NULL,
    ADD COLUMN IF NOT EXISTS date_resolution  DATETIME NULL,
    ADD COLUMN IF NOT EXISTS langue_origine   CHAR(2) NOT NULL DEFAULT 'fr',
    ADD COLUMN IF NOT EXISTS ia_resume        TEXT NULL,
    ADD COLUMN IF NOT EXISTS ia_sentiment     VARCHAR(20) NULL,
    ADD COLUMN IF NOT EXISTS ia_priorite      VARCHAR(10) NULL,
    ADD COLUMN IF NOT EXISTS ia_reponse       TEXT NULL,
    ADD COLUMN IF NOT EXISTS ia_mode          VARCHAR(10) NULL,
    ADD COLUMN IF NOT EXISTS ia_date          DATETIME NULL,
    ADD COLUMN IF NOT EXISTS points_attribues INT NOT NULL DEFAULT 0;

-- Deux états seulement : on convertit les anciennes valeurs avant de réduire la liste
ALTER TABLE reclamation MODIFY statut ENUM('ouverte', 'en_cours', 'resolue', 'cloturee') NOT NULL DEFAULT 'en_cours';
UPDATE reclamation SET statut = 'en_cours' WHERE statut = 'ouverte';
UPDATE reclamation SET statut = 'resolue'  WHERE statut = 'cloturee';
ALTER TABLE reclamation MODIFY statut ENUM('en_cours', 'resolue') NOT NULL DEFAULT 'en_cours';

-- Délai par défaut (priorité moyenne : 72 h) et date de résolution des réclamations déjà résolues
UPDATE reclamation SET date_limite = DATE_ADD(date_creation, INTERVAL 72 HOUR) WHERE date_limite IS NULL;
UPDATE reclamation r
SET r.date_resolution = COALESCE((SELECT MAX(p.date_reponse) FROM reponse p WHERE p.id_reclamation = r.id_reclamation), r.date_creation)
WHERE r.statut = 'resolue' AND r.date_resolution IS NULL;

-- 3) Évaluation : l'utilisateur note le traitement de SA réclamation (une seule fois)
CREATE TABLE IF NOT EXISTS evaluation (
    id_evaluation   INT AUTO_INCREMENT PRIMARY KEY,
    id_reclamation  INT NOT NULL,
    id_utilisateur  INT NOT NULL,
    note            TINYINT UNSIGNED NOT NULL,
    commentaire     VARCHAR(500) NULL,
    date_evaluation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_evaluation_note CHECK (note BETWEEN 1 AND 5),
    CONSTRAINT uq_evaluation_reclamation UNIQUE (id_reclamation),
    CONSTRAINT fk_evaluation_reclamation  FOREIGN KEY (id_reclamation) REFERENCES reclamation (id_reclamation) ON DELETE CASCADE,
    CONSTRAINT fk_evaluation_utilisateur FOREIGN KEY (id_utilisateur) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 4) Notifications (point vert dans l'en-tête, page « Notifications »)
CREATE TABLE IF NOT EXISTS notification (
    id_notification INT AUTO_INCREMENT PRIMARY KEY,
    id_destinataire INT NOT NULL,
    type            VARCHAR(30)  NOT NULL,
    message         VARCHAR(255) NOT NULL,
    lien            VARCHAR(255) NOT NULL DEFAULT '',
    id_reclamation  INT NULL,
    lu              TINYINT(1)   NOT NULL DEFAULT 0,
    date_creation   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_notification_dest (id_destinataire, lu),
    CONSTRAINT fk_notification_dest        FOREIGN KEY (id_destinataire) REFERENCES utilisateur (id_utilisateur) ON DELETE CASCADE,
    CONSTRAINT fk_notification_reclamation FOREIGN KEY (id_reclamation)  REFERENCES reclamation (id_reclamation) ON DELETE SET NULL
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 5) Traductions automatiques d'une réclamation (français ↔ arabe)
CREATE TABLE IF NOT EXISTS reclamation_traduction (
    id_traduction  INT AUTO_INCREMENT PRIMARY KEY,
    id_reclamation INT NOT NULL,
    langue         CHAR(2) NOT NULL,
    sujet          VARCHAR(255) NOT NULL,
    description    TEXT NOT NULL,
    mode           VARCHAR(10) NOT NULL DEFAULT 'ia',
    date_creation  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_reclamation_traduction UNIQUE (id_reclamation, langue),
    CONSTRAINT fk_traduction_reclamation FOREIGN KEY (id_reclamation) REFERENCES reclamation (id_reclamation) ON DELETE CASCADE
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- 6) Démonstration : dates de naissance pour la statistique par âge
UPDATE utilisateur SET date_naissance = '1985-04-12' WHERE email = 'karim@agrinova.tn'   AND date_naissance IS NULL;
UPDATE utilisateur SET date_naissance = '1996-09-03' WHERE email = 'amel@agrinova.tn'    AND date_naissance IS NULL;
UPDATE utilisateur SET date_naissance = '2001-01-27' WHERE email = 'youssef@agrinova.tn' AND date_naissance IS NULL;
