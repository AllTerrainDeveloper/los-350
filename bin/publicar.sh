#!/bin/bash
set -euo pipefail
cd "$(dirname "$0")/.."
getvar(){ php -r 'require "vendor/autoload.php"; echo Dotenv\Dotenv::parse(file_get_contents(".env"))[$argv[1]]??"";' "$1"; }
app=$(getvar DEPLOY_APP_DIR)
web=$(getvar DEPLOY_PUBLIC_DIR)
[[ "$app" =~ ^/home/u[0-9]+/domains/[a-zA-Z0-9.-]+/los-350$ && "$web" == "${app%/*}/public_html" ]] || exit 1
remote(){ ssh -o StrictHostKeyChecking=yes -o BatchMode=yes -i "$(getvar DEPLOY_SSH_KEY)" -p "$(getvar DEPLOY_PORT)" "$(getvar DEPLOY_USER)@$(getvar DEPLOY_HOST)" "$@"; }
export COPYFILE_DISABLE=1
remote "test -d '$web' && umask 077 && mkdir -p '$app'/storage/framework/{views,sessions,cache/data} '$app'/storage/logs '$app'/bootstrap/cache '$app'/datos"
tar --no-xattrs -czf - app artisan bootstrap/app.php bootstrap/providers.php bin/actualizar.php bin/diario.php bin/indexar.php bin/stats.php bin/patrimonio.php bin/seguridad.php composer.json composer.lock config resources routes vendor | remote "cd '$app' && tar -xzf -"
remote "cd '$app' && if ! test -f .env; then umask 077; printf 'APP_ENV=production\nAPP_DEBUG=false\nCACHE_STORE=file\nSESSION_DRIVER=array\nAPP_URL=%s\nAPP_KEY=base64:%s\n' '$(getvar APP_URL)' \$(openssl rand -base64 32) > .env; fi; php bin/indexar.php --editorial && php artisan view:clear"
if [[ "${1:-}" == inicial ]]; then
 tar --no-xattrs -czf - datos/{diputados,votaciones-pleno}.json | remote "cd '$app' && tar -xzf - && php bin/actualizar.php --local"
fi
remote "test -s '$app/datos/XV.sqlite' && cd '$app' && php artisan route:list >/dev/null && php bin/patrimonio.php sincronizar"
tar --no-xattrs -C public -czf - . | remote "cd '$web' && tar -xzf -"
remote "cd '$app' && php bin/seguridad.php --registrar && php bin/seguridad.php"
