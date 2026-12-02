# LifeBridge — Plateforme de sensibilisation au don de sang et d'organes

LifeBridge est un projet académique réalisé dans le cadre du projet intégré (PI). Il propose une interface web consacrée à la sensibilisation au don de sang et au don d'organes, avec un système d'inscription, de connexion et de gestion des utilisateurs selon leurs rôles.

**Développé à Esprit School of Engineering – Tunisia**  
**Année universitaire : 2026–2027**

## Table des matières

- [Overview](#overview)
- [Fonctionnalités](#fonctionnalités)
- [Tech Stack](#tech-stack)
- [Architecture](#architecture)
- [Contributors](#contributors)
- [Academic Context](#academic-context)
- [Getting Started](#getting-started)
- [Utilisation](#utilisation)
- [Sécurité](#sécurité)
- [Contribution](#contribution)
- [Acknowledgments](#acknowledgments)
- [Licence](#licence)

## Overview

Le don de sang et le don d'organes sont des actes essentiels qui peuvent sauver des vies. LifeBridge vise à présenter des informations sur ces formes de don et à proposer un espace web organisé pour les citoyens et les agents de santé.

Le projet comprend des pages publiques ainsi qu'un espace d'authentification et un backoffice destiné à la gestion des utilisateurs.

## Fonctionnalités

### Pages publiques
- Accueil
- Don de sang
- Don d'organes
- Campagnes
- Demandes
- Contact

### Comptes et espaces utilisateurs
- Inscription et connexion
- Trois rôles : Citoyen, Agent de santé et Sécurité (administration)
- Redirection vers l'espace correspondant au rôle
- Espace Citoyen et espace Agent de santé
- Consultation et modification du profil personnel
- Modification du mot de passe
- Suppression du compte personnel après confirmation du mot de passe

### Backoffice
- Tableau de bord d'administration
- Liste et gestion des utilisateurs
- Ajout, consultation, modification et suppression des utilisateurs

> **Périmètre du module Don d'organes :** le module couvre uniquement les déclarations d’intérêt pour un don par donneur vivant, les demandes de prise de contact et le suivi administratif. Il ne gère pas le don après décès, ne réalise pas de diagnostic et ne détermine pas la compatibilité médicale.

## Tech Stack

### Frontend
- HTML5
- CSS3
- JavaScript

### Backend
- PHP
- MySQL
- PDO

## Architecture

Le projet utilise une organisation inspirée du modèle MVC :

- **Model** : représente les données et leurs opérations. Exemple : `Models/User.php`.
- **View** : contient les pages et éléments d'interface. Exemple : `Views/connexion.php`.
- **Controller** : traite les requêtes et sélectionne les vues. Exemple : `Controllers/AuthController.php`.
- **Service** : regroupe les opérations de base de données des utilisateurs. Exemple : `Controllers/UserService.php`.

### Structure principale

```text
LifeBridge/
├── admin/
│   ├── app/
│   │   ├── Controllers/
│   │   ├── Models/
│   │   └── Views/
│   └── index.php
├── config/
│   ├── config.php
│   ├── database.php              # Base des utilisateurs : lifebridge
│   ├── organ_database.php        # Base du module : lifebridge_organes
│   ├── security.php
│   └── session.php
├── Controllers/
├── Models/
├── Views/
│   ├── assets/
│   └── includes/
├── database.sql                 # Gestion des utilisateurs uniquement
├── database_organes.sql         # Module Don d'organes uniquement
└── index.php
```

## Contributors

Projet réalisé par une équipe de six étudiants. Chaque membre possède une responsabilité principale et participe à l'intégration et aux tests du projet.

| Membre | Responsabilité principale |
|---|---|
| Hadded Eya | Authentification : inscription, connexion et déconnexion |
| Krida Hiba | Sessions : gestion et sécurisation des sessions utilisateur |
| Lajnef Fatma | Gestion des utilisateurs : modèle et opérations CRUD |
| Ben Rabiha Fattouma | Rôles, espaces utilisateur et profil personnel |
| Belhaj Sghaier Youssef | Validation des formulaires côté client et côté serveur |
| Allouche Mohamed Salah | Base de données, configuration, sécurité et documentation |

## Academic Context

Ce projet a été développé dans le cadre du **PI** à **Esprit School of Engineering – Tunisia**, pendant l'année universitaire **2026–2027**.

Il met en pratique les notions de développement web, PHP, programmation orientée objet, formulaires, sessions, architecture MVC et accès à une base de données MySQL.

## Getting Started

### Prérequis

- PHP (avec l'extension PDO MySQL activée)
- MySQL ou MariaDB
- Apache
- Un navigateur web
- XAMPP recommandé pour une installation locale simple

### Installation avec XAMPP

1. Installer et lancer XAMPP.
2. Copier le dossier `LifeBridge` dans le dossier `htdocs` de XAMPP.
3. Démarrer **Apache** et **MySQL** depuis le panneau XAMPP.
4. Ouvrir phpMyAdmin : `http://localhost/phpmyadmin`.
5. Importer `database.sql` dans phpMyAdmin. Ce fichier crée la base `lifebridge`, réservée à la gestion des utilisateurs et à l'authentification.
6. Importer séparément `database_organes.sql`. Ce fichier crée `lifebridge_organes`, réservée aux déclarations, demandes, notifications et historiques du don d'organes.
7. Vérifier les connexions dans `config/database.php` et `config/organ_database.php`. Les deux bases utilisent par défaut `root` avec un mot de passe vide sur XAMPP.
8. Ouvrir le site :

```text
http://localhost/LifeBridge/
```

Le backoffice est accessible à un compte ayant le rôle `securite` :

```text
http://localhost/LifeBridge/admin/index.php?page=dashboard
```

### Installation avec Git

```bash
git clone https://github.com/<organisation-ou-utilisateur>/<nom-du-repository>.git
cd <nom-du-repository>
```

Puis copier le dossier du projet dans le répertoire web local de votre environnement PHP, importer `database.sql` et `database_organes.sql` séparément dans MySQL, puis démarrer Apache et MySQL.

### Configuration des rôles

| Rôle | Accès | Code de démonstration à l'inscription |
|---|---|---|
| `citoyen` | Espace Citoyen | Aucun |
| `agent_sante` | Espace Agent de santé | `SANTE-2026` |
| `securite` | Backoffice | `ADMIN-2026` |

Les codes sont définis dans `config/config.php`. **Changez-les avant de partager ou déployer le projet.** Ils sont uniquement destinés à une démonstration académique.

## Utilisation

1. Ouvrir la page d'accueil.
2. Créer un compte Citoyen, ou sélectionner un rôle nécessitant un code de démonstration.
3. Se connecter avec l'adresse e-mail et le mot de passe.
4. Accéder à l'espace correspondant au rôle.
5. Depuis `Mon profil`, modifier les informations personnelles ou supprimer le compte en confirmant le mot de passe.
6. Pour administrer les utilisateurs, se connecter avec un compte Sécurité et ouvrir le backoffice.
7. Le module de don d'organes vivants permet au citoyen d'enregistrer une déclaration d'intérêt, à l'agent de santé d'envoyer une demande de prise de contact et à l'administrateur de suivre les déclarations, les demandes, les réponses et le journal d'activité.

**Séparation des bases :** `lifebridge` contient uniquement les comptes et rôles. `lifebridge_organes` contient les données fonctionnelles du module. Les tables du module enregistrent les identifiants des utilisateurs sans clé étrangère inter-base, afin de conserver les historiques même lorsqu'un compte est supprimé. Les deux connexions sont configurées séparément dans `config/database.php` et `config/organ_database.php`.

**Mise à jour depuis la version précédente :** si tu avais déjà importé l'ancienne version où les tables du module se trouvaient dans `lifebridge`, tu peux importer `migrer_donnees_organes.sql` après avoir créé `lifebridge_organes` avec `database_organes.sql`. Ce script est facultatif et sert uniquement à copier les anciennes données du module vers la nouvelle base.

## Sécurité

Le projet met en œuvre plusieurs mécanismes de sécurité :

- Hachage des mots de passe avec `password_hash()` et vérification avec `password_verify()`
- Deux connexions PDO distinctes : comptes utilisateurs d'un côté et données du module Don d'organes de l'autre
- Requêtes préparées PDO pour les opérations SQL
- Validation des données côté serveur
- Échappement des sorties HTML avec `htmlspecialchars()`
- Jetons CSRF pour les formulaires sensibles
- Sessions sécurisées et renouvellement de l'identifiant de session
- Vérification des rôles et des permissions côté serveur

**Important :** la configuration fournie est destinée au développement local et à la présentation académique. Avant un déploiement public, configurez des identifiants de base de données dédiés, changez les codes de rôle, activez HTTPS et effectuez une revue de sécurité.

## Contribution

Pour contribuer au projet :

1. Récupérer le repository ou créer un fork.
2. Créer une branche dédiée à la fonctionnalité ou à la correction.
3. Effectuer les modifications.
4. Tester les pages et les formulaires concernés.
5. Ajouter et valider les fichiers avec un message de commit explicite.
6. Envoyer la branche sur GitHub et créer une Pull Request si nécessaire.

Exemple :

```bash
git checkout -b feature/nom-fonctionnalite
git add .
git commit -m "feat: description de la fonctionnalite"
git push -u origin feature/nom-fonctionnalite
```

## Acknowledgments

Nous remercions **Esprit School of Engineering – Tunisia**, nos enseignants et notre encadrement pour leur accompagnement dans la réalisation de ce projet académique.

## Licence

Ce projet est réalisé à des fins pédagogiques dans le cadre du PI. Aucune licence open source spécifique n'est actuellement définie. Si le projet doit être redistribué, ajoutez un fichier `LICENSE` et précisez la licence choisie.


## Module 1 — Don d'organes par donneur vivant

Le module traite uniquement du don réalisé par un donneur vivant. Le formulaire propose le don d'un rein ou d'une partie du foie, et collecte un gouvernorat ainsi qu'une délégation facultative pour une recherche géographique approximative.

- Le citoyen peut créer, modifier ou retirer sa déclaration d'intérêt et répondre aux demandes de prise de contact.
- L'agent de santé consulte une liste anonymisée, filtre par organe et zone, envoie une demande et peut annuler une demande en attente.
- L'identité et l'adresse e-mail du citoyen ne sont accessibles à l'agent qui a envoyé la demande qu'après acceptation explicite.
- L'administrateur consulte les déclarations, les demandes, leurs statuts et l'historique des actions.

Une déclaration ou l'acceptation d'une demande dans LifeBridge ne constitue pas un consentement légal au prélèvement, une décision médicale ou une validation de compatibilité. Les conditions familiales, médicales et légales doivent être vérifiées par les professionnels et autorités compétents. Le don d'organes ne peut faire l'objet d'une contrepartie commerciale.
