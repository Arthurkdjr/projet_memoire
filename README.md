# 🚌 Application de Transport - Backend Laravel

Application backend pour la gestion d'un système de transport en commun avec réservations, paiements, suivi GPS en temps réel et notifications push.

## 📋 Table des matières

- [Fonctionnalités](#-fonctionnalités)
- [Prérequis](#-prérequis)
- [Installation](#-installation)
- [Configuration](#-configuration)
- [Structure du projet](#-structure-du-projet)
- [API Documentation](#-api-documentation)
- [Tests](#-tests)
- [Déploiement](#-déploiement)

## ✨ Fonctionnalités

### 🔐 Authentification
- Authentification via Sanctum (tokens)
- Inscription et connexion
- Gestion des rôles (admin, agent, chauffeur, voyageur)

### 🚍 Gestion des Trajets
- Création et gestion des trajets
- Recherche de trajets disponibles
- Filtrage par ville, date, type, prix
- Calcul des places disponibles
- Suivi GPS en temps réel

### 📅 Réservations
- Création de réservations
- Annulation de réservations
- Génération de codes de réservation
- Vérification de disponibilité des places

### 💳 Paiements
- Intégration avec plusieurs passerelles de paiement :
  - Airtel Money
  - Moov Money
  - Orange Money
  - Flutterwave
- Gestion des webhooks
- Vérification des paiements

### 📱 Notifications Push
- Notifications Firebase Cloud Messaging (FCM)
- Notifications automatiques pour :
  - Création de réservation
  - Confirmation de paiement
  - Mise à jour du statut de trajet
  - Position du bus

### 📊 Statistiques
- Statistiques globales
- Statistiques par chauffeur
- Taux de remplissage des trajets
- Statistiques des incidents

### 🎯 Autres fonctionnalités
- Gestion des compagnies de transport
- Gestion des agents
- Gestion des bus/véhicules
- Gestion des bagages
- Programme de fidélité
- Gestion des incidents
- Zones et tarifs
- Points d'intérêt

## 🔧 Prérequis

- PHP >= 8.2
- Composer
- MySQL/MariaDB ou PostgreSQL
- Node.js et npm (pour les assets)
- Redis (optionnel, pour le cache)

## 📦 Installation

### 1. Cloner le projet

```bash
git clone <url-du-repo>
cd transport.laravel-main
```

### 2. Installer les dépendances

```bash
composer install
npm install
```

### 3. Configuration

```bash
# Copier le fichier d'environnement
cp .env.example .env

# Générer la clé d'application
php artisan key:generate
```

### 4. Configurer la base de données

Modifiez le fichier `.env` avec vos paramètres de base de données :

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=transport_db
DB_USERNAME=root
DB_PASSWORD=
```

### 5. Exécuter les migrations et seeders

```bash
# Créer les tables
php artisan migrate

# Remplir la base de données avec des données de test
php artisan db:seed
```

### 6. Démarrer le serveur

```bash
php artisan serve
```

L'application sera accessible sur `http://localhost:8000`

## ⚙️ Configuration

### Variables d'environnement importantes

#### Base de données
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=transport_db
DB_USERNAME=root
DB_PASSWORD=
```

#### Cache
```env
CACHE_STORE=file  # ou 'redis' pour de meilleures performances
```

#### Firebase Cloud Messaging
```env
FCM_SERVER_KEY=votre_cle_serveur_fcm
```

#### Passerelles de paiement
```env
AIRTEL_MONEY_API_KEY=
MOOV_MONEY_API_KEY=
ORANGE_MONEY_MERCHANT_KEY=
FLUTTERWAVE_SECRET_KEY=
```

#### Pusher (WebSocket)
```env
PUSHER_APP_ID=
PUSHER_APP_KEY=
PUSHER_APP_SECRET=
PUSHER_APP_CLUSTER=
```

### Configuration du cache

Pour utiliser Redis (recommandé en production) :

1. Installer Redis
2. Modifier `.env` :
   ```env
   CACHE_STORE=redis
   REDIS_HOST=127.0.0.1
   REDIS_PASSWORD=null
   REDIS_PORT=6379
   ```

## 📁 Structure du projet

```
app/
├── Http/
│   ├── Controllers/API/    # Contrôleurs API
│   ├── Requests/           # FormRequests de validation
│   └── Middleware/         # Middlewares personnalisés
├── Models/                 # Modèles Eloquent
├── Services/               # Services métier
│   └── Payment/           # Services de paiement
├── Events/                 # Événements
└── Listeners/              # Écouteurs d'événements

database/
├── migrations/             # Migrations de base de données
├── seeders/               # Seeders pour les données de test
└── factories/             # Factories pour les tests

routes/
└── api.php                # Routes API

config/                     # Fichiers de configuration
```

## 📚 API Documentation

### Authentification

#### Inscription
```http
POST /api/inscription
Content-Type: application/json

{
  "nom": "Dupont",
  "prenom": "Jean",
  "email": "jean@example.com",
  "password": "password123",
  "role": "voyageur"
}
```

#### Connexion
```http
POST /api/login
Content-Type: application/json

{
  "email": "jean@example.com",
  "password": "password123"
}
```

Réponse :
```json
{
  "user": { ... },
  "token": "1|xxxxxxxxxxxxx"
}
```

### Trajets disponibles

```http
GET /api/trajets/disponibles?ville_depart=Yaoundé&ville_arrivee=Douala&date_depart=2025-01-30
```

### Créer une réservation

```http
POST /api/reservations
Authorization: Bearer {token}
Content-Type: application/json

{
  "idTrajet": 1,
  "nombrePlaces": 2
}
```

### Documentation complète

Consultez les fichiers de documentation :
- `DOCUMENTATION_ENDPOINTS_CHAUFFEURS.md` - Endpoints pour les chauffeurs
- `DOCUMENTATION_ENDPOINTS_TRAJETS.md` - Endpoints pour les trajets

## 🧪 Tests

### Exécuter les tests

```bash
php artisan test
```

### Tests spécifiques

```bash
# Tests API
php artisan test --filter ApiTest

# Tests de fonctionnalités
php artisan test tests/Feature/
```

## 🚀 Déploiement

### Optimisations pour la production

```bash
# Optimiser l'autoloader
composer install --optimize-autoloader --no-dev

# Optimiser la configuration
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

### Variables d'environnement en production

Assurez-vous de configurer :
- `APP_ENV=production`
- `APP_DEBUG=false`
- `APP_URL=https://votre-domaine.com`
- Cache Redis
- Variables de paiement

### Migration en production

```bash
php artisan migrate --force
```

## 📝 Rôles et Permissions

### Voyageur
- Consulter les trajets disponibles
- Créer des réservations
- Effectuer des paiements
- Voir ses réservations
- Recevoir des notifications

### Chauffeur
- Voir ses trajets assignés
- Mettre à jour le statut des trajets
- Enregistrer la position GPS du bus
- Signaler des incidents
- Recevoir des notifications

### Agent
- Gérer les trajets de sa compagnie
- Voir les réservations de sa compagnie
- Gérer les bus de sa compagnie

### Admin
- Accès complet à toutes les fonctionnalités
- Gestion des utilisateurs
- Gestion des compagnies
- Statistiques globales

## 🔒 Sécurité

- Rate limiting sur les endpoints
- Validation stricte des entrées
- Logs de sécurité pour les actions sensibles
- Authentification via tokens Sanctum
- Protection CSRF pour les routes web

## 📊 Performance

- Cache Redis pour les requêtes fréquentes
- Index de base de données optimisés
- Pagination sur toutes les listes
- Eager loading pour éviter les requêtes N+1

## 🐛 Dépannage

### Erreur de connexion à la base de données

Vérifiez les paramètres dans `.env` et assurez-vous que MySQL est démarré.

### Erreur de cache

Vérifiez que le driver de cache est correctement configuré. Pour Redis, assurez-vous que Redis est démarré.

### Erreur de notifications push

Vérifiez que `FCM_SERVER_KEY` est configuré dans `.env`.

## 📞 Support

Pour toute question ou problème :
- Consultez la documentation dans le dossier `docs/`
- Vérifiez les logs dans `storage/logs/laravel.log`

## 📄 License

Ce projet est sous licence MIT.

---

**Version** : 1.0  
**Dernière mise à jour** : 2025-01-28
