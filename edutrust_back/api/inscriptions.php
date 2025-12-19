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
            // Récupérer une inscription spécifique ou toutes les inscriptions
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("
                    SELECT ic.*, 
                           u.nom as user_nom, 
                           u.prenom as user_prenom, 
                           u.email as user_email,
                           c.titre as cours_titre,
                           c.enseignant_id
                    FROM inscriptions_cours ic
                    LEFT JOIN users u ON ic.user_id = u.id
                    LEFT JOIN cours c ON ic.cours_id = c.id
                    WHERE ic.id = ?
                ");
                $stmt->execute([$_GET['id']]);
                $inscription = $stmt->fetch();
                
                if (!$inscription) {
                    jsonResponse(['success' => false, 'error' => 'Inscription non trouvée'], 404);
                }
                
                jsonResponse(['success' => true, 'inscription' => $inscription]);
            } else {
                $where = [];
                $params = [];
                
                if (isset($_GET['user_id'])) {
                    $where[] = "ic.user_id = ?";
                    $params[] = $_GET['user_id'];
                }
                
                if (isset($_GET['cours_id'])) {
                    $where[] = "ic.cours_id = ?";
                    $params[] = $_GET['cours_id'];
                }
                
                if (isset($_GET['statut'])) {
                    $where[] = "ic.statut = ?";
                    $params[] = $_GET['statut'];
                }
                
                $sql = "SELECT ic.*, 
                               u.nom as user_nom, 
                               u.prenom as user_prenom, 
                               u.email as user_email,
                               c.titre as cours_titre,
                               c.enseignant_id
                        FROM inscriptions_cours ic
                        LEFT JOIN users u ON ic.user_id = u.id
                        LEFT JOIN cours c ON ic.cours_id = c.id";
                
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(" AND ", $where);
                }
                
                $sql .= " ORDER BY ic.date_inscription DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $inscriptions = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($inscriptions), 'inscriptions' => $inscriptions]);
            }
            break;
            
        case 'POST':
            // Créer une nouvelle inscription
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['user_id']) || !isset($data['cours_id'])) {
                jsonResponse(['success' => false, 'error' => 'user_id et cours_id requis'], 400);
            }
            
            // Vérifier si l'utilisateur est déjà inscrit
            $stmt = $pdo->prepare("SELECT id FROM inscriptions_cours WHERE user_id = ? AND cours_id = ?");
            $stmt->execute([$data['user_id'], $data['cours_id']]);
            if ($stmt->fetch()) {
                jsonResponse(['success' => false, 'error' => 'L\'utilisateur est déjà inscrit à ce cours'], 409);
            }
            
            // Récupérer les informations du cours
            $stmt = $pdo->prepare("SELECT est_payant, prix, devise FROM cours WHERE id = ?");
            $stmt->execute([$data['cours_id']]);
            $cours = $stmt->fetch();
            
            if (!$cours) {
                jsonResponse(['success' => false, 'error' => 'Cours non trouvé'], 404);
            }
            
            $prix = $cours['est_payant'] ? ($data['prix_paye'] ?? $cours['prix']) : 0.00;
            
            $stmt = $pdo->prepare("
                INSERT INTO inscriptions_cours (user_id, cours_id, prix_paye, devise, mode_paiement, statut)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['user_id'],
                $data['cours_id'],
                $prix,
                $data['devise'] ?? $cours['devise'],
                $data['mode_paiement'] ?? ($cours['est_payant'] ? null : 'gratuit'),
                $data['statut'] ?? 'actif'
            ]);
            
            $id = $pdo->lastInsertId();
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Inscription créée avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour une inscription
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['statut', 'mode_paiement'];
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
            $sql = "UPDATE inscriptions_cours SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Inscription mise à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer une inscription (annulation)
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM inscriptions_cours WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Inscription supprimée avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

