# Correction de l'endpoint /api/reservations avec trajet_id

## Problème identifié
L'endpoint `/api/reservations?trajet_id=X` retourne des données vides car le contrôleur ignore le paramètre `trajet_id`.

## Plan de correction

### Étape 1: Mettre à jour ReservationService
- [x] Analyser le service actuel
- [x] Ajouter la méthode `getReservationsByTrajet($trajetId, $compagnieId = null)`
- [x] Ajouter le filtrage par compagnie pour les agents

### Étape 2: Mettre à jour ReservationController
- [x] Analyser le contrôleur actuel
- [x] Modifier la méthode `index()` pour accepter le paramètre `trajet_id`
- [x] Ajouter les vérifications d'autorisation (agents ne voient que les réservations de leur compagnie)
- [x] Maintenir la compatibilité descendante (sans trajet_id, l'utilisateur voit ses propres réservations)

### Étape 3: Tests
- [x] Tester l'endpoint avec `trajet_id`
- [x] Vérifier les autorisations (agent vs admin vs voyageur)
- [x] Vérifier la compatibilité descendante

## Résultats des Tests

### Tests Réussis ✅
1. **Service ReservationService** - Fonctionne correctement
2. **Filtrage par compagnie** - Les agents voient uniquement les réservations de leur compagnie
3. **Accès Admin** - Les admins peuvent voir toutes les réservations
4. **Accès Voyageur** - Les voyageurs ne voient que leurs propres réservations
5. **Sécurité** - Les agents sont limités à leur compagnie
6. **Trajets sans réservations** - Retournent correctement un tableau vide
7. **Compatibilité descendante** - L'endpoint sans trajet_id fonctionne toujours

### Détails du Test
- Trajet testé: ID=163, Compagnie=1
- Nombre de réservations: 1
- Agent testé: agent@sahel.td (Compagnie 1)
- Admin testé: test@example.com
- Voyageur testé: voyageur@transport.td

## Détails techniques

### Comportement attendu:
1. **Sans trajet_id**: Retourne les réservations de l'utilisateur connecté (comportement actuel)
2. **Avec trajet_id**: 
   - Admin: Voit toutes les réservations du trajet
   - Agent: Voit les réservations du trajet si celui-ci appartient à sa compagnie
   - Voyageur: Voit ses propres réservations pour ce trajet

### Fichiers à modifier:
- `app/Services/ReservationService.php`
- `app/Http/Controllers/API/ReservationController.php`
