-- Base de données réservée à la gestion des utilisateurs et à l'authentification.
-- Les données du module Don d'organes sont installées séparément avec database_organes.sql.
CREATE DATABASE IF NOT EXISTS lifebridge CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE lifebridge;

CREATE TABLE IF NOT EXISTS users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nom VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('citoyen', 'agent_sante', 'securite') NOT NULL DEFAULT 'citoyen',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
