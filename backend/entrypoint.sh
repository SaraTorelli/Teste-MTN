#!/bin/bash
set -e

echo "Aguardando MySQL..."
for i in $(seq 1 30); do
    if wp db check --allow-root 2>/dev/null; then
        echo "MySQL disponivel."
        break
    fi
    echo "Aguardando... ($i/30)"
    sleep 2
done

if ! wp plugin is-installed advanced-custom-fields --allow-root; then
    echo "Instalando ACF..."
    wp plugin install advanced-custom-fields --activate --allow-root
fi

wp plugin activate crud-usuarios --allow-root
echo "Setup concluido."
exec "$@"