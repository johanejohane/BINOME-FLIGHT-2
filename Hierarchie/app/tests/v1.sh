#!/usr/bin/env bash

set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"
REF_DIR="${REF_DIR:-/tmp}"
MODE="${1:-record}"

if [[ "$MODE" != "record" && "$MODE" != "check" ]]; then
    echo "Usage: $0 [record|check]" >&2
    exit 2
fi

command -v curl >/dev/null || { echo "curl est requis" >&2; exit 2; }
command -v php >/dev/null || { echo "php est requis" >&2; exit 2; }
mkdir -p "$REF_DIR"

work_dir="$(mktemp -d)"
created_id=""

cleanup() {
    if [[ -n "$created_id" ]]; then
        curl -sS -X DELETE "$BASE_URL/api/v1/commandes/$created_id" >/dev/null || true
    fi
    rm -rf "$work_dir"
}
trap cleanup EXIT

capture() {
    local name="$1"
    local expected_status="$2"
    shift 2

    local raw_file="$work_dir/$name.raw.json"
    local body_file="$work_dir/$name.json"
    local status

    status="$(curl -sS -o "$raw_file" -w '%{http_code}' "$@")"
    if [[ "$status" != "$expected_status" ]]; then
        echo "ECHEC $name : HTTP $status reçu, $expected_status attendu" >&2
        cat "$raw_file" >&2
        exit 1
    fi

    if [[ -s "$raw_file" ]]; then
        php -r '
            $data = json_decode(file_get_contents($argv[1]), true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                fwrite(STDERR, "Réponse JSON invalide : " . json_last_error_msg() . PHP_EOL);
                exit(1);
            }
        ' "$raw_file"
    fi

    # Les identifiants auto-incrémentés varient entre deux exécutions.
    sed -E 's/"id":[0-9]+/"id":0/g' "$raw_file" > "$body_file"
    printf '%s\n' "$status" > "$work_dir/$name.status"
}

capture liste 200 "$BASE_URL/api/v1/commandes"

capture creation 201 \
    -X POST "$BASE_URL/api/v1/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"client":"Test non-regression v1","montant":15000,"statut":"en_attente","date_cmd":"2026-12-15"}'

created_id="$(php -r '
    $data = json_decode(file_get_contents($argv[1]), true);
    if (!isset($data["id"]) || !is_int($data["id"])) {
        fwrite(STDERR, "La création n’a pas renvoyé un identifiant entier." . PHP_EOL);
        exit(1);
    }
    echo $data["id"];
' "$work_dir/creation.raw.json")"

capture element 200 "$BASE_URL/api/v1/commandes/$created_id"
capture introuvable 404 "$BASE_URL/api/v1/commandes/999999999"
capture validation 400 \
    -X POST "$BASE_URL/api/v1/commandes" \
    -H 'Content-Type: application/json' \
    -d '{"client":"","montant":-5}'
capture suppression 204 -X DELETE "$BASE_URL/api/v1/commandes/$created_id"
created_id=""

for name in liste creation element introuvable validation suppression; do
    if [[ "$MODE" == "record" ]]; then
        cp "$work_dir/$name.json" "$REF_DIR/v1_$name.json"
        cp "$work_dir/$name.status" "$REF_DIR/v1_$name.status"
    else
        diff -u "$REF_DIR/v1_$name.status" "$work_dir/$name.status"
        diff -u "$REF_DIR/v1_$name.json" "$work_dir/$name.json"
    fi
done

if [[ "$MODE" == "record" ]]; then
    echo "Références v1 enregistrées dans $REF_DIR/v1_*"
else
    echo "API v1 inchangée par rapport aux références."
fi
