#!/bin/sh
set -u
while true; do
    php bin/console app:reservations:expirer --env=prod --no-debug || echo "Échec du traitement des expirations ; nouvel essai dans une minute." >&2
    sleep 60
done