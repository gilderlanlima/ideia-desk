#!/usr/bin/env bash
# Instala o Ideia Desk com Docker (Linux e macOS). Rode na pasta do projeto: bash instalar.sh
set -euo pipefail
cd "$(dirname "$0")"

command -v docker >/dev/null || { echo "Instale o Docker antes: https://docs.docker.com/engine/install/"; exit 1; }
docker compose version >/dev/null 2>&1 || { echo "Falta o Docker Compose (docker compose)."; exit 1; }
docker info >/dev/null 2>&1 || { echo "O Docker não está em execução ou seu usuário não tem acesso (tente com sudo)."; exit 1; }

ask() { # variavel pergunta padrao
    local value="${!1:-}"
    if [ -z "$value" ]; then read -r -p "$2${3:+ [$3]}: " value || true; fi
    printf -v "$1" '%s' "${value:-$3}"
}
secret() { head -c 32 /dev/urandom | od -An -tx1 | tr -d ' \n'; }

if [ -f .env ]; then
    echo "Já existe um .env: mantendo a configuração e só atualizando o sistema."
else
    ask APP_OWNER "Nome da sua empresa" "Minha Empresa"
    ask APP_DOMAIN "Domínio para HTTPS automático (deixe vazio para testar sem domínio)" ""
    if [ -n "$APP_DOMAIN" ]; then
        url="https://$APP_DOMAIN"; bind="127.0.0.1:8080"; secure=true
        files="docker/production/docker-compose.yml:docker/production/https.yml"
    else
        ask PORT "Porta" "8080"
        url="http://localhost:$PORT"; bind="$PORT"; secure=false
        files="docker/production/docker-compose.yml"
    fi
    ask APP_URL "Endereço pelo qual as pessoas vão acessar" "$url"
    umask 077
    cat > .env <<ENV
COMPOSE_FILE=$files
COMPOSE_PATH_SEPARATOR=:
APP_NAME="Ideia Desk"
APP_OWNER="$APP_OWNER"
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(head -c 32 /dev/urandom | base64)
APP_URL=$APP_URL
APP_DOMAIN=$APP_DOMAIN
APP_BIND=$bind
APP_LOCALE=pt_BR
APP_FALLBACK_LOCALE=pt_BR
LOG_CHANNEL=stack
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=ideiadesk
DB_USERNAME=ideiadesk
DB_PASSWORD=$(secret)
DB_ROOT_PASSWORD=$(secret)
SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=$secure
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=log
ENV
fi

compose() { docker compose --env-file .env $(sed -n 's/^COMPOSE_FILE=//p' .env | tr ':' '\n' | sed 's/^/-f /') "$@"; }
artisan() { compose exec -T -u www-data app php artisan "$@"; }

echo "Baixando e montando o sistema (na primeira vez leva alguns minutos)..."
compose up -d --build

echo "Preparando o banco de dados..."
for i in $(seq 1 30); do artisan migrate --force && break; [ "$i" = 30 ] && { echo "O banco não respondeu. Veja: docker logs ideiadesk-db"; exit 1; }; sleep 5; done
artisan db:seed --force
artisan optimize

# Cria o administrador só se ainda não houver. ADMIN_NAME, ADMIN_EMAIL e ADMIN_PASSWORD são opcionais.
tty=""; [ -t 0 ] || tty="-T"
until compose exec $tty -u www-data -e ADMIN_NAME -e ADMIN_EMAIL -e ADMIN_PASSWORD app php artisan ideiadesk:admin --if-missing; do
    [ -t 0 ] || exit 1
    unset ADMIN_NAME ADMIN_EMAIL ADMIN_PASSWORD
done

echo; echo "Pronto! Acesse: $(sed -n 's/^APP_URL=//p' .env)"
