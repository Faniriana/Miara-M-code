<?php
/**
 * Service IA pour EduTrust
 * 
 * Gère :
 * - Validation des cours avec génération de corrections
 * - Vérification des données utilisateur
 * - Génération de recommandations
 */

require_once __DIR__ . '/../config_ai.php';
require_once __DIR__ . '/../config.php';

class AIService {
    private $provider;
    private $apiKey;
    private $apiUrl;
    private $model;
    
    public function __construct() {
        $this->provider = AI_PROVIDER;
        $this->initializeProvider();
    }
    
    /**
     * Initialise le provider IA selon la configuration
     */
    private function initializeProvider() {
        switch ($this->provider) {
            case 'openai':
                $this->apiKey = OPENAI_API_KEY;
                $this->apiUrl = OPENAI_API_URL;
                $this->model = OPENAI_MODEL;
                break;
            case 'gemini':
                $this->apiKey = GEMINI_API_KEY;
                $this->apiUrl = GEMINI_API_URL;
                $this->model = GEMINI_MODEL;
                break;
            case 'claude':
                $this->apiKey = CLAUDE_API_KEY;
                $this->apiUrl = CLAUDE_API_URL;
                $this->model = CLAUDE_MODEL;
                break;
            case 'mock':
                // Mode mock pour tests sans API réelle
                $this->apiKey = 'mock';
                break;
            default:
                throw new Exception("Provider IA non supporté : " . $this->provider);
        }
    }
    
    /**
     * Valide un cours et génère des corrections/recommandations
     * 
     * @param int $coursId ID du cours à valider
     * @return array Résultat de la validation avec score, détails et recommandations
     */
    public function validateCours($coursId) {
        $pdo = getDB();
        
        // Récupérer les informations complètes du cours
        $stmt = $pdo->prepare("
            SELECT c.*, 
                   u.nom as enseignant_nom, 
                   u.prenom as enseignant_prenom,
                   cat.nom as categorie_nom,
                   COUNT(DISTINCT s.id) as nombre_sections,
                   COUNT(DISTINCT l.id) as nombre_lecons
            FROM cours c
            LEFT JOIN users u ON c.enseignant_id = u.id
            LEFT JOIN categories_cours cat ON c.categorie_id = cat.id
            LEFT JOIN sections s ON c.id = s.cours_id
            LEFT JOIN lecons l ON s.id = l.section_id
            WHERE c.id = ?
            GROUP BY c.id
        ");
        $stmt->execute([$coursId]);
        $cours = $stmt->fetch();
        
        if (!$cours) {
            throw new Exception("Cours non trouvé");
        }
        
        // Récupérer les sections et leçons
        $stmt = $pdo->prepare("
            SELECT s.*, 
                   GROUP_CONCAT(l.titre SEPARATOR ' | ') as lecons_titres
            FROM sections s
            LEFT JOIN lecons l ON s.id = l.section_id
            WHERE s.cours_id = ?
            GROUP BY s.id
            ORDER BY s.ordre ASC
        ");
        $stmt->execute([$coursId]);
        $sections = $stmt->fetchAll();
        
        // Construire le prompt pour l'IA
        $prompt = $this->buildValidationPrompt($cours, $sections);
        
        // Appeler l'IA
        $aiResponse = $this->callAI($prompt);
        
        // Parser la réponse de l'IA
        $validationResult = $this->parseValidationResponse($aiResponse);
        
        // Sauvegarder le résultat dans la base de données
        $this->saveValidationResult($coursId, $validationResult);
        
        // Envoyer une notification à l'enseignant si nécessaire
        if ($validationResult['statut'] === 'refuse' || $validationResult['statut'] === 'valide') {
            $this->notifyEnseignant($cours['enseignant_id'], $coursId, $validationResult);
        }
        
        return $validationResult;
    }
    
    /**
     * Construit le prompt pour la validation d'un cours
     */
    private function buildValidationPrompt($cours, $sections) {
        $prompt = "Tu es un expert en évaluation de contenu éducatif. Analyse ce cours et fournis une évaluation détaillée.\n\n";
        $prompt .= "INFORMATIONS DU COURS:\n";
        $prompt .= "- Titre: {$cours['titre']}\n";
        $prompt .= "- Sous-titre: " . ($cours['sous_titre'] ?? 'Non renseigné') . "\n";
        $prompt .= "- Description: {$cours['description']}\n";
        $prompt .= "- Niveau cible: {$cours['niveau_cible']}\n";
        $prompt .= "- Langue: {$cours['langue']}\n";
        $prompt .= "- Catégorie: {$cours['categorie_nom']}\n";
        $prompt .= "- Nombre de sections: {$cours['nombre_sections']}\n";
        $prompt .= "- Nombre de leçons: {$cours['nombre_lecons']}\n\n";
        
        if (!empty($sections)) {
            $prompt .= "STRUCTURE DU COURS:\n";
            foreach ($sections as $index => $section) {
                $prompt .= "Section " . ($index + 1) . ": {$section['titre']}\n";
                if ($section['description']) {
                    $prompt .= "  Description: {$section['description']}\n";
                }
                if ($section['lecons_titres']) {
                    $prompt .= "  Leçons: {$section['lecons_titres']}\n";
                }
            }
        }
        
        $prompt .= "\nÉVALUE CE COURS EN FOURNISSANT UNE RÉPONSE AU FORMAT JSON STRICT AVEC LES CHAMPS SUIVANTS:\n";
        $prompt .= "{\n";
        $prompt .= "  \"score\": nombre entre 0 et 100 (qualité globale),\n";
        $prompt .= "  \"statut\": \"valide\" ou \"refuse\",\n";
        $prompt .= "  \"details\": \"explication détaillée de l'évaluation (minimum 200 mots)\",\n";
        $prompt .= "  \"recommandations\": \"liste de recommandations concrètes pour améliorer le cours (minimum 5 points)\",\n";
        $prompt .= "  \"points_forts\": [\"point 1\", \"point 2\", ...],\n";
        $prompt .= "  \"points_faibles\": [\"point 1\", \"point 2\", ...]\n";
        $prompt .= "}\n\n";
        $prompt .= "Critères d'évaluation:\n";
        $prompt .= "1. Qualité et clarté du contenu\n";
        $prompt .= "2. Structure et organisation\n";
        $prompt .= "3. Pertinence pour le niveau cible\n";
        $prompt .= "4. Complétude (sections et leçons)\n";
        $prompt .= "5. Valeur éducative\n";
        $prompt .= "6. Absence de contenu inapproprié\n\n";
        $prompt .= "Un cours doit avoir un score minimum de " . AI_MIN_SCORE_VALIDATION . " pour être validé.";
        
        return $prompt;
    }
    
    /**
     * Valide les données d'un utilisateur (bio, description, etc.)
     * 
     * @param array $userData Données utilisateur à valider
     * @return array Résultat de la validation
     */
    public function validateUserData($userData) {
        $prompt = "Tu es un modérateur de contenu. Analyse ces informations utilisateur et vérifie:\n";
        $prompt .= "1. Absence de contenu inapproprié, offensant ou spam\n";
        $prompt .= "2. Pertinence et professionnalisme\n";
        $prompt .= "3. Qualité de la langue\n\n";
        
        if (isset($userData['bio']) && !empty($userData['bio'])) {
            $prompt .= "BIOGRAPHIE:\n{$userData['bio']}\n\n";
        }
        
        if (isset($userData['description']) && !empty($userData['description'])) {
            $prompt .= "DESCRIPTION:\n{$userData['description']}\n\n";
        }
        
        $prompt .= "Réponds au format JSON strict:\n";
        $prompt .= "{\n";
        $prompt .= "  \"valide\": true ou false,\n";
        $prompt .= "  \"raison\": \"explication si non valide\",\n";
        $prompt .= "  \"suggestions\": [\"suggestion 1\", \"suggestion 2\", ...]\n";
        $prompt .= "}";
        
        $aiResponse = $this->callAI($prompt);
        return $this->parseJSONResponse($aiResponse);
    }
    
    /**
     * Génère des corrections pour un texte
     * 
     * @param string $texte Texte à corriger
     * @param string $type Type de correction (orthographe, grammaire, style, etc.)
     * @return array Corrections suggérées
     */
    public function generateCorrections($texte, $type = 'complet') {
        $prompt = "Tu es un correcteur professionnel. Corrige et améliore ce texte.\n\n";
        $prompt .= "TEXTE À CORRIGER:\n{$texte}\n\n";
        
        switch ($type) {
            case 'orthographe':
                $prompt .= "Corrige uniquement les fautes d'orthographe.\n";
                break;
            case 'grammaire':
                $prompt .= "Corrige uniquement les fautes de grammaire.\n";
                break;
            case 'style':
                $prompt .= "Améliore le style et la clarté du texte.\n";
                break;
            default:
                $prompt .= "Corrige l'orthographe, la grammaire et améliore le style.\n";
        }
        
        $prompt .= "\nRéponds au format JSON strict:\n";
        $prompt .= "{\n";
        $prompt .= "  \"texte_corrige\": \"texte corrigé\",\n";
        $prompt .= "  \"corrections\": [\n";
        $prompt .= "    {\"original\": \"texte original\", \"corrige\": \"texte corrigé\", \"raison\": \"explication\"},\n";
        $prompt .= "    ...\n";
        $prompt .= "  ],\n";
        $prompt .= "  \"score_qualite\": nombre entre 0 et 100\n";
        $prompt .= "}";
        
        $aiResponse = $this->callAI($prompt);
        return $this->parseJSONResponse($aiResponse);
    }
    
    /**
     * Appelle l'API IA selon le provider configuré
     */
    private function callAI($prompt) {
        if ($this->provider === 'mock') {
            return $this->mockAIResponse($prompt);
        }
        
        switch ($this->provider) {
            case 'openai':
                return $this->callOpenAI($prompt);
            case 'gemini':
                return $this->callGemini($prompt);
            case 'claude':
                return $this->callClaude($prompt);
            default:
                throw new Exception("Provider non implémenté");
        }
    }
    
    /**
     * Appelle l'API OpenAI
     */
    private function callOpenAI($prompt) {
        if (empty($this->apiKey)) {
            throw new Exception("Clé API OpenAI non configurée");
        }
        
        $data = [
            'model' => $this->model,
            'messages' => [
                ['role' => 'system', 'content' => 'Tu es un assistant expert en évaluation de contenu éducatif.'],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => AI_MAX_TOKENS,
            'temperature' => AI_TEMPERATURE
        ];
        
        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey
            ],
            CURLOPT_TIMEOUT => AI_TIMEOUT
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erreur cURL: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("Erreur API OpenAI (HTTP $httpCode): " . $response);
        }
        
        $result = json_decode($response, true);
        return $result['choices'][0]['message']['content'] ?? '';
    }
    
    /**
     * Appelle l'API Google Gemini
     */
    private function callGemini($prompt) {
        if (empty($this->apiKey)) {
            throw new Exception("Clé API Gemini non configurée");
        }
        
        $url = $this->apiUrl . '?key=' . $this->apiKey;
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => AI_TEMPERATURE,
                'maxOutputTokens' => AI_MAX_TOKENS
            ]
        ];
        
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json'
            ],
            CURLOPT_TIMEOUT => AI_TIMEOUT
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erreur cURL: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("Erreur API Gemini (HTTP $httpCode): " . $response);
        }
        
        $result = json_decode($response, true);
        return $result['candidates'][0]['content']['parts'][0]['text'] ?? '';
    }
    
    /**
     * Appelle l'API Claude (Anthropic)
     */
    private function callClaude($prompt) {
        if (empty($this->apiKey)) {
            throw new Exception("Clé API Claude non configurée");
        }
        
        $data = [
            'model' => $this->model,
            'max_tokens' => AI_MAX_TOKENS,
            'temperature' => AI_TEMPERATURE,
            'messages' => [
                ['role' => 'user', 'content' => $prompt]
            ]
        ];
        
        $ch = curl_init($this->apiUrl);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($data),
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'x-api-key: ' . $this->apiKey,
                'anthropic-version: 2023-06-01'
            ],
            CURLOPT_TIMEOUT => AI_TIMEOUT
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("Erreur cURL: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("Erreur API Claude (HTTP $httpCode): " . $response);
        }
        
        $result = json_decode($response, true);
        return $result['content'][0]['text'] ?? '';
    }
    
    /**
     * Réponse mock pour tests sans API réelle
     */
    private function mockAIResponse($prompt) {
        // Simule une réponse IA pour les tests
        return json_encode([
            'score' => 75,
            'statut' => 'valide',
            'details' => 'Ce cours présente une structure solide avec un contenu pertinent. La description est claire et les sections sont bien organisées.',
            'recommandations' => '1. Ajouter plus d\'exemples pratiques\n2. Inclure des exercices interactifs\n3. Améliorer les descriptions des sections',
            'points_forts' => ['Structure claire', 'Contenu pertinent', 'Bonne organisation'],
            'points_faibles' => ['Manque d\'exemples', 'Peu d\'interactivité']
        ], JSON_UNESCAPED_UNICODE);
    }
    
    /**
     * Parse la réponse de validation de l'IA
     */
    private function parseValidationResponse($aiResponse) {
        $parsed = $this->parseJSONResponse($aiResponse);
        
        // Normaliser le résultat
        $result = [
            'score' => floatval($parsed['score'] ?? 0),
            'statut' => ($parsed['score'] ?? 0) >= AI_MIN_SCORE_VALIDATION ? 'valide' : 'refuse',
            'details' => $parsed['details'] ?? '',
            'recommandations' => $parsed['recommandations'] ?? ''
        ];
        
        // Si le statut est explicitement défini dans la réponse, l'utiliser
        if (isset($parsed['statut'])) {
            $result['statut'] = $parsed['statut'];
        }
        
        return $result;
    }
    
    /**
     * Parse une réponse JSON de l'IA
     */
    private function parseJSONResponse($response) {
        // Nettoyer la réponse (enlever markdown code blocks si présent)
        $response = trim($response);
        $response = preg_replace('/^```json\s*/', '', $response);
        $response = preg_replace('/^```\s*/', '', $response);
        $response = preg_replace('/\s*```$/', '', $response);
        
        $decoded = json_decode($response, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            // Si le JSON n'est pas valide, essayer d'extraire des informations
            return [
                'error' => 'Réponse IA non valide',
                'raw_response' => $response
            ];
        }
        
        return $decoded;
    }
    
    /**
     * Sauvegarde le résultat de validation dans la base de données
     */
    private function saveValidationResult($coursId, $result) {
        $pdo = getDB();
        
        // Vérifier si une validation existe déjà
        $stmt = $pdo->prepare("SELECT id FROM ai_validations_cours WHERE cours_id = ? ORDER BY date_validation DESC LIMIT 1");
        $stmt->execute([$coursId]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            // Mettre à jour
            $stmt = $pdo->prepare("
                UPDATE ai_validations_cours 
                SET statut_validation = ?, score_qualite = ?, details_ia = ?, recommandations = ?, date_validation = NOW()
                WHERE id = ?
            ");
            $stmt->execute([
                $result['statut'],
                $result['score'],
                $result['details'],
                $result['recommandations'],
                $existing['id']
            ]);
        } else {
            // Créer
            $stmt = $pdo->prepare("
                INSERT INTO ai_validations_cours (cours_id, statut_validation, score_qualite, details_ia, recommandations)
                VALUES (?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $coursId,
                $result['statut'],
                $result['score'],
                $result['details'],
                $result['recommandations']
            ]);
        }
        
        // Mettre à jour le statut du cours
        $statutCours = $result['statut'] === 'valide' ? 'publie' : 'refuse';
        $stmt = $pdo->prepare("UPDATE cours SET statut_publication = ? WHERE id = ?");
        $stmt->execute([$statutCours, $coursId]);
        
        if ($result['statut'] === 'valide') {
            $stmt = $pdo->prepare("UPDATE cours SET date_publication = NOW() WHERE id = ?");
            $stmt->execute([$coursId]);
        }
    }
    
    /**
     * Envoie une notification à l'enseignant
     */
    private function notifyEnseignant($enseignantId, $coursId, $result) {
        $pdo = getDB();
        
        $titre = $result['statut'] === 'valide' 
            ? 'Votre cours a été validé par l\'IA' 
            : 'Votre cours nécessite des corrections';
        
        $message = $result['statut'] === 'valide'
            ? "Félicitations ! Votre cours a été validé avec un score de {$result['score']}/100."
            : "Votre cours a été évalué avec un score de {$result['score']}/100. Veuillez consulter les recommandations pour l'améliorer.";
        
        if (!empty($result['recommandations'])) {
            $message .= "\n\nRecommandations:\n" . $result['recommandations'];
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, type_notification, titre, message, lien_action)
            VALUES (?, 'validation_ia', ?, ?, ?)
        ");
        $stmt->execute([
            $enseignantId,
            $titre,
            $message,
            "/cours/{$coursId}"
        ]);
    }
}
?>

