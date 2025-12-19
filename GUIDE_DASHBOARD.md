# 🎯 Guide pour Accéder au Dashboard

## Option 1 : Avec XAMPP/WAMP (Recommandé pour Windows)

### Étape 1 : Installer XAMPP
1. Téléchargez XAMPP depuis https://www.apachefriends.org/
2. Installez-le (par défaut dans `C:\xampp`)
3. Démarrez **Apache** et **MySQL** depuis le panneau de contrôle XAMPP

### Étape 2 : Copier les fichiers
1. Copiez tous les fichiers du projet dans `C:\xampp\htdocs\eboutique\`
2. Ou placez-les directement dans `C:\xampp\htdocs\` si vous voulez accéder via `http://localhost/`

### Étape 3 : Créer la base de données
1. Ouvrez phpMyAdmin : http://localhost/phpmyadmin
2. Cliquez sur "Nouvelle base de données"
3. Nommez-la `eboutique`
4. Sélectionnez la base de données `eboutique`
5. Cliquez sur l'onglet "Importer"
6. Choisissez le fichier `database.sql`
7. Cliquez sur "Exécuter"

**OU** exécutez le script d'installation :
- Ouvrez dans votre navigateur : http://localhost/eboutique/install.php

### Étape 4 : Accéder au Dashboard
Ouvrez votre navigateur et allez à :
```
http://localhost/eboutique/admin.php
```

---

## Option 2 : Avec PHP en ligne de commande

### Étape 1 : Installer PHP
1. Téléchargez PHP depuis https://windows.php.net/download/
2. Extrayez-le dans `C:\php`
3. Ajoutez `C:\php` à votre PATH Windows

### Étape 2 : Installer MySQL
1. Installez MySQL depuis https://dev.mysql.com/downloads/installer/
2. Notez votre mot de passe root

### Étape 3 : Créer la base de données
Ouvrez PowerShell ou CMD dans le dossier du projet et exécutez :
```bash
mysql -u root -p < database.sql
```
(Entrez votre mot de passe MySQL quand demandé)

**OU** modifiez `config.php` avec vos identifiants MySQL, puis ouvrez :
```
http://localhost:8000/install.php
```

### Étape 4 : Démarrer le serveur
Double-cliquez sur `start_server.bat` ou exécutez :
```bash
php -S localhost:8000
```

### Étape 5 : Accéder au Dashboard
Ouvrez votre navigateur et allez à :
```
http://localhost:8000/admin.php
```

---

## Option 3 : Avec Docker (Avancé)

Si vous avez Docker installé, créez un `docker-compose.yml` :

```yaml
version: '3.8'
services:
  web:
    image: php:8.1-apache
    ports:
      - "8000:80"
    volumes:
      - .:/var/www/html
    depends_on:
      - db
  db:
    image: mysql:8.0
    environment:
      MYSQL_ROOT_PASSWORD: root
      MYSQL_DATABASE: eboutique
    ports:
      - "3306:3306"
    volumes:
      - ./database.sql:/docker-entrypoint-initdb.d/database.sql
```

Puis exécutez :
```bash
docker-compose up
```

Accédez à : http://localhost:8000/admin.php

---

## 🔧 Configuration de la base de données

Si vous utilisez des identifiants MySQL différents, modifiez `config.php` :

```php
define('DB_HOST', 'localhost');      // Votre hôte MySQL
define('DB_NAME', 'eboutique');      // Nom de la base de données
define('DB_USER', 'root');           // Votre utilisateur MySQL
define('DB_PASS', '');               // Votre mot de passe MySQL
```

---

## ✅ Vérification

Une fois le dashboard ouvert, vous devriez voir :
- **Onglet Utilisateurs** : Liste des comptes créés
- **Onglet Catégories & Stock** : Catégories avec produits et stock
- **Onglet Commandes** : Commandes avec clients et produits

---

## 🆘 Problèmes courants

### Erreur "Base de données introuvable"
→ Exécutez `install.php` ou importez `database.sql` manuellement

### Erreur "Connexion refusée"
→ Vérifiez que MySQL est démarré (XAMPP/WAMP)

### Page blanche
→ Vérifiez les logs d'erreur PHP dans votre serveur

### Port 8000 déjà utilisé
→ Changez le port dans `start_server.bat` : `php -S localhost:8080`

---

## 📞 Besoin d'aide ?

Vérifiez que :
1. ✅ MySQL/MariaDB est installé et démarré
2. ✅ La base de données `eboutique` existe
3. ✅ Les identifiants dans `config.php` sont corrects
4. ✅ Le serveur web (Apache/PHP) est démarré

