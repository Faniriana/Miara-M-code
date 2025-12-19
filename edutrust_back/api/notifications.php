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
            // Récupérer une notification spécifique ou toutes les notifications d'un utilisateur
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("SELECT * FROM notifications WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $notification = $stmt->fetch();
                
                if (!$notification) {
                    jsonResponse(['success' => false, 'error' => 'Notification non trouvée'], 404);
                }
                
                jsonResponse(['success' => true, 'notification' => $notification]);
            } else {
                if (!isset($_GET['user_id'])) {
                    jsonResponse(['success' => false, 'error' => 'user_id requis'], 400);
                }
                
                $where = ["user_id = ?"];
                $params = [$_GET['user_id']];
                
                if (isset($_GET['est_lu'])) {
                    $where[] = "est_lu = ?";
                    $params[] = $_GET['est_lu'];
                }
                
                if (isset($_GET['type_notification'])) {
                    $where[] = "type_notification = ?";
                    $params[] = $_GET['type_notification'];
                }
                
                $sql = "SELECT * FROM notifications WHERE " . implode(" AND ", $where) . " ORDER BY date_creation DESC";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $notifications = $stmt->fetchAll();
                
                // Compter les notifications non lues
                $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM notifications WHERE user_id = ? AND est_lu = 0");
                $stmt->execute([$_GET['user_id']]);
                $unread = $stmt->fetch();
                
                jsonResponse([
                    'success' => true, 
                    'count' => count($notifications), 
                    'unread_count' => $unread['count'],
                    'notifications' => $notifications
                ]);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle notification
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['user_id']) || !isset($data['titre']) || !isset($data['message'])) {
                jsonResponse(['success' => false, 'error' => 'user_id, titre et message requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO notifications (user_id, type_notification, titre, message, lien_action)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['type_notification'] ?? 'info',
                $data['titre'],
                $data['message'],
                $data['lien_action'] ?? null
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Notification créée avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour une notification (marquer comme lue, etc.)
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['est_lu', 'type_notification', 'titre', 'message', 'lien_action'];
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
            $sql = "UPDATE notifications SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Notification mise à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer une notification
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Notification supprimée avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

