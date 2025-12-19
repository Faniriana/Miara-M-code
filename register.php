<?php
/**
 * Traitement de l'inscription
 */
session_start();
require_once 'config.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Méthode non autorisée']);
    exit;
}

$nom = $_POST['nom'] ?? '';
$email = $_POST['email'] ?? '';
$password = $_POST['password'] ?? '';
$tel = $_POST['tel'] ?? '';
$ville = $_POST['ville'] ?? '';
$matiere = $_POST['matiere'] ?? '';

if (empty($nom) || empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Nom, email et mot de passe requis']);
    exit;
}

try {
    $pdo = getDB();
    
    // Vérifier si l'email existe déjà
    $stmt = $pdo->prepare("SELECT id FROM enseignants WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'Cet email est déjà utilisé']);
        exit;
    }
    
    // Hasher le mot de passe
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    
    // Insérer le nouvel enseignant
    $stmt = $pdo->prepare("
        INSERT INTO enseignants (nom, email, password_hash, telephone, ville, matiere) 
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([$nom, $email, $passwordHash, $tel, $ville, $matiere]);
    
    $userId = $pdo->lastInsertId();
    
    // Créer la session
    $_SESSION['user_id'] = $userId;
    $_SESSION['user_email'] = $email;
    $_SESSION['user_nom'] = $nom;
    $_SESSION['user_role'] = 'enseignant';
    
    echo json_encode([
        'success' => true,
        'message' => 'Inscription réussie',
        'user' => [
            'id' => $userId,
            'nom' => $nom,
            'email' => $email
        ]
    ]);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Erreur serveur : ' . $e->getMessage()]);
}
?>

