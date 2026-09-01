#!/usr/bin/env bash

BASE="http://localhost:8000/api"
JAR=$(mktemp)
BODY=$(mktemp)
EMAIL="teste$(date +%s)@teste.com"

# Datas relativas a hoje (BSD date, macOS)
D3=$(date -v+3d '+%Y-%m-%d 19:00')
D30=$(date -v+30d '+%Y-%m-%d 19:00')
DPAST=$(date -v-5d '+%Y-%m-%d 19:00')

req() {
  local label="$1" expected="$2"; shift 2
  local status
  status=$(curl -s -o "$BODY" -w '%{http_code}' -b "$JAR" -c "$JAR" "$@")
  if [ "$status" = "$expected" ]; then
    echo "✅ $label → $status"
  else
    echo "❌ $label → $status (esperado $expected)"
  fi
  echo "   $(head -c 300 "$BODY")"
}

field() {
  local label="$1" expected="$2"
  local got
  got=$(jq -r '.status' "$BODY")
  if [ "$got" = "$expected" ]; then
    echo "✅ $label → status=$got"
  else
    echo "❌ $label → status=$got (esperado $expected)"
  fi
}

criar_evento() {
  curl -s -o "$BODY" -b "$JAR" -c "$JAR" -X POST "$BASE/events" \
    -H 'Content-Type: application/json' \
    -d "{\"name\":\"$1\",\"city\":\"Recife, Pernambuco, BR\",\"lat\":-8.05,\"lon\":-34.88,\"starts_at\":\"$2\"}"
  jq -r '.idEvento' "$BODY"
}

echo "=== AUTH ==="
req "register"           201 -X POST "$BASE/register" -H 'Content-Type: application/json' \
    -d "{\"name\":\"Italo\",\"email\":\"$EMAIL\",\"password\":\"senha12345\"}"
req "register duplicado" 409 -X POST "$BASE/register" -H 'Content-Type: application/json' \
    -d "{\"name\":\"Italo\",\"email\":\"$EMAIL\",\"password\":\"senha12345\"}"
req "register inválido"  422 -X POST "$BASE/register" -H 'Content-Type: application/json' \
    -d '{"name":"","email":"nao-e-email","password":"123"}'
req "me"                 200 "$BASE/me"
req "logout"             200 -X POST "$BASE/logout"
req "me sem sessão"      401 "$BASE/me"
req "login senha errada" 401 -X POST "$BASE/login" -H 'Content-Type: application/json' \
    -d "{\"email\":\"$EMAIL\",\"password\":\"errada12345\"}"
req "login"              200 -X POST "$BASE/login" -H 'Content-Type: application/json' \
    -d "{\"email\":\"$EMAIL\",\"password\":\"senha12345\"}"

echo
echo "=== GEOCODING ==="
req "busca cidade"       200 "$BASE/locations/search?q=S%C3%A3o%20Paulo"
req "busca vazia"        422 "$BASE/locations/search?q="

echo
echo "=== EVENTOS ==="
req "criar evento"       201 -X POST "$BASE/events" -H 'Content-Type: application/json' \
    -d "{\"name\":\"Show do Metallica\",\"city\":\"Recife, Pernambuco, BR\",\"lat\":-8.05,\"lon\":-34.88,\"starts_at\":\"$D3\"}"
ID=$(jq -r '.idEvento' "$BODY")
echo "   id capturado: $ID"

req "criar inválido"     422 -X POST "$BASE/events" -H 'Content-Type: application/json' \
    -d '{"name":"","city":"","lat":"abc","lon":999,"starts_at":"amanha"}'
req "listar"             200 "$BASE/events"
req "detalhe"            200 "$BASE/events/$ID"
req "detalhe inexistente" 404 "$BASE/events/99999"
req "atualizar"          200 -X PUT "$BASE/events/$ID" -H 'Content-Type: application/json' \
    -d "{\"name\":\"Show remarcado\",\"starts_at\":\"$D3\"}"

echo
echo "=== CLIMA (os 3 estados) ==="
ID_LONGE=$(criar_evento "Evento distante" "$D30")
ID_PASSADO=$(criar_evento "Evento antigo" "$DPAST")

req "clima dentro da janela" 200 "$BASE/events/$ID/weather"
field "  → esperado Disponivel" "Disponivel"

req "clima fora da janela"   200 "$BASE/events/$ID_LONGE/weather"
field "  → esperado ForaDaJanela" "ForaDaJanela"

req "clima de evento passado" 200 "$BASE/events/$ID_PASSADO/weather"
field "  → esperado Encerrado" "Encerrado"

req "clima inexistente"      404 "$BASE/events/99999/weather"

echo
echo "=== LIMPEZA ==="
req "deletar"            200 -X DELETE "$BASE/events/$ID"
req "deletar de novo"    404 -X DELETE "$BASE/events/$ID"
curl -s -o /dev/null -b "$JAR" -X DELETE "$BASE/events/$ID_LONGE"
curl -s -o /dev/null -b "$JAR" -X DELETE "$BASE/events/$ID_PASSADO"

echo
echo "=== SEM SESSÃO ==="
rm -f "$JAR"
req "eventos sem login"  401 "$BASE/events"