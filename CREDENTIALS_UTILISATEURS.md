# Informations de Connexion - Utilisateurs de Test

## ✅ Tous les mots de passe ont été réinitialisés à: `password123`

---

## Utilisateurs Disponibles

### 1. ADMINISTRATEURS

#### Admin Principal
- **Email**: `test@example.com`
- **Mot de passe**: `password123`
- **Nom**: Test User
- **Rôle**: admin

#### Admin Transport
- **Email**: `admin@transport.td`
- **Mot de passe**: `password123`
- **Nom**: Admin Transport
- **Rôle**: admin

#### Admin Yang
- **Email**: `yang@gmail.com`
- **Mot de passe**: `password123`
- **Nom**: Yang Bao
- **Rôle**: admin

---

### 2. AGENTS

#### Agent Sahel (Utilisé dans les tests)
- **Email**: `agent@sahel.td`
- **Mot de passe**: `password123`
- **Nom**: Agent Test
- **Rôle**: agent
- **Compagnie**: 1
- ✅ **Vérifié et fonctionnel**

#### Agent Transport
- **Email**: `agent@transport.td`
- **Mot de passe**: `password123`
- **Nom**: Diallo Fatou
- **Rôle**: agent

---

### 3. VOYAGEURS

#### Voyageur Principal
- **Email**: `voyageur@transport.td`
- **Mot de passe**: `password123`
- **Nom**: Doe John
- **Rôle**: voyageur
- ✅ **Utilisé dans les tests**

---

### 4. CHAUFFEURS

#### Chauffeur Principal
- **Email**: `chauffeur@transport.td`
- **Mot de passe**: `password123`
- **Nom**: Kodjo Pierre
- **Rôle**: chauffeur

#### Chauffeur Bertrand
- **Email**: `bertrand@transport.td`
- **Mot de passe**: `password123`
- **Nom**: Bertrand Traoré
- **Rôle**: chauffeur

---

## Exemples de Requêtes API

### 1. Connexion en tant qu'Agent
```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"agent@sahel.td","password":"password123"}'
```

**Réponse attendue:**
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

### 2. Récupérer les réservations d'un trajet (Agent)
```bash
# Remplacez {TOKEN} par le token obtenu lors de la connexion
curl -X GET "http://127.0.0.1:8000/api/reservations?trajet_id=163" \
  -H "Authorization: Bearer {TOKEN}" \
  -H "Accept: application/json"
```

### 3. Connexion en tant qu'Admin
```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}'
```

### 4. Connexion en tant que Voyageur
```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"voyageur@transport.td","password":"password123"}'
```

---

## Test de l'Endpoint Corrigé

### Scénario 1: Agent consulte les réservations de sa compagnie
```bash
# 1. Se connecter
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"agent@sahel.td","password":"password123"}' \
  | jq -r '.token')

# 2. Récupérer les réservations du trajet 163
curl -X GET "http://127.0.0.1:8000/api/reservations?trajet_id=163" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

### Scénario 2: Admin consulte toutes les réservations
```bash
# 1. Se connecter en tant qu'admin
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"test@example.com","password":"password123"}' \
  | jq -r '.token')

# 2. Récupérer les réservations du trajet 163
curl -X GET "http://127.0.0.1:8000/api/reservations?trajet_id=163" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

### Scénario 3: Voyageur consulte ses propres réservations
```bash
# 1. Se connecter en tant que voyageur
TOKEN=$(curl -s -X POST http://127.0.0.1:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{"email":"voyageur@transport.td","password":"password123"}' \
  | jq -r '.token')

# 2. Récupérer ses réservations pour le trajet 163
curl -X GET "http://127.0.0.1:8000/api/reservations?trajet_id=163" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

---

## Notes Importantes

1. **Tous les mots de passe ont été réinitialisés à `password123`** pour faciliter les tests
2. Le script `reset_agent_password.php` peut être réexécuté si nécessaire
3. L'agent `agent@sahel.td` est assigné à la compagnie 1
4. Les tests ont confirmé que la connexion fonctionne correctement

---

## Réinitialisation des Mots de Passe

Si vous avez besoin de réinitialiser les mots de passe à nouveau:

```bash
php reset_agent_password.php
```

Ou manuellement via Tinker:
```bash
php artisan tinker
```

Puis:
```php
$user = User::where('email', 'agent@sahel.td')->first();
$user->password = bcrypt('password123');
$user->save();
