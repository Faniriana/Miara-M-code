<?php
/**
 * Endpoint pour déclencher les validations IA
 * 
 * POST /api/ai_validate.php
 * Body: {"type": "cours", "id": 1} ou {"type": "user_data", "data": {...}}
 */

require_once '../config.php';
require_once __DIR__ . '/../services/AIService.php';

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'error' => 'Méthode non autorisée'], 405);
}

try {
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['type'])) {
        jsonResponse(['success' => false, 'error' => 'Type de validation requis (cours, user_data, corrections)'], 400);
    }
    
    $aiService = new AIService();
    
    switch ($data['type']) {
        case 'cours':
            if (!isset($data['id'])) {
                jsonResponse(['success' => false, 'error' => 'ID du cours requis'], 400);
            }
            
            $result = $aiService->validateCours($data['id']);
            
            jsonResponse([
                'success' => true,
                'message' => 'Validation terminée',
                'result' => $result
            ]);
            break;
            
        case 'user_data':
            if (!isset($data['data'])) {
                jsonResponse(['success' => false, 'error' => 'Données utilisateur requises'], 400);
            }
            
            $result = $aiService->validateUserData($data['data']);
            
            jsonResponse([
                'success' => true,
                'message' => 'Validation terminée',
                'result' => $result
            ]);
            break;
            
        case 'corrections':
            if (!isset($data['texte'])) {
                jsonResponse(['success' => false, 'error' => 'Texte à corriger requis'], 400);
            }
            
            $typeCorrection = $data['type_correction'] ?? 'complet';
            $result = $aiService->generateCorrections($data['texte'], $typeCorrection);
            
            jsonResponse([
                'success' => true,
                'message' => 'Corrections générées',
                'result' => $result
            ]);
            break;
            
        default:
            jsonResponse(['success' => false, 'error' => 'Type de validation non supporté'], 400);
    }
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'error' => 'Erreur lors de la validation IA : ' . $e->getMessage()
    ], 500);
}
?>

