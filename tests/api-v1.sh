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
