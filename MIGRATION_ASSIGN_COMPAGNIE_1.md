# 📋 Migration : Attribution à la Compagnie ID=1

## 📝 Description

Cette migration attribue automatiquement tous les **bus**, **trajets**, **agents** et indirectement les **incidents** et **chauffeurs** à la compagnie avec l'ID=1.

## 🔄 Ce que fait la migration

### 1. **Compagnie ID=1**
- Vérifie si la compagnie avec ID=1 existe
- Si elle n'existe pas, utilise la première compagnie disponible
- Si aucune compagnie n'existe, crée une nouvelle compagnie "Compagnie Principale"

### 2. **Bus**
- Attribue tous les bus à la compagnie ID=1
- Met à jour les bus qui n'ont pas de compagnie (`idCompagnie = NULL`)
- Met à jour les bus qui ont une autre compagnie (`idCompagnie != 1`)

### 3. **Trajets**
- Attribue tous les trajets à la compagnie ID=1
- Met à jour les trajets qui n'ont pas de compagnie (`idCompagnie = NULL`)
- Met à jour les trajets qui ont une autre compagnie (`idCompagnie != 1`)

### 4. **Agents**
- Attribue tous les agents sans compagnie à la compagnie ID=1
- Met à jour uniquement les agents qui n'ont pas de compagnie (`idCompagnie = NULL`)

### 5. **Incidents** (Indirect)
- Les incidents n'ont pas directement `idCompagnie`
- Ils sont liés aux trajets via `idTrajet`
- Comme tous les trajets sont attribués à la compagnie ID=1, les incidents sont indirectement liés à cette compagnie

### 6. **Chauffeurs** (Indirect)
- Les chauffeurs (Users avec `role = 'chauffeur'`) n'ont pas directement `idCompagnie`
- Ils sont liés aux bus via `idChauffeur` dans la table `bus`
- Comme tous les bus sont attribués à la compagnie ID=1, les chauffeurs sont indirectement liés à cette compagnie

## 🚀 Exécution de la migration

### Prérequis
1. Vérifier que la table `compagnies` existe
2. Vérifier que les tables `bus`, `trajets`, `agents` existent
3. Vérifier que les migrations précédentes ont été exécutées

### Exécuter la migration

```bash
# Voir ce qui sera exécuté (mode test)
php artisan migrate --pretend

# Exécuter la migration
php artisan migrate
```

### Vérifier les résultats

```sql
-- Vérifier que tous les bus sont attribués à la compagnie ID=1
SELECT COUNT(*) as total_bus, 
       COUNT(CASE WHEN idCompagnie = 1 THEN 1 END) as bus_compagnie_1,
       COUNT(CASE WHEN idCompagnie IS NULL THEN 1 END) as bus_sans_compagnie
FROM bus;

-- Vérifier que tous les trajets sont attribués à la compagnie ID=1
SELECT COUNT(*) as total_trajets, 
       COUNT(CASE WHEN idCompagnie = 1 THEN 1 END) as trajets_compagnie_1,
       COUNT(CASE WHEN idCompagnie IS NULL THEN 1 END) as trajets_sans_compagnie
FROM trajets;

-- Vérifier que tous les agents sont attribués à la compagnie ID=1
SELECT COUNT(*) as total_agents, 
       COUNT(CASE WHEN idCompagnie = 1 THEN 1 END) as agents_compagnie_1,
       COUNT(CASE WHEN idCompagnie IS NULL THEN 1 END) as agents_sans_compagnie
FROM agents;

-- Vérifier les incidents (via les trajets)
SELECT COUNT(*) as total_incidents,
       COUNT(CASE WHEN t.idCompagnie = 1 THEN 1 END) as incidents_compagnie_1
FROM incidents i
INNER JOIN trajets t ON i.idTrajet = t.idTrajet;

-- Vérifier les chauffeurs (via les bus)
SELECT COUNT(*) as total_chauffeurs,
       COUNT(CASE WHEN b.idCompagnie = 1 THEN 1 END) as chauffeurs_compagnie_1
FROM users u
INNER JOIN bus b ON u.id = b.idChauffeur
WHERE u.role = 'chauffeur';
```

## ⚠️ Notes importantes

### 1. **Irréversibilité**
- Cette migration ne peut pas être complètement inversée
- Les valeurs originales des `idCompagnie` sont perdues
- Il est recommandé de faire une sauvegarde de la base de données avant d'exécuter cette migration

### 2. **Compagnie ID=1**
- Si la compagnie ID=1 n'existe pas, la migration utilise la première compagnie disponible
- Si aucune compagnie n'existe, une nouvelle compagnie est créée

### 3. **Relations indirectes**
- Les incidents sont liés aux trajets, donc ils sont indirectement liés à la compagnie
- Les chauffeurs sont liés aux bus, donc ils sont indirectement liés à la compagnie

### 4. **Agents**
- Seuls les agents sans compagnie sont mis à jour
- Les agents qui ont déjà une compagnie ne sont pas modifiés

## 📊 Résumé des modifications

| Table | Champ | Action | Description |
|-------|-------|--------|-------------|
| `compagnies` | `idCompagnie` | Créer si nécessaire | Crée la compagnie ID=1 si elle n'existe pas |
| `bus` | `idCompagnie` | Mettre à jour | Tous les bus → compagnie ID=1 |
| `trajets` | `idCompagnie` | Mettre à jour | Tous les trajets → compagnie ID=1 |
| `agents` | `idCompagnie` | Mettre à jour | Agents sans compagnie → compagnie ID=1 |
| `incidents` | (via `trajets`) | Indirect | Liés aux trajets de la compagnie ID=1 |
| `users` (chauffeurs) | (via `bus`) | Indirect | Liés aux bus de la compagnie ID=1 |

## 🔍 Vérification post-migration

Après avoir exécuté la migration, vous pouvez vérifier que tout est correctement attribué :

```bash
# Compter les bus de la compagnie ID=1
php artisan tinker
>>> DB::table('bus')->where('idCompagnie', 1)->count();

# Compter les trajets de la compagnie ID=1
>>> DB::table('trajets')->where('idCompagnie', 1)->count();

# Compter les agents de la compagnie ID=1
>>> DB::table('agents')->where('idCompagnie', 1)->count();

# Compter les incidents (via les trajets)
>>> DB::table('incidents')
    ->join('trajets', 'incidents.idTrajet', '=', 'trajets.idTrajet')
    ->where('trajets.idCompagnie', 1)
    ->count();

# Compter les chauffeurs (via les bus)
>>> DB::table('users')
    ->join('bus', 'users.id', '=', 'bus.idChauffeur')
    ->where('users.role', 'chauffeur')
    ->where('bus.idCompagnie', 1)
    ->count();
```

## 🎯 Objectif

Cette migration permet de :
1. Centraliser toutes les ressources sous une seule compagnie
2. Faciliter la gestion et le filtrage des données
3. Assurer la cohérence des relations dans la base de données
4. Permettre aux agents de voir toutes les ressources de leur compagnie

---

**Fichier de migration :** `database/migrations/2025_11_19_130000_assign_all_to_compagnie_1.php`

