# 🔄 Déroulement du Service IA - Explication Détaillée

## 📋 Vue d'ensemble

Le service IA suit un processus en plusieurs étapes pour valider les cours, vérifier les données utilisateur et générer des corrections.

---

## 🎯 Cas d'usage 1 : Validation automatique d'un cours

### Déclenchement automatique

```
┌─────────────────────────────────────────────────────────────┐
│ 1. ENSEIGNANT CRÉE/MODIFIE UN COURS                        │
│    POST /api/cours.php                                      │
│    { "statut_publication": "en_attente_validation_ia" }    │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. API COURS.PHP                                             │
│    - Crée le cours en base                                   │
│    - Vérifie si statut = "en_attente_validation_ia"         │
│    - Vérifie si AI_AUTO_VALIDATE_COURS = true                │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. INSTANCIATION DU SERVICE IA                               │
│    new AIService()                                           │
│    ├─ Lit config_ai.php                                      │
│    ├─ Initialise le provider (OpenAI/Gemini/Claude/Mock)    │
│    └─ Configure API key, URL, model                          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 4. validateCours($coursId)                                  │
│    ┌─────────────────────────────────────────────┐          │
│    │ ÉTAPE 4.1 : Récupération des données          │          │
│    │ - Requête SQL pour récupérer le cours         │          │
│    │ - Récupère sections et leçons                 │          │
│    │ - Jointures avec users, categories_cours       │          │
│    └─────────────────────────────────────────────┘          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 5. buildValidationPrompt($cours, $sections)                 │
│    Construit le prompt pour l'IA :                           │
│    ├─ Informations du cours (titre, description, etc.)      │
│    ├─ Structure (sections et leçons)                        │
│    ├─ Critères d'évaluation (6 critères)                    │
│    └─ Format JSON attendu en réponse                        │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 6. callAI($prompt)                                           │
│    ┌─────────────────────────────────────────────┐          │
│    │ Sélection du provider selon config            │          │
│    │                                               │          │
│    │ ┌─────────────────────────────────────────┐  │          │
│    │ │ OpenAI : callOpenAI()                    │  │          │
│    │ │ - Préparation requête cURL               │  │          │
│    │ │ - POST vers api.openai.com               │  │          │
│    │ │ - Headers: Authorization Bearer           │  │          │
│    │ │ - Body: model, messages, max_tokens       │  │          │
│    │ └─────────────────────────────────────────┘  │          │
│    │                                               │          │
│    │ ┌─────────────────────────────────────────┐  │          │
│    │ │ Gemini : callGemini()                    │  │          │
│    │ │ - Préparation requête cURL               │  │          │
│    │ │ - POST vers generativelanguage.googleapis │  │          │
│    │ │ - API key en query string                │  │          │
│    │ │ - Body: contents, generationConfig        │  │          │
│    │ └─────────────────────────────────────────┘  │          │
│    │                                               │          │
│    │ ┌─────────────────────────────────────────┐  │          │
│    │ │ Mock : mockAIResponse()                  │  │          │
│    │ │ - Retourne réponse simulée               │  │          │
│    │ │ - Pour tests sans API réelle             │  │          │
│    │ └─────────────────────────────────────────┘  │          │
│    └─────────────────────────────────────────────┘          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 7. RÉPONSE DE L'IA                                           │
│    Format JSON attendu :                                      │
│    {                                                          │
│      "score": 75,                                             │
│      "statut": "valide",                                      │
│      "details": "Explication détaillée...",                   │
│      "recommandations": "1. Ajouter...",                      │
│      "points_forts": [...],                                   │
│      "points_faibles": [...]                                  │
│    }                                                          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 8. parseValidationResponse($aiResponse)                      │
│    ┌─────────────────────────────────────────────┐          │
│    │ - Nettoie la réponse (enlève markdown)       │          │
│    │ - Parse le JSON                               │          │
│    │ - Normalise le résultat                       │          │
│    │ - Détermine le statut (valide/refuse)         │          │
│    │   selon le score et AI_MIN_SCORE_VALIDATION    │          │
│    └─────────────────────────────────────────────┘          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 9. saveValidationResult($coursId, $result)                   │
│    ┌─────────────────────────────────────────────┐          │
│    │ - Vérifie si validation existe déjà          │          │
│    │ - UPDATE ou INSERT dans ai_validations_cours │          │
│    │ - Met à jour statut_publication du cours     │          │
│    │   • "valide" → "publie"                       │          │
│    │   • "refuse" → "refuse"                       │          │
│    │ - Met à jour date_publication si validé      │          │
│    └─────────────────────────────────────────────┘          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 10. notifyEnseignant($enseignantId, $coursId, $result)       │
│     ┌─────────────────────────────────────────────┐         │
│     │ - Construit le message selon le statut        │         │
│     │ - Insère notification dans la table            │         │
│     │ - Type: "validation_ia"                       │         │
│     │ - Lien vers le cours                          │         │
│     └─────────────────────────────────────────────┘         │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 11. RETOUR DU RÉSULTAT                                       │
│     {                                                         │
│       "success": true,                                        │
│       "result": {                                             │
│         "score": 75,                                          │
│         "statut": "valide",                                   │
│         "details": "...",                                     │
│         "recommandations": "..."                              │
│       }                                                       │
│     }                                                         │
└─────────────────────────────────────────────────────────────┘
```

---

## 🎯 Cas d'usage 2 : Validation manuelle via API

### Déclenchement manuel

```
┌─────────────────────────────────────────────────────────────┐
│ 1. APPEL API                                                 │
│    POST /api/ai_validate.php                                 │
│    { "type": "cours", "id": 1 }                              │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. API AI_VALIDATE.PHP                                       │
│    - Parse le body JSON                                      │
│    - Vérifie le type de validation                           │
│    - Instancie AIService                                     │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. ROUTAGE SELON LE TYPE                                      │
│    ┌─────────────────────────────────────────────┐           │
│    │ type = "cours"                               │           │
│    │ → validateCours($id)                         │           │
│    │   (même processus que cas d'usage 1)        │           │
│    └─────────────────────────────────────────────┘           │
│    ┌─────────────────────────────────────────────┐           │
│    │ type = "user_data"                           │           │
│    │ → validateUserData($data)                    │           │
│    └─────────────────────────────────────────────┘           │
│    ┌─────────────────────────────────────────────┐           │
│    │ type = "corrections"                         │           │
│    │ → generateCorrections($texte, $type)        │           │
│    └─────────────────────────────────────────────┘           │
└─────────────────────────────────────────────────────────────┘
```

---

## 🎯 Cas d'usage 3 : Validation des données utilisateur

### Processus de validation utilisateur

```
┌─────────────────────────────────────────────────────────────┐
│ 1. CRÉATION/MISE À JOUR UTILISATEUR                          │
│    POST /api/users.php                                        │
│    { "bio": "Ma biographie..." }                             │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. VÉRIFICATION CONFIGURATION                                │
│    if (AI_VALIDATE_USER_DATA === true) {                     │
│      → Appeler validateUserData()                            │
│    }                                                         │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. validateUserData($userData)                               │
│    ┌─────────────────────────────────────────────┐           │
│    │ - Construit prompt de modération             │           │
│    │ - Vérifie contenu inapproprié                │           │
│    │ - Vérifie professionnalisme                 │           │
│    │ - Vérifie qualité de la langue              │           │
│    └─────────────────────────────────────────────┘           │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 4. APPEL IA                                                   │
│    callAI($prompt) → Provider (OpenAI/Gemini/etc.)          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 5. RÉPONSE IA                                                 │
│    {                                                          │
│      "valide": false,                                         │
│      "raison": "Contenu inapproprié détecté",                 │
│      "suggestions": ["Suggestion 1", ...]                    │
│    }                                                          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 6. DÉCISION                                                   │
│    if (valide === false) {                                   │
│      → Retourner erreur 400 avec détails                    │
│      → Bloquer la création/mise à jour                      │
│    } else {                                                  │
│      → Continuer le processus normal                        │
│    }                                                         │
└─────────────────────────────────────────────────────────────┘
```

---

## 🎯 Cas d'usage 4 : Génération de corrections de texte

### Processus de correction

```
┌─────────────────────────────────────────────────────────────┐
│ 1. APPEL API                                                 │
│    POST /api/ai_corrections.php                              │
│    {                                                          │
│      "texte": "texte avec des fotes",                        │
│      "type": "complet"  // ou "orthographe", "grammaire"    │
│    }                                                          │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 2. generateCorrections($texte, $type)                        │
│    ┌─────────────────────────────────────────────┐           │
│    │ - Construit prompt selon le type             │           │
│    │   • "orthographe" → corrections ortho        │           │
│    │   • "grammaire" → corrections grammaire      │           │
│    │   • "style" → amélioration style              │           │
│    │   • "complet" → tout                          │           │
│    └─────────────────────────────────────────────┘           │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 3. APPEL IA                                                   │
│    callAI($prompt) → Provider                                │
└──────────────────────┬──────────────────────────────────────┘
                       │
                       ▼
┌─────────────────────────────────────────────────────────────┐
│ 4. RÉPONSE IA                                                 │
│    {                                                          │
│      "texte_corrige": "texte avec des fautes",               │
│      "corrections": [                                        │
│        {                                                      │
│          "original": "fotes",                               │
│          "corrige": "fautes",                                │
│          "raison": "Faute d'orthographe"                     │
│        }                                                      │
│      ],                                                       │
│      "score_qualite": 85                                     │
│    }                                                          │
└─────────────────────────────────────────────────────────────┘
```

---

## 🔧 Détails techniques

### Initialisation du service

```php
// 1. Constructeur
public function __construct() {
    $this->provider = AI_PROVIDER;  // Lit config_ai.php
    $this->initializeProvider();    // Configure selon provider
}

// 2. Initialisation du provider
private function initializeProvider() {
    switch ($this->provider) {
        case 'openai':
            $this->apiKey = OPENAI_API_KEY;
            $this->apiUrl = OPENAI_API_URL;
            $this->model = OPENAI_MODEL;
            break;
        // ... autres providers
    }
}
```

### Gestion des erreurs

Le système gère les erreurs à plusieurs niveaux :

1. **Erreur de connexion API**
   - Timeout géré (AI_TIMEOUT)
   - Exception capturée et loggée
   - Ne bloque pas le processus principal

2. **Erreur de parsing JSON**
   - Nettoyage de la réponse (markdown, etc.)
   - Fallback si JSON invalide
   - Retour d'erreur claire

3. **Erreur de validation**
   - Log dans error_log PHP
   - Message d'erreur retourné à l'utilisateur
   - Processus continue si non critique

### Optimisations

1. **Vérification d'existence**
   - Avant INSERT, vérifie si validation existe
   - UPDATE au lieu de créer un doublon

2. **Notifications conditionnelles**
   - Notification seulement si statut final (valide/refuse)
   - Pas de notification pour "en_attente"

3. **Mode Mock**
   - Permet de tester sans coût API
   - Réponse simulée instantanée

---

## 📊 Flux de données

```
Base de données → AIService → API IA → Parse → Base de données
     │              │           │        │            │
     │              │           │        │            │
     ▼              ▼           ▼        ▼            ▼
  cours      buildPrompt   callAI   parseJSON   ai_validations_cours
  sections   ──────────→   ─────→   ───────→   notifications
  lecons                    HTTP      JSON         cours.statut
```

---

## ⚙️ Configuration et personnalisation

### Variables importantes dans `config_ai.php`

- `AI_PROVIDER` : Choix du provider (openai, gemini, claude, mock)
- `AI_AUTO_VALIDATE_COURS` : Activation validation automatique
- `AI_VALIDATE_USER_DATA` : Activation validation utilisateur
- `AI_MIN_SCORE_VALIDATION` : Seuil minimum pour valider (60 par défaut)
- `AI_MAX_TOKENS` : Limite de tokens pour les réponses
- `AI_TEMPERATURE` : Créativité de l'IA (0.0-1.0)
- `AI_TIMEOUT` : Timeout des requêtes (30s par défaut)

### Personnalisation des prompts

Les prompts sont construits dans :
- `buildValidationPrompt()` : Pour validation de cours
- `validateUserData()` : Pour validation utilisateur
- `generateCorrections()` : Pour corrections de texte

Modifiez ces méthodes pour adapter les prompts à vos besoins.

---

## 🎓 Exemple complet : Validation d'un cours

```php
// 1. Enseignant crée un cours
POST /api/cours.php
{
    "enseignant_id": 1,
    "titre": "Introduction au PHP",
    "description": "Cours pour débutants...",
    "statut_publication": "en_attente_validation_ia"
}

// 2. Système déclenche automatiquement
$aiService = new AIService();
$result = $aiService->validateCours(1);

// 3. Résultat
{
    "score": 75,
    "statut": "valide",
    "details": "Le cours présente une bonne structure...",
    "recommandations": "1. Ajouter plus d'exemples..."
}

// 4. Base de données mise à jour
- ai_validations_cours : INSERT/UPDATE avec résultat
- cours.statut_publication : "publie"
- notifications : Notification envoyée à l'enseignant

// 5. Enseignant reçoit notification
"Félicitations ! Votre cours a été validé avec un score de 75/100."
```

---

## 🔍 Points importants

1. **Asynchrone vs Synchrone**
   - Actuellement synchrone (bloque jusqu'à réponse IA)
   - Pour production, envisager queue (Redis, RabbitMQ)

2. **Coûts API**
   - Chaque validation = 1 appel API
   - Coût estimé : ~$0.0015 par validation (OpenAI)
   - Mode mock pour développement

3. **Performance**
   - Timeout configurable
   - Gestion d'erreurs non bloquante
   - Logs pour debugging

4. **Sécurité**
   - Clés API dans config (ne pas commiter)
   - Validation côté serveur
   - Pas de données sensibles dans les prompts

---

Cette architecture permet une intégration IA flexible, maintenable et extensible ! 🚀


