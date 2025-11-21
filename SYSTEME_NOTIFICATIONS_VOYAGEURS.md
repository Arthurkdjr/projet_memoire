# Système de Notifications pour les Voyageurs

## 📋 Vue d'ensemble

Votre application dispose **déjà** d'un système de notifications complet pour informer les voyageurs lorsqu'un agent confirme leur réservation.

---

## ✅ Système Actuel Implémenté

### 1. **Notifications Push (Firebase Cloud Messaging)**

Lorsqu'un agent valide une réservation, le voyageur reçoit automatiquement une **notification push** sur son téléphone.

#### 📍 Localisation du code
**Fichier**: `app/Http/Controllers/API/ReservationController.php`
**Méthode**: `valider()` (lignes 265-280)

```php
// Envoyer une notification push au voyageur
try {
    $voyageur = $reservation->voyageur;
    if ($voyageur) {
        $this->pushNotificationService->notifyReservationConfirmed($voyageur, $reservation);
    }
} catch (\Exception $e) {
    Log::error('Erreur lors de l\'envoi de la notification push', [
        'error' => $e->getMessage(),
    ]);
}
```

#### 🔧 Service de notification
**Fichier**: `app/Services/PushNotificationService.php`
**Méthode**: `notifyReservationConfirmed()`

```php
public function notifyReservationConfirmed(User $user, $reservation): bool
{
    return $this->sendToUser(
        $user,
        'Réservation validée',
        "Votre réservation #{$reservation->code} a été validée par un agent.",
        [
            'type' => 'reservation_confirmed',
            'reservation_id' => $reservation->idReservation,
        ]
    );
}
```

---

### 2. **Notifications en Base de Données**

Le système dispose également d'une table `notifications` pour stocker l'historique des notifications.

#### 📊 Structure de la table
**Fichier**: `database/migrations/2025_07_05_182618_create_notifications_table.php`

```sql
- idNotification (PK)
- idUtilisateur (FK vers users)
- message (texte de la notification)
- timestamps (created_at, updated_at)
```

#### 🔧 Service de notification
**Fichier**: `app/Services/NotificationService.php`

Méthodes disponibles:
- `createNotification()` - Créer une notification
- `getNotificationsByUser()` - Récupérer les notifications d'un utilisateur
- `updateNotification()` - Mettre à jour une notification
- `deleteNotification()` - Supprimer une notification

---

## 🔄 Flux Complet de Notification

### Scénario: Agent confirme une réservation

```
1. Voyageur crée une réservation
   └─> Statut: "en_attente"
   └─> Notification push: "Réservation créée"

2. Agent valide la réservation
   └─> Endpoint: POST /api/reservations/{id}/valider
   └─> Statut change: "en_attente" → "confirmee"
   └─> idAgent est assigné à la réservation
   
3. Notification automatique au voyageur
   ├─> Notification Push (FCM)
   │   ├─> Titre: "Réservation validée"
   │   ├─> Message: "Votre réservation #XXXXXXXX a été validée par un agent."
   │   └─> Données: { type: "reservation_confirmed", reservation_id: XXX }
   │
   └─> Log de sécurité enregistré
```

---

## 📱 Types de Notifications Push Disponibles

Le service `PushNotificationService` offre plusieurs types de notifications:

### 1. **Réservations**
- ✅ `notifyReservationCreated()` - Réservation créée
- ✅ `notifyReservationConfirmed()` - Réservation validée par agent

### 2. **Paiements**
- ✅ `notifyPaymentConfirmed()` - Paiement confirmé

### 3. **Trajets**
- ✅ `notifyTrajetAssigned()` - Trajet assigné (pour chauffeurs)
- ✅ `notifyTrajetStatusUpdated()` - Statut du trajet mis à jour

### 4. **Position du bus**
- ✅ `notifyBusPositionUpdated()` - Position du bus mise à jour

---

## 🔧 Configuration Requise

### 1. **Firebase Cloud Messaging (FCM)**

**Fichier**: `config/services.php`

```php
'fcm' => [
    'server_key' => env('FCM_SERVER_KEY'),
],
```

**Fichier**: `.env`
```env
FCM_SERVER_KEY=votre_clé_serveur_fcm
```

### 2. **Token FCM des utilisateurs**

Chaque utilisateur doit avoir un `fcm_token` enregistré dans la table `users`.

**Migration**: `database/migrations/2025_11_05_081623_add_fcm_token_to_users_table.php`

```php
$table->string('fcm_token')->nullable();
```

---

## 📊 Endpoints API pour les Notifications

### 1. **Enregistrer le token FCM** ✅ IMPLÉMENTÉ

```http
POST /api/fcm-token
Authorization: Bearer {token}
Content-Type: application/json

{
  "fcm_token": "votre_token_fcm_ici"
}
```

**Réponse**:
```json
{
  "message": "Token FCM enregistré avec succès",
  "fcm_token_updated_at": "2025-01-15T10:30:00.000000Z"
}
```

### 2. **Vérifier le token FCM** ✅ IMPLÉMENTÉ

```http
GET /api/fcm-token
Authorization: Bearer {token}
```

**Réponse**:
```json
{
  "has_fcm_token": true,
  "fcm_token_updated_at": "2025-01-15T10:30:00.000000Z"
}
```

### 3. **Supprimer le token FCM** ✅ IMPLÉMENTÉ

```http
DELETE /api/fcm-token
Authorization: Bearer {token}
```

**Réponse**:
```json
{
  "message": "Token FCM supprimé avec succès"
}
```

### 4. **Récupérer les notifications d'un utilisateur**

```http
GET /api/notifications/mes-notifications
Authorization: Bearer {token}
```

**Réponse**:
```json
[
  {
    "idNotification": 1,
    "idUtilisateur": 5,
    "message": "Votre réservation #ABC12345 a été validée",
    "created_at": "2025-01-15T10:30:00.000000Z"
  }
]
```

### 5. **Valider une réservation (Agent)** ✅ IMPLÉMENTÉ

```http
POST /api/reservations/{id}/valider
Authorization: Bearer {token_agent}
```

**Réponse**:
```json
{
  "message": "Réservation validée avec succès",
  "reservation": {
    "idReservation": 123,
    "code": "ABC12345",
    "statut": "confirmee",
    "idAgent": 10,
    "voyageur": {
      "id": 5,
      "nom": "Dupont",
      "prenom": "Jean"
    }
  }
}
```

**Note**: Cette route envoie automatiquement une notification push au voyageur !

---

## 🚀 Améliorations Recommandées

### 1. **Enregistrer les notifications en base de données**

Actuellement, seules les notifications push sont envoyées. Il serait utile d'enregistrer également dans la table `notifications`.

**Modification suggérée** dans `ReservationController::valider()`:

```php
// Après la validation de la réservation
$reservation->statut = 'confirmee';
$reservation->save();

// Envoyer notification push
try {
    $voyageur = $reservation->voyageur;
    if ($voyageur) {
        // Notification push
        $this->pushNotificationService->notifyReservationConfirmed($voyageur, $reservation);
        
        // NOUVEAU: Enregistrer en base de données
        $this->notificationService->createNotification([
            'idUtilisateur' => $voyageur->id,
            'message' => "Votre réservation #{$reservation->code} a été validée par un agent.",
            'type' => 'reservation_confirmed',
            'statut' => 'non_lue',
            'cible' => 'voyageur'
        ]);
    }
} catch (\Exception $e) {
    Log::error('Erreur lors de l\'envoi de la notification', [
        'error' => $e->getMessage(),
    ]);
}
```

### 2. **Ajouter des champs à la table notifications**

**Migration suggérée**:

```php
Schema::table('notifications', function (Blueprint $table) {
    $table->string('type')->nullable()->after('message'); // Type de notification
    $table->enum('statut', ['non_lue', 'lue'])->default('non_lue')->after('type');
    $table->string('cible')->nullable()->after('statut'); // voyageur, agent, chauffeur
    $table->json('data')->nullable()->after('cible'); // Données supplémentaires
});
```

### 3. **Endpoint pour marquer une notification comme lue**

```php
// Dans NotificationController
public function markAsRead(Request $request, $id)
{
    $user = $request->user();
    $notification = Notification::where('idNotification', $id)
        ->where('idUtilisateur', $user->id)
        ->first();
    
    if (!$notification) {
        return response()->json(['message' => 'Notification non trouvée'], 404);
    }
    
    $notification->update(['statut' => 'lue']);
    
    return response()->json([
        'message' => 'Notification marquée comme lue',
        'notification' => $notification
    ], 200);
}
```

### 4. **Notification lors de l'annulation par un agent**

Actuellement, aucune notification n'est envoyée si un agent annule une réservation.

**Ajout suggéré** dans `ReservationController::annuler()`:

```php
// Après l'annulation
$reservation->update($data);

// NOUVEAU: Notifier le voyageur si c'est un agent qui annule
if ($isAgent && $reservation->voyageur) {
    try {
        $this->pushNotificationService->sendToUser(
            $reservation->voyageur,
            'Réservation annulée',
            "Votre réservation #{$reservation->code} a été annulée par un agent.",
            [
                'type' => 'reservation_cancelled',
                'reservation_id' => $reservation->idReservation,
            ]
        );
    } catch (\Exception $e) {
        Log::error('Erreur notification annulation', ['error' => $e->getMessage()]);
    }
}
```

---

## 📱 Intégration Mobile (Flutter/React Native)

### 1. **Configuration FCM côté mobile**

L'application mobile doit:
1. Initialiser Firebase
2. Demander la permission pour les notifications
3. Récupérer le token FCM
4. Envoyer le token au backend lors de la connexion

**Exemple Flutter**:
```dart
// Récupérer le token FCM
String? token = await FirebaseMessaging.instance.getToken();

// Envoyer au backend
await api.updateFcmToken(token);
```

### 2. **Écouter les notifications**

```dart
FirebaseMessaging.onMessage.listen((RemoteMessage message) {
  if (message.data['type'] == 'reservation_confirmed') {
    // Afficher une notification locale
    // Mettre à jour l'UI
    // Rafraîchir la liste des réservations
  }
});
```

### 3. **Gérer les clics sur les notifications**

```dart
FirebaseMessaging.onMessageOpenedApp.listen((RemoteMessage message) {
  if (message.data['type'] == 'reservation_confirmed') {
    int reservationId = int.parse(message.data['reservation_id']);
    // Naviguer vers la page de détails de la réservation
    Navigator.push(
      context,
      MaterialPageRoute(
        builder: (context) => ReservationDetailPage(id: reservationId),
      ),
    );
  }
});
```

---

## 🔍 Vérification du Système

### 1. **Tester l'envoi de notifications**

```bash
# Créer une réservation en tant que voyageur
POST /api/reservations
{
  "idTrajet": 1,
  "nombrePlaces": 2
}

# Valider la réservation en tant qu'agent
POST /api/reservations/{id}/valider
```

### 2. **Vérifier les logs**

```bash
# Logs Laravel
tail -f storage/logs/laravel.log | grep "Notification"
```

### 3. **Vérifier la configuration FCM**

```bash
# Vérifier que la clé FCM est configurée
php artisan tinker
>>> config('services.fcm.server_key')
```

---

## 📝 Résumé

### ✅ Ce qui fonctionne déjà:

1. **Notifications Push FCM** - Envoyées automatiquement quand un agent valide une réservation
2. **Table notifications** - Structure en place pour stocker l'historique
3. **Service PushNotificationService** - Complet avec plusieurs types de notifications
4. **Logs de sécurité** - Toutes les actions sont enregistrées

### 🔧 Ce qui peut être amélioré:

1. Enregistrer les notifications en base de données (pas seulement push)
2. Ajouter des champs supplémentaires (type, statut, cible, data)
3. Créer un endpoint pour marquer les notifications comme lues
4. Ajouter des notifications pour d'autres événements (annulation par agent, etc.)
5. Créer un système de compteur de notifications non lues

---

## 🎯 Conclusion

**Votre système de notifications fonctionne déjà !** 

Lorsqu'un agent confirme une réservation via l'endpoint `/api/reservations/{id}/valider`, le voyageur reçoit automatiquement une notification push sur son téléphone avec le message: 

> "Votre réservation #XXXXXXXX a été validée par un agent."

Le système utilise Firebase Cloud Messaging (FCM) pour envoyer les notifications en temps réel. Il suffit de s'assurer que:
1. La clé FCM est configurée dans `.env`
2. L'application mobile enregistre le token FCM de chaque utilisateur
3. L'application mobile écoute les notifications FCM

---

**Besoin d'aide pour implémenter les améliorations suggérées ?** Faites-le moi savoir ! 🚀
