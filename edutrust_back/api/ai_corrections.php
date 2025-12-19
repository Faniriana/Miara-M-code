<?php
/**
 * Endpoint pour générer des corrections de texte
 * 
 * POST /api/ai_corrections.php
 * Body: {
 *   "texte": "texte à corriger",
 *   "type": "complet" | "orthographe" | "grammaire" | "style"
 * }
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
    
    if (!isset($data['texte']) || empty(trim($data['texte']))) {
        jsonResponse(['success' => false, 'error' => 'Texte à corriger requis'], 400);
    }
    
    $aiService = new AIService();
    $typeCorrection = $data['type'] ?? 'complet';
    
    $result = $aiService->generateCorrections($data['texte'], $typeCorrection);
    
    jsonResponse([
        'success' => true,
        'message' => 'Corrections générées avec succès',
        'result' => $result
    ]);
    
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'error' => 'Erreur lors de la génération des corrections : ' . $e->getMessage()
    ], 500);
}
?>

