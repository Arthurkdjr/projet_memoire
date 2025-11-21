# 📋 Endpoints API pour les Agents

## 🔐 Authentification

Tous les endpoints nécessitent une authentification via token Bearer (Sanctum).

**Base URL:** `/api`

---

## 🚌 GESTION DES TRAJETS

### Créer un trajet
- **Méthode:** `POST`
- **Route:** `/trajets`
- **Rôle:** `admin,agent`
- **Description:** Créer un nouveau trajet (l'agent est automatiquement assigné)
- **Body:**
```json
{
  "villeDepart": "Douala",
  "villeArrivee": "Yaoundé",
  "dateDepart": "2025-11-20",
  "heureDepart": "08:00:00",
  "idBus": 1,
  "prix": 5000,
  "type_trajet": "interurbain",
  "duree_estimee": 240,
  "distance_km": 250
}
```

### Modifier un trajet
- **Méthode:** `PUT`
- **Route:** `/trajets/{id}`
- **Rôle:** `admin,agent`
- **Description:** Modifier un trajet de sa compagnie

### Supprimer un trajet
- **Méthode:** `DELETE`
- **Route:** `/trajets/{id}`
- **Rôle:** `admin,agent`
- **Description:** Supprimer un trajet de sa compagnie

### Lister les trajets
- **Méthode:** `GET`
- **Route:** `/trajets`
- **Rôle:** Public (mais filtré par compagnie pour les agents)
- **Query params:** `?per_page=15&page=1`
- **Description:** Liste les trajets (filtrés par compagnie pour les agents)

### Voir un trajet
- **Méthode:** `GET`
- **Route:** `/trajets/{id}`
- **Rôle:** Public
- **Description:** Voir les détails d'un trajet

---

## 🚍 GESTION DES VÉHICULES (BUS)

### Lister les bus
- **Méthode:** `GET`
- **Route:** `/vehicules`
- **Rôle:** `admin,agent`
- **Description:** Liste les bus de sa compagnie
- **Query params:** `?per_page=15&page=1`

### Voir un bus
- **Méthode:** `GET`
- **Route:** `/vehicules/{id}`
- **Rôle:** `admin,agent`
- **Description:** Voir les détails d'un bus de sa compagnie

### Créer un bus
- **Méthode:** `POST`
- **Route:** `/vehicules`
- **Rôle:** `admin,agent`
- **Description:** Créer un nouveau bus pour sa compagnie
- **Body:**
```json
{
  "immatriculation": "ABC-123",
  "marque": "Mercedes",
  "modele": "Sprinter",
  "capacite": 30,
  "idCompagnie": 1,
  "idChauffeur": 5
}
```

### Modifier un bus
- **Méthode:** `PUT`
- **Route:** `/vehicules/{id}`
- **Rôle:** `admin,agent`
- **Description:** Modifier un bus de sa compagnie

### Supprimer un bus
- **Méthode:** `DELETE`
- **Route:** `/vehicules/{id}`
- **Rôle:** `admin,agent`
- **Description:** Supprimer un bus de sa compagnie

---

## 🚨 GESTION DES INCIDENTS

### Lister les incidents
- **Méthode:** `GET`
- **Route:** `/incidents`
- **Rôle:** `admin,agent`
- **Description:** Liste les incidents des trajets de sa compagnie
- **Query params:** `?idTrajet=1` (optionnel)

### Voir les incidents ouverts
- **Méthode:** `GET`
- **Route:** `/incidents/ouverts`
- **Rôle:** `admin,agent`
- **Description:** Liste uniquement les incidents ouverts de sa compagnie

### Filtrer les incidents
- **Méthode:** `GET`
- **Route:** `/incidents/filtrer`
- **Rôle:** `admin,agent`
- **Description:** Filtrer les incidents par critères
- **Query params:** 
  - `?statut=ouvert`
  - `?type=accident`
  - `?idTrajet=1`
  - `?idBus=1`
  - `?idAgent=1`

### Voir un incident
- **Méthode:** `GET`
- **Route:** `/incidents/{id}`
- **Rôle:** `admin,agent`
- **Description:** Voir les détails d'un incident de sa compagnie

### Créer un incident
- **Méthode:** `POST`
- **Route:** `/incidents`
- **Rôle:** `admin,agent`
- **Description:** Créer un nouvel incident (l'agent est automatiquement assigné)
- **Body:**
```json
{
  "idTrajet": 1,
  "description": "Retard de 30 minutes",
  "type": "retard",
  "idBus": 1
}
```

### Modifier un incident
- **Méthode:** `PUT`
- **Route:** `/incidents/{id}`
- **Rôle:** `admin,agent`
- **Description:** Modifier un incident de sa compagnie
- **Body:**
```json
{
  "description": "Retard résolu",
  "statut": "ferme",
  "type": "retard"
}
```

### Supprimer un incident
- **Méthode:** `DELETE`
- **Route:** `/incidents/{id}`
- **Rôle:** `admin,agent`
- **Description:** Supprimer un incident de sa compagnie

---

## 🎫 GESTION DES RÉSERVATIONS

### Valider une réservation
- **Méthode:** `PUT`
- **Route:** `/reservations/{id}/valider`
- **Rôle:** `admin,agent`
- **Description:** Valider une réservation d'un trajet de sa compagnie
- **Response:**
```json
{
  "message": "Réservation validée avec succès",
  "reservation": {
    "idReservation": 1,
    "statut": "confirmee",
    "idAgent": 1,
    ...
  }
}
```

### Annuler une réservation
- **Méthode:** `PUT`
- **Route:** `/reservations/{id}/annuler`
- **Rôle:** `admin,agent` (aussi accessible aux voyageurs pour leurs propres réservations)
- **Description:** Annuler une réservation d'un trajet de sa compagnie
- **Response:**
```json
{
  "message": "Réservation annulée avec succès",
  "reservation": {
    "idReservation": 1,
    "statut": "annulee",
    "idAgent": 1,
    ...
  }
}
```

### Lister les réservations
- **Méthode:** `GET`
- **Route:** `/reservations`
- **Rôle:** Tous les utilisateurs authentifiés
- **Description:** Liste les réservations (pour les agents, filtrées par compagnie)

### Voir une réservation
- **Méthode:** `GET`
- **Route:** `/reservations/{id}`
- **Rôle:** Tous les utilisateurs authentifiés
- **Description:** Voir les détails d'une réservation

---

## 💰 GESTION DES PAIEMENTS

### Valider un paiement
- **Méthode:** `PUT`
- **Route:** `/paiements/{id}/valider`
- **Rôle:** `admin,agent`
- **Description:** Valider un paiement d'une réservation de sa compagnie
- **Response:**
```json
{
  "message": "Paiement validé avec succès",
  "paiement": {
    "idPaiement": 1,
    "statut": "confirme",
    "idAgent": 1,
    ...
  }
}
```

### Annuler un paiement
- **Méthode:** `PUT`
- **Route:** `/paiements/{id}/annuler`
- **Rôle:** `admin,agent`
- **Description:** Annuler un paiement d'une réservation de sa compagnie
- **Response:**
```json
{
  "message": "Paiement annulé avec succès",
  "paiement": {
    "idPaiement": 1,
    "statut": "echoue",
    "idAgent": 1,
    ...
  }
}
```

### Lister les paiements
- **Méthode:** `GET`
- **Route:** `/paiements`
- **Rôle:** `admin` (les agents voient les paiements via les réservations)
- **Description:** Liste tous les paiements

### Voir un paiement
- **Méthode:** `GET`
- **Route:** `/paiements/{id}`
- **Rôle:** `admin`
- **Description:** Voir les détails d'un paiement

---

## 🛑 GESTION DES ARRÊTS

### Lister les arrêts
- **Méthode:** `GET`
- **Route:** `/arrets`
- **Rôle:** `admin,agent`
- **Description:** Liste les arrêts des trajets de sa compagnie

### Voir un arrêt
- **Méthode:** `GET`
- **Route:** `/arrets/{id}`
- **Rôle:** `admin,agent`
- **Description:** Voir les détails d'un arrêt

### Créer un arrêt
- **Méthode:** `POST`
- **Route:** `/arrets`
- **Rôle:** `admin,agent`
- **Description:** Créer un nouvel arrêt pour un trajet de sa compagnie
- **Body:**
```json
{
  "trajet_id": 1,
  "nom": "Arrêt Central",
  "latitude": 4.0511,
  "longitude": 9.7679,
  "ordre": 1,
  "heure_estimee": "09:00:00"
}
```

### Modifier un arrêt
- **Méthode:** `PUT`
- **Route:** `/arrets/{id}`
- **Rôle:** `admin,agent`
- **Description:** Modifier un arrêt d'un trajet de sa compagnie

### Supprimer un arrêt
- **Méthode:** `DELETE`
- **Route:** `/arrets/{id}`
- **Rôle:** `admin,agent`
- **Description:** Supprimer un arrêt d'un trajet de sa compagnie

---

## 📦 GESTION DES BAGAGES

### Lister les bagages
- **Méthode:** `GET`
- **Route:** `/bagages`
- **Rôle:** `admin,agent`
- **Description:** Liste les bagages des réservations de sa compagnie

### Voir les bagages d'une réservation
- **Méthode:** `GET`
- **Route:** `/bagages/reservation/{idReservation}`
- **Rôle:** `admin,agent`
- **Description:** Liste les bagages d'une réservation spécifique

### Filtrer par statut
- **Méthode:** `GET`
- **Route:** `/bagages/statut/{statut}`
- **Rôle:** `admin,agent`
- **Description:** Liste les bagages par statut (enregistre, charge, decharge, livre)

### Changer le statut d'un bagage
- **Méthode:** `PUT`
- **Route:** `/bagages/{id}/statut`
- **Rôle:** `admin,agent`
- **Description:** Changer le statut d'un bagage
- **Body:**
```json
{
  "statut": "charge"
}
```

### Calculer le tarif total des bagages
- **Méthode:** `GET`
- **Route:** `/bagages/reservation/{idReservation}/tarif-total`
- **Rôle:** `admin,agent`
- **Description:** Calcule le tarif total des bagages d'une réservation

---

## 🔔 GESTION DES NOTIFICATIONS

### Lister les notifications
- **Méthode:** `GET`
- **Route:** `/notifications`
- **Rôle:** `admin,agent`
- **Description:** Liste toutes les notifications (filtrées par compagnie pour les agents)

### Voir une notification
- **Méthode:** `GET`
- **Route:** `/notifications/{id}`
- **Rôle:** `admin,agent`
- **Description:** Voir les détails d'une notification

### Créer une notification
- **Méthode:** `POST`
- **Route:** `/notifications`
- **Rôle:** `admin,agent`
- **Description:** Créer une nouvelle notification
- **Body:**
```json
{
  "idUtilisateur": 1,
  "titre": "Notification importante",
  "message": "Votre trajet a été confirmé",
  "type": "reservation",
  "cible": "voyageur"
}
```

### Modifier une notification
- **Méthode:** `PUT`
- **Route:** `/notifications/{id}`
- **Rôle:** `admin,agent`
- **Description:** Modifier une notification

### Supprimer une notification
- **Méthode:** `DELETE`
- **Route:** `/notifications/{id}`
- **Rôle:** `admin,agent`
- **Description:** Supprimer une notification

---

## 👤 PROFIL UTILISATEUR

### Voir mon profil
- **Méthode:** `GET`
- **Route:** `/utilisateur/profile`
- **Rôle:** Tous les utilisateurs authentifiés
- **Description:** Voir le profil de l'utilisateur connecté

### Modifier mon profil
- **Méthode:** `PUT`
- **Route:** `/utilisateur/profile`
- **Rôle:** Tous les utilisateurs authentifiés
- **Description:** Modifier le profil de l'utilisateur connecté
- **Body:**
```json
{
  "nom": "Doe",
  "prenom": "John",
  "email": "john@example.com",
  "telephone": "+237 6XX XXX XXX",
  "adresse": "123 Rue Example",
  "date_naissance": "1990-01-01",
  "genre": "homme"
}
```

---

## 📊 STATISTIQUES

### Statistiques générales
- **Méthode:** `GET`
- **Route:** `/statistiques`
- **Rôle:** Tous les utilisateurs authentifiés
- **Description:** Statistiques générales (filtrées par compagnie pour les agents)

---

## 🔑 NOTES IMPORTANTES

### Restrictions d'accès
- Les agents ne peuvent accéder qu'aux ressources de leur compagnie
- Les agents sont automatiquement assignés (`idAgent`) lors de la création d'incidents, validations de réservations, etc.
- Les vérifications d'accès sont effectuées automatiquement dans les contrôleurs

### Filtrage automatique
- Les listes sont automatiquement filtrées par compagnie pour les agents
- Les agents ne voient que les incidents, réservations, paiements, etc. de leur compagnie

### Assignation automatique
- Lors de la création d'un incident, l'agent connecté est automatiquement assigné
- Lors de la validation/annulation d'une réservation, l'agent est assigné
- Lors de la validation/annulation d'un paiement, l'agent est assigné

### Notifications
- Les actions des agents génèrent des notifications push pour les utilisateurs concernés
- Les logs de sécurité sont enregistrés pour toutes les actions importantes

---

## 📝 EXEMPLES DE REQUÊTES

### Exemple 1: Valider une réservation
```http
PUT /api/reservations/1/valider
Authorization: Bearer {token}
Content-Type: application/json
```

### Exemple 2: Créer un incident
```http
POST /api/incidents
Authorization: Bearer {token}
Content-Type: application/json

{
  "idTrajet": 1,
  "description": "Retard de 30 minutes dû à un accident",
  "type": "retard",
  "idBus": 1
}
```

### Exemple 3: Valider un paiement
```http
PUT /api/paiements/1/valider
Authorization: Bearer {token}
Content-Type: application/json
```

### Exemple 4: Lister les incidents ouverts
```http
GET /api/incidents/ouverts
Authorization: Bearer {token}
```

### Exemple 5: Filtrer les incidents
```http
GET /api/incidents/filtrer?statut=ouvert&type=retard&idTrajet=1
Authorization: Bearer {token}
```

---

## 🚀 PROCHAINES ÉTAPES

1. Exécuter les migrations : `php artisan migrate`
2. Tester les endpoints avec Postman ou un client API
3. Vérifier que les restrictions d'accès fonctionnent correctement
4. Vérifier que les notifications sont envoyées correctement

