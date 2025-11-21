# TODO - Finalisation Backend Laravel Transport App

## 1. Corriger et exécuter les tests complets
- [x] Réparer les tests API dans ApiTest.php (25+ cas)
- [x] Couvrir tous les endpoints CRUD, authentification, statistiques
- [x] Tester les relations de modèles et contraintes de base de données
- [x] Tester les cas limites et gestion des erreurs

## 2. Optimiser les performances
- [ ] Implémenter le cache (Redis ou fichier) pour les requêtes fréquentes
- [ ] Optimiser les requêtes N+1 dans les contrôleurs
- [ ] Ajouter des index de base de données sur les colonnes fréquemment utilisées
- [ ] Implémenter la pagination sur les listes d'éléments

## 3. Renforcer la sécurité
- [ ] Ajouter validation stricte des entrées dans les requests
- [ ] Implémenter rate limiting sur les API
- [ ] Ajouter logs de sécurité et monitoring
- [ ] Protéger contre les attaques CSRF et XSS
- [ ] Chiffrer les données sensibles (mots de passe, tokens)

## 4. Implémenter les notifications push
- [ ] Intégrer Firebase Cloud Messaging (FCM)
- [ ] Créer un service de notifications push
- [ ] Implémenter les événements pour déclencher les notifications
- [ ] Tester l'envoi de notifications en temps réel

## 5. Préparer le déploiement
- [ ] Configurer l'environnement de production (.env.prod)
- [ ] Créer des scripts de déploiement (Docker, CI/CD)
- [ ] Documenter l'API avec Swagger/OpenAPI
- [ ] Configurer les variables d'environnement et secrets

## 6. Intégration avec Flutter
- [ ] Vérifier la compatibilité des endpoints API
- [ ] Préparer les tokens d'authentification Sanctum
- [ ] Tester la connexion frontend-backend
- [ ] Documenter les points d'intégration

## 7. Tests finaux et validation
- [ ] Tests de performance et charge
- [ ] Tests d'intégration end-to-end
- [ ] Validation de la sécurité
- [ ] Tests de compatibilité avec Flutter
