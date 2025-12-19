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
            // Récupérer la progression d'un utilisateur
            if (isset($_GET['user_id']) && isset($_GET['lecon_id'])) {
                // Progression spécifique d'une leçon
                $stmt = $pdo->prepare("SELECT * FROM progression_lecons WHERE user_id = ? AND lecon_id = ?");
                $stmt->execute([$_GET['user_id'], $_GET['lecon_id']]);
                $progression = $stmt->fetch();
                
                if (!$progression) {
                    jsonResponse(['success' => true, 'progression' => null, 'message' => 'Aucune progression trouvée']);
                }
                
                jsonResponse(['success' => true, 'progression' => $progression]);
            } elseif (isset($_GET['user_id']) && isset($_GET['cours_id'])) {
                // Progression complète d'un cours pour un utilisateur
                $stmt = $pdo->prepare("
                    SELECT pl.*, 
                           l.titre as lecon_titre,
                           l.type_contenu,
                           l.duree_minutes,
                           s.titre as section_titre,
                           s.ordre as section_ordre,
                           l.ordre as lecon_ordre
                    FROM progression_lecons pl
                    INNER JOIN lecons l ON pl.lecon_id = l.id
                    INNER JOIN sections s ON l.section_id = s.id
                    WHERE pl.user_id = ? AND s.cours_id = ?
                    ORDER BY s.ordre ASC, l.ordre ASC
                ");
                $stmt->execute([$_GET['user_id'], $_GET['cours_id']]);
                $progressions = $stmt->fetchAll();
                
                // Calculer les statistiques
                $total = count($progressions);
                $termines = count(array_filter($progressions, function($p) { return $p['statut'] === 'termine'; }));
                $en_cours = count(array_filter($progressions, function($p) { return $p['statut'] === 'en_cours'; }));
                $non_commences = $total - $termines - $en_cours;
                
                jsonResponse([
                    'success' => true,
                    'count' => $total,
                    'statistiques' => [
                        'termines' => $termines,
                        'en_cours' => $en_cours,
                        'non_commences' => $non_commences,
                        'pourcentage_completion' => $total > 0 ? round(($termines / $total) * 100, 2) : 0
                    ],
                    'progressions' => $progressions
                ]);
            } elseif (isset($_GET['user_id'])) {
                // Toutes les progressions d'un utilisateur
                $stmt = $pdo->prepare("
                    SELECT pl.*, 
                           l.titre as lecon_titre,
                           s.cours_id,
                           c.titre as cours_titre
                    FROM progression_lecons pl
                    INNER JOIN lecons l ON pl.lecon_id = l.id
                    INNER JOIN sections s ON l.section_id = s.id
                    INNER JOIN cours c ON s.cours_id = c.id
                    WHERE pl.user_id = ?
                    ORDER BY pl.derniere_activite DESC
                ");
                $stmt->execute([$_GET['user_id']]);
                $progressions = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($progressions), 'progressions' => $progressions]);
            } else {
                jsonResponse(['success' => false, 'error' => 'user_id requis'], 400);
            }
            break;
            
        case 'POST':
            // Créer ou mettre à jour une progression
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['user_id']) || !isset($data['lecon_id'])) {
                jsonResponse(['success' => false, 'error' => 'user_id et lecon_id requis'], 400);
            }
            
            // Vérifier si la progression existe déjà
            $stmt = $pdo->prepare("SELECT id FROM progression_lecons WHERE user_id = ? AND lecon_id = ?");
            $stmt->execute([$data['user_id'], $data['lecon_id']]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Mettre à jour
                $fields = [];
                $params = [];
                
                $allowedFields = ['statut', 'pourcentage'];
                foreach ($allowedFields as $field) {
                    if (isset($data[$field])) {
                        $fields[] = "$field = ?";
                        $params[] = $data[$field];
                    }
                }
                
                $fields[] = "derniere_activite = NOW()";
                $params[] = $existing['id'];
                
                $sql = "UPDATE progression_lecons SET " . implode(", ", $fields) . " WHERE id = ?";
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                
                jsonResponse(['success' => true, 'message' => 'Progression mise à jour avec succès']);
            } else {
                // Créer
                $stmt = $pdo->prepare("
                    INSERT INTO progression_lecons (user_id, lecon_id, statut, pourcentage)
                    VALUES (?, ?, ?, ?)
                ");
                
                $stmt->execute([
                    $data['user_id'],
                    $data['lecon_id'],
                    $data['statut'] ?? 'non_commence',
                    $data['pourcentage'] ?? 0
                ]);
                
                $id = $pdo->lastInsertId();
                jsonResponse(['success' => true, 'id' => $id, 'message' => 'Progression créée avec succès'], 201);
            }
            break;
            
        case 'PUT':
            // Mettre à jour une progression
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['statut', 'pourcentage'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            $fields[] = "derniere_activite = NOW()";
            
            if (empty($fields)) {
                jsonResponse(['success' => false, 'error' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            $params[] = $data['id'];
            $sql = "UPDATE progression_lecons SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            jsonResponse(['success' => true, 'message' => 'Progression mise à jour avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

