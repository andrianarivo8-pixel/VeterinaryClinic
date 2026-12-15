# Suivi — TP Webservices REST avec versions

**Binôme** : ……ETU 003929 - ETU 004190…………………………………………
**Classe / promotion** : ……P18B…………………………………………
**Dépôt Git** : ……………[github.com/andrianarivo8-pixel/VeterinaryClinic.git](https://github.com/andrianarivo8-pixel/VeterinaryClinic.git)…………………………………

> Remplissez ce fichier au fil du TP, après chaque partie. Il sera récupéré en fin de séance.
> Statuts possibles : `À faire` · `En cours` · `Fait` · `Bloqué`

---

## 1. Avancement

| Partie | Intitulé                        | Statut   | Temps passé (min) | Commit (hash court) |
| ------ | -------------------------------- | -------- | ------------------ | ------------------- |
| 0      | Préparation                     | fait     | 30                 |                     |
| 1      | Isoler le modèle                | fait     | 30                 | 9d0b7ee             |
| 2      | Première route API v1           | Fait     | 30                 | 6bfd5f3             |
| 3      | Codes HTTP et erreurs JSON       | Fait     | 20                 | 8a1df3b             |
| 4      | POST, PUT, DELETE                | Fait     |                  | —                   |
| 5      | Validation et format d'erreur v1 | Fait     |                  | —                   |
| 6      | Pourquoi versionner (exercice)   | À faire |                    |                     |
| 7      | Version 2                        | À faire |                    |                     |
| 8      | Dépréciation de la v1          | À faire |                    |                     |
| 9      | Documentation                    | À faire |                    |                     |
| 10     | Facultatif                       | À faire |                    |                     |

---

## 2. Preuves de fonctionnement

Collez, pour chaque partie terminée, la commande `curl` utilisée et les premières lignes de la réponse (code de statut compris).

### Partie 2 — `GET /api/v1/rendezvous`

```
COOKIE_FILE=/tmp/docteur-pet-session.txt ./tests/api-v1.sh

GET /api/v1/rendezvous       → 200 + liste JSON
GET /api/v1/rendezvous/1     → 200 + détail JSON
GET /api/v1/rendezvous/999999 → 404 + erreur JSON
```

Les routes API utilisent le modèle existant `Appointment` et la permission
`rendezvous.consulter`. Les tests unitaires de l'API v1 passent.

### Partie 3 — 404 JSON

```
COOKIE_FILE=/tmp/docteur-pet-session.txt ./tests/api-v1.sh

GET /api/v1/rendezvous/999999 → 404 + erreur JSON
GET /api/v1/inconnue          → 404 + erreur JSON
POST /api/v1/rendezvous/1     → 405 + en-tête Allow
```

Les erreurs API sont renvoyées en JSON. Une erreur interne renvoie un message
générique en `500`, sans exposer les détails techniques.

### Partie 4 — POST / PUT / DELETE

```
POST /api/v1/rendezvous       → 201 + Location
PUT /api/v1/rendezvous/1      → 200
DELETE /api/v1/rendezvous/1   → 204
```

Le `DELETE` annule le rendez-vous en passant son statut à `Annulé`, afin de
conserver l'historique. Les erreurs d'identifiant inexistant renvoient `404`.

### Partie 5 — Validation (400)

```
POST /api/v1/rendezvous avec un animal inexistant → 400
{"erreur":"L’animal sélectionné n’existe pas."}
```

La validation est partagée entre le formulaire web et l'API. Elle vérifie les
relations, la date et le statut, tout en conservant le format d'erreur v1
simple.

### Partie 7 — Liste v2 avec pagination et filtre

```
(commande + réponse)
```

### Partie 8 — En-têtes de dépréciation sur la v1

```
(commande + en-têtes reçus)
```

---

## 3. Exercice de la partie 6 : classement des changements

| # | Changement                                          | Compatible ou cassant | Justification (1 phrase) |
| - | --------------------------------------------------- | --------------------- | ------------------------ |
| 1 | Ajouter le champ `email`                          |                       |                          |
| 2 | Renommer `date_cmd` en `date_commande`          |                       |                          |
| 3 | Passer `montant` à un objet `{valeur, devise}` |                       |                          |
| 4 | Ajouter le paramètre facultatif `?statut=`       |                       |                          |
| 5 | Entourer la liste d'un objet `{ "data": [...] }`  |                       |                          |
| 6 | Renvoyer 404 au lieu d'une liste vide               |                       |                          |

---

## 4. Questions de réflexion

**Partie 2 — Que renvoie l'API quand la table est vide ? Est-ce du JSON valide ?**

Elle renvoie une liste vide `[]`. C'est un JSON valide et le code HTTP reste
`200`.

**Partie 7 — Pourquoi n'est-il pas nécessaire de dupliquer le SQL entre la v1 et la v2 ?**

La v1 et la v2 doivent utiliser le même modèle `Appointment`. Seul le format
de présentation des données change.

**Partie 7 — Où modifier le code si une nouvelle règle de validation apparaît ? Combien de fichiers sont concernés ?**

La règle doit être centralisée dans le modèle partagé. Cela évite de modifier
chaque contrôleur API et chaque formulaire séparément.

**Partie 7 — Quel changement du cahier aurait pu être ajouté à la v1 sans la casser ? Pourquoi ne l'a-t-on pas fait ?**

Un paramètre facultatif comme `?statut=` aurait pu être ajouté sans casser les
clients existants. Il est conservé pour la v2 afin de garder un contrat v1
stable.

---

## 5. Test de non-régression de la v1

| Appel testé               | Réponse identique avant/après la v2 ? (oui/non) | Si non, correction apportée |
| -------------------------- | ------------------------------------------------- | ---------------------------- |
| Liste                      |                                                   |                              |
| Un élément               |                                                   |                              |
| Élément inexistant (404) |                                                   |                              |
| Création                  |                                                   |                              |
| Validation (400)           |                                                   |                              |
| Suppression                |                                                   |                              |

---

## 6. Difficultés rencontrées

| Partie | Difficulté                                                                | Solution trouvée (ou question restée ouverte)                                                        |
| ------ | -------------------------------------------------------------------------- | ------------------------------------------------------------------------------------------------------ |
| 2      | Le sujet parle de `commandes`, mais le projet utilise `rendezvous`.    | Adaptation vers une ressource métier déjà présente dans l'application.                             |
| 2      | L'API doit respecter l'authentification et les permissions existantes.     | Utilisation de `AuthMiddleware` et `rendezvous.consulter`.                                         |
| 2      | PHPStan global rencontre une erreur interne de son serveur TCP.            | Analyse ciblée des nouveaux fichiers réussie ; problème à revoir avec la configuration de PHPStan. |
| 3      | FlightPHP utilise des gestionnaires par défaut pour les erreurs de route. | Les gestionnaires `notFound`, `methodNotFound` et `error` sont adaptés aux chemins API.         |
| 4      | La suppression physique ferait perdre l'historique médical. | `DELETE` utilise la méthode métier `annuler` et renvoie `204`. |
| 5      | Les identifiants doivent être vérifiés avant l'écriture en base. | La validation du modèle vérifie l'existence de l'animal et du vétérinaire. |

---

## 7. Usage de l'IA

L'IA est autorisée. Notez chaque usage significatif.

| Partie | Outil utilisé | Demande formulée (résumé)                                              | Réponse utilisée telle quelle, adaptée ou rejetée ?              | Vérification faite (test, lecture, curl)                       |
| ------ | -------------- | ------------------------------------------------------------------------- | -------------------------------------------------------------------- | --------------------------------------------------------------- |
| 2      | Assistant IA   | Création du contrôleur API v1, des routes, des tests et du script curl. | Adaptée au modèle réel `rendezvous`.                            | `composer test`, test ciblé PHPStan et `git diff --check`. |
| 2      | Assistant IA   | Analyse du choix de la ressource et adaptation du todo.                   | Corrigée après comparaison avec les tables et les règles métier. | Lecture du schéma et vérifications locales.                   |
| 3      | Assistant IA   | Création des réponses JSON communes et gestion des erreurs API.         | Adaptée aux mécanismes réels de FlightPHP.                        | Tests PHPUnit et analyse PHPStan ciblée.                       |
| 4      | Assistant IA   | Ajout des routes POST, PUT et DELETE pour les rendez-vous. | Adaptée pour conserver l'annulation métier. | Tests PHPUnit et vérification du script curl. |
| 5      | Assistant IA   | Partage de la validation entre le web et l'API. | Adaptée au format d'erreur simple de la v1. | Tests PHPUnit et PHPStan ciblé. |

Question : citez une proposition de l'IA que vous avez dû corriger, et expliquez l'erreur.

Une première proposition utilisait `produits` et adaptait artificiellement le
montant et le stock. Elle a été remplacée par `rendezvous`, plus cohérent avec
le sujet du projet et les règles métier.

---

## 8. Répartition du travail dans le binôme

| Membre | Parties principalement réalisées                                 | Parties relues ou testées pour l'autre                    |
| ------ | ------------------------------------------------------------------ | ---------------------------------------------------------- |
| 3929   | Préparation de l'API v1, routes de lecture, contrôleur et tests. | Vérification de la structure et des résultats des tests. |
| 4190   | Relecture prévue et validation de l'étape.                       | Tests de l'API et vérification des permissions.           |

---

## 9. Bilan

**Trois notions retenues :**

1. Une API peut réutiliser les modèles et la base du site web.
2. Une réponse API doit rester en JSON avec un code HTTP adapté.
3. Les versions permettent de faire évoluer le format sans casser les clients existants.

**Une chose à améliorer dans votre API si vous aviez deux heures de plus :**

Ajouter la gestion standardisée des erreurs API et les tests d'intégration avec
de vraies requêtes `curl` authentifiées.
