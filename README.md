# Backend PHP pour E-Boutique

Ce projet contient le backend PHP pour gérer une e-boutique avec les fonctionnalités suivantes :
- Gestion des comptes utilisateurs
- Gestion des catégories de produits et du stock
- Gestion des commandes et des produits commandés

## Installation

### Prérequis
- PHP 7.4 ou supérieur
- MySQL/MariaDB
- Serveur web (Apache/Nginx) ou PHP built-in server

### Configuration de la base de données

1. **Créer la base de données** :
   ```bash
   mysql -u root -p < database.sql
   ```
   Ou importez le fichier `database.sql` via phpMyAdmin ou votre outil de gestion MySQL préféré.

2. **Configurer la connexion** :
   Modifiez le fichier `config.php` avec vos identifiants de base de données :
   ```php
   define('DB_HOST', 'localhost');
   define('DB_NAME', 'eboutique');
   define('DB_USER', 'votre_utilisateur');
   define('DB_PASS', 'votre_mot_de_passe');
   ```

### Lancer le serveur

#### Avec PHP built-in server :
```bash
php -S localhost:8000
```

#### Avec Apache/Nginx :
Placez les fichiers dans le répertoire de votre serveur web (htdocs, www, etc.)

## Structure du projet

```
.
├── config.php              # Configuration de la base de données
├── database.sql            # Script de création de la base de données
├── admin.php               # Page d'administration
├── api/
│   ├── get_users.php       # API pour récupérer les utilisateurs
│   ├── get_categories.php  # API pour récupérer les catégories et stock
│   └── get_orders.php      # API pour récupérer les commandes
└── README.md               # Ce fichier
```

## Utilisation

### Page d'administration

Accédez à `admin.php` dans votre navigateur :
```
http://localhost:8000/admin.php
```

La page d'administration affiche trois onglets :

1. **👥 Utilisateurs** : Liste de tous les comptes créés sur l'e-boutique
   - Informations personnelles (nom, prénom, email, téléphone)
   - Adresse complète
   - Date de création du compte

2. **📦 Catégories & Stock** : Liste des catégories de produits avec leur stock
   - Nombre de produits par catégorie
   - Stock total par catégorie
   - Détails de chaque produit (nom, prix, stock disponible)
   - Indicateur de stock (vert = bon, orange = moyen, rouge = faible)

3. **🛒 Commandes** : Liste des commandes avec les clients et produits
   - Informations du client
   - Date et statut de la commande
   - Liste détaillée des produits commandés
   - Montant total de chaque commande

### API Endpoints

Les endpoints API retournent des données au format JSON :

- **GET `/api/get_users.php`** : Récupère tous les utilisateurs
- **GET `/api/get_categories.php`** : Récupère les catégories avec produits et stock
- **GET `/api/get_orders.php`** : Récupère les commandes avec clients et produits

## Base de données

### Tables

- **users** : Comptes utilisateurs de l'e-boutique
- **categories** : Catégories de produits
- **produits** : Produits disponibles avec stock
- **commandes** : Commandes passées par les utilisateurs
- **commande_produits** : Détails des produits dans chaque commande

### Données d'exemple

Le script `database.sql` inclut des données d'exemple :
- 3 utilisateurs
- 5 catégories
- 10 produits
- 4 commandes avec produits

## Sécurité

⚠️ **Note importante** : Ce code est destiné à un environnement de développement. Pour la production, ajoutez :
- Authentification pour la page d'administration
- Protection CSRF
- Validation et sanitization des entrées
- Gestion d'erreurs plus robuste
- HTTPS obligatoire

## Support

Pour toute question ou problème, vérifiez :
1. Que MySQL est bien démarré
2. Que les identifiants dans `config.php` sont corrects
3. Que la base de données a été créée avec `database.sql`
4. Les logs d'erreur PHP pour plus de détails

