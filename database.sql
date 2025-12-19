-- Base de données pour l'e-boutique

-- Création de la base de données
CREATE DATABASE IF NOT EXISTS eboutique CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE eboutique;

-- Table des utilisateurs (comptes e-boutique)
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    telephone VARCHAR(20),
    adresse TEXT,
    ville VARCHAR(100),
    code_postal VARCHAR(10),
    password_hash VARCHAR(255) NOT NULL,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des catégories de produits
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des produits
CREATE TABLE IF NOT EXISTS produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    categorie_id INT NOT NULL,
    nom VARCHAR(255) NOT NULL,
    description TEXT,
    prix DECIMAL(10, 2) NOT NULL,
    stock INT DEFAULT 0,
    image VARCHAR(255),
    date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_categorie (categorie_id),
    INDEX idx_stock (stock)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des commandes
CREATE TABLE IF NOT EXISTS commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    date_commande DATETIME DEFAULT CURRENT_TIMESTAMP,
    statut VARCHAR(50) DEFAULT 'en_attente',
    total DECIMAL(10, 2) NOT NULL,
    adresse_livraison TEXT,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user (user_id),
    INDEX idx_date (date_commande)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Table des détails de commande (produits commandés)
CREATE TABLE IF NOT EXISTS commande_produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite INT NOT NULL,
    prix_unitaire DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    INDEX idx_commande (commande_id),
    INDEX idx_produit (produit_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insertion de données d'exemple
INSERT INTO categories (nom, description) VALUES
('Électronique', 'Appareils électroniques et accessoires'),
('Vêtements', 'Mode et habillement'),
('Alimentation', 'Produits alimentaires et boissons'),
('Maison & Jardin', 'Décoration et aménagement'),
('Sports & Loisirs', 'Équipements sportifs et de loisirs');

INSERT INTO produits (categorie_id, nom, description, prix, stock) VALUES
(1, 'Smartphone Samsung Galaxy', 'Smartphone Android dernière génération', 599.99, 15),
(1, 'Écouteurs Bluetooth', 'Écouteurs sans fil avec réduction de bruit', 89.99, 30),
(2, 'T-shirt Coton Bio', 'T-shirt en coton biologique, plusieurs couleurs', 24.99, 50),
(2, 'Jean Slim', 'Jean slim taille haute, coupe moderne', 79.99, 25),
(3, 'Café Arabica Bio', 'Café en grains 100% arabica, 500g', 12.99, 100),
(3, 'Chocolat Noir 70%', 'Tablette de chocolat noir bio, 200g', 4.99, 80),
(4, 'Lampadaire Design', 'Lampadaire moderne avec abat-jour', 129.99, 10),
(4, 'Plante Décorative', 'Plante verte d\'intérieur, pot inclus', 19.99, 40),
(5, 'Vélo de Course', 'Vélo de course léger, 21 vitesses', 499.99, 5),
(5, 'Raquette de Tennis', 'Raquette professionnelle, cordage inclus', 89.99, 20);

INSERT INTO users (nom, prenom, email, telephone, adresse, ville, code_postal, password_hash) VALUES
('Dupont', 'Jean', 'jean.dupont@email.com', '0612345678', '123 Rue de la Paix', 'Paris', '75001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Martin', 'Marie', 'marie.martin@email.com', '0698765432', '456 Avenue des Champs', 'Lyon', '69001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('Bernard', 'Pierre', 'pierre.bernard@email.com', '0611223344', '789 Boulevard Saint-Michel', 'Marseille', '13001', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

INSERT INTO commandes (user_id, statut, total, adresse_livraison) VALUES
(1, 'livree', 689.98, '123 Rue de la Paix, 75001 Paris'),
(1, 'en_cours', 104.98, '123 Rue de la Paix, 75001 Paris'),
(2, 'livree', 24.99, '456 Avenue des Champs, 69001 Lyon'),
(3, 'en_attente', 179.98, '789 Boulevard Saint-Michel, 13001 Marseille');

INSERT INTO commande_produits (commande_id, produit_id, quantite, prix_unitaire) VALUES
(1, 1, 1, 599.99),
(1, 2, 1, 89.99),
(2, 3, 2, 24.99),
(2, 4, 1, 79.99),
(3, 3, 1, 24.99),
(4, 5, 2, 12.99),
(4, 6, 3, 4.99);

