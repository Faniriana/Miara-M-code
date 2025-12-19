<?php
require_once '../config.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, OPTIONS');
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
            // Récupérer une validation spécifique ou toutes les validations d'un cours
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("
                    SELECT av.*, c.titre as cours_titre
                    FROM ai_validations_cours av
                    LEFT JOIN cours c ON av.cours_id = c.id
                    WHERE av.id = ?
                ");
                $stmt->execute([$_GET['id']]);
                $validation = $stmt->fetch();
                
                if (!$validation) {
                    jsonResponse(['success' => false, 'error' => 'Validation non trouvée'], 404);
                }
                
                jsonResponse(['success' => true, 'validation' => $validation]);
            } else {
                if (isset($_GET['cours_id'])) {
                    $stmt = $pdo->prepare("
                        SELECT av.*, c.titre as cours_titre
                        FROM ai_validations_cours av
                        LEFT JOIN cours c ON av.cours_id = c.id
                        WHERE av.cours_id = ?
                        ORDER BY av.date_validation DESC
                    ");
                    $stmt->execute([$_GET['cours_id']]);
                    $validations = $stmt->fetchAll();
                } else {
                    // Récupérer toutes les validations avec filtres
                    $where = [];
                    $params = [];
                    
                    if (isset($_GET['statut_validation'])) {
                        $where[] = "av.statut_validation = ?";
                        $params[] = $_GET['statut_validation'];
                    }
                    
                    $sql = "SELECT av.*, c.titre as cours_titre, u.nom as enseignant_nom, u.prenom as enseignant_prenom
                            FROM ai_validations_cours av
                            LEFT JOIN cours c ON av.cours_id = c.id
                            LEFT JOIN users u ON c.enseignant_id = u.id";
                    
                    if (!empty($where)) {
                        $sql .= " WHERE " . implode(" AND ", $where);
                    }
                    
                    $sql .= " ORDER BY av.date_validation DESC";
                    
                    $stmt = $pdo->prepare($sql);
                    $stmt->execute($params);
                    $validations = $stmt->fetchAll();
                }
                
                jsonResponse(['success' => true, 'count' => count($validations), 'validations' => $validations]);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle validation IA
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['cours_id'])) {
                jsonResponse(['success' => false, 'error' => 'cours_id requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO ai_validations_cours (cours_id, statut_validation, score_qualite, details_ia, recommandations)
                VALUES (?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['cours_id'],
                $data['statut_validation'] ?? 'en_attente',
                $data['score_qualite'] ?? null,
                $data['details_ia'] ?? null,
                $data['recommandations'] ?? null
            ]);
            
            $id = $pdo->lastInsertId();
            
            // Mettre à jour le statut du cours si la validation est terminée
            if (isset($data['statut_validation']) && in_array($data['statut_validation'], ['valide', 'refuse'])) {
                $statut_cours = $data['statut_validation'] === 'valide' ? 'publie' : 'refuse';
                $stmt = $pdo->prepare("UPDATE cours SET statut_publication = ? WHERE id = ?");
                $stmt->execute([$statut_cours, $data['cours_id']]);
            }
            
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Validation créée avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour une validation IA
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['statut_validation', 'score_qualite', 'details_ia', 'recommandations'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            if (empty($fields)) {
                jsonResponse(['success' => false, 'error' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            // Récupérer le cours_id avant la mise à jour
            $stmt = $pdo->prepare("SELECT cours_id FROM ai_validations_cours WHERE id = ?");
            $stmt->execute([$data['id']]);
            $validation = $stmt->fetch();
            
            $params[] = $data['id'];
            $sql = "UPDATE ai_validations_cours SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            // Mettre à jour le statut du cours si la validation change
            if (isset($data['statut_validation']) && $validation) {
                if ($data['statut_validation'] === 'valide') {
                    $stmt = $pdo->prepare("UPDATE cours SET statut_publication = 'publie', date_publication = NOW() WHERE id = ?");
                    $stmt->execute([$validation['cours_id']]);
                } elseif ($data['statut_validation'] === 'refuse') {
                    $stmt = $pdo->prepare("UPDATE cours SET statut_publication = 'refuse' WHERE id = ?");
                    $stmt->execute([$validation['cours_id']]);
                }
            }
            
            jsonResponse(['success' => true, 'message' => 'Validation mise à jour avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

