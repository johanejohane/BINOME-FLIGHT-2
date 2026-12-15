#!/usr/bin/env bash

set -euo pipefail

BASE_URL="${BASE_URL:-http://localhost:8000}"

command -v curl >/dev/null || { echo "curl est requis" >&2; exit 2; }
command -v php >/dev/null || { echo "php est requis" >&2; exit 2; }

work_dir="$(mktemp -d)"
trap 'rm -rf "$work_dir"' EXIT

capture() {
    local name="$1"
    local expected_status="$2"
    local url="$3"
    local status

    status="$(curl -sS -o "$work_dir/$name.json" -w '%{http_code}' "$url")"
    if [[ "$status" != "$expected_status" ]]; then
        echo "ECHEC $name : HTTP $status reçu, $expected_status attendu" >&2
        cat "$work_dir/$name.json" >&2
        exit 1
    fi
}

capture liste 200 "$BASE_URL/api/v2/commandes"
capture pagination 200 "$BASE_URL/api/v2/commandes?page=1&limite=2&statut=en_attente"
capture validation 400 "$BASE_URL/api/v2/commandes?page=0&limite=101&statut=inconnu"

php -r '
    function lireJson(string $fichier): array {
        $data = json_decode(file_get_contents($fichier), true);
        if (!is_array($data)) {
            fwrite(STDERR, "Réponse JSON invalide dans $fichier" . PHP_EOL);
            exit(1);
        }
        return $data;
    }

    function verifierCommande(array $commande): void {
        $cles = ["id", "client", "montant", "statut", "date_commande"];
        foreach ($cles as $cle) {
            if (!array_key_exists($cle, $commande)) {
                fwrite(STDERR, "Champ v2 manquant : $cle" . PHP_EOL);
                exit(1);
            }
        }
        if (isset($commande["date_cmd"])) {
            fwrite(STDERR, "Le champ v1 date_cmd ne doit pas être exposé en v2" . PHP_EOL);
            exit(1);
        }
        if (
            !is_array($commande["montant"])
            || !is_int($commande["montant"]["valeur"] ?? null)
            || ($commande["montant"]["devise"] ?? null) !== "MGA"
        ) {
            fwrite(STDERR, "Format du montant v2 incorrect" . PHP_EOL);
            exit(1);
        }
    }

    $liste = lireJson($argv[1]);
    if (!isset($liste["data"], $liste["meta"]) || !is_array($liste["data"])) {
        fwrite(STDERR, "Enveloppe de liste v2 incorrecte" . PHP_EOL);
        exit(1);
    }
    foreach ($liste["data"] as $commande) {
        verifierCommande($commande);
    }

    $pagination = lireJson($argv[2]);
    if (
        ($pagination["meta"]["page"] ?? null) !== 1
        || ($pagination["meta"]["limite"] ?? null) !== 2
        || count($pagination["data"] ?? []) > 2
    ) {
        fwrite(STDERR, "Métadonnées de pagination incorrectes" . PHP_EOL);
        exit(1);
    }
    foreach ($pagination["data"] as $commande) {
        verifierCommande($commande);
        if ($commande["statut"] !== "en_attente") {
            fwrite(STDERR, "Le filtre statut n’est pas respecté" . PHP_EOL);
            exit(1);
        }
    }

    $validation = lireJson($argv[3]);
    $erreur = $validation["erreur"] ?? null;
    if (
        ($erreur["code"] ?? null) !== "VALIDATION"
        || !is_string($erreur["message"] ?? null)
        || !isset(
            $erreur["champs"]["page"],
            $erreur["champs"]["limite"],
            $erreur["champs"]["statut"]
        )
    ) {
        fwrite(STDERR, "Format de l’erreur v2 incorrect" . PHP_EOL);
        exit(1);
    }
' "$work_dir/liste.json" "$work_dir/pagination.json" "$work_dir/validation.json"

echo "API v2 : liste, pagination, filtre et validation OK."
