#!/usr/bin/env bash
set -Eeuo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
BASE_URL="${BASE_URL:-http://127.0.0.1:$((21000 + RANDOM % 20000))}"
API_URL="${BASE_URL}/api/v1"
ADMIN_EMAIL="${TEST_ADMIN_EMAIL:-admin@gmail.com}"
ADMIN_PASSWORD="${TEST_ADMIN_PASSWORD:-admin123}"
UPDATE_REFERENCES=false
if [[ "${1:-}" == "--update" ]]; then
    UPDATE_REFERENCES=true
elif [[ $# -gt 0 ]]; then
    printf 'Usage: %s [--update]\n' "$0" >&2
    exit 2
fi

for tool in php curl; do
    command -v "$tool" >/dev/null 2>&1 || { printf 'Dépendance manquante : %s\n' "$tool" >&2; exit 2; }
done

TMP_DIR="$(mktemp -d)"
DB_PATH="$TMP_DIR/v1.sqlite"
PORT="${BASE_URL##*:}"
SERVER_PID=''
cleanup() {
    if [[ -n "$SERVER_PID" ]]; then kill "$SERVER_PID" 2>/dev/null || true; wait "$SERVER_PID" 2>/dev/null || true; fi
    rm -rf "$TMP_DIR"
}
trap cleanup EXIT INT TERM

php -r '$pdo = new PDO("sqlite:" . $argv[1]); $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); $pdo->exec(file_get_contents($argv[2])); $pdo->exec(file_get_contents($argv[3]));' \
    "$DB_PATH" "$ROOT/database/schema.sql" "$ROOT/database/seed.sql"

(
    cd "$ROOT"
    DB_PATH="$DB_PATH" APP_DEBUG=false php -S "127.0.0.1:$PORT" -t public public/router.php
) >"$TMP_DIR/server.log" 2>&1 &
SERVER_PID=$!
for _ in $(seq 1 50); do
    if curl -fsS "$BASE_URL/connexion" -o /dev/null 2>/dev/null; then break; fi
    if ! kill -0 "$SERVER_PID" 2>/dev/null; then cat "$TMP_DIR/server.log" >&2; exit 1; fi
    sleep 0.1
done
if ! curl -fsS "$BASE_URL/connexion" -o /dev/null 2>/dev/null; then
    printf 'Le serveur de test ne répond pas sur %s\n' "$BASE_URL" >&2
    cat "$TMP_DIR/server.log" >&2
    exit 1
fi

COOKIE_JAR="$TMP_DIR/cookies.txt"
login_page="$TMP_DIR/login.html"
curl -fsS -c "$COOKIE_JAR" -b "$COOKIE_JAR" "$BASE_URL/connexion" -o "$login_page"
csrf_login="$(sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' "$login_page" | head -n 1)"
[[ -n "$csrf_login" ]] || { printf 'Impossible de récupérer le jeton CSRF de connexion.\n' >&2; exit 1; }
login_status="$(curl -sS -c "$COOKIE_JAR" -b "$COOKIE_JAR" -o "$TMP_DIR/login-response" -w '%{http_code}' \
    -H 'Content-Type: application/x-www-form-urlencoded' \
    --data-urlencode "_csrf=$csrf_login" --data-urlencode "email=$ADMIN_EMAIL" --data-urlencode "password=$ADMIN_PASSWORD" \
    "$BASE_URL/connexion")"
if [[ "$login_status" != 302 && "$login_status" != 303 ]]; then
    printf 'Connexion de test échouée (HTTP %s). Vérifie TEST_ADMIN_EMAIL/TEST_ADMIN_PASSWORD.\n' "$login_status" >&2
    exit 1
fi

loan_page="$TMP_DIR/loan-form.html"
curl -fsS -c "$COOKIE_JAR" -b "$COOKIE_JAR" "$BASE_URL/emprunts/nouveau" -o "$loan_page"
CSRF_TOKEN="$(sed -n 's/.*name="_csrf" value="\([^"]*\)".*/\1/p' "$loan_page" | head -n 1)"
[[ -n "$CSRF_TOKEN" ]] || { printf 'Impossible de récupérer le jeton CSRF après connexion.\n' >&2; exit 1; }

mkdir -p "$ROOT/tests/reference"

request() {
    local name="$1" method="$2" url="$3" body="${4:-}"
    local -a args=(curl -sS -o "$TMP_DIR/$name.body" -w '%{http_code}' -b "$COOKIE_JAR" -c "$COOKIE_JAR" -X "$method")
    if [[ "$method" != GET ]]; then args+=(-H "X-CSRF-Token: $CSRF_TOKEN"); fi
    if [[ -n "$body" ]]; then
        args+=(-H 'Content-Type: application/json' --data "$body")
    fi
    local status
    status="$("${args[@]}" "$url")"
    printf '%s\n' "$status" > "$TMP_DIR/$name.status"
    printf '%-24s HTTP %s\n' "$name" "$status"
}

assert_status() {
    local name="$1" expected="$2" actual
    actual="$(cat "$TMP_DIR/$name.status")"
    if [[ "$actual" != "$expected" ]]; then
        printf 'Échec %s : attendu HTTP %s, reçu %s. Corps :\n' "$name" "$expected" "$actual" >&2
        cat "$TMP_DIR/$name.body" >&2
        exit 1
    fi
}

normalize() {
    local name="$1"
    local source="$TMP_DIR/$name.body" target="$TMP_DIR/$name.normalized"
    if [[ "$name" == suppression_204 ]]; then : > "$target"; else
        php -r '
            $name = $argv[1];
            $data = json_decode(file_get_contents($argv[2]), true);
            if (json_last_error() !== JSON_ERROR_NONE) { fwrite(STDERR, "Réponse JSON invalide pour {$name}.\n"); exit(1); }
            $sansDates = ["emprunte_le", "echeance", "retour_prevu_le", "rendu_le"];
            $sansIds = ["detail_1", "detail_cree", "creation"];
            $sansStatut = ["liste", "detail_1", "detail_cree", "creation"];
            $statuts = ["en_cours", "en_retard", "rendu"];
            $walk = function (&$value) use (&$walk, $name, $sansDates, $sansIds, $sansStatut, $statuts) {
                if (!is_array($value)) return;
                foreach ($value as $key => &$child) {
                    if (is_string($key) && $key === "statut" && !in_array($child, $statuts, true)) {
                        fwrite(STDERR, "Statut invalide dans la réponse {$name}.\n"); exit(1);
                    }
                    if (is_string($key) && (in_array($key, $sansDates, true)
                        || (in_array($name, $sansIds, true) && $key === "id")
                        || (in_array($name, $sansStatut, true) && $key === "statut"))) unset($value[$key]);
                    else $walk($child);
                }
                unset($child);
                if (!array_is_list($value)) ksort($value);
            };
            $walk($data);
            echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), "\n";
        ' "$name" "$source" > "$target"
    fi
    if $UPDATE_REFERENCES; then
        cp "$target" "$ROOT/tests/reference/$name.json"
        printf '%s\n' "$(cat "$TMP_DIR/$name.status")" > "$ROOT/tests/reference/$name.http"
    else
        for ext in http json; do
            local actual="$TMP_DIR/$name.$ext" expected="$ROOT/tests/reference/$name.$ext"
            if [[ ! -f "$expected" ]]; then
                printf 'Référence absente : %s (lance %s --update)\n' "$expected" "$0" >&2
                exit 1
            fi
            if [[ "$ext" == http ]]; then cp "$TMP_DIR/$name.status" "$actual"; else cp "$target" "$actual"; fi
            if ! diff -u "$expected" "$actual"; then
                printf 'La référence v1 a changé pour %s.\n' "$name" >&2
                exit 1
            fi
        done
    fi
}

request liste GET "$API_URL/emprunts"
assert_status liste 200
normalize liste

request detail_1 GET "$API_URL/emprunts/1"
assert_status detail_1 200
normalize detail_1

request detail_absent GET "$API_URL/emprunts/99999"
assert_status detail_absent 404
normalize detail_absent

request validation_400 POST "$API_URL/emprunts" '{"id_client":999,"livres":[]}'
assert_status validation_400 400
normalize validation_400

request creation POST "$API_URL/emprunts" '{"id_client":25,"livres":[30]}'
assert_status creation 201
normalize creation
CREATED_ID="$(php -r '$data = json_decode(file_get_contents($argv[1]), true); if (!isset($data["id"]) || !is_numeric($data["id"])) exit(1); echo (int) $data["id"];' "$TMP_DIR/creation.body")"

request detail_cree GET "$API_URL/emprunts/$CREATED_ID"
assert_status detail_cree 200
normalize detail_cree

request conflit_409 DELETE "$API_URL/emprunts/1"
assert_status conflit_409 409
normalize conflit_409

request suppression_204 DELETE "$API_URL/emprunts/$CREATED_ID"
assert_status suppression_204 204
normalize suppression_204

printf '\nTous les tests v1 passent%s. Références : %s/tests/reference\n' \
    "$($UPDATE_REFERENCES && printf ' (références mises à jour)' || printf ' et conformes aux références')" "$ROOT"
