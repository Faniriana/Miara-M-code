<?php
require_once '../config.php';

try {
    $pdo = getDB();
    
    $stmt = $pdo->query("
        SELECT 
            id,
            nom,
            prenom,
            email,
            telephone,
            adresse,
            ville,
            code_postal,
            date_creation
        FROM users
        ORDER BY date_creation DESC
    ");
    
    $users = $stmt->fetchAll();
    
    jsonResponse([
        'success' => true,
        'count' => count($users),
        'users' => $users
    ]);
    
} catch (PDOException $e) {
    jsonResponse([
        'success' => false,
        'error' => 'Erreur lors de la récupération des utilisateurs : ' . $e->getMessage()
    ], 500);
}
?>

