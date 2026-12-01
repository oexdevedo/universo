#!/usr/bin/env bash
# Importa database/humhub.sql e reinicia o runtime local do HumHub.
# Uso: ./restaurar-banco.sh
set -euo pipefail

BASE="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
RUNTIME="${HUMHUB_RUNTIME:-/home/yuri/Documents/humhub-runtime}"
DBDIR="$RUNTIME/data/db/humhub"
SQL="$BASE/database/humhub.sql"

if [ ! -x "$RUNTIME/bin/dolt" ]; then
	echo "ERRO: Dolt não encontrado em $RUNTIME/bin/dolt" >&2
	echo "Defina HUMHUB_RUNTIME=/caminho/do/runtime e tente novamente." >&2
	exit 1
fi

if [ ! -f "$SQL" ]; then
	echo "ERRO: dump não encontrado em $SQL" >&2
	exit 1
fi

echo "Parando o runtime..."
"$RUNTIME/stop.sh" || true

if [ ! -d "$DBDIR/.dolt" ]; then
	echo "Inicializando o banco 'humhub'..."
	mkdir -p "$DBDIR"
	(cd "$DBDIR" && "$RUNTIME/bin/dolt" init --name humhub --email humhub@local >/dev/null)
fi

echo "Importando o dump (isso pode levar alguns segundos)..."
(cd "$DBDIR" && "$RUNTIME/bin/dolt" sql -f "$SQL")

echo "Iniciando o runtime..."
"$RUNTIME/start.sh"

echo
echo "Restauração concluída. Acesse: http://localhost:8080"
