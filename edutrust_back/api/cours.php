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
            // Récupérer un cours spécifique ou tous
            if (isset($_GET['id'])) {
                $stmt = $pdo->prepare("
                    SELECT c.*, 
                           u.nom as enseignant_nom, 
                           u.prenom as enseignant_prenom, 
                           u.email as enseignant_email,
                           cat.nom as categorie_nom
                    FROM cours c
                    LEFT JOIN users u ON c.enseignant_id = u.id
                    LEFT JOIN categories_cours cat ON c.categorie_id = cat.id
                    WHERE c.id = ?
                ");
                $stmt->execute([$_GET['id']]);
                $cours = $stmt->fetch();
                
                if (!$cours) {
                    jsonResponse(['success' => false, 'error' => 'Cours non trouvé'], 404);
                }
                
                // Récupérer les sections et leçons
                $stmt = $pdo->prepare("
                    SELECT s.*, 
                           COUNT(l.id) as nombre_lecons
                    FROM sections s
                    LEFT JOIN lecons l ON s.id = l.section_id
                    WHERE s.cours_id = ?
                    GROUP BY s.id
                    ORDER BY s.ordre ASC
                ");
                $stmt->execute([$_GET['id']]);
                $sections = $stmt->fetchAll();
                
                foreach ($sections as &$section) {
                    $stmt = $pdo->prepare("SELECT * FROM lecons WHERE section_id = ? ORDER BY ordre ASC");
                    $stmt->execute([$section['id']]);
                    $section['lecons'] = $stmt->fetchAll();
                }
                
                $cours['sections'] = $sections;
                
                // Compter les inscriptions
                $stmt = $pdo->prepare("SELECT COUNT(*) as nombre_inscriptions FROM inscriptions_cours WHERE cours_id = ?");
                $stmt->execute([$_GET['id']]);
                $inscriptions = $stmt->fetch();
                $cours['nombre_inscriptions'] = $inscriptions['nombre_inscriptions'];
                
                jsonResponse(['success' => true, 'cours' => $cours]);
            } else {
                // Filtres optionnels
                $where = [];
                $params = [];
                
                if (isset($_GET['enseignant_id'])) {
                    $where[] = "c.enseignant_id = ?";
                    $params[] = $_GET['enseignant_id'];
                }
                
                if (isset($_GET['categorie_id'])) {
                    $where[] = "c.categorie_id = ?";
                    $params[] = $_GET['categorie_id'];
                }
                
                if (isset($_GET['statut_publication'])) {
                    $where[] = "c.statut_publication = ?";
                    $params[] = $_GET['statut_publication'];
                }
                
                if (isset($_GET['niveau_cible'])) {
                    $where[] = "c.niveau_cible = ?";
                    $params[] = $_GET['niveau_cible'];
                }
                
                if (isset($_GET['langue'])) {
                    $where[] = "c.langue = ?";
                    $params[] = $_GET['langue'];
                }
                
                if (isset($_GET['est_payant'])) {
                    $where[] = "c.est_payant = ?";
                    $params[] = $_GET['est_payant'];
                }
                
                $sql = "SELECT c.*, 
                               u.nom as enseignant_nom, 
                               u.prenom as enseignant_prenom,
                               cat.nom as categorie_nom,
                               COUNT(DISTINCT ic.id) as nombre_inscriptions
                        FROM cours c
                        LEFT JOIN users u ON c.enseignant_id = u.id
                        LEFT JOIN categories_cours cat ON c.categorie_id = cat.id
                        LEFT JOIN inscriptions_cours ic ON c.id = ic.cours_id";
                
                if (!empty($where)) {
                    $sql .= " WHERE " . implode(" AND ", $where);
                }
                
                $sql .= " GROUP BY c.id ORDER BY c.date_creation DESC";
                
                $stmt = $pdo->prepare($sql);
                $stmt->execute($params);
                $cours = $stmt->fetchAll();
                
                jsonResponse(['success' => true, 'count' => count($cours), 'cours' => $cours]);
            }
            break;
            
        case 'POST':
            // Créer un nouveau cours
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['enseignant_id']) || !isset($data['titre'])) {
                jsonResponse(['success' => false, 'error' => 'Enseignant ID et titre requis'], 400);
            }
            
            $stmt = $pdo->prepare("
                INSERT INTO cours (enseignant_id, categorie_id, titre, sous_titre, description, niveau_cible, langue, vignettes_image, est_payant, prix, devise, statut_publication)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $data['enseignant_id'],
                $data['categorie_id'] ?? null,
                $data['titre'],
                $data['sous_titre'] ?? null,
                $data['description'] ?? null,
                $data['niveau_cible'] ?? 'tous_niveaux',
                $data['langue'] ?? 'fr',
                $data['vignettes_image'] ?? null,
                $data['est_payant'] ?? 0,
                $data['prix'] ?? 0.00,
                $data['devise'] ?? 'MGA',
                $data['statut_publication'] ?? 'brouillon'
            ]);
            
            $id = $pdo->lastInsertId();
            
            // Si le cours est soumis pour validation IA, déclencher la validation automatique
            if (($data['statut_publication'] ?? 'brouillon') === 'en_attente_validation_ia') {
                // Créer l'enregistrement de validation en attente
                $stmt = $pdo->prepare("
                    INSERT INTO ai_validations_cours (cours_id, statut_validation)
                    VALUES (?, 'en_attente')
                ");
                $stmt->execute([$id]);
                
                // Si la validation automatique est activée, déclencher la validation IA
                if (defined('AI_AUTO_VALIDATE_COURS') && AI_AUTO_VALIDATE_COURS) {
                    try {
                        require_once __DIR__ . '/../services/AIService.php';
                        $aiService = new AIService();
                        $aiService->validateCours($id);
                    } catch (Exception $e) {
                        // Log l'erreur mais ne bloque pas la création du cours
                        error_log("Erreur validation IA pour cours $id: " . $e->getMessage());
                    }
                }
            }
            
            jsonResponse(['success' => true, 'id' => $id, 'message' => 'Cours créé avec succès'], 201);
            break;
            
        case 'PUT':
            // Mettre à jour un cours
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $fields = [];
            $params = [];
            
            $allowedFields = ['categorie_id', 'titre', 'sous_titre', 'description', 'niveau_cible', 'langue', 'vignettes_image', 'est_payant', 'prix', 'devise', 'statut_publication', 'motif_refus'];
            foreach ($allowedFields as $field) {
                if (isset($data[$field])) {
                    $fields[] = "$field = ?";
                    $params[] = $data[$field];
                }
            }
            
            // Si le statut passe à publié, mettre la date de publication
            if (isset($data['statut_publication']) && $data['statut_publication'] === 'publie') {
                $fields[] = "date_publication = NOW()";
            }
            
            if (empty($fields)) {
                jsonResponse(['success' => false, 'error' => 'Aucune donnée à mettre à jour'], 400);
            }
            
            $params[] = $data['id'];
            $sql = "UPDATE cours SET " . implode(", ", $fields) . " WHERE id = ?";
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            
            // Si le statut passe à "en_attente_validation_ia", déclencher la validation automatique
            if (isset($data['statut_publication']) && $data['statut_publication'] === 'en_attente_validation_ia') {
                if (defined('AI_AUTO_VALIDATE_COURS') && AI_AUTO_VALIDATE_COURS) {
                    try {
                        require_once __DIR__ . '/../services/AIService.php';
                        $aiService = new AIService();
                        $aiService->validateCours($data['id']);
                    } catch (Exception $e) {
                        // Log l'erreur mais ne bloque pas la mise à jour
                        error_log("Erreur validation IA pour cours {$data['id']}: " . $e->getMessage());
                    }
                }
            }
            
            jsonResponse(['success' => true, 'message' => 'Cours mis à jour avec succès']);
            break;
            
        case 'DELETE':
            // Supprimer un cours
            if (!isset($_GET['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID manquant'], 400);
            }
            
            $stmt = $pdo->prepare("DELETE FROM cours WHERE id = ?");
            $stmt->execute([$_GET['id']]);
            
            jsonResponse(['success' => true, 'message' => 'Cours supprimé avec succès']);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
    }
} catch (PDOException $e) {
    jsonResponse(['success' => false, 'error' => 'Erreur : ' . $e->getMessage()], 500);
}
?>

