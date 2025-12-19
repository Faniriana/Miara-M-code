<?php
/**
 * Configuration pour l'intégration IA
 * 
 * Supporte plusieurs providers :
 * - OpenAI (GPT-3.5, GPT-4)
 * - Google Gemini
 * - Anthropic Claude (optionnel)
 */

// Provider IA à utiliser : 'openai', 'gemini', 'claude', ou 'mock' (pour tests sans API)
define('AI_PROVIDER', 'openai'); // Changez selon votre choix

// =============================================
// Configuration OpenAI
// =============================================
define('OPENAI_API_KEY', ''); // Votre clé API OpenAI
define('OPENAI_MODEL', 'gpt-3.5-turbo'); // ou 'gpt-4' pour plus de précision
define('OPENAI_API_URL', 'https://api.openai.com/v1/chat/completions');

// =============================================
// Configuration Google Gemini
// =============================================
define('GEMINI_API_KEY', ''); // Votre clé API Gemini
define('GEMINI_MODEL', 'gemini-pro');
define('GEMINI_API_URL', 'https://generativelanguage.googleapis.com/v1beta/models/' . GEMINI_MODEL . ':generateContent');

// =============================================
// Configuration Anthropic Claude (optionnel)
// =============================================
define('CLAUDE_API_KEY', '');
define('CLAUDE_MODEL', 'claude-3-sonnet-20240229');
define('CLAUDE_API_URL', 'https://api.anthropic.com/v1/messages');

// =============================================
// Paramètres généraux
// =============================================
define('AI_MAX_TOKENS', 2000); // Nombre maximum de tokens pour les réponses
define('AI_TEMPERATURE', 0.7); // Créativité (0.0 = déterministe, 1.0 = créatif)
define('AI_TIMEOUT', 30); // Timeout en secondes pour les requêtes API

// Langue par défaut pour les réponses IA
define('AI_DEFAULT_LANGUAGE', 'fr');

// Seuil de score minimum pour valider un cours (sur 100)
define('AI_MIN_SCORE_VALIDATION', 60);

// Activer/désactiver la validation automatique lors de la création de cours
define('AI_AUTO_VALIDATE_COURS', true);

// Activer/désactiver la validation des données utilisateur
define('AI_VALIDATE_USER_DATA', true);
?>

