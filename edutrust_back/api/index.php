<?php
/**
 * API EduTrust - Documentation des endpoints
 * 
 * Cette API REST fournit l'accès à toutes les ressources de la plateforme EduTrust
 */

header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

$endpoints = [
    'etablissements' => [
        'description' => 'Gestion des établissements (universités, centres de formation)',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/etablissements.php',
        'examples' => [
            'GET /api/etablissements.php' => 'Liste tous les établissements',
            'GET /api/etablissements.php?id=1' => 'Récupère un établissement spécifique',
            'GET /api/etablissements.php?pays=Madagascar' => 'Filtre par pays',
            'POST /api/etablissements.php' => 'Crée un nouvel établissement',
            'PUT /api/etablissements.php' => 'Met à jour un établissement',
            'DELETE /api/etablissements.php?id=1' => 'Supprime un établissement'
        ]
    ],
    'users' => [
        'description' => 'Gestion des utilisateurs (étudiants, enseignants, admins)',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/users.php',
        'examples' => [
            'GET /api/users.php' => 'Liste tous les utilisateurs',
            'GET /api/users.php?id=1' => 'Récupère un utilisateur spécifique',
            'GET /api/users.php?role=enseignant' => 'Filtre par rôle',
            'POST /api/users.php' => 'Crée un nouvel utilisateur',
            'POST /api/users.php (action=login)' => 'Connexion utilisateur',
            'PUT /api/users.php' => 'Met à jour un utilisateur',
            'DELETE /api/users.php?id=1' => 'Supprime un utilisateur'
        ]
    ],
    'categories_cours' => [
        'description' => 'Gestion des catégories de cours',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/categories_cours.php',
        'examples' => [
            'GET /api/categories_cours.php' => 'Liste toutes les catégories',
            'GET /api/categories_cours.php?id=1' => 'Récupère une catégorie spécifique',
            'POST /api/categories_cours.php' => 'Crée une nouvelle catégorie',
            'PUT /api/categories_cours.php' => 'Met à jour une catégorie',
            'DELETE /api/categories_cours.php?id=1' => 'Supprime une catégorie'
        ]
    ],
    'cours' => [
        'description' => 'Gestion des cours',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/cours.php',
        'examples' => [
            'GET /api/cours.php' => 'Liste tous les cours',
            'GET /api/cours.php?id=1' => 'Récupère un cours avec ses sections et leçons',
            'GET /api/cours.php?enseignant_id=1' => 'Filtre par enseignant',
            'GET /api/cours.php?statut_publication=publie' => 'Filtre par statut',
            'POST /api/cours.php' => 'Crée un nouveau cours',
            'PUT /api/cours.php' => 'Met à jour un cours',
            'DELETE /api/cours.php?id=1' => 'Supprime un cours'
        ]
    ],
    'sections' => [
        'description' => 'Gestion des sections/chapitres d\'un cours',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/sections.php',
        'examples' => [
            'GET /api/sections.php?cours_id=1' => 'Liste les sections d\'un cours',
            'GET /api/sections.php?id=1' => 'Récupère une section avec ses leçons',
            'POST /api/sections.php' => 'Crée une nouvelle section',
            'PUT /api/sections.php' => 'Met à jour une section',
            'DELETE /api/sections.php?id=1' => 'Supprime une section'
        ]
    ],
    'lecons' => [
        'description' => 'Gestion des leçons/contenus d\'une section',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/lecons.php',
        'examples' => [
            'GET /api/lecons.php?section_id=1' => 'Liste les leçons d\'une section',
            'GET /api/lecons.php?id=1' => 'Récupère une leçon spécifique',
            'POST /api/lecons.php' => 'Crée une nouvelle leçon',
            'PUT /api/lecons.php' => 'Met à jour une leçon',
            'DELETE /api/lecons.php?id=1' => 'Supprime une leçon'
        ]
    ],
    'ai_validations' => [
        'description' => 'Gestion des validations IA des cours',
        'methods' => ['GET', 'POST', 'PUT'],
        'url' => '/api/ai_validations.php',
        'examples' => [
            'GET /api/ai_validations.php?cours_id=1' => 'Liste les validations d\'un cours',
            'GET /api/ai_validations.php?statut_validation=en_attente' => 'Filtre par statut',
            'POST /api/ai_validations.php' => 'Crée une nouvelle validation IA',
            'PUT /api/ai_validations.php' => 'Met à jour une validation IA'
        ]
    ],
    'notifications' => [
        'description' => 'Gestion des notifications utilisateurs',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/notifications.php',
        'examples' => [
            'GET /api/notifications.php?user_id=1' => 'Liste les notifications d\'un utilisateur',
            'GET /api/notifications.php?user_id=1&est_lu=0' => 'Notifications non lues',
            'POST /api/notifications.php' => 'Crée une nouvelle notification',
            'PUT /api/notifications.php' => 'Met à jour une notification (marquer comme lue)',
            'DELETE /api/notifications.php?id=1' => 'Supprime une notification'
        ]
    ],
    'inscriptions' => [
        'description' => 'Gestion des inscriptions aux cours',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/inscriptions.php',
        'examples' => [
            'GET /api/inscriptions.php?user_id=1' => 'Liste les inscriptions d\'un utilisateur',
            'GET /api/inscriptions.php?cours_id=1' => 'Liste les inscriptions à un cours',
            'POST /api/inscriptions.php' => 'Crée une nouvelle inscription',
            'PUT /api/inscriptions.php' => 'Met à jour une inscription',
            'DELETE /api/inscriptions.php?id=1' => 'Supprime une inscription'
        ]
    ],
    'progression' => [
        'description' => 'Gestion de la progression des apprenants',
        'methods' => ['GET', 'POST', 'PUT'],
        'url' => '/api/progression.php',
        'examples' => [
            'GET /api/progression.php?user_id=1&cours_id=1' => 'Progression complète d\'un cours',
            'GET /api/progression.php?user_id=1' => 'Toutes les progressions d\'un utilisateur',
            'POST /api/progression.php' => 'Crée ou met à jour une progression',
            'PUT /api/progression.php' => 'Met à jour une progression'
        ]
    ],
    'messages' => [
        'description' => 'Gestion de la messagerie',
        'methods' => ['GET', 'POST', 'PUT', 'DELETE'],
        'url' => '/api/messages.php',
        'examples' => [
            'GET /api/messages.php?user_id=1' => 'Messages reçus par un utilisateur',
            'GET /api/messages.php?user_id=1&conversation_with=2' => 'Conversation entre deux utilisateurs',
            'POST /api/messages.php' => 'Envoie un nouveau message',
            'PUT /api/messages.php' => 'Met à jour un message (marquer comme lu)',
            'DELETE /api/messages.php?id=1' => 'Supprime un message'
        ]
    ]
];

$response = [
    'success' => true,
    'api_name' => 'EduTrust API',
    'version' => '1.0.0',
    'description' => 'API REST pour la plateforme éducative EduTrust',
    'base_url' => (isset($_SERVER['HTTPS']) ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'] . dirname($_SERVER['REQUEST_URI']),
    'endpoints' => $endpoints,
    'notes' => [
        'Tous les endpoints retournent du JSON',
        'Les méthodes POST et PUT acceptent des données JSON dans le corps de la requête',
        'Les paramètres de filtrage sont passés en query string (GET)',
        'Les mots de passe sont hashés avec password_hash()',
        'Les dates sont au format DATETIME MySQL'
    ]
];

echo json_encode($response, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
?>

