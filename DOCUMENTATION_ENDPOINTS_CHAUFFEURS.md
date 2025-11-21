# Documentation des Endpoints - Chauffeurs

## 📋 Table des matières
1. [Routes publiques](#routes-publiques)
2. [Routes protégées (chauffeur)](#routes-protégées-chauffeur)
3. [Authentification](#authentification)
4. [Exemples de requêtes](#exemples-de-requêtes)

---

## 🌐 Routes publiques

### 1. Liste des chauffeurs (publique)

**Endpoint** : `GET /api/chauffeurs`

**Description** : Liste publique de tous les chauffeurs avec leurs informations et leurs bus associés.

**Authentification** : ❌ Non requise

**Réponse** :
```json
{
  "success": true,
  "data": [
    {
      "id": 4,
      "nom": "Kodjo",
      "prenom": "Pierre",
      "nom_complet": "Pierre Kodjo",
      "email": "chauffeur@transport.td",
      "telephone": "+23511223344",
      "role": "chauffeur",
      "adresse": "Zone Industrielle, N'Djamena",
      "date_naissance": null,
      "genre": "M",
      "photo_profil": null,
      "bus": {
        "idBus": 1,
        "immatriculation": "AB-123-CD",
        "capacite": 50,
        "statut": "disponible",
        "type_bus": "urbain",
        "marque": null,
        "modele": null
      },
      "a_bus": true
    }
  ],
  "total": 7
}
```

---

## 🔐 Routes protégées (chauffeur)

**Authentification requise** : ✅ Oui (Bearer Token)  
**Rôle requis** : `chauffeur`

Toutes les routes suivantes nécessitent l'authentification avec le token dans le header :
```
Authorization: Bearer {token}
Accept: application/json
```

---

### 1. Mon bus

**Endpoint** : `GET /api/chauffeur/bus`

**Description** : Récupère le bus assigné au chauffeur connecté.

**Exemple** :
```bash
GET /api/chauffeur/bus
Authorization: Bearer {token}
```

**Réponse** :
```json
{
  "success": true,
  "data": {
    "idBus": 1,
    "immatriculation": "AB-123-CD",
    "capacite": 50,
    "idChauffeur": 4,
    "idCompagnie": 5,
    "statut": "disponible",
    "type_bus": "urbain",
    "marque": "Mercedes",
    "modele": "Sprinter",
    "annee_fabrication": 2020,
    "couleur": "Bleu",
    "compagnie": {
      "idCompagnie": 5,
      "nom": "Express Voyages"
    },
    "chauffeur": {
      "id": 4,
      "nom": "Kodjo",
      "prenom": "Pierre",
      "email": "chauffeur@transport.td",
      "role": "chauffeur"
    }
  }
}
```

**Réponse en cas d'absence de bus** :
```json
{
  "success": false,
  "message": "Aucun bus assigné à ce chauffeur.",
  "data": null
}
```

---

### 2. Mes trajets

**Endpoint** : `GET /api/chauffeur/trajets`

**Description** : Récupère tous les trajets assignés au chauffeur connecté (via son bus).

**Paramètres de requête** (optionnels) :
- `statut` : Filtrer par statut (`actif`, `termine`, `annule`)
- `date` : Filtrer par date (format: `YYYY-MM-DD`)

**Exemple** :
```bash
GET /api/chauffeur/trajets?statut=actif&date=2025-02-05
Authorization: Bearer {token}
```

**Réponse** :
```json
[
  {
    "idTrajet": 123,
    "villeDepart": "Yaoundé",
    "villeArrivee": "Douala",
    "dateDepart": "2025-02-05",
    "heureDepart": "09:00:00",
    "prix": 5000,
    "statut": "actif",
    "type_trajet": "interurbain",
    "duree_estimee": 240,
    "distance_km": 250,
    "bus": {
      "idBus": 1,
      "immatriculation": "AB-123-CD",
      "capacite": 50,
      "statut": "disponible"
    },
    "compagnie": {
      "idCompagnie": 5,
      "nom": "Express Voyages"
    },
    "agent": {
      "idAgent": 6,
      "nom": "Agent",
      "prenom": "Test"
    }
  }
]
```

---

### 3. Mes notifications

**Endpoint** : `GET /api/chauffeur/notifications`

**Description** : Récupère les notifications destinées au chauffeur connecté.

**Paramètres de requête** (optionnels) :
- `lu` : Filtrer par statut de lecture (`true` ou `false`)
- `type` : Filtrer par type de notification

**Exemple** :
```bash
GET /api/chauffeur/notifications?lu=false
Authorization: Bearer {token}
```

**Réponse** :
```json
[
  {
    "id": 1,
    "titre": "Nouveau trajet assigné",
    "message": "Vous avez un nouveau trajet pour demain à 09:00",
    "type": "info",
    "cible": "chauffeur",
    "lu": false,
    "created_at": "2025-02-04T10:00:00.000000Z"
  }
]
```

---

### 4. Créer un incident

**Endpoint** : `POST /api/chauffeur/incidents`

**Description** : Permet au chauffeur de signaler un incident lors d'un trajet.

**Body** :
```json
{
  "idTrajet": 123,
  "description": "Retard de 30 minutes due à un accident sur la route",
  "type": "retard",
  "statut": "ouvert"
}
```

**Types d'incidents possibles** :
- `retard` : Retard dans le trajet
- `accident` : Accident de la route
- `panne` : Panne mécanique
- `autre` : Autre type d'incident

**Statuts possibles** :
- `ouvert` : Incident ouvert (par défaut)
- `en_cours` : En cours de traitement
- `resolu` : Résolu
- `ferme` : Fermé

**Exemple** :
```bash
POST /api/chauffeur/incidents
Authorization: Bearer {token}
Content-Type: application/json

{
  "idTrajet": 123,
  "description": "Retard de 30 minutes",
  "type": "retard",
  "statut": "ouvert"
}
```

**Réponse** :
```json
{
  "id": 1,
  "idTrajet": 123,
  "idUtilisateur": 4,
  "description": "Retard de 30 minutes",
  "type": "retard",
  "statut": "ouvert",
  "created_at": "2025-02-05T09:30:00.000000Z"
}
```

---

### 5. Mettre à jour le statut d'un trajet

**Endpoint** : `PUT /api/chauffeur/trajets/{id}/statut`

**Description** : Permet au chauffeur de mettre à jour le statut de son trajet.

**Statuts possibles** :
- `en_attente` : Trajet en attente
- `en_cours` : Trajet en cours
- `termine` : Trajet terminé
- `annule` : Trajet annulé

**Exemple** :
```bash
PUT /api/chauffeur/trajets/123/statut
Authorization: Bearer {token}
Content-Type: application/json

{
  "statut": "en_cours"
}
```

**Réponse** :
```json
{
  "idTrajet": 123,
  "statut": "en_cours",
  "message": "Statut du trajet mis à jour avec succès"
}
```

---

### 6. Enregistrer la position du bus

**Endpoint** : `POST /api/bus/{bus}/position`

**Description** : Enregistre la position actuelle du bus (GPS).

**Body** :
```json
{
  "latitude": 3.8480,
  "longitude": 11.5021,
  "vitesse": 60,
  "direction": 180
}
```

**Paramètres** :
- `latitude` (requis) : Latitude GPS
- `longitude` (requis) : Longitude GPS
- `vitesse` (optionnel) : Vitesse en km/h
- `direction` (optionnel) : Direction en degrés (0-360)

**Exemple** :
```bash
POST /api/bus/1/position
Authorization: Bearer {token}
Content-Type: application/json

{
  "latitude": 3.8480,
  "longitude": 11.5021,
  "vitesse": 60,
  "direction": 180
}
```

**Réponse** :
```json
{
  "id": 1,
  "idBus": 1,
  "latitude": 3.8480,
  "longitude": 11.5021,
  "vitesse": 60,
  "direction": 180,
  "timestamp": "2025-02-05T10:00:00.000000Z"
}
```

---

### 7. Obtenir la position actuelle du bus

**Endpoint** : `GET /api/bus/{bus}/position`

**Description** : Récupère la dernière position enregistrée du bus.

**Exemple** :
```bash
GET /api/bus/1/position
Authorization: Bearer {token}
```

**Réponse** :
```json
{
  "id": 1,
  "idBus": 1,
  "latitude": 3.8480,
  "longitude": 11.5021,
  "vitesse": 60,
  "direction": 180,
  "timestamp": "2025-02-05T10:00:00.000000Z"
}
```

---

### 8. Historique des positions du bus

**Endpoint** : `GET /api/bus/{bus}/positions`

**Description** : Récupère l'historique des positions du bus.

**Paramètres de requête** (optionnels) :
- `date` : Filtrer par date (format: `YYYY-MM-DD`)
- `limit` : Nombre de résultats à retourner (défaut: 50)

**Exemple** :
```bash
GET /api/bus/1/positions?date=2025-02-05&limit=100
Authorization: Bearer {token}
```

**Réponse** :
```json
[
  {
    "id": 1,
    "idBus": 1,
    "latitude": 3.8480,
    "longitude": 11.5021,
    "vitesse": 60,
    "direction": 180,
    "timestamp": "2025-02-05T10:00:00.000000Z"
  },
  {
    "id": 2,
    "idBus": 1,
    "latitude": 3.8500,
    "longitude": 11.5040,
    "vitesse": 65,
    "direction": 180,
    "timestamp": "2025-02-05T10:05:00.000000Z"
  }
]
```

---

## 🔑 Authentification

### Connexion

**Endpoint** : `POST /api/login`

**Body** :
```json
{
  "email": "chauffeur@transport.td",
  "password": "password"
}
```

**Réponse** :
```json
{
  "user": {
    "id": 4,
    "nom": "Kodjo",
    "prenom": "Pierre",
    "email": "chauffeur@transport.td",
    "role": "chauffeur",
    ...
  },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

Utilisez le `token` dans le header `Authorization: Bearer {token}` pour toutes les requêtes suivantes.

---

## 📝 Exemples de workflow

### Workflow complet : Connexion → Voir mes trajets → Mettre à jour le statut

#### 1. Se connecter
```bash
POST /api/login
{
  "email": "chauffeur@transport.td",
  "password": "password"
}
```
→ Récupérer le `token`

#### 2. Voir mon bus
```bash
GET /api/chauffeur/bus
Authorization: Bearer {token}
```

#### 3. Voir mes trajets
```bash
GET /api/chauffeur/trajets?statut=actif
Authorization: Bearer {token}
```

#### 4. Mettre à jour le statut d'un trajet
```bash
PUT /api/chauffeur/trajets/123/statut
Authorization: Bearer {token}
{
  "statut": "en_cours"
}
```

#### 5. Enregistrer la position pendant le trajet
```bash
POST /api/bus/1/position
Authorization: Bearer {token}
{
  "latitude": 3.8480,
  "longitude": 11.5021,
  "vitesse": 60
}
```

#### 6. Signaler un incident si nécessaire
```bash
POST /api/chauffeur/incidents
Authorization: Bearer {token}
{
  "idTrajet": 123,
  "description": "Retard de 15 minutes",
  "type": "retard",
  "statut": "ouvert"
}
```

#### 7. Marquer le trajet comme terminé
```bash
PUT /api/chauffeur/trajets/123/statut
Authorization: Bearer {token}
{
  "statut": "termine"
}
```

---

## ⚠️ Notes importantes

1. **Authentification** : Tous les endpoints (sauf `/api/chauffeurs`) nécessitent un token valide
2. **Rôle** : L'utilisateur doit avoir le rôle `chauffeur` dans la table `users`
3. **Bus assigné** : Le chauffeur doit avoir un bus assigné pour avoir des trajets
4. **Trajets** : Les trajets sont récupérés via la relation avec le bus du chauffeur
5. **Permissions** : Les chauffeurs ne peuvent modifier que leurs propres trajets

---

## 🔍 Vérifier les données

### Voir les chauffeurs disponibles (publique)
```bash
GET /api/chauffeurs
```

### Voir mon profil (authentifié)
```bash
GET /api/profile
Authorization: Bearer {token}
```

---

**Date de création** : 2025-02-05  
**Version API** : 1.0

