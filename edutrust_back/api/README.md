# API EduTrust - Documentation

API REST complète pour la plateforme éducative EduTrust.

## Base URL

```
http://localhost/edutrust/api/
```

## Endpoints disponibles

### 1. Établissements (`etablissements.php`)

Gestion des établissements (universités, centres de formation).

**GET** `/etablissements.php`
- Liste tous les établissements
- Paramètres optionnels : `id`, `pays`, `type`

**POST** `/etablissements.php`
- Crée un nouvel établissement
- Body JSON requis : `nom`, `pays`, `type_etablissement`

**PUT** `/etablissements.php`
- Met à jour un établissement
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/etablissements.php?id={id}`
- Supprime un établissement

---

### 2. Utilisateurs (`users.php`)

Gestion des utilisateurs (étudiants, enseignants, admins).

**GET** `/users.php`
- Liste tous les utilisateurs
- Paramètres optionnels : `id`, `role`, `type_profil`, `email`

**POST** `/users.php`
- Crée un nouvel utilisateur
- Body JSON requis : `nom`, `prenom`, `email`, `password`

**POST** `/users.php` (connexion)
- Connexion utilisateur
- Body JSON : `{"action": "login", "email": "...", "password": "..."}`

**PUT** `/users.php`
- Met à jour un utilisateur
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/users.php?id={id}`
- Supprime un utilisateur

---

### 3. Catégories de cours (`categories_cours.php`)

Gestion des catégories de cours.

**GET** `/categories_cours.php`
- Liste toutes les catégories avec nombre de cours
- Paramètre optionnel : `id`

**POST** `/categories_cours.php`
- Crée une nouvelle catégorie
- Body JSON requis : `nom`

**PUT** `/categories_cours.php`
- Met à jour une catégorie
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/categories_cours.php?id={id}`
- Supprime une catégorie

---

### 4. Cours (`cours.php`)

Gestion des cours.

**GET** `/cours.php`
- Liste tous les cours
- Paramètres optionnels : `id`, `enseignant_id`, `categorie_id`, `statut_publication`, `niveau_cible`, `langue`, `est_payant`
- Avec `id` : retourne le cours complet avec sections et leçons

**POST** `/cours.php`
- Crée un nouveau cours
- Body JSON requis : `enseignant_id`, `titre`

**PUT** `/cours.php`
- Met à jour un cours
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/cours.php?id={id}`
- Supprime un cours

---

### 5. Sections (`sections.php`)

Gestion des sections/chapitres d'un cours.

**GET** `/sections.php?cours_id={id}`
- Liste les sections d'un cours
- Paramètre optionnel : `id` (pour une section spécifique avec ses leçons)

**POST** `/sections.php`
- Crée une nouvelle section
- Body JSON requis : `cours_id`, `titre`

**PUT** `/sections.php`
- Met à jour une section
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/sections.php?id={id}`
- Supprime une section

---

### 6. Leçons (`lecons.php`)

Gestion des leçons/contenus d'une section.

**GET** `/lecons.php?section_id={id}`
- Liste les leçons d'une section
- Paramètre optionnel : `id` (pour une leçon spécifique)

**POST** `/lecons.php`
- Crée une nouvelle leçon
- Body JSON requis : `section_id`, `titre`, `type_contenu` (video, pdf, article, quiz, projet, lien)

**PUT** `/lecons.php`
- Met à jour une leçon
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/lecons.php?id={id}`
- Supprime une leçon

---

### 7. Validations IA (`ai_validations.php`)

Gestion des validations IA des cours.

**GET** `/ai_validations.php`
- Liste les validations
- Paramètres optionnels : `id`, `cours_id`, `statut_validation`

**POST** `/ai_validations.php`
- Crée une nouvelle validation IA
- Body JSON requis : `cours_id`

**PUT** `/ai_validations.php`
- Met à jour une validation IA
- Body JSON requis : `id` + champs à mettre à jour

---

### 8. Notifications (`notifications.php`)

Gestion des notifications utilisateurs.

**GET** `/notifications.php?user_id={id}`
- Liste les notifications d'un utilisateur
- Paramètres optionnels : `id`, `est_lu`, `type_notification`

**POST** `/notifications.php`
- Crée une nouvelle notification
- Body JSON requis : `user_id`, `titre`, `message`

**PUT** `/notifications.php`
- Met à jour une notification (marquer comme lue)
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/notifications.php?id={id}`
- Supprime une notification

---

### 9. Inscriptions (`inscriptions.php`)

Gestion des inscriptions aux cours.

**GET** `/inscriptions.php`
- Liste les inscriptions
- Paramètres optionnels : `id`, `user_id`, `cours_id`, `statut`

**POST** `/inscriptions.php`
- Crée une nouvelle inscription
- Body JSON requis : `user_id`, `cours_id`

**PUT** `/inscriptions.php`
- Met à jour une inscription
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/inscriptions.php?id={id}`
- Supprime une inscription

---

### 10. Progression (`progression.php`)

Gestion de la progression des apprenants.

**GET** `/progression.php?user_id={id}&cours_id={id}`
- Progression complète d'un cours pour un utilisateur
- Paramètres optionnels : `user_id`, `lecon_id`, `cours_id`

**POST** `/progression.php`
- Crée ou met à jour une progression
- Body JSON requis : `user_id`, `lecon_id`

**PUT** `/progression.php`
- Met à jour une progression
- Body JSON requis : `id` + champs à mettre à jour

---

### 11. Messages (`messages.php`)

Gestion de la messagerie.

**GET** `/messages.php?user_id={id}`
- Messages reçus par un utilisateur
- Paramètres optionnels : `id`, `conversation_with`, `lu`

**POST** `/messages.php`
- Envoie un nouveau message
- Body JSON requis : `expediteur_id`, `destinataire_id`, `contenu`

**PUT** `/messages.php`
- Met à jour un message (marquer comme lu)
- Body JSON requis : `id` + champs à mettre à jour

**DELETE** `/messages.php?id={id}`
- Supprime un message

---

## Format des réponses

Toutes les réponses sont au format JSON :

```json
{
    "success": true,
    "data": {...},
    "message": "Message de succès"
}
```

En cas d'erreur :

```json
{
    "success": false,
    "error": "Message d'erreur"
}
```

## Codes de statut HTTP

- `200` : Succès
- `201` : Créé avec succès
- `400` : Requête invalide
- `401` : Non autorisé
- `404` : Ressource non trouvée
- `405` : Méthode non autorisée
- `409` : Conflit (ex: ressource déjà existante)
- `500` : Erreur serveur

## Exemples d'utilisation

### Créer un utilisateur

```bash
POST /api/users.php
Content-Type: application/json

{
    "nom": "Dupont",
    "prenom": "Jean",
    "email": "jean@example.com",
    "password": "motdepasse123",
    "role": "user",
    "type_profil": "etudiant"
}
```

### Se connecter

```bash
POST /api/users.php
Content-Type: application/json

{
    "action": "login",
    "email": "jean@example.com",
    "password": "motdepasse123"
}
```

### Créer un cours

```bash
POST /api/cours.php
Content-Type: application/json

{
    "enseignant_id": 1,
    "categorie_id": 1,
    "titre": "Introduction au PHP",
    "description": "Cours d'introduction...",
    "niveau_cible": "debutant",
    "langue": "fr",
    "est_payant": 1,
    "prix": 50000.00,
    "devise": "MGA",
    "statut_publication": "en_attente_validation_ia"
}
```

### Récupérer les cours d'un enseignant

```bash
GET /api/cours.php?enseignant_id=1
```

### S'inscrire à un cours

```bash
POST /api/inscriptions.php
Content-Type: application/json

{
    "user_id": 2,
    "cours_id": 1,
    "mode_paiement": "mobile_money"
}
```

## Notes importantes

- Tous les endpoints supportent CORS
- Les mots de passe sont hashés avec `password_hash()`
- Les dates sont au format DATETIME MySQL
- Les suppressions en cascade sont gérées par la base de données
- Les validations IA mettent automatiquement à jour le statut du cours

