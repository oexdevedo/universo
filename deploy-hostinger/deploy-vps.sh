#!/usr/bin/env bash
set -euo pipefail

if [ ! -f .env ]; then
    cp .env.vps.example .env
    echo "⚠️  Arquivo .env criado a partir de .env.vps.example."
    echo "   Edite APP_DOMAIN, MYSQL_PASSWORD e MYSQL_ROOT_PASSWORD no .env e rode ./deploy-vps.sh novamente."
    exit 1
fi

set -a
source .env
set +a

mkdir -p app/assets app/protected/runtime app/uploads
chmod -R 775 app/assets app/protected/runtime app/uploads

echo "🚀 Subindo containers em produção..."
docker compose -f docker-compose.prod.yml up -d --build

echo "⏳ Aguardando banco de dados ficar pronto..."
sleep 8

if [ "${APP_DOMAIN:-:80}" != ":80" ]; then
    BASE_URL="https://${APP_DOMAIN}"
    echo "🌐 Atualizando URL Base no banco para ${BASE_URL}..."
    docker compose -f docker-compose.prod.yml exec -T db \
        mysql -uroot "-p${MYSQL_ROOT_PASSWORD}" "${MYSQL_DATABASE:-humhub}" \
        -e "UPDATE setting SET value='${BASE_URL}' WHERE module_id='base' AND name='baseUrl';"
fi

docker compose -f docker-compose.prod.yml exec -T app php /app/public/protected/yii cache/flush-all || true

echo "✅ Deploy concluído! Acesse: ${BASE_URL:-http://SEU_IP_DA_VPS}"
