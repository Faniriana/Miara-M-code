-- Base de données pour la plateforme éducative / marketplace de cours
-- Publics cibles : étudiants, jeunes développeurs, designers, data scientists
-- Contexte : enseignants créent et vendent des cours, validés au préalable par une IA

CREATE DATABASE IF NOT EXISTS edutrust CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edutrust;

-- =============================================
--  TABLES DE RÉFÉRENCE GÉNÉRALES
-- =============================================

CREATE TABLE IF NOT EXISTS etablissements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(255) NOT NULL,
    type_etablissement ENUM('universite', 'centre_formation') NOT NULL DEFAULT 'universite',
    -- Pays de l'établissement (tout pays d'Afrique, pas seulement Madagascar)
    pays VARCHAR(100) NOT NULL,
    region VARCHAR(100),
    ville VARCHAR(100),
    adresse TEXT,
    telephone VARCHAR(30),
    email VARCHAR(255),
    site_web VARCHAR(255),
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des utilisateurs
-- Accès uniquement par connexion (email + mot de passe hashé)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    telephone VARCHAR(30),
    password_hash VARCHAR(255) NOT NULL,
    -- Rôle technique dans l'application (droits/backoffice)
    role ENUM('user','enseignant','admin') NOT NULL DEFAULT 'user',
    -- Profil métier (public cible)
    type_profil ENUM('etudiant','jeune_developpeur','designer','data_scientist','autre') NOT NULL DEFAULT 'etudiant',
    bio TEXT,
    -- Pays de l'utilisateur (tout pays d'Afrique, pas seulement Madagascar)
    pays VARCHAR(100),
    ville VARCHAR(100),
    etablissement_id INT NULL,
    photo_profil VARCHAR(255) NULL,
    dernier_login DATETIME NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (etablissement_id) REFERENCES etablissements(id) ON DELETE SET NULL,
    INDEX idx_email (email),
    INDEX idx_role (role),
    INDEX idx_type_profil (type_profil)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
--  STRUCTURE DES COURS / MARKETPLACE
-- =============================================

-- Table des catégories de cours (ex: Développement Web, Design UI/UX, Data Science, etc.)
CREATE TABLE IF NOT EXISTS categories_cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    ordre_affichage INT DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des cours créés par les enseignants
-- Les cours passent par une validation IA avant d'être vendus
CREATE TABLE IF NOT EXISTS cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    enseignant_id INT NOT NULL,
    categorie_id INT NULL,
    titre VARCHAR(255) NOT NULL,
    sous_titre VARCHAR(255) NULL,
    description LONGTEXT,
    niveau_cible ENUM('debutant','intermediaire','avance','tous_niveaux') DEFAULT 'tous_niveaux',
    -- Langue principale du cours
    langue ENUM('fr','en','mg') DEFAULT 'fr',     -- français, anglais, malagasy
    vignettes_image VARCHAR(255) NULL,
    -- Monétisation
    est_payant TINYINT(1) DEFAULT 0,
    prix DECIMAL(10,2) DEFAULT 0.00,
    devise VARCHAR(10) DEFAULT 'MGA',
    -- Publication & validation IA
    statut_publication ENUM('brouillon','en_attente_validation_ia','publie','refuse') DEFAULT 'brouillon',
    motif_refus TEXT NULL,
    date_publication DATETIME NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (enseignant_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories_cours(id) ON DELETE SET NULL,
    INDEX idx_enseignant (enseignant_id),
    INDEX idx_categorie (categorie_id),
    INDEX idx_statut_publication (statut_publication)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des sections / chapitres d'un cours
CREATE TABLE IF NOT EXISTS sections (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cours_id INT NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    ordre INT DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
    INDEX idx_cours (cours_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des leçons / ressources dans une section
CREATE TABLE IF NOT EXISTS lecons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    section_id INT NOT NULL,
    type_contenu ENUM('video','pdf','article','quiz','projet','lien') NOT NULL,
    titre VARCHAR(255) NOT NULL,
    description TEXT,
    url_contenu VARCHAR(255) NULL,            -- chemin fichier ou URL
    duree_minutes INT NULL,
    ordre INT DEFAULT 1,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (section_id) REFERENCES sections(id) ON DELETE CASCADE,
    INDEX idx_section (section_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
--  VALIDATION PAR IA ET ALERTES ENSEIGNANT
-- =============================================

-- Historique des validations IA pour chaque cours
CREATE TABLE IF NOT EXISTS ai_validations_cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    cours_id INT NOT NULL,
    statut_validation ENUM('en_attente','valide','refuse') NOT NULL DEFAULT 'en_attente',
    score_qualite DECIMAL(5,2) NULL,         -- ex: note sur 100
    details_ia LONGTEXT NULL,                -- explications générées par l'IA
    recommandations LONGTEXT NULL,           -- conseils pour améliorer le cours
    date_validation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
    INDEX idx_cours (cours_id),
    INDEX idx_statut (statut_validation)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Notifications / alertes envoyées aux enseignants (par exemple après validation IA)
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                    -- destinataire (souvent un enseignant)
    type_notification ENUM('info','alerte','validation_ia','paiement','autre') DEFAULT 'info',
    titre VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    lien_action VARCHAR(255) NULL,           -- ex: lien vers le cours à corriger
    est_lu TINYINT(1) DEFAULT 0,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_type (type_notification)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
--  INSCRIPTIONS DES APPRENANTS ET SUIVI
-- =============================================

-- Achats / inscriptions des utilisateurs aux cours
CREATE TABLE IF NOT EXISTS inscriptions_cours (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,                    -- apprenant
    cours_id INT NOT NULL,
    prix_paye DECIMAL(10,2) DEFAULT 0.00,
    devise VARCHAR(10) DEFAULT 'MGA',
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    mode_paiement VARCHAR(50) NULL,          -- ex: mobile_money, carte, gratuit
    statut ENUM('actif','annule') DEFAULT 'actif',
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (cours_id) REFERENCES cours(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_cours (user_id, cours_id),
    INDEX idx_user (user_id),
    INDEX idx_cours (cours_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Suivi de progression de l'apprenant sur les leçons
CREATE TABLE IF NOT EXISTS progression_lecons (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    lecon_id INT NOT NULL,
    statut ENUM('non_commence','en_cours','termine') DEFAULT 'non_commence',
    pourcentage INT DEFAULT 0,
    derniere_activite DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (lecon_id) REFERENCES lecons(id) ON DELETE CASCADE,
    UNIQUE KEY uniq_user_lecon (user_id, lecon_id),
    INDEX idx_user (user_id),
    INDEX idx_lecon (lecon_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
--  MESSAGES / SUPPORT
-- =============================================

-- Messagerie simple (ex: questions d'un étudiant à un enseignant)
CREATE TABLE IF NOT EXISTS messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediteur_id INT NOT NULL,
    destinataire_id INT NOT NULL,
    sujet VARCHAR(255) NULL,
    contenu TEXT NOT NULL,
    date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
    lu TINYINT(1) DEFAULT 0,
    FOREIGN KEY (expediteur_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (destinataire_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_destinataire (destinataire_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================
--  DONNÉES D'EXEMPLE MINIMALES
-- =============================================

-- Quelques utilisateurs exemple
INSERT INTO users (nom, prenom, email, password_hash, role, type_profil)
VALUES
('Rakoto', 'Jean', 'jean.enseignant@example.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'enseignant', 'jeune_developpeur'),
('Rasoa', 'Marie', 'marie.etudiante@example.mg', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', 'etudiant');

-- Catégories de cours exemple
INSERT INTO categories_cours (nom, description, ordre_affichage) VALUES
('Développement Web', 'HTML, CSS, JavaScript, frameworks modernes', 1),
('Design UI/UX', 'Conception d\'interfaces et expérience utilisateur', 2),
('Data Science', 'Python, statistiques, machine learning', 3);

-- Cours exemple en attente de validation IA
INSERT INTO cours (enseignant_id, categorie_id, titre, sous_titre, description, niveau_cible, langue, est_payant, prix, devise, statut_publication)
VALUES
(1, 1, 'Débuter en Développement Web', 'De zéro à votre première page web', 'Cours d\'initiation pour débutants', 'debutant', 'fr', 1, 50000.00, 'MGA', 'en_attente_validation_ia');

-- Enregistrement d\'une requête de validation IA
INSERT INTO ai_validations_cours (cours_id, statut_validation, score_qualite, details_ia, recommandations)
VALUES
(1, 'en_attente', NULL, 'Analyse en cours...', 'Les recommandations détaillées seront ajoutées après la première analyse IA.');
