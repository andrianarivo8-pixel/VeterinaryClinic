# Tests du Webservice v1

## Prérequis

1. Démarrer le serveur :

```bash
php -S localhost:8000 -t public
```

2. Se connecter à l'application et enregistrer la session dans :

```text
/tmp/docteur-pet-session.txt
```

## Lancer les tests

Depuis la racine du projet :

```bash
COOKIE_FILE=/tmp/docteur-pet-session.txt ./tests/api-v1.sh
```

## Tests réalisés

| Requête | Résultat attendu |
|---|---|
| `GET /api/v1/rendezvous` | Code `200` et liste JSON |
| `GET /api/v1/rendezvous/1` | Code `200` et détail JSON |
| `GET /api/v1/rendezvous/999999` | Code `404` et erreur JSON |
| `GET /api/v1/inconnue` | Code `404` et erreur JSON |
| `POST /api/v1/rendezvous/1` | Code `405` et en-tête `Allow` |
| `POST /api/v1/rendezvous` | Code `201` et en-tête `Location` |
| `PUT /api/v1/rendezvous/1` | Code `200` |
| `DELETE /api/v1/rendezvous/1` | Code `204`, rendez-vous annulé |
| `POST /api/v1/rendezvous` avec un animal inexistant | Code `400` et `{ "erreur": "..." }` |

## Vérifications complémentaires

```bash
composer test
composer analyse
git diff --check
```

L'API nécessite un utilisateur connecté possédant la permission
`rendezvous.consulter`.
