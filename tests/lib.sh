#!/usr/bin/env bash

ROOT_DIR="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/.." && pwd)"
API_URL="${API_URL:-http://127.0.0.1:8765}"
COOKIE_JAR="${COOKIE_JAR:?Set COOKIE_JAR to a temporary cookie-jar path}"
RESPONSE_BODY="${RESPONSE_BODY:?Set RESPONSE_BODY to a temporary response-body path}"
RESPONSE_HEADERS="${RESPONSE_HEADERS:?Set RESPONSE_HEADERS to a temporary response-headers path}"

reset_db() {
    if [[ -z "${DB_PATH:-}" ]]; then
        echo "DB_PATH must point to a dedicated test database." >&2
        return 1
    fi

    local database_path
    database_path="$(realpath -m "$DB_PATH")"
    local production_database
    production_database="$(realpath -m "$ROOT_DIR/data/biblio.db")"
    if [[ "$database_path" == "$production_database" ]]; then
        echo "Refusing to reset the production/development database." >&2
        return 1
    fi

    rm -f -- "$DB_PATH"
    sqlite3 "$DB_PATH" < "$ROOT_DIR/database/schema.sql"
    sqlite3 "$DB_PATH" < "$ROOT_DIR/database/seed.sql"
}

login() {
    local email="${TEST_EMAIL:-admin@gmail.com}"
    local password="${TEST_PASSWORD:-admin123}"
    local form="$TEST_DIR/login.html"
    local status

    curl -fsS -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
        "$API_URL/connexion" -o "$form"
    local csrf
    csrf="$(grep -oP 'name="_csrf" value="\K[^"]+' "$form" | head -n1)"
    if [[ -z "$csrf" ]]; then
        echo "Could not read the login CSRF token." >&2
        return 1
    fi

    status="$(curl -sS -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
        -o "$TEST_DIR/login-response.html" \
        -w '%{http_code}' \
        --data-urlencode "_csrf=$csrf" \
        --data-urlencode "email=$email" \
        --data-urlencode "password=$password" \
        "$API_URL/connexion")"
    if [[ "$status" != "303" ]]; then
        echo "Login failed with HTTP $status." >&2
        return 1
    fi

    curl -fsS -b "$COOKIE_JAR" -c "$COOKIE_JAR" \
        "$API_URL/profil" -o "$TEST_DIR/profile.html"
    CSRF_TOKEN="$(grep -oP 'name="_csrf" value="\K[^"]+' "$TEST_DIR/profile.html" | head -n1)"
    if [[ -z "$CSRF_TOKEN" ]]; then
        echo "Could not read the authenticated-session CSRF token." >&2
        return 1
    fi
}

appel() {
    local method="${1^^}"
    local path="$2"
    local body="${3:-}"
    local args=(
        -sS
        -b "$COOKIE_JAR"
        -c "$COOKIE_JAR"
        -D "$RESPONSE_HEADERS"
        -o "$RESPONSE_BODY"
        -w '%{http_code}'
        -X "$method"
    )

    if [[ "$method" == "POST" || "$method" == "PUT" || "$method" == "DELETE" ]]; then
        args+=(-H "X-CSRF-Token: $CSRF_TOKEN")
    fi
    if [[ -n "$body" ]]; then
        args+=(-H 'Content-Type: application/json' --data "$body")
    fi

    LAST_STATUS="$(curl "${args[@]}" "$API_URL$path")"
    LAST_LOCATION="$(awk 'tolower($1) == "location:" {gsub("\r", "", $2); value=$2} END {print value}' "$RESPONSE_HEADERS")"
}

