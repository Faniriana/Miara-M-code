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
            // Récupérer une section spécifique ou toutes les sections d'un cours
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("SELECT * FROM sections WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $section = $stmt->fetch();
                
                if (!$section) {
                    jsonResponse(['success' => false, 'error' => 'Section non trouvée'], 404);
                }
                
                // Récupérer les leçons de cette section
                $stmt = $pdo->prepare("SELECT * FROM lecons WHERE section_id = ? ORDER BY ordre ASC");
                $stmt->execute([$_GET['id']]);
                $section['lecons'] = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'section' => $section]);
            } else {
                if (!isset($_GET['cours_id'])) {
                    jsonResponse(['success' => false, 'error' => 'cours_id requis'], 400);
                }
                
                $stmt = $pdo->prepare("
                    SELECT s.*, COUNT(l.id) as nombre_lecons
                    FROM sections s
                    LEFT JOIN lecons l ON s.id = l.section_id
                    WHERE s.cours_id = ?
                    GROUP BY s.id
                    ORDER BY s.ordre ASC
                ");
                $stmt->execute([$_GET['cours_id']]);
                $sections = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($sections), 'sections' => $sections]);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle section
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['cours_id']) || !isset($data['titre'])) {
                jsonResponse(['success' => false, 'error' => 'cours_id et titre requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO sections (cours_id, titre, description, ordre)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['cours_id'],
                $data['titre'],
                $data['description'] ?? null,
                $data['ordre'] ?? 1
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Section créée avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour une section
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['titre', 'description', 'ordre'];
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
            $sql = "UPDATE sections SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Section mise à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer une section
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Section supprimée avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

