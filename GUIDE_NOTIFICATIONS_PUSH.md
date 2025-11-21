# 📱 Guide - Notifications Push avec Firebase Cloud Messaging (FCM)

## ✅ Implémentation Terminée

Les notifications push ont été intégrées avec succès dans l'application.

---

## 📋 Configuration Requise

### 1. Variables d'environnement

Ajoutez dans votre fichier `.env` :

```env
FCM_SERVER_KEY=votre_cle_serveur_fcm_ici
```

### 2. Obtenir la clé serveur FCM

1. Allez sur [Firebase Console](https://console.firebase.google.com/)
2. Créez ou sélectionnez un projet Firebase
3. Allez dans **Paramètres du projet** → **Cloud Messaging**
4. Copiez la **Clé du serveur** (Server Key)
5. Collez-la dans votre `.env`

---

## 🚀 Utilisation

### 1. Enregistrer le token FCM depuis l'application Flutter

L'application Flutter doit enregistrer le token FCM après l'obtention :

```dart
// Après avoir obtenu le token FCM
String fcmToken = await FirebaseMessaging.instance.getToken();

// Envoyer le token au backend
await http.post(
  Uri.parse('https://votre-api.com/api/fcm-token'),
  headers: {
    'Authorization': 'Bearer $authToken',
    'Content-Type': 'application/json',
  },
  body: jsonEncode({
    'fcm_token': fcmToken,
  }),
);
```

### 2. Endpoints API

#### Enregistrer le token FCM
```http
POST /api/fcm-token
Authorization: Bearer {token}
Content-Type: application/json

{
  "fcm_token": "token_fcm_utilisateur"
}
```

#### Vérifier si un token est enregistré
```http
GET /api/fcm-token
Authorization: Bearer {token}
```

#### Supprimer le token FCM
```http
DELETE /api/fcm-token
Authorization: Bearer {token}
```

---

## 🔔 Notifications Automatiques

Les notifications push sont automatiquement envoyées lors des événements suivants :

### 1. **Création de Réservation**
- **Quand** : Lorsqu'un utilisateur crée une réservation
- **Destinataire** : L'utilisateur qui a créé la réservation
- **Message** : "Votre réservation #[CODE] a été créée avec succès."

### 2. **Paiement Confirmé**
- **Quand** : Lorsqu'un paiement est confirmé
- **Destinataire** : L'utilisateur qui a effectué le paiement
- **Message** : "Votre paiement de [MONTANT] XAF a été confirmé."

### 3. **Statut de Trajet Mis à Jour**
- **Quand** : Lorsqu'un chauffeur met à jour le statut d'un trajet
- **Destinataires** :
  - Tous les voyageurs ayant une réservation sur ce trajet
  - Le chauffeur assigné au trajet
- **Messages** :
  - `en_cours` : "Votre trajet a commencé."
  - `termine` : "Votre trajet est terminé."
  - `annule` : "Votre trajet a été annulé."

---

## 📝 Données Accompagnant les Notifications

Chaque notification contient des données supplémentaires dans le champ `data` :

### Réservation créée
```json
{
  "type": "reservation_created",
  "reservation_id": 123
}
```

### Paiement confirmé
```json
{
  "type": "payment_confirmed",
  "paiement_id": 456,
  "reservation_id": 123
}
```

### Statut de trajet mis à jour
```json
{
  "type": "trajet_status_updated",
  "trajet_id": 789,
  "status": "en_cours"
}
```

### Position du bus mise à jour
```json
{
  "type": "bus_position_updated",
  "bus_id": 1,
  "latitude": 12.123456,
  "longitude": 15.654321
}
```

---

## 🔧 Service PushNotificationService

Le service `PushNotificationService` offre plusieurs méthodes :

### Méthodes principales

```php
// Envoyer à un utilisateur spécifique
$pushService->sendToUser($user, 'Titre', 'Message', ['data' => 'value']);

// Envoyer à plusieurs utilisateurs
$pushService->sendToUsers([1, 2, 3], 'Titre', 'Message', ['data' => 'value']);

// Méthodes spécialisées
$pushService->notifyReservationCreated($user, $reservation);
$pushService->notifyPaymentConfirmed($user, $paiement);
$pushService->notifyTrajetAssigned($user, $trajet);
$pushService->notifyTrajetStatusUpdated($user, $trajet, 'en_cours');
$pushService->notifyBusPositionUpdated([$userId1, $userId2], $bus, $position);
```

---

## 🐛 Gestion des Erreurs

Les erreurs lors de l'envoi de notifications sont automatiquement loggées dans `storage/logs/laravel.log` et n'interrompent pas le flux principal de l'application.

### Logs de succès
```
[INFO] Notification push envoyée avec succès
```

### Logs d'erreur
```
[ERROR] Erreur lors de l'envoi de notification push: {message}
[WARNING] Tentative d'envoi de notification push sans token FCM
```

---

## 📊 Migration

Pour appliquer la migration qui ajoute la colonne `fcm_token` :

```bash
php artisan migrate
```

Cela ajoutera :
- `fcm_token` (string, nullable) : Token FCM de l'utilisateur
- `fcm_token_updated_at` (timestamp, nullable) : Date de dernière mise à jour

---

## 🎯 Intégration Flutter

### Exemple de réception de notification

```dart
FirebaseMessaging.onMessage.listen((RemoteMessage message) {
  print('Notification reçue: ${message.notification?.title}');
  print('Données: ${message.data}');
  
  // Traiter la notification selon le type
  switch (message.data['type']) {
    case 'reservation_created':
      // Naviguer vers la page de réservation
      break;
    case 'payment_confirmed':
      // Afficher un message de confirmation
      break;
    case 'trajet_status_updated':
      // Mettre à jour l'état du trajet
      break;
  }
});
```

### Gestion des notifications en arrière-plan

```dart
FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  // Traiter la notification en arrière-plan
}
```

---

## ✅ Checklist de Déploiement

- [ ] Configurer `FCM_SERVER_KEY` dans `.env`
- [ ] Exécuter la migration : `php artisan migrate`
- [ ] Tester l'enregistrement du token FCM
- [ ] Tester l'envoi de notifications
- [ ] Vérifier les logs pour les erreurs
- [ ] Configurer Firebase dans l'application Flutter
- [ ] Tester les notifications sur Android et iOS

---

## 📝 Notes Importantes

1. **Tokens invalides** : Les tokens FCM peuvent devenir invalides. Le service gère automatiquement ces cas et les logge.

2. **Rate limiting** : FCM limite le nombre de notifications par minute. Pour de gros volumes, utilisez des queues.

3. **Notifications en production** : Assurez-vous que la clé serveur FCM est correctement configurée en production.

4. **Test** : Utilisez l'outil de test de Firebase Console pour tester les notifications avant le déploiement.

---

**Date de création** : 2025-01-28  
**Version** : 1.0

