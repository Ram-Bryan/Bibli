#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
TEST_DIR="$(mktemp -d "${TMPDIR:-/tmp}/bibli-v1.XXXXXX")"
DB_PATH="$TEST_DIR/biblio.sqlite"
COOKIE_JAR="$TEST_DIR/cookies.txt"
RESPONSE_BODY="$TEST_DIR/response-body.json"
RESPONSE_HEADERS="$TEST_DIR/response-headers.txt"
API_URL="${API_URL:-http://127.0.0.1:8765}"
SERVER_LOG="$TEST_DIR/server.log"
SERVER_PID=""
CSRF_TOKEN=""

source "$ROOT_DIR/tests/lib.sh"

cleanup() {
    local exit_code=$?
    if [[ -n "$SERVER_PID" ]]; then
        kill "$SERVER_PID" 2>/dev/null || true
        wait "$SERVER_PID" 2>/dev/null || true
    fi
    if [[ "$exit_code" -ne 0 && -f "$SERVER_LOG" ]]; then
        echo "--- PHP server log (last 30 lines) ---" >&2
        tail -n 30 "$SERVER_LOG" >&2
    fi
    rm -f -- "$DB_PATH" "$DB_PATH-shm" "$DB_PATH-wal" \
        "$COOKIE_JAR" "$RESPONSE_BODY" "$RESPONSE_HEADERS" \
        "$TEST_DIR/login.html" "$TEST_DIR/login-response.html" "$TEST_DIR/profile.html" "$SERVER_LOG"
    rmdir "$TEST_DIR" 2>/dev/null || true
    exit "$exit_code"
}
trap cleanup EXIT

if curl -sS --max-time 1 -o /dev/null "$API_URL/connexion" 2>/dev/null; then
    echo "A server is already responding at $API_URL; choose another TEST_PORT." >&2
    exit 1
fi

reset_db
DB_PATH="$DB_PATH" APP_DEBUG=false php -S "${API_URL#http://}" \
    -t "$ROOT_DIR/public" "$ROOT_DIR/public/router.php" > "$SERVER_LOG" 2>&1 &
SERVER_PID=$!

ready=0
for _ in $(seq 1 50); do
    if grep -q 'Development Server.*started' "$SERVER_LOG" \
        && curl -sS --max-time 1 -o /dev/null "$API_URL/connexion"; then
        ready=1
        break
    fi
    sleep 0.1
done
if [[ "$ready" -ne 1 ]]; then
    echo "The PHP test server did not start at $API_URL." >&2
    exit 1
fi

login

capture() {
    local name="$1"
    local expected_status="$2"
    local method="$3"
    local path="$4"
    local body="${5:-}"
    local reference="$ROOT_DIR/tests/reference/v1-$name.json"
    local normalized_body="$TEST_DIR/normalized-body.json"
    local current="$TEST_DIR/current-$name.json"

    appel "$method" "$path" "$body"
    if [[ "$LAST_STATUS" != "$expected_status" ]]; then
        echo "$method $path: expected HTTP $expected_status, got $LAST_STATUS." >&2
        cat "$RESPONSE_BODY" >&2
        return 1
    fi

    local content_type
    content_type="$(awk 'tolower($1) == "content-type:" {gsub("\r", "", $2); split($2, parts, ";"); value=tolower(parts[1])} END {print value}' "$RESPONSE_HEADERS")"
    if [[ "$expected_status" != "204" && "$content_type" != "application/json" ]]; then
        echo "$method $path: expected application/json, got ${content_type:-no Content-Type}." >&2
        cat "$RESPONSE_BODY" >&2
        return 1
    fi

    local body_json="null"
    if [[ -s "$RESPONSE_BODY" ]]; then
        jq -S 'walk(if type == "object" then del(.emprunte_le, .echeance, .retour_prevu_le, .rendu_le) else . end)' \
            "$RESPONSE_BODY" > "$normalized_body"
        body_json="$(<"$normalized_body")"
    fi
    jq -S -n \
        --arg status "$LAST_STATUS" \
        --arg content_type "$content_type" \
        --arg location "$LAST_LOCATION" \
        --argjson body "$body_json" \
        '{
            status: ($status | tonumber),
            content_type: (if $content_type == "" then null else $content_type end),
            location: (if $location == "" then null else $location end),
            body: $body
        }' > "$current"

    if [[ "${UPDATE_REFERENCE:-0}" == "1" ]]; then
        mkdir -p "$ROOT_DIR/tests/reference"
        cp -- "$current" "$reference"
        echo "Updated $reference"
    elif [[ ! -f "$reference" ]]; then
        echo "Missing reference: $reference. Generate references with UPDATE_REFERENCE=1 bash tests/v1.sh." >&2
        return 1
    elif ! diff -u "$reference" "$current"; then
        echo "Reference mismatch for $name." >&2
        return 1
    else
        echo "PASS $name (HTTP $LAST_STATUS)"
    fi
}

CLIENT_ID="$(sqlite3 "$DB_PATH" "
    SELECT c.id
    FROM client c
    WHERE c.supprime_le IS NULL
      AND (
          SELECT COUNT(*)
          FROM emprunt e
          JOIN emprunt_fille ef ON ef.id_emprunt = e.id
          WHERE e.id_client = c.id AND ef.rendu_le IS NULL
      ) < CAST((SELECT valeur FROM parametre WHERE cle = 'max_livres_client') AS INTEGER)
    ORDER BY c.id
    LIMIT 1
")"
BOOK_ID="$(sqlite3 "$DB_PATH" "
    SELECT l.id
    FROM livre l
    WHERE l.supprime_le IS NULL
      AND NOT EXISTS (
          SELECT 1 FROM emprunt_fille ef
          WHERE ef.id_livre = l.id AND ef.rendu_le IS NULL
      )
    ORDER BY l.id
    LIMIT 1
")"
if [[ -z "$CLIENT_ID" || -z "$BOOK_ID" ]]; then
    echo "The seed database has no available client/book pair for POST." >&2
    exit 1
fi

capture list 200 GET /api/v1/emprunts
capture detail 200 GET /api/v1/emprunts/1
capture not-found 404 GET /api/v1/emprunts/99999

CREATE_BODY="$(printf '{"id_client":%s,"livres":[%s]}' "$CLIENT_ID" "$BOOK_ID")"
capture create 201 POST /api/v1/emprunts "$CREATE_BODY"
if [[ -z "$LAST_LOCATION" ]]; then
    echo "POST succeeded without a Location header." >&2
    exit 1
fi
CREATED_ID="${LAST_LOCATION##*/}"
if [[ ! "$CREATED_ID" =~ ^[0-9]+$ ]]; then
    echo "Unexpected Location header: $LAST_LOCATION" >&2
    exit 1
fi
CREATED_PATH="$LAST_LOCATION"

capture validation 400 POST /api/v1/emprunts '{"id_client":999999,"livres":[]}'
capture cancel 204 DELETE "$CREATED_PATH"
capture conflict 409 DELETE /api/v1/emprunts/1

echo "All v1 reference tests passed."

