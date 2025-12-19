<?php
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
$pdo = getDB();

try {
    switch ($method) {
        case 'GET':
            // Récupérer un utilisateur spécifique ou tous
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("
                    SELECT u.*, e.nom as etablissement_nom 
                    FROM users u 
                    LEFT JOIN etablissements e ON u.etablissement_id = e.id 
                    WHERE u.id = ?
                ");
                $stmt->execute([$_GET['id']]);
                $user = $stmt->fetch();
                
                if (!$user) {
                    jsonResponse(['success' => false, 'error' => 'Utilisateur non trouvé'], 404);
                }
                
                // Ne pas retourner le mot de passe
                unset($user['password_hash']);
                
                jsonResponse(['success' => true, 'user' => $user]);
            } else {
                // Filtres optionnels
                $where = [];
                $params = [];
                
                if (isset($_GET['role'])) {
                    $where[] = "role = ?";
                    $params[] = $_GET['role'];
                }
                
                if (isset($_GET['type_profil'])) {
                    $where[] = "type_profil = ?";
                    $params[] = $_GET['type_profil'];
                }
                
                if (isset($_GET['email'])) {
                    $where[] = "email = ?";
                    $params[] = $_GET['email'];
                }
                
                $sql = "SELECT u.*, e.nom as etablissement_nom FROM users u LEFT JOIN etablissements e ON u.etablissement_id = e.id";
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(" AND ", $where);
                }
                $sql .= " ORDER BY date_creation DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $users = $stmt->fetchAll();
                
                // Retirer les mots de passe
                foreach ($users as &$user) {
                    unset($user['password_hash']);
                }
                
                jsonResponse(['success' => true, 'count' => count($users), 'users' => $users]);
            }
            break;
            
        case 'POST':
            // Créer un nouvel utilisateur ou connexion
            $data = json_decode(file_get_contents('php://input'), true);
            
            // Si c'est une connexion
            if (isset($data['action']) && $data['action'] === 'login') {
                if (!isset($data['email']) || !isset($data['password'])) {
                    jsonResponse(['success' => false, 'error' => 'Email et mot de passe requis'], 400);
                }
                
                $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
                $stmt->execute([$data['email']]);
                $user = $stmt->fetch();
                
                if (!$user || !password_verify($data['password'], $user['password_hash'])) {
                    jsonResponse(['success' => false, 'error' => 'Email ou mot de passe incorrect'], 401);
                }
                
                // Mettre à jour le dernier login
                $stmt = $pdo->prepare("UPDATE users SET dernier_login = NOW() WHERE id = ?");
                $stmt->execute([$user['id']]);
                
                unset($user['password_hash']);
                jsonResponse(['success' => true, 'user' => $user, 'message' => 'Connexion réussie']);
            } else {
                // Création d'un nouvel utilisateur
                if (!isset($data['nom']) || !isset($data['prenom']) || !isset($data['email']) || !isset($data['password'])) {
                    jsonResponse(['success' => false, 'error' => 'Données manquantes'], 400);
                }
                
                // Vérifier si l'email existe déjà
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
                $stmt->execute([$data['email']]);
                if ($stmt->fetch()) {
                    jsonResponse(['success' => false, 'error' => 'Cet email est déjà utilisé'], 409);
                }
                
                $passwordHash = password_hash($data['password'], PASSWORD_DEFAULT);
                
                // Validation IA des données utilisateur si activée
                $bio = $data['bio'] ?? null;
                if (defined('AI_VALIDATE_USER_DATA') && AI_VALIDATE_USER_DATA && !empty($bio)) {
                    try {
                        require_once __DIR__ . '/../services/AIService.php';
                        $aiService = new AIService();
                        $validation = $aiService->validateUserData(['bio' => $bio]);
                        
                        if (isset($validation['valide']) && !$validation['valide']) {
                            jsonResponse([
                                'success' => false, 
                                'error' => 'Contenu inapproprié détecté',
                                'details' => $validation['raison'] ?? 'Le contenu ne respecte pas les règles de la plateforme',
                                'suggestions' => $validation['suggestions'] ?? []
                            ], 400);
                        }
                    } catch (Exception $e) {
                        // Log l'erreur mais continue la création si la validation IA échoue
                        error_log("Erreur validation IA utilisateur: " . $e->getMessage());
                    }
                }
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (nom, prenom, email, telephone, password_hash, role, type_profil, bio, pays, ville, etablissement_id, photo_profil)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $data['nom'],
                    $data['prenom'],
                    $data['email'],
                    $data['telephone'] ?? null,
                    $passwordHash,
                    $data['role'] ?? 'user',
                    $data['type_profil'] ?? 'etudiant',
                    $bio,
                    $data['pays'] ?? null,
                    $data['ville'] ?? null,
                    $data['etablissement_id'] ?? null,
                    $data['photo_profil'] ?? null
                ]);
                
                $id = $pdo->lastInsertId();
                jsonResponse(['success' => true, 'id' => $id, 'message' => 'Utilisateur créé avec succès'], 201);
            }
            break;
            
        case 'PUT':
            // Mettre à jour un utilisateur
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['nom', 'prenom', 'telephone', 'role', 'type_profil', 'bio', 'pays', 'ville', 'etablissement_id', 'photo_profil'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            // Mise à jour du mot de passe si fourni
            if (isset($data['password'])) {
                $fields[] = "password_hash = ?";
                $params[] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            // Validation IA de la bio si modifiée
            if (isset($data['bio']) && defined('AI_VALIDATE_USER_DATA') && AI_VALIDATE_USER_DATA) {
                try {
                    require_once __DIR__ . '/../services/AIService.php';
                    $aiService = new AIService();
                    $validation = $aiService->validateUserData(['bio' => $data['bio']]);
                    
                    if (isset($validation['valide']) && !$validation['valide']) {
                        jsonResponse([
                            'success' => false, 
                            'error' => 'Contenu inapproprié détecté',
                            'details' => $validation['raison'] ?? 'Le contenu ne respecte pas les règles de la plateforme',
                            'suggestions' => $validation['suggestions'] ?? []
                        ], 400);
                    }
                } catch (Exception $e) {
                    error_log("Erreur validation IA utilisateur: " . $e->getMessage());
                }
            }
            
            if (empty($fields)) {
                jsonResponse(['success' => false, 'error' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            $params[] = $data['id'];
            $sql = "UPDATE users SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Utilisateur mis à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer un utilisateur
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Utilisateur supprimé avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

