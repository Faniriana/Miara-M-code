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
            // Récupérer une catégorie spécifique ou toutes
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("SELECT * FROM categories_cours WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $categorie = $stmt->fetch();
                
                if (!$categorie) {
                    jsonResponse(['success' => false, 'error' => 'Catégorie non trouvée'], 404);
                }
                
                // Compter le nombre de cours dans cette catégorie
                $stmt = $pdo->prepare("SELECT COUNT(*) as nombre_cours FROM cours WHERE categorie_id = ?");
                $stmt->execute([$_GET['id']]);
                $count = $stmt->fetch();
                $categorie['nombre_cours'] = $count['nombre_cours'];
                
                jsonResponse(['success' => true, 'categorie' => $categorie]);
            } else {
                $sql = "SELECT c.*, COUNT(co.id) as nombre_cours 
                        FROM categories_cours c 
                        LEFT JOIN cours co ON c.id = co.categorie_id 
                        GROUP BY c.id 
                        ORDER BY c.ordre_affichage ASC, c.nom ASC";
                
                $stmt = $pdo->query($sql);
                $categories = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($categories), 'categories' => $categories]);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle catégorie
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['nom'])) {
                jsonResponse(['success' => false, 'error' => 'Nom de catégorie requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO categories_cours (nom, description, ordre_affichage)
                VALUES (?, ?, ?)
            ");
            
            $stmt->execute([
                $data['nom'],
                $data['description'] ?? null,
                $data['ordre_affichage'] ?? 1
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Catégorie créée avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour une catégorie
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['nom', 'description', 'ordre_affichage'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                jsonResponse(['success' => false, 'error' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            $params[] = $data['id'];
            $sql = "UPDATE categories_cours SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Catégorie mise à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer une catégorie
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            // Vérifier s'il y a des cours dans cette catégorie
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM cours WHERE categorie_id = ?");
            $stmt->execute([$_GET['id']]);
            $result = $stmt->fetch();
            
            if ($result['count'] > 0) {
                jsonResponse(['success' => false, 'error' => 'Impossible de supprimer : des cours sont associés à cette catégorie'], 409);
            }
            
            $stmt = $pdo->prepare("DELETE FROM categories_cours WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Catégorie supprimée avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

