# Todo — TP Webservice REST avec versions

## Objectif général

Ajouter une API REST à Docteur Pet sans modifier le fonctionnement des pages
HTML. L'API utilisera les mêmes modèles et la même base SQLite que le site.

Le TP sera réalisé sur la ressource `rendezvous`. C'est une ressource métier
centrale, déjà utilisée par l'application web et disposant de règles claires :
animal, vétérinaire, date, motif et statut.

### Adaptation des exemples du sujet

| Exemple du sujet  | Ressource utilisée dans le projet  |
| ----------------- | ----------------------------------- |
| `commandes`     | `rendezvous`                                      |
| `client`        | propriétaire(s) lié(s) à l'animal                 |
| `date_cmd`      | `date_rendezvous`                                 |
| `statut`        | statut du rendez-vous                             |
| `montant`       | non applicable : aucun prix n'est porté par un rendez-vous |

La v2 ajoutera une enveloppe `data/meta`, la pagination, la recherche et des
relations présentées sous forme d'objets. Le format de prix du sujet ne sera
pas inventé, car un rendez-vous n'a pas de montant dans le modèle actuel.
La v2 renommera notamment `date_rendezvous` en `date`.

### Adaptations métier importantes

- Le modèle partagé sera `Appointment`, utilisé par les pages web et l'API.
- Un rendez-vous est lié à un animal et à un vétérinaire ; le ou les
  propriétaires sont retrouvés par la relation de l'animal.
- `DELETE /rendezvous/@id` correspondra à une annulation (`statut = Annulé`)
  afin de conserver l'historique, et non à une suppression physique.
- La lecture utilisera `rendezvous.consulter` et l'écriture
  `rendezvous.gerer`, comme les pages HTML.

## Règle de travail du binôme

À chaque passage de relais :

1. terminer les fichiers de son étape ;
2. ajouter ou mettre à jour les tests ;
3. lancer les vérifications prévues ;
4. faire un commit clair ;
5. noter le commit dans `Suivi-TP-Webservice.md` ;
6. donner à l'autre personne les fichiers et les points à vérifier.

Les deux personnes peuvent relire ou tester, mais une seule personne écrit dans
les mêmes fichiers pendant une étape.

## Étape 0 — Préparer le travail

**Responsable : 3929**

- [ ] Créer la branche `etape-webservice`.
- [ ] Vérifier que le site démarre et que `/rendezvous` fonctionne.
- [ ] Vérifier que la base SQLite contient la table `rendezvous`.
- [ ] Créer le dossier `app/Api/` et la structure prévue.
- [ ] Poser un tag de référence sur l'état actuel : `v0-web`.

**Passage de relais :** le site fonctionne et le commit de préparation est
noté dans le suivi.

## Étape 1 — Préparer le modèle partagé

**Responsable : 4190**

- [ ] Vérifier que tout le SQL des rendez-vous reste dans
  `app/Model/Appointment.php`.
- [ ] Ajouter ou compléter les méthodes nécessaires : liste, détail, création,
  modification et comptage.
- [ ] Ajouter ou centraliser la validation de l'animal, du vétérinaire, de la
  date et du statut.
- [ ] Vérifier les requêtes préparées et les valeurs numériques.
- [ ] Ajouter les tests du modèle.

**Passage de relais :** les tests du modèle passent et aucune requête SQL ne
reste dans les futures routes API.

## Étape 2 — Créer l'API v1 en lecture

**Responsable : 3929**

- [ ] Créer `app/Api/routes.php`.
- [ ] Ajouter `GET /api/v1/rendezvous`.
- [ ] Ajouter `GET /api/v1/rendezvous/@id`.
- [ ] Créer `AppointmentControllerV1`.
- [ ] Retourner du JSON avec le code `200`.
- [ ] Ajouter les premiers appels `curl` dans `tests/api-v1.sh`.

**Passage de relais :** la liste et le détail répondent en JSON valide, et les
réponses sont enregistrées dans le script de test.

## Étape 3 — Standardiser les codes HTTP et les erreurs

**Responsable : 4190**

- [ ] Créer `app/Api/Response.php` pour les réponses JSON communes.
- [ ] Retourner `404` pour un rendez-vous inexistant.
- [ ] Retourner `404` en JSON pour une route `/api` inconnue.
- [ ] Prévoir `405` pour un verbe HTTP non autorisé si Flight le permet.
- [ ] Ne jamais afficher une page HTML sur une erreur API.

**Passage de relais :** les appels `404` renvoient un JSON stable et les tests
de la v1 existants passent toujours.

## Étape 4 — Ajouter POST, PUT et DELETE

**Responsable : 3929**

- [ ] Ajouter `POST /api/v1/rendezvous` avec réponse `201`.
- [ ] Ajouter l'en-tête `Location` après une création.
- [ ] Ajouter `PUT /api/v1/rendezvous/@id` avec réponses `200`, `400` ou `404`.
- [ ] Ajouter `DELETE /api/v1/rendezvous/@id` pour annuler le rendez-vous,
  avec réponse `204` ou `404`.
- [ ] Vérifier qu'un rendez-vous inexistant n'est jamais modifié ou annulé.
- [ ] Compléter `tests/api-v1.sh` avec les appels d'écriture.

**Passage de relais :** les changements visibles dans l'API apparaissent aussi
dans la page web `/rendezvous`.

## Étape 5 — Partager la validation

**Responsable : 4190**

- [ ] Utiliser la même validation pour les formulaires web et l'API v1.
- [ ] Refuser un animal ou un vétérinaire inexistant.
- [ ] Refuser une date vide ou invalide.
- [ ] Refuser un statut qui ne fait pas partie des statuts autorisés.
- [ ] Retourner `400` avec le format v1 :
  `{ "erreur": "message" }`.
- [ ] Ajouter les tests des erreurs de validation.

**Passage de relais :** une règle modifiée dans le modèle est appliquée à la
fois au site et à l'API.

## Étape 6 — Faire le bilan de compatibilité

**Responsable : les deux, sans modifier le code**

- [ ] Classer les changements compatibles et cassants dans le suivi.
- [ ] Décider que la version sera indiquée dans l'URL.
- [ ] Écrire le contrat exact de la v2 avant de la coder.
- [ ] Sauvegarder les réponses actuelles de la v1 dans `tests/fixtures/`.

**Passage de relais :** le format v2 est validé par les deux membres avant le
début du développement.

## Étape 7 — Créer l'API v2

**Responsable : 3929**

- [ ] Créer `AppointmentPresenterV1` sans modifier le format de la v1.
- [ ] Créer `AppointmentPresenterV2`.
- [ ] Ajouter `GET /api/v2/rendezvous`.
- [ ] Ajouter `GET /api/v2/rendezvous/@id`.
- [ ] Ajouter `page`, `limite` et `meta.total`.
- [ ] Ajouter la recherche `q` et le filtre `statut`.
- [ ] Présenter l'animal, le vétérinaire et les propriétaires comme des
  objets ou listes identifiables, y compris en cas d'homonymes.
- [ ] Retourner les erreurs v2 sous la forme `code`, `message` et `champs`.
- [ ] Créer `tests/api-v2.sh`.

**Passage de relais :** la v2 respecte son contrat et les réponses v1 restent
identiques.

## Étape 8 — Déprécier la v1

**Responsable : 4190**

- [ ] Créer `DeprecationMiddleware`.
- [ ] Ajouter les en-têtes `Deprecation`, `Sunset` et `Link` uniquement à la v1.
- [ ] Vérifier que la v2 ne reçoit pas ces en-têtes.
- [ ] Tester `/api/v9/rendezvous` et obtenir une erreur JSON `404`.

**Passage de relais :** la v1 fonctionne encore, mais annonce clairement son
remplacement par la v2.

## Étape 9 — Documentation et tests finaux

**Responsable : 3929**

- [ ] Créer `docs/API.md`.
- [ ] Documenter les routes v1 et v2, les paramètres et les codes HTTP.
- [ ] Ajouter un exemple `curl` pour chaque route principale.
- [ ] Documenter les différences entre v1 et v2.
- [ ] Expliquer comment migrer un client v1 vers v2 en cinq lignes maximum.

**Responsable : 4190 après livraison de 3929**

- [ ] Relire la documentation avec un test réel.
- [ ] Vérifier les scripts `tests/api-v1.sh` et `tests/api-v2.sh`.
- [ ] Vérifier les droits d'accès aux routes API.
- [ ] Corriger les erreurs découvertes sans modifier le contrat v1.

## Étape 10 — Livraison commune

**Responsables : les deux**

- [ ] Recréer la base SQLite depuis zéro.
- [ ] Lancer les tests PHP et les scripts `curl`.
- [ ] Vérifier `git diff` et les fichiers sensibles.
- [ ] Mettre à jour `Suivi-TP-Webservice.md`.
- [ ] Ajouter un commit par étape importante.
- [ ] Poser le tag final `v1.0-api`.

## Vérifications obligatoires à chaque étape

```bash
composer test
composer analyse
git diff --check
```

Pour une API, ajouter aussi l'appel `curl` correspondant à l'étape. Une étape
ne doit pas être marquée comme terminée si le test associé n'a pas été réalisé.
