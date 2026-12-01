#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
DIST_DIR="${ROOT_DIR}/dist"
DEPLOY_DIR="${ROOT_DIR}/deploy-hostinger"
STAGE_DIR="$(mktemp -d "${TMPDIR:-/tmp}/humhub-hostinger-XXXXXX")"

cleanup() {
    rm -rf "${STAGE_DIR}"
}
trap cleanup EXIT

mkdir -p "${DIST_DIR}"

echo "==> 1/4 Verificando/exportando banco de dados..."
if [ "${SKIP_DB_DUMP:-0}" != "1" ]; then
    docker compose -f "${ROOT_DIR}/docker-compose.yml" exec -T db \
        mysqldump -uroot --single-transaction --routines=0 --triggers=0 --no-tablespaces \
        --add-drop-table --default-character-set=utf8mb4 humhub > "${DIST_DIR}/humhub-hostinger-raw.sql"

    python3 - "${DIST_DIR}/humhub-hostinger-raw.sql" "${DIST_DIR}/humhub-hostinger.sql" "${DIST_DIR}/humhub-hostinger.sql.gz" <<'PY'
import gzip, re, sys, pathlib
raw_p, out_p, gz_p = map(pathlib.Path, sys.argv[1:4])
txt = raw_p.read_text(encoding="utf-8", errors="replace")
txt = re.sub(r"utf8mb4_0900_(?:as_cs|bin)", "utf8mb4_bin", txt)
txt = re.sub(r"utf8mb4_0900_[a-z0-9_]+", "utf8mb4_unicode_ci", txt)
txt = re.sub(r"DEFINER=`[^`]+`@`[^`]+`\s*", "", txt)
txt = re.sub(r"^SET @@(?:GLOBAL\.GTID_PURGED|SESSION\.SQL_LOG_BIN)=.*;\n", "", txt, flags=re.MULTILINE)
out_p.write_text(txt, encoding="utf-8")
with gzip.open(gz_p, "wb", compresslevel=9) as gz:
    gz.write(txt.encode("utf-8"))
raw_p.unlink()
PY
fi

if [ ! -f "${DIST_DIR}/humhub-hostinger.sql" ]; then
    echo "ERRO: ${DIST_DIR}/humhub-hostinger.sql não encontrado." >&2
    exit 1
fi

COOKIE_KEY="$(python3 -c 'import secrets; print(secrets.token_hex(32))')"

echo "==> 2/4 Montando árvore limpa da aplicação (sem cache/assets/lixo)..."
APP_STAGE="${STAGE_DIR}/public_html"
mkdir -p "${APP_STAGE}"

rsync -a \
    --exclude='.DS_Store' \
    --exclude='Thumbs.db' \
    --exclude='.git' \
    --exclude='.env' \
    --exclude='assets/*' \
    --exclude='protected/runtime/*' \
    --exclude='demo/' \
    --exclude='docs/' \
    "${ROOT_DIR}/app/" "${APP_STAGE}/"

# Garante diretórios vazios e graváveis para o primeiro boot
mkdir -p "${APP_STAGE}/assets" \
         "${APP_STAGE}/protected/runtime/cache" \
         "${APP_STAGE}/protected/runtime/logs" \
         "${APP_STAGE}/uploads"

# Injeta .htaccess, .user.ini e .env de produção para Hostinger hPanel
cp "${DEPLOY_DIR}/.htaccess" "${APP_STAGE}/.htaccess"
cp "${DEPLOY_DIR}/.user.ini" "${APP_STAGE}/.user.ini"
sed "s|__COOKIE_KEY__|${COOKIE_KEY}|g" "${DEPLOY_DIR}/.env.hostinger" > "${APP_STAGE}/.env"

echo "==> 3/4 Gerando dist/hostinger-hpanel-public_html.zip..."
rm -f "${DIST_DIR}/hostinger-hpanel-public_html.zip"
(
    cd "${APP_STAGE}"
    zip -rq -9 "${DIST_DIR}/hostinger-hpanel-public_html.zip" .
)

echo "==> 4/4 Gerando dist/hostinger-vps-docker.zip..."
VPS_STAGE="${STAGE_DIR}/vps"
mkdir -p "${VPS_STAGE}/app" "${VPS_STAGE}/database" "${VPS_STAGE}/docker"

rsync -a --exclude='.env' --exclude='.htaccess' --exclude='.user.ini' "${APP_STAGE}/" "${VPS_STAGE}/app/"
cp "${ROOT_DIR}/Dockerfile" "${VPS_STAGE}/Dockerfile"
cp "${ROOT_DIR}/docker/php-uploads.ini" "${VPS_STAGE}/docker/php-uploads.ini"
cp "${DEPLOY_DIR}/docker-compose.prod.yml" "${VPS_STAGE}/docker-compose.prod.yml"
sed "s|__COOKIE_KEY__|${COOKIE_KEY}|g" "${DEPLOY_DIR}/.env.vps.example" > "${VPS_STAGE}/.env.vps.example"
cp "${DEPLOY_DIR}/deploy-vps.sh" "${VPS_STAGE}/deploy-vps.sh"
chmod +x "${VPS_STAGE}/deploy-vps.sh"
cp "${DIST_DIR}/humhub-hostinger.sql" "${VPS_STAGE}/database/humhub-hostinger.sql"
cp "${DIST_DIR}/GUIA-DEPLOY-HOSTINGER.md" "${VPS_STAGE}/GUIA-DEPLOY-HOSTINGER.md"

rm -f "${DIST_DIR}/hostinger-vps-docker.zip"
(
    cd "${VPS_STAGE}"
    zip -rq -9 "${DIST_DIR}/hostinger-vps-docker.zip" .
)

echo ""
echo "✅ Pacotes gerados com sucesso em ${DIST_DIR}:"
ls -lh "${DIST_DIR}"
