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
            // Récupérer une leçon spécifique ou toutes les leçons d'une section
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("SELECT * FROM lecons WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $lecon = $stmt->fetch();
                
                if (!$lecon) {
                    jsonResponse(['success' => false, 'error' => 'Leçon non trouvée'], 404);
                }
                
                jsonResponse(['success' => true, 'lecon' => $lecon]);
            } else {
                if (!isset($_GET['section_id'])) {
                    jsonResponse(['success' => false, 'error' => 'section_id requis'], 400);
                }
                
                $stmt = $pdo->prepare("SELECT * FROM lecons WHERE section_id = ? ORDER BY ordre ASC");
                $stmt->execute([$_GET['section_id']]);
                $lecons = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($lecons), 'lecons' => $lecons]);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle leçon
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['section_id']) || !isset($data['titre']) || !isset($data['type_contenu'])) {
                jsonResponse(['success' => false, 'error' => 'section_id, titre et type_contenu requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO lecons (section_id, type_contenu, titre, description, url_contenu, duree_minutes, ordre)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['section_id'],
                $data['type_contenu'],
                $data['titre'],
                $data['description'] ?? null,
                $data['url_contenu'] ?? null,
                $data['duree_minutes'] ?? null,
                $data['ordre'] ?? 1
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Leçon créée avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour une leçon
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['section_id', 'type_contenu', 'titre', 'description', 'url_contenu', 'duree_minutes', 'ordre'];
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
            $sql = "UPDATE lecons SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Leçon mise à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer une leçon
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM lecons WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Leçon supprimée avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

