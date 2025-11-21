# Guide de Test - Agent

## 📋 Informations de connexion

### Utilisateur Agent (pour l'authentification API)

**Email** : `agent.user@example.com`  
**Mot de passe** : `password`  
**Rôle** : `agent`  
**ID User** : 13

### Agent (entité métier)

**ID Agent** : 2  
**Nom** : Test Agent Test  
**Email Agent** : `agent@test.com`

### Compagnie associée

**ID Compagnie** : 1  
**Nom** : sahel

---

## 🔐 Authentification

### 1. Se connecter en tant qu'agent

```bash
POST http://127.0.0.1:8000/api/login
Content-Type: application/json

{
  "email": "agent.user@example.com",
  "password": "password"
}
```

**Réponse** :
```json
{
  "user": {
    "id": 13,
    "nom": "Agent",
    "prenom": "Test",
    "email": "agent.user@example.com",
    "role": "agent",
    ...
  },
  "token": "1|xxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxxx"
}
```

**Important** : Conservez le `token` pour les requêtes suivantes.

---

## 🚀 Endpoints disponibles pour les agents

Toutes les routes suivantes nécessitent l'authentification avec le token.

### Headers requis
```
Authorization: Bearer {token}
Accept: application/json
```

---

### 1. Gestion des trajets

#### Créer un trajet
**Note** : Pour les agents, `idAgent` et `idCompagnie` sont automatiquement assignés. Vous n'avez pas besoin de les fournir.

```bash
POST /api/trajets
Authorization: Bearer {token}

{
  "villeDepart": "Yaoundé",
  "villeArrivee": "Douala",
  "dateDepart": "2025-02-01",
  "heureDepart": "08:00",
  "prix": 5000,
  "type_trajet": "interurbain",
  "duree_estimee": 240,
  "distance_km": 250,
  "idBus": 1
}
```

**Réponse en cas de succès** :
```json
{
  "idTrajet": 123,
  "villeDepart": "Yaoundé",
  "villeArrivee": "Douala",
  "idAgent": 6,
  "idCompagnie": 8,
  ...
}
```

#### Lister les trajets
```bash
GET /api/trajets
Authorization: Bearer {token}
```

#### Modifier un trajet
```bash
PUT /api/trajets/{id}
Authorization: Bearer {token}

{
  "prix": 5500,
  "statut": "actif"
}
```

#### Supprimer un trajet
```bash
DELETE /api/trajets/{id}
Authorization: Bearer {token}
```

---

### 2. Gestion des arrêts

#### Lister les arrêts
```bash
GET /api/arrets
Authorization: Bearer {token}
```

#### Créer un arrêt
```bash
POST /api/arrets
Authorization: Bearer {token}

{
  "trajet_id": 1,
  "nom": "Nkongsamba",
  "ordre": 1,
  "horaire": "10:30:00"
}
```

#### Modifier un arrêt
```bash
PUT /api/arrets/{id}
Authorization: Bearer {token}
```

#### Supprimer un arrêt
```bash
DELETE /api/arrets/{id}
Authorization: Bearer {token}
```

---

### 3. Gestion des incidents

#### Lister les incidents
```bash
GET /api/incidents
Authorization: Bearer {token}
```

#### Créer un incident
```bash
POST /api/incidents
Authorization: Bearer {token}

{
  "idTrajet": 1,
  "description": "Retard de 30 minutes",
  "type": "retard",
  "statut": "ouvert"
}
```

#### Voir les incidents ouverts
```bash
GET /api/incidents/ouverts
Authorization: Bearer {token}
```

#### Filtrer les incidents
```bash
GET /api/incidents/filtrer?type=retard&statut=ouvert
Authorization: Bearer {token}
```

#### Modifier un incident
```bash
PUT /api/incidents/{id}
Authorization: Bearer {token}

{
  "statut": "resolu",
  "description": "Problème résolu"
}
```

---

### 4. Gestion des notifications

#### Lister les notifications
```bash
GET /api/notifications
Authorization: Bearer {token}
```

#### Créer une notification
```bash
POST /api/notifications
Authorization: Bearer {token}

{
  "titre": "Nouveau trajet",
  "message": "Un nouveau trajet a été créé",
  "type": "info",
  "cible": "voyageur"
}
```

---

### 5. Gestion des bus (véhicules)

#### Lister les bus de votre compagnie
```bash
GET /api/vehicules
Authorization: Bearer {token}
```

**Note** : Les agents ne voient que les bus de leur compagnie.

#### Créer un bus
**Note** : Pour les agents, `idCompagnie` est automatiquement assigné.

```bash
POST /api/vehicules
Authorization: Bearer {token}

{
  "immatriculation": "ABC-123-XY",
  "capacite": 50,
  "type_bus": "interurbain",
  "marque": "Mercedes",
  "modele": "Tourismo",
  "statut": "disponible"
}
```

#### Voir un bus
```bash
GET /api/vehicules/{id}
Authorization: Bearer {token}
```

#### Modifier un bus
```bash
PUT /api/vehicules/{id}
Authorization: Bearer {token}

{
  "statut": "en_service",
  "capacite": 55
}
```

#### Supprimer un bus
```bash
DELETE /api/vehicules/{id}
Authorization: Bearer {token}
```

**Note** : Les agents ne peuvent modifier/supprimer que les bus de leur compagnie.

---

### 6. Gestion des bagages

#### Lister les bagages
```bash
GET /api/bagages
Authorization: Bearer {token}
```

#### Voir les bagages d'une réservation
```bash
GET /api/bagages/reservation/{idReservation}
Authorization: Bearer {token}
```

#### Changer le statut d'un bagage
```bash
PUT /api/bagages/{id}/statut
Authorization: Bearer {token}

{
  "statut": "embarque"
}
```

---

## 📝 Exemple complet de workflow

### Étape 1 : Se connecter
```bash
POST /api/login
{
  "email": "agent.user@example.com",
  "password": "password"
}
```
→ Récupérer le `token`

### Étape 2 : Créer un trajet
```bash
POST /api/trajets
Authorization: Bearer {token}
{
  "villeDepart": "Yaoundé",
  "villeArrivee": "Douala",
  "dateDepart": "2025-02-05",
  "heureDepart": "09:00",
  "prix": 5000,
  "type_trajet": "interurbain",
  "duree_estimee": 240,
  "distance_km": 250,
  "idBus": 1
}
```

**Note** : `idAgent` et `idCompagnie` sont automatiquement assignés à partir de votre compte agent.

### Étape 3 : Ajouter des arrêts
```bash
POST /api/arrets
Authorization: Bearer {token}
{
  "trajet_id": {idTrajet},
  "nom": "Nkongsamba",
  "ordre": 1,
  "horaire": "10:30:00"
}
```

### Étape 4 : Créer un incident si nécessaire
```bash
POST /api/incidents
Authorization: Bearer {token}
{
  "idTrajet": {idTrajet},
  "description": "Retard de 15 minutes",
  "type": "retard",
  "statut": "ouvert"
}
```

---

## ⚠️ Notes importantes

1. **Authentification** : Tous les endpoints nécessitent le token dans le header `Authorization: Bearer {token}`

2. **Rôle** : L'utilisateur doit avoir le rôle `agent` dans la table `users`

3. **Agent vs User** :
   - `User` avec rôle `agent` = pour l'authentification API
   - `Agent` = entité métier avec `idAgent` pour créer des trajets

4. **ID Agent et ID Compagnie** : Pour les agents, ces champs sont **automatiquement assignés** lors de la création de trajets ou de bus. Vous n'avez pas besoin de les fournir dans la requête.

5. **Compagnie assignée** : L'agent créé a une compagnie assignée : **Express Voyages Agent** (ID: 8)

6. **ID Bus** : Pour créer un trajet, vous devez utiliser un `idBus` existant. Vérifiez les bus disponibles via :
   ```bash
   GET /api/vehicules
   Authorization: Bearer {token}
   ```

---

## 🔍 Vérifier les données disponibles

### Voir les bus disponibles (filtrés par votre compagnie)
```bash
GET /api/vehicules
Authorization: Bearer {token}
```

**Note** : En tant qu'agent, vous ne voyez que les bus de votre compagnie.

### Voir les compagnies
```bash
GET /api/compagnies
```

### Voir les agents
```bash
GET /api/agents
Authorization: Bearer {token}
```

---

## 🐛 Dépannage

### Erreur 403 "Accès refusé"
- Vérifiez que le token est valide
- Vérifiez que l'utilisateur a bien le rôle `agent`

### Erreur 404 "Agent non trouvé"
- Vérifiez que l'`idAgent` existe dans la table `agents`
- Utilisez l'ID : **2**

### Erreur de validation
- Vérifiez que tous les champs requis sont présents
- Vérifiez les types de données (dates, nombres, etc.)

---

**Date de création** : 2025-01-28

