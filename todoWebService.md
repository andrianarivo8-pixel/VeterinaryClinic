# Todo Webservice — Répartition des tâches

## Étape 0 — Préparation

**Responsable : 3929**

- [x] Créer la branche `etape-webservice`.
- [x] Vérifier que `/rendezvous` fonctionne.
- [x] Vérifier la table `rendezvous`.
- [ ] Créer la structure `app/Api/`.
- [x] Créer le tag de référence `v0-web`.

## Étape 1 — Modèle partagé

**Responsable : 4190**

- [x] Vérifier le modèle `Appointment`.
- [x] Préparer les méthodes liste, détail, création, modification et comptage.
- [x] Centraliser la validation de l'animal, du vétérinaire, de la date et du statut.
- [x] Ajouter les tests du modèle.

## Étape 2 — API v1 en lecture

**Responsable : 3929**

- [x] Créer les routes API.
- [x] Ajouter `GET /api/v1/rendezvous`.
- [x] Ajouter `GET /api/v1/rendezvous/@id`.
- [x] Créer `AppointmentControllerV1`.
- [x] Retourner des réponses JSON en `200`.
- [x] Ajouter les tests `curl` de lecture.

## Étape 3 — Erreurs et codes HTTP

**Responsable : 4190**

- [ ] Créer les réponses JSON communes.
- [ ] Gérer les erreurs `400`, `404`, `405` et `500`.
- [ ] Retourner une erreur JSON pour les routes API inconnues.
- [ ] Empêcher l'affichage d'une page HTML pour une erreur API.
- [ ] Ajouter les tests d'erreur.

## Étape 4 — Écriture API v1

**Responsable : 3929**

- [ ] Ajouter `POST /api/v1/rendezvous` avec réponse `201`.
- [ ] Ajouter l'en-tête `Location`.
- [ ] Ajouter `PUT /api/v1/rendezvous/@id`.
- [ ] Ajouter `DELETE /api/v1/rendezvous/@id`.
- [ ] Faire correspondre DELETE à l'annulation du rendez-vous.
- [ ] Vérifier que les changements apparaissent dans `/rendezvous`.
- [ ] Compléter les tests d'écriture.

## Étape 5 — Validation commune

**Responsable : 4190**

- [ ] Utiliser la même validation pour le web et l'API.
- [ ] Refuser un animal ou un vétérinaire inexistant.
- [ ] Refuser une date vide ou invalide.
- [ ] Refuser un statut invalide.
- [ ] Retourner les erreurs v1 au format `{ "erreur": "message" }`.
- [ ] Ajouter les tests de validation.

## Étape 6 — Contrat des versions

**Responsables : 3929 et 4190**

- [ ] Classer les changements compatibles et incompatibles.
- [ ] Figer le format des réponses v1.
- [ ] Définir le contrat exact de la v2.
- [ ] Sauvegarder des réponses v1 dans `tests/fixtures/`.

## Étape 7 — API v2

**Responsable : 3929**

- [ ] Créer `AppointmentPresenterV1`.
- [ ] Créer `AppointmentPresenterV2`.
- [ ] Ajouter `GET /api/v2/rendezvous`.
- [ ] Ajouter `GET /api/v2/rendezvous/@id`.
- [ ] Ajouter `data`, `meta`, `page`, `limite` et `total`.
- [ ] Ajouter la recherche `q` et le filtre `statut`.
- [ ] Renommer `date_rendezvous` en `date` dans la v2.
- [ ] Présenter l'animal, le vétérinaire et les propriétaires avec leurs identifiants.
- [ ] Ajouter les erreurs v2 avec `code`, `message` et `champs`.
- [ ] Créer les tests `tests/api-v2.sh`.

## Étape 8 — Dépréciation de la v1

**Responsable : 4190**

- [ ] Créer `DeprecationMiddleware`.
- [ ] Ajouter les en-têtes `Deprecation`, `Sunset` et `Link` à la v1.
- [ ] Vérifier que la v2 ne reçoit pas ces en-têtes.
- [ ] Tester une version API inexistante avec une réponse JSON `404`.

## Étape 9 — Documentation et revue

**Responsable principal : 3929**

- [ ] Créer `docs/API.md`.
- [ ] Documenter les routes v1 et v2.
- [ ] Ajouter les exemples `curl`.
- [ ] Documenter les différences entre v1 et v2.

**Revue : 4190**

- [ ] Tester la documentation avec de vrais appels.
- [ ] Vérifier les scripts API.
- [ ] Vérifier les permissions des routes.
- [ ] Corriger les problèmes sans casser la v1.

## Étape 10 — Livraison

**Responsables : 3929 et 4190**

- [ ] Recréer la base SQLite.
- [ ] Lancer `composer test`.
- [ ] Lancer `composer analyse`.
- [ ] Exécuter les scripts `curl`.
- [ ] Vérifier `git diff --check`.
- [ ] Mettre à jour `Suivi-TP-Webservice.md`.
- [ ] Créer le tag final `v1.0-api`.
