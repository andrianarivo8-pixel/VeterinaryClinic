#!/usr/bin/env bash

set -u

BASE_URL="${BASE_URL:-http://localhost:8000}"
COOKIE_FILE="${COOKIE_FILE:-/tmp/docteur-pet-session.txt}"

echo "Liste des rendez-vous :"
curl -i --cookie "$COOKIE_FILE" "$BASE_URL/api/v1/rendezvous"

echo
echo "Détail du rendez-vous 1 :"
curl -i --cookie "$COOKIE_FILE" "$BASE_URL/api/v1/rendezvous/1"

echo
echo "Rendez-vous inexistant :"
curl -i --cookie "$COOKIE_FILE" "$BASE_URL/api/v1/rendezvous/999999"

echo
echo "Route API inexistante :"
curl -i --cookie "$COOKIE_FILE" "$BASE_URL/api/v1/inconnue"

echo
echo "Méthode HTTP non autorisée :"
curl -i -X POST --cookie "$COOKIE_FILE" "$BASE_URL/api/v1/rendezvous/1"

echo
echo "Création d'un rendez-vous :"
curl -i -X POST \
  -H 'Content-Type: application/json' \
  --cookie "$COOKIE_FILE" \
  -d '{"id_animal":1,"id_veterinaire":1,"date_rendezvous":"2026-12-21T11:00","motif":"Contrôle","statut":"En attente"}' \
  "$BASE_URL/api/v1/rendezvous"

echo
echo "Modification du rendez-vous 1 :"
curl -i -X PUT \
  -H 'Content-Type: application/json' \
  --cookie "$COOKIE_FILE" \
  -d '{"id_animal":1,"id_veterinaire":1,"date_rendezvous":"2026-12-22T12:00","motif":"Contrôle annuel","statut":"Confirmé"}' \
  "$BASE_URL/api/v1/rendezvous/1"

echo
echo "Annulation du rendez-vous 1 :"
curl -i -X DELETE --cookie "$COOKIE_FILE" "$BASE_URL/api/v1/rendezvous/1"

echo
echo "Données invalides :"
curl -i -X POST \
  -H 'Content-Type: application/json' \
  --cookie "$COOKIE_FILE" \
  -d '{"id_animal":999999,"id_veterinaire":1,"date_rendezvous":"2026-12-21T11:00","motif":"","statut":"En attente"}' \
  "$BASE_URL/api/v1/rendezvous"
