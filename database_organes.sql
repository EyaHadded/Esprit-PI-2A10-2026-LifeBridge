-- Base de données indépendante du module Don d'organes (donneur vivant uniquement).
-- Les identifiants user_id, agent_id et acteur_id correspondent à des IDs de lifebridge.users.
-- Ils ne possèdent volontairement pas de clé étrangère inter-base : l'historique du module
-- est conservé même si un compte utilisateur est supprimé.
CREATE DATABASE IF NOT EXISTS lifebridge_organes CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lifebridge_organes;

CREATE TABLE IF NOT EXISTS organes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(120) NOT NULL UNIQUE,
  description VARCHAR(255) NOT NULL,
  actif TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

INSERT IGNORE INTO organes (nom, description) VALUES
('Rein (don d’un rein)', 'Le don vivant d’un rein doit être évalué par une équipe médicale spécialisée.'),
('Foie (don d’une partie du foie)', 'Le don vivant d’une partie du foie doit être évalué par une équipe médicale spécialisée.');

CREATE TABLE IF NOT EXISTS declarations_organes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  gouvernorat VARCHAR(100) NOT NULL,
  delegation VARCHAR(100) DEFAULT NULL,
  statut ENUM('active', 'retiree') NOT NULL DEFAULT 'active',
  majeur_confirme TINYINT(1) NOT NULL DEFAULT 0,
  information_confirmee TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  UNIQUE KEY uq_declaration_user (user_id),
  INDEX idx_declaration_statut_zone (statut, gouvernorat)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS declaration_organes (
  declaration_id INT NOT NULL,
  organe_id INT NOT NULL,
  PRIMARY KEY (declaration_id, organe_id),
  CONSTRAINT fk_declaration_organe_declaration FOREIGN KEY (declaration_id)
    REFERENCES declarations_organes(id) ON DELETE CASCADE,
  CONSTRAINT fk_declaration_organe_organe FOREIGN KEY (organe_id)
    REFERENCES organes(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS demandes_contact_organes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  declaration_id INT NOT NULL,
  agent_id INT DEFAULT NULL,
  message VARCHAR(500) NOT NULL,
  organes_snapshot TEXT NOT NULL,
  cadre_legal_verification TINYINT(1) NOT NULL DEFAULT 0,
  statut ENUM('en_attente', 'acceptee', 'refusee', 'annulee') NOT NULL DEFAULT 'en_attente',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  responded_at DATETIME DEFAULT NULL,
  INDEX idx_demande_declaration_statut (declaration_id, statut),
  INDEX idx_demande_agent (agent_id),
  INDEX idx_demande_statut_date (statut, created_at),
  CONSTRAINT fk_demande_declaration FOREIGN KEY (declaration_id)
    REFERENCES declarations_organes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historique_demandes_organes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  demande_id INT NOT NULL,
  acteur_id INT DEFAULT NULL,
  action VARCHAR(180) NOT NULL,
  ancien_statut VARCHAR(30) DEFAULT NULL,
  nouveau_statut VARCHAR(30) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_historique_demande (demande_id),
  INDEX idx_historique_date (created_at),
  CONSTRAINT fk_historique_demande FOREIGN KEY (demande_id)
    REFERENCES demandes_contact_organes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS historique_declarations_organes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  declaration_id INT NOT NULL,
  acteur_id INT DEFAULT NULL,
  action VARCHAR(180) NOT NULL,
  ancien_statut VARCHAR(30) DEFAULT NULL,
  nouveau_statut VARCHAR(30) NOT NULL,
  details VARCHAR(500) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_historique_declaration (declaration_id),
  INDEX idx_historique_declaration_date (created_at),
  CONSTRAINT fk_historique_declaration FOREIGN KEY (declaration_id)
    REFERENCES declarations_organes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notifications (
  id INT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  titre VARCHAR(150) NOT NULL,
  message VARCHAR(500) NOT NULL,
  lu TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_notifications_user_date (user_id, created_at)
) ENGINE=InnoDB;
