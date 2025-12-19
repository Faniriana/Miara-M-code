<?php
/**
 * Fichier d'authentification - Vérifie si l'utilisateur est connecté
 */
session_start();

// Si l'utilisateur n'est pas connecté, rediriger vers la page de connexion
if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_email'])) {
    header('Location: inscription.html');
    exit;
}

// Fonction pour obtenir l'utilisateur connecté
function getCurrentUser() {
    require_once 'config.php';
    
    if (!isset($_SESSION['user_id'])) {
        return null;
    }
    
    try {
        $pdo = getDB();
        $stmt = $pdo->prepare("SELECT * FROM enseignants WHERE id = ?");
        $stmt->execute([$_SESSION['user_id']]);
        return $stmt->fetch();
    } catch (PDOException $e) {
        return null;
    }
}
?>

