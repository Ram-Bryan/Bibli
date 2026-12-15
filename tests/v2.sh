#!/usr/bin/env bash
set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
COOKIE_JAR="${COOKIE_JAR:-}"
API_URL="${BASE_URL%/}/api/v2/emprunts"
RESULT_DIR="${RESULT_DIR:-$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")" && pwd)/results}"
TMP_DIR="$(mktemp -d)"
trap 'rm -rf "$TMP_DIR"' EXIT
mkdir -p "$RESULT_DIR"

if [[ -z "$COOKIE_JAR" || ! -f "$COOKIE_JAR" ]]; then
    echo "Définissez COOKIE_JAR avec un fichier de cookies contenant une session utilisateur valide." >&2
    exit 2
fi

appel() {
    local nom="$1"
    local url="$2"
    local code
    local fichier="v2-$nom"

    code="$(curl -sS -b "$COOKIE_JAR" -D "$TMP_DIR/$nom.headers" -o "$TMP_DIR/$nom.json" -w '%{http_code}' "$url")"
    printf '%s' "$code" > "$TMP_DIR/$nom.code"
    cp -- "$TMP_DIR/$nom.json" "$RESULT_DIR/$fichier.json"
    cp -- "$TMP_DIR/$nom.headers" "$RESULT_DIR/$fichier.headers"
    printf '\n--- %s (HTTP %s) ---\n' "$nom" "$code"
    cat "$TMP_DIR/$nom.headers"
    printf '\n'
    cat "$TMP_DIR/$nom.json"
    printf '\nFichiers enregistrés : %s et %s\n' \
        "$RESULT_DIR/$fichier.json" "$RESULT_DIR/$fichier.headers"
}

verifier_code() {
    local nom="$1"
    local attendu="$2"
    local obtenu
    obtenu="$(cat "$TMP_DIR/$nom.code")"
    if [[ "$obtenu" != "$attendu" ]]; then
        echo "Échec: $nom devait répondre HTTP $attendu (reçu $obtenu)." >&2
        cat "$TMP_DIR/$nom.json" >&2
        exit 1
    fi
}

php_verifier() {
    php -r "$1" "$TMP_DIR/$2.json"
}

appel page1 "$API_URL?page=1&limite=2"
verifier_code page1 200
php_verifier '
$data = json_decode(file_get_contents($argv[1]), true);
if (!is_array($data)
    || !isset($data["data"], $data["meta"])
    || count($data["data"]) > 2
    || $data["meta"]["page"] !== 1
    || $data["meta"]["limite"] !== 2
    || !isset($data["meta"]["total"])) {
    fwrite(STDERR, "Réponse paginée invalide.\n");
    exit(1);
}
' page1

appel page2 "$API_URL?page=2&limite=2"
verifier_code page2 200
php -r '
$premiere = json_decode(file_get_contents($argv[1]), true);
$seconde = json_decode(file_get_contents($argv[2]), true);
if (!isset($premiere["data"][0]["id"], $seconde["data"][0]["id"])
    || $premiere["data"][0]["id"] === $seconde["data"][0]["id"]
    || $seconde["meta"]["page"] !== 2) {
    fwrite(STDERR, "La deuxième page ne contient pas les résultats attendus.\n");
    exit(1);
}
' "$TMP_DIR/page1.json" "$TMP_DIR/page2.json"

appel filtre "$API_URL?page=1&limite=10&statut=en_retard"
verifier_code filtre 200
php_verifier '
$data = json_decode(file_get_contents($argv[1]), true);
if (!is_array($data)
    || empty($data["data"])
    || count(array_filter($data["data"], static function ($item) {
        return ($item["statut"] ?? null) !== "en_retard";
    })) > 0) {
    fwrite(STDERR, "Le filtre de statut n’est pas appliqué.\n");
    exit(1);
}
' filtre

php -r '
$data = json_decode(file_get_contents($argv[1]), true);
$premier = $data["data"][0] ?? null;
if (!is_array($premier)
    || !is_array($premier["client"] ?? null)
    || !isset($premier["client"]["id"], $premier["client"]["nom"], $premier["client"]["prenom"])
    || !isset($premier["date_emprunt"])
    || isset($premier["emprunte_le"])) {
    fwrite(STDERR, "Les champs composés ou la date v2 sont incorrects.\n");
    exit(1);
}
' "$TMP_DIR/page1.json"
ID="$(php -r '$data = json_decode(file_get_contents($argv[1]), true); echo $data["data"][0]["id"] ?? "";' "$TMP_DIR/page1.json")"
appel detail "$API_URL/$ID"
verifier_code detail 200
php_verifier '
$data = json_decode(file_get_contents($argv[1]), true);
$ligne = $data["lignes"][0] ?? null;
if (!is_array($ligne)
    || !is_array($ligne["livre"] ?? null)
    || !isset($ligne["livre"]["id"], $ligne["livre"]["titre"])) {
    fwrite(STDERR, "Le livre du détail doit être un objet composé.\n");
    exit(1);
}
' detail

appel filtre_invalide "$API_URL?statut=inconnu"
verifier_code filtre_invalide 400
php_verifier '
$data = json_decode(file_get_contents($argv[1]), true);
$erreur = $data["erreur"] ?? [];
if (($erreur["code"] ?? null) !== "PARAMETRE_INVALIDE"
    || !isset($erreur["message"])
    || !isset($erreur["champs"]["statut"])) {
    fwrite(STDERR, "Format d’erreur v2 invalide.\n");
    exit(1);
}
' filtre_invalide

echo "Tests v2 réussis."
