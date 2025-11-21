# Plan de Correction - Accès Agents aux Ressources de leur Compagnie

## Problème Identifié

Les agents ne peuvent pas récupérer:
1. ❌ Les chauffeurs de leur compagnie
2. ❌ Les bus de leur compagnie (erreur 404/403)
3. ❌ Les réservations de leur compagnie
4. ✅ Les trajets de leur compagnie (fonctionne)

## Analyse des Problèmes

### 1. BusController - Problème Principal
**Fichier**: `app/Http/Controllers/API/BusController.php`
**Ligne**: ~17-30

**Problème**: 
- Retourne 404 si l'agent n'est pas trouvé via `AgentHelperService`
- Retourne 403 si l'agent n'a pas de compagnie
- Trop restrictif pour les agents

**Solution**:
- Ne pas bloquer si l'agent n'est pas trouvé dans la table agents
- Permettre l'accès mais sans filtrage si pas de compagnie
- Améliorer la logique de récupération de l'agent

### 2. UserController::getChauffeurs() - Pas de Filtrage
**Fichier**: `app/Http/Controllers/API/UserController.php`
**Ligne**: ~28-62

**Problème**:
- Retourne TOUS les chauffeurs sans filtrer par compagnie
- Les agents voient les chauffeurs de toutes les compagnies

**Solution**:
- Ajouter un filtrage par compagnie pour les agents
- Les chauffeurs doivent être liés à des bus de la compagnie de l'agent

### 3. ReservationController::index() - Déjà Corrigé
**Fichier**: `app/Http/Controllers/API/ReservationController.php`

**Statut**: ✅ Déjà corrigé avec le paramètre trajet_id

## Plan de Correction

### Étape 1: Améliorer BusController
- [ ] Modifier la méthode `index()` pour ne pas bloquer si agent non trouvé
- [ ] Permettre l'accès avec un message d'avertissement si pas de compagnie
- [ ] Améliorer les messages d'erreur

### Étape 2: Corriger UserController::getChauffeurs()
- [ ] Ajouter un filtrage par compagnie pour les agents
- [ ] Filtrer les chauffeurs qui ont des bus de la compagnie de l'agent
- [ ] Maintenir l'accès complet pour les admins

### Étape 3: Vérifier les Autres Contrôleurs
- [ ] AgentController
- [ ] TrajetController (déjà fonctionnel)
- [ ] PaiementController
- [ ] IncidentController

### Étape 4: Tests
- [ ] Tester l'accès agent aux bus
- [ ] Tester l'accès agent aux chauffeurs
- [ ] Tester l'accès agent aux réservations
- [ ] Vérifier que les admins ont toujours accès complet

## Approche de Correction

### Principe Général
Au lieu de bloquer l'accès avec des erreurs 404/403, nous allons:
1. Essayer de récupérer l'agent et sa compagnie
2. Si trouvé: filtrer les résultats par compagnie
3. Si non trouvé: permettre l'accès mais retourner un tableau vide avec un message informatif
4. Pour les admins: toujours donner accès complet

### Code Pattern à Utiliser
```php
$user = $request->user();
$compagnieId = null;

if ($user->role === 'agent') {
    $agent = AgentHelperService::getAgentFromUser($user);
    if ($agent && $agent->idCompagnie) {
        $compagnieId = $agent->idCompagnie;
    }
}

// Appliquer le filtre si compagnieId est défini
if ($compagnieId) {
    $query->where('idCompagnie', $compagnieId);
}
```

## Fichiers à Modifier

1. `app/Http/Controllers/API/BusController.php` - Méthode `index()`
2. `app/Http/Controllers/API/UserController.php` - Méthode `getChauffeurs()`
3. Potentiellement d'autres contrôleurs selon les besoins
