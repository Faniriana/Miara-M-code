# Intégration IA - Guide Complet

## 🎯 Vue d'ensemble

Le système d'intégration IA d'EduTrust permet de :
- ✅ **Valider automatiquement les cours** avec génération de corrections et recommandations
- ✅ **Vérifier les données utilisateur** (bio, descriptions) pour détecter le contenu inapproprié
- ✅ **Générer des corrections de texte** (orthographe, grammaire, style)

## 📁 Structure des fichiers

```
edutrust/
├── config_ai.php              # Configuration des providers IA
├── services/
│   ├── AIService.php          # Service principal IA
│   └── README_IA.md            # Documentation détaillée
├── api/
│   ├── ai_validate.php        # Endpoint validation IA
│   └── ai_corrections.php     # Endpoint corrections texte
└── INTEGRATION_IA.md          # Ce fichier
```

## 🚀 Installation rapide

### 1. Configurer le provider IA

Éditez `config_ai.php` :

```php
// Pour OpenAI
define('AI_PROVIDER', 'openai');
define('OPENAI_API_KEY', 'votre-clé-api-ici');

// Pour Google Gemini (gratuit jusqu'à certaines limites)
define('AI_PROVIDER', 'gemini');
define('GEMINI_API_KEY', 'votre-clé-api-ici');

// Pour tester sans API réelle
define('AI_PROVIDER', 'mock');
```

### 2. Obtenir une clé API

- **OpenAI** : https://platform.openai.com/api-keys (payant)
- **Google Gemini** : https://makersuite.google.com/app/apikey (gratuit avec limites)

### 3. Activer les fonctionnalités

Dans `config_ai.php` :

```php
// Validation automatique des cours
define('AI_AUTO_VALIDATE_COURS', true);

// Validation des données utilisateur
define('AI_VALIDATE_USER_DATA', true);
```

## 💡 Utilisation

### Validation automatique des cours

Quand un enseignant crée ou met à jour un cours avec le statut `en_attente_validation_ia`, la validation IA se déclenche automatiquement :

```bash
POST /api/cours.php
Content-Type: application/json

{
    "enseignant_id": 1,
    "titre": "Introduction au PHP",
    "description": "...",
    "statut_publication": "en_attente_validation_ia"
}
```

**Résultat :**
- Le cours est analysé par l'IA
- Un score de qualité est attribué (0-100)
- Des recommandations sont générées
- Le statut est mis à jour (`publie` ou `refuse`)
- Une notification est envoyée à l'enseignant

### Validation manuelle

```bash
POST /api/ai_validate.php
Content-Type: application/json

{
    "type": "cours",
    "id": 1
}
```

### Génération de corrections de texte

```bash
POST /api/ai_corrections.php
Content-Type: application/json

{
    "texte": "Ce texte contient des fotes d'ortographe",
    "type": "complet"  // ou "orthographe", "grammaire", "style"
}
```

**Réponse :**
```json
{
    "success": true,
    "result": {
        "texte_corrige": "Ce texte contient des fautes d'orthographe",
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

### Validation des données utilisateur

La validation est automatique lors de la création/mise à jour d'un utilisateur avec une bio :

```bash
POST /api/users.php
Content-Type: application/json

{
    "nom": "Dupont",
    "prenom": "Jean",
    "email": "jean@example.com",
    "password": "motdepasse",
    "bio": "Ma biographie..."
}
```

Si le contenu est inapproprié, l'API retourne une erreur avec des suggestions.

## 📊 Critères d'évaluation des cours

L'IA évalue chaque cours selon 6 critères :

1. **Qualité et clarté du contenu** (20 points)
2. **Structure et organisation** (20 points)
3. **Pertinence pour le niveau cible** (15 points)
4. **Complétude** (sections et leçons) (15 points)
5. **Valeur éducative** (20 points)
6. **Absence de contenu inapproprié** (10 points)

**Score minimum pour validation :** 60/100 (configurable)

## 🔔 Notifications automatiques

Quand un cours est validé ou refusé, l'enseignant reçoit automatiquement une notification avec :
- Le score obtenu
- Les recommandations détaillées
- Un lien vers le cours

## 🛠️ Intégration dans le frontend

### Exemple JavaScript

```javascript
// Valider un cours
async function validateCours(coursId) {
    const response = await fetch('/api/ai_validate.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ type: 'cours', id: coursId })
    });
    return await response.json();
}

// Corriger un texte en temps réel
async function correctText(texte) {
    const response = await fetch('/api/ai_corrections.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ texte, type: 'complet' })
    });
    return await response.json();
}

// Utilisation
const result = await validateCours(1);
console.log(`Score: ${result.result.score}/100`);
console.log(`Statut: ${result.result.statut}`);
console.log(`Recommandations: ${result.result.recommandations}`);
```

### Exemple avec React

```jsx
import { useState } from 'react';

function CorrecteurTexte() {
    const [texte, setTexte] = useState('');
    const [corrections, setCorrections] = useState(null);
    
    const handleCorrection = async () => {
        const response = await fetch('/api/ai_corrections.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ texte, type: 'complet' })
        });
        const data = await response.json();
        setCorrections(data.result);
    };
    
    return (
        <div>
            <textarea value={texte} onChange={e => setTexte(e.target.value)} />
            <button onClick={handleCorrection}>Corriger</button>
            {corrections && (
                <div>
                    <p>Texte corrigé: {corrections.texte_corrige}</p>
                    <p>Score: {corrections.score_qualite}/100</p>
                </div>
            )}
        </div>
    );
}
```

## ⚙️ Configuration avancée

### Personnaliser les prompts

Éditez `services/AIService.php` pour modifier les prompts selon vos besoins.

### Changer le seuil de validation

Dans `config_ai.php` :

```php
define('AI_MIN_SCORE_VALIDATION', 70); // Au lieu de 60
```

### Désactiver la validation automatique

```php
define('AI_AUTO_VALIDATE_COURS', false);
define('AI_VALIDATE_USER_DATA', false);
```

## 🐛 Dépannage

### Erreur "Clé API non configurée"

Vérifiez que vous avez bien configuré votre clé API dans `config_ai.php`.

### Erreur "Provider non implémenté"

Assurez-vous que `AI_PROVIDER` est défini correctement (`openai`, `gemini`, `claude`, ou `mock`).

### Timeout des requêtes

Augmentez le timeout dans `config_ai.php` :

```php
define('AI_TIMEOUT', 60); // 60 secondes
```

### Tester sans API réelle

Utilisez le mode mock :

```php
define('AI_PROVIDER', 'mock');
```

## 📈 Coûts estimés

**OpenAI GPT-3.5-turbo :**
- Validation de cours : ~$0.0015 par cours
- Correction de texte : ~$0.0005 par texte

**Google Gemini :**
- Gratuit jusqu'à certaines limites
- Puis tarifs compétitifs

## 🔒 Sécurité

- ⚠️ Ne commitez jamais vos clés API dans Git
- ⚠️ Utilisez des variables d'environnement en production
- ⚠️ Limitez les appels API pour éviter les coûts excessifs
- ⚠️ Validez toujours les réponses de l'IA côté serveur

## 📚 Documentation complète

Pour plus de détails, consultez :
- `services/README_IA.md` - Documentation technique complète
- `api/README.md` - Documentation de l'API REST

## 🎓 Exemples d'utilisation

### Workflow complet de validation d'un cours

1. Enseignant crée un cours → `statut_publication: "en_attente_validation_ia"`
2. Validation IA automatique déclenchée
3. Score calculé et recommandations générées
4. Statut mis à jour (`publie` ou `refuse`)
5. Notification envoyée à l'enseignant
6. Enseignant peut consulter les recommandations et améliorer le cours

### Workflow de correction de texte

1. Utilisateur saisit un texte (description de cours, bio, etc.)
2. Clic sur "Corriger avec IA"
3. Texte corrigé affiché avec suggestions
4. Utilisateur peut accepter ou modifier les corrections

## ✅ Checklist d'installation

- [ ] Clé API obtenue (OpenAI/Gemini)
- [ ] `config_ai.php` configuré
- [ ] Provider sélectionné et testé
- [ ] Validation automatique activée (optionnel)
- [ ] Tests effectués avec le mode mock
- [ ] Tests effectués avec l'API réelle
- [ ] Frontend intégré (optionnel)

## 🚀 Prochaines étapes

1. Configurez votre clé API
2. Testez avec le mode mock
3. Testez avec l'API réelle
4. Intégrez dans votre frontend
5. Personnalisez les prompts selon vos besoins

---

**Besoin d'aide ?** Consultez `services/README_IA.md` pour la documentation technique complète.

