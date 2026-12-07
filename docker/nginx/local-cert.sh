#!/bin/sh
# Opcjonalny zaufany certyfikat lokalny (mkcert): jeśli istnieje docker/nginx/local-certs/dev.crt i dev.key,
# zastępuje certyfikat samopodpisany z obrazu. Bez tych plików nic się nie zmienia (czysty klon repozytorium działa jak dotąd).
set -eu

src=/app/docker/nginx/local-certs

if [ -f "$src/dev.crt" ] && [ -f "$src/dev.key" ]; then
    cp "$src/dev.crt" /etc/nginx/certs/dev.crt
    cp "$src/dev.key" /etc/nginx/certs/dev.key
    echo "local-cert: używam certyfikatu z docker/nginx/local-certs (mkcert)"
else
    echo "local-cert: brak docker/nginx/local-certs, zostaje certyfikat samopodpisany z obrazu"
fi
