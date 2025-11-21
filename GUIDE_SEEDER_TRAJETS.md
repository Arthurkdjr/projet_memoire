# Guide - Création de Trajets avec Places Disponibles

## 📋 Vue d'ensemble

Le seeder `TrajetSeeder` crée automatiquement :
- ✅ 3 compagnies de transport
- ✅ 3 agents (1 par compagnie)
- ✅ 5 chauffeurs
- ✅ 9 bus (3 par compagnie) avec capacités de 30, 40, 50 ou 60 places
- ✅ **~90 trajets actifs** répartis sur les 30 prochains jours
- ✅ Tous les trajets ont des places disponibles (aucune réservation)

## 🚀 Comment utiliser le seeder

### Option 1 : Exécuter uniquement le seeder de trajets

```bash
php artisan db:seed --class=TrajetSeeder
```

### Option 2 : Exécuter tous les seeders (recommandé)

```bash
php artisan db:seed
```

### Option 3 : Réinitialiser la base et tout re-seeder

```bash
php artisan migrate:fresh --seed
```

⚠️ **Attention** : `migrate:fresh` supprime toutes les données existantes !

## 📊 Données créées

### Compagnies
1. **Express Voyages** - Yaoundé
2. **Cameroon Express** - Douala
3. **Star Transport** - Bafoussam

### Trajets générés
- **Villes** : Yaoundé, Douala, Bafoussam, Bamenda, Garoua, Maroua, Nkongsamba, Buea, Kribi, Limbé, Ebolowa, Mbalmayo, Sangmélima, Bertoua, Edea
- **Période** : 30 prochains jours
- **Fréquence** : 2-3 trajets par jour
- **Types** : Urbain (≤150 km) et Interurbain (>150 km)
- **Prix** : Calculé selon la distance (2000-5000 XAF de base + 10 XAF/km)
- **Statut** : Tous en `actif`

### Capacités des bus
- Capacités variées : 30, 40, 50, 60 places
- Tous les bus sont assignés à un chauffeur
- Statut : `disponible`

## 🎯 Vérifier les trajets créés

### Via l'API

```bash
# Liste tous les trajets disponibles
GET http://127.0.0.1:8000/api/trajets/disponibles

# Filtrer par ville
GET http://127.0.0.1:8000/api/trajets/disponibles?ville_depart=Yaoundé&ville_arrivee=Douala

# Filtrer par date
GET http://127.0.0.1:8000/api/trajets/disponibles?date_depart=2025-01-30
```

### Via Tinker

```bash
php artisan tinker
```

```php
// Compter les trajets
\App\Models\Trajet::where('statut', 'actif')->count();

// Voir un trajet avec ses informations
$trajet = \App\Models\Trajet::with(['bus', 'compagnie'])->first();
$trajet->toArray();

// Vérifier les places disponibles
$trajet = \App\Models\Trajet::first();
$capacite = $trajet->bus->capacite;
$placesReservees = $trajet->reservations()->whereIn('statut', ['en_attente', 'confirmee', 'payee'])->sum('nombrePlaces');
$placesDisponibles = $capacite - $placesReservees;
echo "Places disponibles : {$placesDisponibles} / {$capacite}";
```

## 🔄 Réexécuter le seeder

Le seeder utilise `firstOrCreate`, donc il est **idempotent** :
- ✅ Vous pouvez l'exécuter plusieurs fois sans créer de doublons
- ✅ Il ne crée que ce qui n'existe pas déjà
- ⚠️ Si vous voulez réinitialiser, utilisez `migrate:fresh --seed`

## 📝 Informations de connexion (pour tests)

### Chauffeurs créés
- Email : `jean.kouam@chauffeur.cm` / Password : `password`
- Email : `pierre.mvondo@chauffeur.cm` / Password : `password`
- Email : `andre.tchougang@chauffeur.cm` / Password : `password`
- Email : `marc.fotso@chauffeur.cm` / Password : `password`
- Email : `luc.ngassa@chauffeur.cm` / Password : `password`

### Agents créés
- Email : `agent1@express-voyages.cm` / Password : `password`
- Email : `agent2@cameroon-express.cm` / Password : `password`
- Email : `agent3@star-transport.cm` / Password : `password`

## 🎨 Exemple de trajet créé

```json
{
  "idTrajet": 1,
  "villeDepart": "Yaoundé",
  "villeArrivee": "Douala",
  "dateDepart": "2025-01-30",
  "heureDepart": "08:00:00",
  "prix": 7500.00,
  "type_trajet": "interurbain",
  "duree_estimee": 240,
  "distance_km": 250.5,
  "statut": "actif",
  "places_disponibles": 50,
  "capacite_totale": 50,
  "taux_remplissage": 0.0,
  "disponible": true,
  "compagnie": {
    "nom": "Express Voyages",
    ...
  },
  "bus": {
    "capacite": 50,
    ...
  }
}
```

## ✅ Prochaines étapes

1. **Exécuter le seeder** : `php artisan db:seed --class=TrajetSeeder`
2. **Vérifier via l'API** : `GET /api/trajets/disponibles`
3. **Créer un compte voyageur** : `POST /api/inscription`
4. **Se connecter** : `POST /api/login`
5. **Réserver un trajet** : `POST /api/reservations` avec le token

---

**Date de création** : 2025-01-28

