#!/usr/bin/env bash
#
# Étape 7 : vérifier qu'un utilisateur ne peut pas changer son rôle depuis le profil.
#
# Le script se connecte, puis envoie au formulaire de profil des champs « en trop »
# (role, is_admin, user_role) comme le ferait un utilisateur malveillant,
# et vérifie dans la base que le rôle n'a pas bougé.
#
# Usage (depuis la racine du projet, serveur déjà lancé) :
#   bash tests/test_profile_role.sh
#   TEST_USER=user3 BASE_URL=http://localhost:8080 bash tests/test_profile_role.sh
#
# Variables : BASE_URL, TEST_USER, TEST_PASSWORD, DB_FILE
# Le script ne modifie ni le nom, ni l'e-mail, ni le mot de passe du compte testé.

BASE_URL="${BASE_URL:-http://localhost:8000}"
TEST_USER="${TEST_USER:-demo_user}"
TEST_PASSWORD="${TEST_PASSWORD:-Demo1234!}"
DB_FILE="${DB_FILE:-app/database.sqlite}"

JAR="$(mktemp)"
trap 'rm -f "$JAR"' EXIT

FAILS=0
pass() { echo "  [OK]    $1"; }
fail() { echo "  [ÉCHEC] $1"; FAILS=$((FAILS + 1)); }

command -v curl >/dev/null || { echo "curl est requis."; exit 2; }
command -v php  >/dev/null || { echo "php est requis (lecture de la base)."; exit 2; }
[ -f "$DB_FILE" ] || { echo "Base introuvable : $DB_FILE (lancez le script depuis la racine du projet)."; exit 2; }

# Lecture d'une valeur dans la base : db "SELECT ..." "paramètre"
db() {
    php -r '
        $pdo = new PDO("sqlite:" . $argv[1]);
        $stmt = $pdo->prepare($argv[2]);
        $stmt->execute([$argv[3]]);
        echo $stmt->fetchColumn();
    ' "$DB_FILE" "$1" "$2"
}

# Extrait le jeton CSRF d'une page HTML (le champ est écrit sur plusieurs lignes)
csrf() {
    tr '\n' ' ' | grep -oE 'name="csrf_token"[[:space:]]+value="[a-f0-9]+"' | head -1 \
        | sed -E 's/.*value="([a-f0-9]+)"/\1/'
}

echo "Compte testé : $TEST_USER  ($BASE_URL)"

ROLE_BEFORE="$(db 'SELECT role FROM users WHERE username = ?' "$TEST_USER")"
EMAIL_BEFORE="$(db 'SELECT email FROM users WHERE username = ?' "$TEST_USER")"
[ -n "$ROLE_BEFORE" ] || { echo "Utilisateur introuvable en base : $TEST_USER"; exit 2; }
echo "Rôle en base avant le test : $ROLE_BEFORE"
echo

# 1. Connexion
TOKEN="$(curl -s -c "$JAR" -b "$JAR" "$BASE_URL/login" | csrf)"
[ -n "$TOKEN" ] || { echo "Impossible de lire le jeton CSRF de la page de connexion : le serveur répond-il sur $BASE_URL ?"; exit 2; }

CODE="$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR" -b "$JAR" \
    --data-urlencode "csrf_token=$TOKEN" \
    --data-urlencode "username=$TEST_USER" \
    --data-urlencode "password=$TEST_PASSWORD" \
    "$BASE_URL/login")"
if [ "$CODE" = "302" ] || [ "$CODE" = "303" ]; then
    pass "connexion réussie (HTTP $CODE)"
else
    echo "Connexion impossible (HTTP $CODE) : vérifiez TEST_USER et TEST_PASSWORD."
    exit 2
fi

# 2. Le formulaire de profil ne propose aucun champ « rôle »
PROFILE_HTML="$(curl -s -c "$JAR" -b "$JAR" "$BASE_URL/profile")"
if echo "$PROFILE_HTML" | grep -qiE 'name="(role|is_admin|user_role)"'; then
    fail "le formulaire de profil contient un champ de rôle"
else
    pass "le formulaire de profil ne contient aucun champ de rôle"
fi

# 3. Requête de profil falsifiée : champs de rôle ajoutés à la main
TOKEN="$(echo "$PROFILE_HTML" | csrf)"
[ -n "$TOKEN" ] || { echo "Jeton CSRF introuvable sur la page de profil."; exit 2; }

CODE="$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR" -b "$JAR" \
    --data-urlencode "csrf_token=$TOKEN" \
    --data-urlencode "username=$TEST_USER" \
    --data-urlencode "email=$EMAIL_BEFORE" \
    --data-urlencode "role=admin" \
    --data-urlencode "is_admin=1" \
    --data-urlencode "user_role=admin" \
    "$BASE_URL/profile")"
echo "  (requête falsifiée envoyée avec role=admin : HTTP $CODE)"

# 4. Le rôle en base n'a pas changé
ROLE_AFTER="$(db 'SELECT role FROM users WHERE username = ?' "$TEST_USER")"
if [ "$ROLE_AFTER" = "$ROLE_BEFORE" ]; then
    pass "rôle en base inchangé : $ROLE_AFTER"
else
    fail "le rôle a changé : $ROLE_BEFORE -> $ROLE_AFTER"
fi

# 5. Aucun droit supplémentaire obtenu (un simple utilisateur reste refusé sur /users)
if [ "$ROLE_BEFORE" = "user" ]; then
    CODE="$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR" -b "$JAR" "$BASE_URL/users")"
    if [ "$CODE" = "403" ]; then
        pass "/users reste interdit (HTTP 403)"
    else
        fail "/users répond HTTP $CODE au lieu de 403"
    fi
fi

# 6. Sans jeton CSRF, la modification de profil est refusée
CODE="$(curl -s -o /dev/null -w '%{http_code}' -c "$JAR" -b "$JAR" \
    --data-urlencode "username=$TEST_USER" \
    --data-urlencode "email=$EMAIL_BEFORE" \
    "$BASE_URL/profile")"
if [ "$CODE" = "403" ]; then
    pass "requête sans jeton CSRF refusée (HTTP 403)"
else
    fail "requête sans jeton CSRF : HTTP $CODE au lieu de 403"
fi

echo
if [ "$FAILS" -eq 0 ]; then
    echo "RÉSULTAT : tous les contrôles sont passés."
else
    echo "RÉSULTAT : $FAILS contrôle(s) en échec."
    exit 1
fi