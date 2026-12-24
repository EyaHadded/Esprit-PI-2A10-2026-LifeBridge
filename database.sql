CREATE DATABASE IF NOT EXISTS lifebridge CHARACTER SET utf8mb4;
USE lifebridge;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('citoyen', 'agent_sante', 'securite') NOT NULL DEFAULT 'citoyen',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS campagnes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  jour VARCHAR(10) NOT NULL,
  mois VARCHAR(20) NOT NULL,
  titre VARCHAR(255) NOT NULL,
  ville VARCHAR(100) NOT NULL,
  capacite INT NOT NULL DEFAULT 50
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS participants (
  id INT AUTO_INCREMENT PRIMARY KEY,
  id_campagne INT NOT NULL,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_participants_campagne (id_campagne),
  FOREIGN KEY (id_campagne) REFERENCES campagnes(id) ON DELETE CASCADE
) ENGINE=InnoDB;

INSERT INTO campagnes (jour, mois, titre, ville, capacite) VALUES
('20', 'Déc.', 'Campagne de don de sang', 'Tunis', 50),
('15', 'Jan.', 'Sensibilisation au don d''organes', 'Sfax', 50),
('10', 'Fév.', 'Journée de solidarité', 'Sousse', 50),
('12', 'Mars', 'Campagne de don de sang', 'Gabès', 50);