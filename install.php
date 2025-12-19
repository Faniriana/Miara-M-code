<?php
/**
 * Script d'installation pour créer la base de données
 * Exécutez ce fichier une seule fois via votre navigateur ou en ligne de commande
 */

require_once 'config.php';

echo "<h1>Installation de la base de données E-Boutique</h1>";

try {
    // Connexion sans spécifier la base de données
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );
    
    // Lire le fichier SQL
    $sql = file_get_contents('database.sql');
    
    // Séparer les requêtes
    $queries = array_filter(array_map('trim', explode(';', $sql)));
    
    $successCount = 0;
    $errorCount = 0;
    
    foreach ($queries as $query) {
        if (empty($query) || strpos($query, '--') === 0) {
            continue;
        }
        
        try {
            $pdo->exec($query);
            $successCount++;
        } catch (PDOException $e) {
            // Ignorer les erreurs "table already exists" ou "database already exists"
            if (strpos($e->getMessage(), 'already exists') === false && 
                strpos($e->getMessage(), 'Duplicate') === false) {
                echo "<p style='color: red;'>Erreur: " . htmlspecialchars($e->getMessage()) . "</p>";
                $errorCount++;
            } else {
                $successCount++;
            }
        }
    }
    
    echo "<p style='color: green;'><strong>Installation terminée !</strong></p>";
    echo "<p>Requêtes réussies: $successCount</p>";
    if ($errorCount > 0) {
        echo "<p style='color: orange;'>Erreurs (non critiques): $errorCount</p>";
    }
    echo "<p><a href='admin.php' style='background: #667eea; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; display: inline-block; margin-top: 20px;'>Accéder au Dashboard</a></p>";
    
} catch (PDOException $e) {
    echo "<p style='color: red;'><strong>Erreur de connexion:</strong> " . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<p>Vérifiez vos paramètres dans config.php</p>";
}
?>

