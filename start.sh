#!/bin/bash

echo "=== Démarrage du conteneur en production ==="
echo "PORT=$PORT"

# Lancer les migrations (idempotent : ne réapplique pas ce qui est déjà fait)
echo "--- Migrations de la base de données ---"
php artisan migrate --force

# Générer la config nginx avec le bon port (injecté par Render / hébergeur)
echo "--- Génération de la config nginx ---"
envsubst '${PORT}' < /etc/nginx/nginx.conf.template > /etc/nginx/sites-enabled/default
cat /etc/nginx/sites-enabled/default
echo "--- Test de la config nginx ---"
nginx -t

# Lance Reverb en arrière-plan (websocket, port interne 6001)
echo "--- Lancement de Reverb ---"
php artisan reverb:start --host=0.0.0.0 --port=6001 &
REVERB_PID=$!
sleep 2
echo "Reverb PID: $REVERB_PID"

# Lance PHP-FPM en arrière-plan (serveur de prod multi-worker FastCGI)
echo "--- Lancement de PHP-FPM ---"
php-fpm &
FPM_PID=$!
sleep 2
echo "PHP-FPM PID: $FPM_PID"

# Lance nginx au premier plan (écoute sur le port public $PORT)
echo "--- Lancement de nginx ---"
nginx -g 'daemon off;' &
NGINX_PID=$!
sleep 2
echo "Nginx PID: $NGINX_PID"

echo "=== Tous les process sont lancés (Reverb, PHP-FPM, Nginx) ==="

# Si l'un des trois process meurt, on arrête tout le conteneur
wait -n $REVERB_PID $FPM_PID $NGINX_PID
EXIT_CODE=$?
echo "Un des process s'est arrêté (code $EXIT_CODE), arrêt du conteneur."
kill $REVERB_PID $FPM_PID $NGINX_PID 2>/dev/null
exit $EXIT_CODE