# Service IA - Documentation

## Vue d'ensemble

Le service IA d'EduTrust permet de :
- ✅ Valider automatiquement les cours avec génération de corrections
- ✅ Vérifier les données utilisateur (bio, descriptions)
- ✅ Générer des corrections de texte (orthographe, grammaire, style)
- ✅ Fournir des recommandations pour améliorer le contenu

## Configuration

### 1. Choisir un provider IA

Éditez `config_ai.php` et configurez votre provider :

**OpenAI (GPT-3.5/GPT-4)**
```php
define('AI_PROVIDER', 'openai');
define('OPENAI_API_KEY', 'votre-clé-api');
define('OPENAI_MODEL', 'gpt-3.5-turbo'); // ou 'gpt-4'
```

**Google Gemini**
```php
define('AI_PROVIDER', 'gemini');
define('GEMINI_API_KEY', 'votre-clé-api');
```

**Mode Mock (pour tests sans API)**
```php
define('AI_PROVIDER', 'mock');
```

### 2. Obtenir une clé API

- **OpenAI** : https://platform.openai.com/api-keys
- **Google Gemini** : https://makersuite.google.com/app/apikey
- **Anthropic Claude** : https://console.anthropic.com/

## Utilisation

### Validation automatique des cours

La validation est automatiquement déclenchée quand :
- Un cours est créé avec `statut_publication = 'en_attente_validation_ia'`
- Un cours est mis à jour avec ce statut
- `AI_AUTO_VALIDATE_COURS` est activé dans `config_ai.php`

**Manuellement via API :**
```bash
POST /api/ai_validate.php
Content-Type: application/json

{
    "type": "cours",
    "id": 1
}
```

### Validation des données utilisateur

Vérifie automatiquement la bio lors de la création/mise à jour d'un utilisateur si `AI_VALIDATE_USER_DATA` est activé.

**Manuellement via API :**
```bash
POST /api/ai_validate.php
Content-Type: application/json

{
    "type": "user_data",
    "data": {
        "bio": "Ma biographie..."
    }
}
```

### Génération de corrections

**Endpoint dédié :**
```bash
POST /api/ai_corrections.php
Content-Type: application/json

{
    "texte": "Texte à corriger avec des fotes",
    "type": "complet"  // ou "orthographe", "grammaire", "style"
}
```

**Via endpoint général :**
```bash
POST /api/ai_validate.php
Content-Type: application/json

{
    "type": "corrections",
    "texte": "Texte à corriger",
    "type_correction": "orthographe"
}
```

## Critères de validation des cours

L'IA évalue les cours selon :
1. **Qualité et clarté du contenu** (20 points)
2. **Structure et organisation** (20 points)
3. **Pertinence pour le niveau cible** (15 points)
4. **Complétude** (sections et leçons) (15 points)
5. **Valeur éducative** (20 points)
6. **Absence de contenu inapproprié** (10 points)

**Score minimum pour validation :** 60/100 (configurable via `AI_MIN_SCORE_VALIDATION`)

## Réponses de l'IA

### Validation de cours

```json
{
    "success": true,
    "result": {
        "score": 75,
        "statut": "valide",
        "details": "Explication détaillée...",
        "recommandations": "1. Ajouter des exemples...",
        "points_forts": ["Structure claire", "Contenu pertinent"],
        "points_faibles": ["Manque d'exemples"]
    }
}
```

### Corrections de texte

```json
{
    "success": true,
    "result": {
        "texte_corrige": "Texte corrigé...",
        "corrections": [
            {
                "original": "fotes",
                "corrige": "fautes",
                "raison": "Faute d'orthographe"
            }
        ],
        "score_qualite": 85
    }
}
```

## Notifications automatiques

Quand un cours est validé ou refusé, une notification est automatiquement envoyée à l'enseignant avec :
- Le score obtenu
- Les recommandations détaillées
- Un lien vers le cours

## Gestion des erreurs

Le service gère automatiquement :
- ✅ Erreurs de connexion API
- ✅ Timeouts
- ✅ Réponses invalides
- ✅ Erreurs de parsing JSON

En cas d'erreur, le système :
- Log l'erreur dans les logs PHP
- Continue le processus sans bloquer l'application
- Retourne un message d'erreur clair à l'utilisateur

## Tests sans API réelle

Pour tester sans clé API, utilisez le mode mock :

```php
define('AI_PROVIDER', 'mock');
```

Le service retournera des réponses simulées pour les tests.

## Sécurité

- ⚠️ Ne commitez jamais vos clés API dans le dépôt
- ⚠️ Utilisez des variables d'environnement en production
- ⚠️ Limitez les appels API pour éviter les coûts excessifs
- ⚠️ Validez toujours les réponses de l'IA avant de les utiliser

## Coûts estimés

**OpenAI GPT-3.5-turbo :**
- ~$0.0015 par validation de cours
- ~$0.0005 par correction de texte

**Google Gemini :**
- Gratuit jusqu'à certaines limites
- Puis tarifs compétitifs

## Exemples d'intégration

### Dans le frontend (JavaScript)

```javascript
// Valider un cours
async function validateCours(coursId) {
    const response = await fetch('/api/ai_validate.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'cours', id: coursId })
    });
    const data = await response.json();
    return data.result;
}

// Corriger un texte
async function correctText(texte) {
    const response = await fetch('/api/ai_corrections.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ texte, type: 'complet' })
    });
    const data = await response.json();
    return data.result;
}
```

## Support

Pour toute question ou problème :
1. Vérifiez les logs PHP (`error_log`)
2. Testez avec le mode mock d'abord
3. Vérifiez votre configuration dans `config_ai.php`
4. Assurez-vous que curl est activé sur votre serveur

