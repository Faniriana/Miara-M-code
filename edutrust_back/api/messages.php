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
            // Récupérer un message spécifique ou une conversation
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("
                    SELECT m.*, 
                           e.nom as expediteur_nom, 
                           e.prenom as expediteur_prenom,
                           d.nom as destinataire_nom, 
                           d.prenom as destinataire_prenom
                    FROM messages m
                    LEFT JOIN users e ON m.expediteur_id = e.id
                    LEFT JOIN users d ON m.destinataire_id = d.id
                    WHERE m.id = ?
                ");
                $stmt->execute([$_GET['id']]);
                $message = $stmt->fetch();
                
                if (!$message) {
                    jsonResponse(['success' => false, 'error' => 'Message non trouvé'], 404);
                }
                
                // Marquer comme lu
                $stmt = $pdo->prepare("UPDATE messages SET lu = 1 WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                
                jsonResponse(['success' => true, 'message' => $message]);
            } elseif (isset($_GET['user_id'])) {
                // Récupérer les conversations d'un utilisateur
                if (isset($_GET['conversation_with'])) {
                    // Conversation entre deux utilisateurs
                    $stmt = $pdo->prepare("
                        SELECT m.*, 
                               e.nom as expediteur_nom, 
                               e.prenom as expediteur_prenom,
                               d.nom as destinataire_nom, 
                               d.prenom as destinataire_prenom
                        FROM messages m
                        LEFT JOIN users e ON m.expediteur_id = e.id
                        LEFT JOIN users d ON m.destinataire_id = d.id
                        WHERE (m.expediteur_id = ? AND m.destinataire_id = ?) 
                           OR (m.expediteur_id = ? AND m.destinataire_id = ?)
                        ORDER BY m.date_envoi ASC
                    ");
                    $stmt->execute([
                        $_GET['user_id'], 
                        $_GET['conversation_with'],
                        $_GET['conversation_with'],
                        $_GET['user_id']
                    ]);
                    $messages = $stmt->fetchAll();
                    
                    jsonResponse(['success' => true, 'count' => count($messages), 'messages' => $messages]);
                } else {
                    // Tous les messages reçus par l'utilisateur
                    $where = ["m.destinataire_id = ?"];
                    $params = [$_GET['user_id']];
                    
                    if (isset($_GET['lu'])) {
                        $where[] = "m.lu = ?";
                        $params[] = $_GET['lu'];
                    }
                    
                    $sql = "SELECT m.*, 
                                   e.nom as expediteur_nom, 
                                   e.prenom as expediteur_prenom
                            FROM messages m
                            LEFT JOIN users e ON m.expediteur_id = e.id
                            WHERE " . implode(" AND ", $where) . "
                            ORDER BY m.date_envoi DESC";
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $messages = $stmt->fetchAll();
                    
                    // Compter les messages non lus
                    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM messages WHERE destinataire_id = ? AND lu = 0");
                    $stmt->execute([$_GET['user_id']]);
                    $unread = $stmt->fetch();
                    
                    jsonResponse([
                        'success' => true,
                        'count' => count($messages),
                        'unread_count' => $unread['count'],
                        'messages' => $messages
                    ]);
                }
            } else {
                jsonResponse(['success' => false, 'error' => 'user_id requis'], 400);
            }
            break;
            
        case 'POST':
            // Créer un nouveau message
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['expediteur_id']) || !isset($data['destinataire_id']) || !isset($data['contenu'])) {
                jsonResponse(['success' => false, 'error' => 'expediteur_id, destinataire_id et contenu requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO messages (expediteur_id, destinataire_id, sujet, contenu)
                VALUES (?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['expediteur_id'],
                $data['destinataire_id'],
                $data['sujet'] ?? null,
                $data['contenu']
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Message envoyé avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour un message (marquer comme lu)
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['lu', 'sujet', 'contenu'];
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
            $sql = "UPDATE messages SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Message mis à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer un message
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM messages WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Message supprimé avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

