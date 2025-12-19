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
            // Récupérer un établissement spécifique ou tous
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("SELECT * FROM etablissements WHERE id = ?");
                $stmt->execute([$_GET['id']]);
                $etablissement = $stmt->fetch();
                
                if (!$etablissement) {
                    jsonResponse(['success' => false, 'error' => 'Établissement non trouvé'], 404);
                }
                
                jsonResponse(['success' => true, 'etablissement' => $etablissement]);
            } else {
                // Filtres optionnels
                $where = [];
                $params = [];
                
                if (isset($_GET['pays'])) {
                    $where[] = "pays = ?";
                    $params[] = $_GET['pays'];
                }
                
                if (isset($_GET['type'])) {
                    $where[] = "type_etablissement = ?";
                    $params[] = $_GET['type'];
                }
                
                $sql = "SELECT * FROM etablissements";
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(" AND ", $where);
                }
                $sql .= " ORDER BY date_creation DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $etablissements = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($etablissements), 'etablissements' => $etablissements]);
            }
            break;
            
        case 'POST':
            // Créer un nouvel établissement
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['nom']) || !isset($data['pays']) || !isset($data['type_etablissement'])) {
                jsonResponse(['success' => false, 'error' => 'Données manquantes'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO etablissements (nom, type_etablissement, pays, region, ville, adresse, telephone, email, site_web)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['nom'],
                $data['type_etablissement'],
                $data['pays'],
                $data['region'] ?? null,
                $data['ville'] ?? null,
                $data['adresse'] ?? null,
                $data['telephone'] ?? null,
                $data['email'] ?? null,
                $data['site_web'] ?? null
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Établissement créé avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour un établissement
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['nom', 'type_etablissement', 'pays', 'region', 'ville', 'adresse', 'telephone', 'email', 'site_web'];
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
            $sql = "UPDATE etablissements SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Établissement mis à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer un établissement
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM etablissements WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Établissement supprimé avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

