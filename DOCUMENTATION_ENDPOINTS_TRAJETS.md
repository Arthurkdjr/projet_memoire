# Documentation API - Endpoints Trajets Disponibles

## 📍 Endpoints Publiques (sans authentification)

### 1. Liste des trajets disponibles

**GET** `/api/trajets/disponibles`

Retourne tous les trajets actifs dont la date de départ est dans le futur.

#### Paramètres de requête (optionnels)

| Paramètre | Type | Description | Exemple |
|-----------|------|-------------|---------|
| `ville_depart` | string | Filtrer par ville de départ (recherche partielle) | `?ville_depart=Yaoundé` |
| `ville_arrivee` | string | Filtrer par ville d'arrivée (recherche partielle) | `?ville_arrivee=Douala` |
| `date_depart` | date (YYYY-MM-DD) | Filtrer par date de départ | `?date_depart=2025-01-30` |
| `type_trajet` | enum | Filtrer par type (`urbain` ou `interurbain`) | `?type_trajet=urbain` |
| `prix_max` | number | Filtrer par prix maximum | `?prix_max=5000` |

#### Exemple de requête

```bash
GET /api/trajets/disponibles?ville_depart=Yaoundé&ville_arrivee=Douala&date_depart=2025-01-30
```

#### Réponse 200 OK

```json
{
  "success": true,
  "data": [
    {
      "idTrajet": 1,
      "villeDepart": "Yaoundé",
      "villeArrivee": "Douala",
      "dateDepart": "2025-01-30",
      "heureDepart": "08:00:00",
      "prix": 5000.00,
      "prix_formate": "5 000 XAF",
      "type_trajet": "interurbain",
      "duree_estimee": 240,
      "duree_formatee": "240 min",
      "distance_km": 250.5,
      "statut": "actif",
      "statut_formate": "Actif",
      "places_disponibles": 35,
      "places_reservees": 15,
      "capacite_totale": 50,
      "taux_remplissage": 30.0,
      "disponible": true,
      "compagnie": {
        "idCompagnie": 1,
        "nom": "Express Voyages",
        "telephone": "+237 6XX XXX XXX",
        "email": "contact@express-voyages.cm"
      },
      "bus": {
        "idBus": 1,
        "immatriculation": "XX-XXXX-XX",
        "capacite": 50,
        "type_bus": "interurbain",
        "marque": "Mercedes",
        "modele": "Sprinter"
      },
      "arrets": [
        {
          "id": 1,
          "nom": "Nkongsamba",
          "ordre": 1,
          "horaire": "10:30:00"
        },
        {
          "id": 2,
          "nom": "Bafoussam",
          "ordre": 2,
          "horaire": "12:00:00"
        }
      ],
      "horaires": []
    }
  ],
  "total": 1
}
```

#### Champs de la réponse

| Champ | Type | Description |
|-------|------|-------------|
| `idTrajet` | integer | Identifiant unique du trajet |
| `villeDepart` | string | Ville de départ |
| `villeArrivee` | string | Ville d'arrivée |
| `dateDepart` | date (YYYY-MM-DD) | Date de départ |
| `heureDepart` | time (HH:MM:SS) | Heure de départ |
| `prix` | float | Prix en XAF (sans formatage) |
| `prix_formate` | string | Prix formaté (ex: "5 000 XAF") |
| `type_trajet` | enum | Type de trajet (`urbain` ou `interurbain`) |
| `duree_estimee` | integer | Durée estimée en minutes |
| `duree_formatee` | string | Durée formatée (ex: "240 min") |
| `distance_km` | float/null | Distance en kilomètres |
| `statut` | string | Statut du trajet (`actif`, `annule`, `termine`, `en_cours`) |
| `statut_formate` | string | Statut formaté en français |
| `places_disponibles` | integer | Nombre de places disponibles |
| `places_reservees` | integer | Nombre de places déjà réservées |
| `capacite_totale` | integer | Capacité totale du bus |
| `taux_remplissage` | float | Taux de remplissage en pourcentage (0-100) |
| `disponible` | boolean | `true` si au moins une place disponible |
| `compagnie` | object/null | Informations de la compagnie |
| `bus` | object/null | Informations du bus assigné |
| `arrets` | array | Liste des arrêts intermédiaires |
| `horaires` | array | Horaires réguliers si applicable |

---

### 2. Recherche avancée de trajets

**GET** `/api/recherche-trajets`

Recherche avec pagination et filtres multiples.

#### Paramètres de requête (optionnels)

Identiques à `/api/trajets/disponibles` mais avec pagination automatique (15 résultats par page).

#### Exemple de requête

```bash
GET /api/recherche-trajets?ville_depart=Yaoundé&page=1
```

#### Réponse 200 OK (avec pagination)

```json
{
  "current_page": 1,
  "data": [...],
  "first_page_url": "...",
  "from": 1,
  "last_page": 2,
  "last_page_url": "...",
  "links": [...],
  "next_page_url": "...",
  "path": "...",
  "per_page": 15,
  "prev_page_url": null,
  "to": 15,
  "total": 20
}
```

---

### 3. Détails d'un trajet spécifique

**GET** `/api/trajets/{id}`

Retourne les détails complets d'un trajet par son ID.

#### Exemple de requête

```bash
GET /api/trajets/1
```

#### Réponse 200 OK

```json
{
  "idTrajet": 1,
  "villeDepart": "Yaoundé",
  "villeArrivee": "Douala",
  "dateDepart": "2025-01-30",
  "heureDepart": "08:00:00",
  "prix": 5000.00,
  "type_trajet": "interurbain",
  "duree_estimee": 240,
  "distance_km": 250.5,
  "statut": "actif",
  "bus": {
    "idBus": 1,
    "immatriculation": "XX-XXXX-XX",
    "capacite": 50,
    ...
  },
  "compagnie": {
    "idCompagnie": 1,
    "nom": "Express Voyages",
    ...
  },
  "agent": {
    "idAgent": 1,
    "nom": "Dupont",
    "prenom": "Jean"
  },
  "arrets": [...],
  "horaires": [...]
}
```

---

### 4. Liste de tous les trajets

**GET** `/api/trajets`

Retourne tous les trajets (actifs et inactifs) - utile pour l'administration.

#### Réponse 200 OK

Array de tous les trajets avec leurs relations (`bus`, `compagnie`, `agent`).

---

## 🎯 Informations importantes pour le Frontend

### États à gérer

1. **Places disponibles** : 
   - `places_disponibles = capacite_totale - places_reservees`
   - Afficher un message si `places_disponibles === 0` : "Complet"
   - Afficher un avertissement si `places_disponibles < 5` : "Plus que X places disponibles"

2. **Taux de remplissage** :
   - Utiliser `taux_remplissage` pour afficher une barre de progression
   - Couleur selon le taux :
     - 0-50% : Vert (disponible)
     - 50-80% : Orange (presque complet)
     - 80-100% : Rouge (bientôt complet)

3. **Statut du trajet** :
   - `statut: "actif"` → Affichable et réservable
   - `statut: "annule"` → Masquer ou afficher "Annulé"
   - `statut: "termine"` → Masquer
   - `statut: "en_cours"` → Affichable mais peut-être non réservable

### Recommandations UX

1. **Tri par défaut** : 
   - Date de départ (croissant)
   - Heure de départ (croissant)
   - Prix (croissant)

2. **Filtres recommandés** :
   - Recherche par villes (départ/arrivée)
   - Date de départ
   - Type de trajet
   - Prix maximum
   - Places disponibles (min: 1)

3. **Affichage des informations** :
   - Afficher toujours : `villeDepart`, `villeArrivee`, `dateDepart`, `heureDepart`, `prix_formate`
   - Afficher si disponible : `places_disponibles`, `duree_formatee`, `distance_km`
   - Afficher au survol/clic : détails de la compagnie, du bus, arrêts intermédiaires

4. **Gestion des arrêts** :
   - Si `arrets.length > 0`, afficher "Trajet avec arrêts"
   - Montrer les arrêts dans un accordéon ou au clic sur "Détails"

### Exemple d'utilisation en JavaScript

```javascript
// Récupérer les trajets disponibles
async function getTrajetsDisponibles(filters = {}) {
  const params = new URLSearchParams(filters);
  const response = await fetch(`/api/trajets/disponibles?${params}`);
  const data = await response.json();
  
  if (data.success) {
    return data.data;
  }
  return [];
}

// Exemple d'utilisation
const trajets = await getTrajetsDisponibles({
  ville_depart: 'Yaoundé',
  ville_arrivee: 'Douala',
  date_depart: '2025-01-30'
});

// Filtrer les trajets avec places disponibles
const trajetsDisponibles = trajets.filter(t => t.disponible);

// Trier par prix
trajetsDisponibles.sort((a, b) => a.prix - b.prix);
```

### Codes d'erreur

| Code | Description |
|------|-------------|
| 200 | Succès |
| 404 | Trajet non trouvé (pour GET `/api/trajets/{id}`) |
| 500 | Erreur serveur |

---

## 📝 Notes importantes

1. **Format des dates** : Utiliser le format ISO 8601 (`YYYY-MM-DD` pour les dates, `HH:MM:SS` pour les heures)

2. **Devise** : Tous les prix sont en XAF (Franc CFA)

3. **Fuseau horaire** : Les dates/heures sont retournées selon le fuseau horaire du serveur (probablement UTC+1 pour le Cameroun)

4. **Performance** : 
   - Les endpoints chargent déjà les relations nécessaires (`bus`, `compagnie`, `arrets`, `horaires`)
   - Éviter de faire des requêtes supplémentaires pour chaque trajet

5. **Mise en cache recommandée** :
   - Cache côté client pour les listes de trajets (durée recommandée : 5-10 minutes)
   - Invalider le cache après une réservation réussie

---

**Date de dernière mise à jour** : 2025-01-28

