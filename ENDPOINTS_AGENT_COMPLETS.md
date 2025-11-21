# 📋 Endpoints API pour les Agents

## 🔐 Authentification

### Connexion
```bash
POST http://127.0.0.1:8000/api/login
Content-Type: application/json

{
  "email": "agent@sahel.td",
  "password": "password123"
}
```

**Réponse** :
```json
{
  "token": "1|xxxxxxxxxxxxxxxxxxxxx",
  "user": {
    "id": 7,
    "nom": "Agent",
    "prenom": "Test",
    "email": "agent@sahel.td",
    "role": "agent"
  }
}
```

---

## 🚌 Gestion des Bus

### 1. Lister les bus de ma compagnie
```bash
GET http://127.0.0.1:8000/api/bus
Authorization: Bearer {TOKEN}
Accept: application/json
```

**Réponse** :
```json
{
  "success": true,
  "data": [
    {
      "idBus": 1,
      "immatriculation": "TD-123-AB",
      "capacite": 50,
      "statut": "disponible",
      "type_bus": "standard",
      "marque": "Mercedes",
      "modele": "Sprinter",
      "idCompagnie": 1,
      "compagnie": {
        "idCompagnie": 1,
        "nom": "Transport Sahel"
      },
      "chauffeur": {
        "id": 5,
        "nom": "Kodjo",
        "prenom": "Pierre"
      }
    }
  ],
  "total": 36,
  "message": "Bus de la compagnie 1"
}
```

### 2. Voir un bus spécifique
```bash
GET http://127.0.0.1:8000/api/bus/{id}
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 3. Créer un nouveau bus
```bash
POST http://127.0.0.1:8000/api/bus
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "immatriculation": "TD-456-CD",
  "capacite": 50,
  "type_bus": "standard",
  "marque": "Mercedes",
  "modele": "Sprinter",
  "statut": "disponible"
}
```

### 4. Modifier un bus
```bash
PUT http://127.0.0.1:8000/api/bus/{id}
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "statut": "en_maintenance"
}
```

### 5. Supprimer un bus
```bash
DELETE http://127.0.0.1:8000/api/bus/{id}
Authorization: Bearer {TOKEN}
```

---

## 👨‍✈️ Gestion des Chauffeurs

### 1. Lister les chauffeurs de ma compagnie
```bash
GET http://127.0.0.1:8000/api/chauffeurs
Authorization: Bearer {TOKEN}
Accept: application/json
```

**Réponse** :
```json
{
  "success": true,
  "data": [
    {
      "id": 5,
      "nom": "Kodjo",
      "prenom": "Pierre",
      "nom_complet": "Kodjo Pierre",
      "email": "chauffeur@transport.td",
      "telephone": "+235 66 12 34 56",
      "role": "chauffeur",
      "bus": {
        "idBus": 1,
        "immatriculation": "TD-123-AB",
        "capacite": 50,
        "statut": "disponible",
        "type_bus": "standard",
        "marque": "Mercedes",
        "modele": "Sprinter",
        "idCompagnie": 1
      },
      "a_bus": true
    }
  ],
  "total": 8,
  "message": "Chauffeurs de la compagnie 1"
}
```

---

## 🛣️ Gestion des Trajets

### 1. Lister les trajets de ma compagnie
```bash
GET http://127.0.0.1:8000/api/trajets
Authorization: Bearer {TOKEN}
Accept: application/json
```

**Réponse** :
```json
{
  "success": true,
  "data": [
    {
      "idTrajet": 163,
      "lieuDepart": "N'Djamena",
      "lieuArrivee": "Moundou",
      "dateDepart": "2025-01-15 08:00:00",
      "dateArrivee": "2025-01-15 14:00:00",
      "prix": 15000,
      "placesDisponibles": 45,
      "statut": "planifie",
      "idCompagnie": 1,
      "idBus": 1,
      "bus": {
        "idBus": 1,
        "immatriculation": "TD-123-AB"
      }
    }
  ],
  "total": 344
}
```

### 2. Voir un trajet spécifique
```bash
GET http://127.0.0.1:8000/api/trajets/{id}
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 3. Créer un nouveau trajet
```bash
POST http://127.0.0.1:8000/api/trajets
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "lieuDepart": "N'Djamena",
  "lieuArrivee": "Moundou",
  "dateDepart": "2025-01-20 08:00:00",
  "dateArrivee": "2025-01-20 14:00:00",
  "prix": 15000,
  "placesDisponibles": 50,
  "idBus": 1
}
```

### 4. Modifier un trajet
```bash
PUT http://127.0.0.1:8000/api/trajets/{id}
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "statut": "en_cours"
}
```

### 5. Supprimer un trajet
```bash
DELETE http://127.0.0.1:8000/api/trajets/{id}
Authorization: Bearer {TOKEN}
```

---

## 🎫 Gestion des Réservations

### 1. Lister toutes mes réservations (sans trajet_id)
```bash
GET http://127.0.0.1:8000/api/reservations
Authorization: Bearer {TOKEN}
Accept: application/json
```

**Réponse** : Retourne les réservations de l'utilisateur connecté

### 2. Lister les réservations d'un trajet spécifique ✨ NOUVEAU
```bash
GET http://127.0.0.1:8000/api/reservations?trajet_id=163
Authorization: Bearer {TOKEN}
Accept: application/json
```

**Réponse** :
```json
{
  "current_page": 1,
  "data": [
    {
      "idReservation": 1,
      "idVoyageur": 3,
      "idTrajet": 163,
      "idAgent": 2,
      "dateReservation": "2025-01-10 10:30:00",
      "nombrePlaces": 2,
      "statut": "confirmee",
      "code": "RES-2025-001",
      "trajet": {
        "idTrajet": 163,
        "lieuDepart": "N'Djamena",
        "lieuArrivee": "Moundou",
        "dateDepart": "2025-01-15 08:00:00",
        "prix": 15000
      },
      "voyageur": {
        "id": 3,
        "nom": "Doe",
        "prenom": "John",
        "email": "voyageur@transport.td"
      },
      "agent": {
        "idAgent": 2,
        "nom": "Agent",
        "prenom": "Test"
      }
    }
  ],
  "per_page": 15,
  "total": 1,
  "last_page": 1
}
```

### 3. Voir une réservation spécifique
```bash
GET http://127.0.0.1:8000/api/reservations/{id}
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 4. Créer une réservation
```bash
POST http://127.0.0.1:8000/api/reservations
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "idTrajet": 163,
  "nombrePlaces": 2
}
```

### 5. Valider une réservation
```bash
POST http://127.0.0.1:8000/api/reservations/{id}/valider
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 6. Annuler une réservation
```bash
POST http://127.0.0.1:8000/api/reservations/{id}/annuler
Authorization: Bearer {TOKEN}
Accept: application/json
```

---

## 💰 Gestion des Paiements

### 1. Lister les paiements
```bash
GET http://127.0.0.1:8000/api/paiements
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 2. Voir un paiement spécifique
```bash
GET http://127.0.0.1:8000/api/paiements/{id}
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 3. Créer un paiement
```bash
POST http://127.0.0.1:8000/api/paiements
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "idReservation": 1,
  "montant": 30000,
  "methodePaiement": "mobile_money"
}
```

---

## 🚨 Gestion des Incidents

### 1. Lister les incidents
```bash
GET http://127.0.0.1:8000/api/incidents
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 2. Créer un incident
```bash
POST http://127.0.0.1:8000/api/incidents
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "type": "panne",
  "description": "Problème moteur",
  "idBus": 1,
  "gravite": "moyenne"
}
```

### 3. Mettre à jour un incident
```bash
PUT http://127.0.0.1:8000/api/incidents/{id}
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "statut": "resolu"
}
```

---

## 🔔 Gestion des Notifications

### 1. Lister mes notifications
```bash
GET http://127.0.0.1:8000/api/notifications
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 2. Marquer une notification comme lue
```bash
PUT http://127.0.0.1:8000/api/notifications/{id}/lire
Authorization: Bearer {TOKEN}
Accept: application/json
```

---

## 📊 Statistiques

### 1. Statistiques générales
```bash
GET http://127.0.0.1:8000/api/statistiques
Authorization: Bearer {TOKEN}
Accept: application/json
```

---

## 👤 Profil Utilisateur

### 1. Voir mon profil
```bash
GET http://127.0.0.1:8000/api/profile
Authorization: Bearer {TOKEN}
Accept: application/json
```

### 2. Mettre à jour mon profil
```bash
PUT http://127.0.0.1:8000/api/profile
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "telephone": "+235 66 12 34 56",
  "adresse": "N'Djamena, Tchad"
}
```

---

## 📍 Informations Publiques (sans authentification)

### 1. Lister les zones
```bash
GET http://127.0.0.1:8000/api/zones
Accept: application/json
```

### 2. Lister les tarifs
```bash
GET http://127.0.0.1:8000/api/tarifs
Accept: application/json
```

### 3. Calculer un prix
```bash
POST http://127.0.0.1:8000/api/tarifs/calculer-prix
Content-Type: application/json

{
  "zoneDepart": 1,
  "zoneArrivee": 2,
  "nombrePlaces": 2
}
```

---

## 🔒 Sécurité et Restrictions

### ✅ Ce que l'agent PEUT faire :
- Voir les **bus de sa compagnie uniquement**
- Voir les **chauffeurs de sa compagnie uniquement**
- Voir les **trajets de sa compagnie uniquement**
- Voir les **réservations des trajets de sa compagnie uniquement**
- Créer/modifier/supprimer des ressources de sa compagnie

### ❌ Ce que l'agent NE PEUT PAS faire :
- Accéder aux ressources d'autres compagnies (retourne 403)
- Voir les réservations de trajets d'autres compagnies
- Modifier des ressources qui ne lui appartiennent pas

---

## 📝 Notes Importantes

1. **Token d'authentification** : Toutes les requêtes (sauf login et endpoints publics) nécessitent un token Bearer
2. **Filtrage automatique** : Les ressources sont automatiquement filtrées par compagnie pour les agents
3. **Messages informatifs** : Les réponses incluent des messages pour indiquer la compagnie concernée
4. **Pagination** : La plupart des listes sont paginées (15 éléments par page par défaut)

---

## 🧪 Exemple de Session Complète

```bash
# 1. Se connecter
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"agent@sahel.td","password":"password123"}' \
  | jq -r '.token')

# 2. Lister mes bus
curl -X GET "http://127.0.0.1:8000/api/bus" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# 3. Lister mes chauffeurs
curl -X GET "http://127.0.0.1:8000/api/chauffeurs" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# 4. Lister mes trajets
curl -X GET "http://127.0.0.1:8000/api/trajets" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"

# 5. Voir les réservations d'un trajet
curl -X GET "http://127.0.0.1:8000/api/reservations?trajet_id=163" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

---

## 📞 Support

Pour toute question ou problème, consultez la documentation complète dans :
- `CORRECTION_COMPLETE_AGENTS.md`
- `CREDENTIALS_UTILISATEURS.md`
