#!/usr/bin/env bash
set -euo pipefail

# Bezprzestojowy deployment (Atomic Symlink Deploy) dla dhosting.pl EWH
# Użycie na serwerze (wywoływane automatycznie przez GitHub Actions lub ręcznie przez SSH):
#   APP_ROOT=/home/user/domena.pl PHP_BIN=php84 RELEASE_NAME=20261207_120000 ./deploy/deploy.sh

APP_ROOT="${APP_ROOT:?Wymagana zmienna APP_ROOT (np. /home/user/zagnansk.pl)}"
PHP_BIN="${PHP_BIN:-php84}"
PHP_INI="${PHP_INI:-/usr/local/php/php.ini}"
RELEASE_NAME="${RELEASE_NAME:?Wymagana zmienna RELEASE_NAME}"
KEEP_RELEASES="${KEEP_RELEASES:-3}"

RELEASE_DIR="${APP_ROOT}/releases/${RELEASE_NAME}"
SHARED_DIR="${APP_ROOT}/shared"
CURRENT_LINK="${APP_ROOT}/current"
PUBLIC_HTML_LINK="${APP_ROOT}/public_html"

echo "==> Przygotowanie katalogów współdzielonych w ${SHARED_DIR}"
mkdir -p "${SHARED_DIR}/storage/app/public" \
         "${SHARED_DIR}/storage/framework/cache/data" \
         "${SHARED_DIR}/storage/framework/sessions" \
         "${SHARED_DIR}/storage/framework/views" \
         "${SHARED_DIR}/storage/logs"

if [ ! -f "${SHARED_DIR}/.env" ]; then
    echo "BŁĄD: Brak pliku ${SHARED_DIR}/.env — utwórz go ręcznie z uprawnieniami chmod 600 przed pierwszym wdrożeniem." >&2
    exit 1
fi

chmod 600 "${SHARED_DIR}/.env"

echo "==> Podpinanie symlinków .env i storage do release ${RELEASE_NAME}"
ln -sfn "${SHARED_DIR}/.env" "${RELEASE_DIR}/.env"
rm -rf "${RELEASE_DIR}/storage"
ln -sfn "${SHARED_DIR}/storage" "${RELEASE_DIR}/storage"

cd "${RELEASE_DIR}"

PHP_CMD="${PHP_BIN}"
if [ -f "${PHP_INI}" ]; then
    PHP_CMD="${PHP_BIN} -c ${PHP_INI}"
fi

echo "==> Tworzenie symlinka public/storage i uruchamianie migracji"
${PHP_CMD} artisan storage:link --force
${PHP_CMD} artisan migrate --force

echo "==> Optymalizacja cache aplikacji i Filament"
${PHP_CMD} artisan optimize
${PHP_CMD} artisan filament:optimize || true
${PHP_CMD} artisan cms:sitemap:generate || true

echo "==> Atomowe przełączenie aktywnego wydania (zero-downtime)"
ln -sfn "${RELEASE_DIR}" "${CURRENT_LINK}"
if [ ! -L "${PUBLIC_HTML_LINK}" ]; then
    rm -rf "${PUBLIC_HTML_LINK}"
fi
ln -sfn "${CURRENT_LINK}/public" "${PUBLIC_HTML_LINK}"

if [ -n "${APP_URL:-}" ] && [ -n "${CMS_OPCACHE_RESET_TOKEN:-}" ]; then
    echo "==> Czyszczenie OPcache serwera WWW"
    curl -fsS -X POST "${APP_URL%/}/_internal/opcache-reset" \
        -H "Authorization: Bearer ${CMS_OPCACHE_RESET_TOKEN}" || true
fi

echo "==> Czyszczenie starych wydań (zostawiam ${KEEP_RELEASES})"
ls -1dt "${APP_ROOT}/releases"/* 2>/dev/null | tail -n +$((KEEP_RELEASES + 1)) | xargs -r rm -rf

echo "==> Deployment ${RELEASE_NAME} zakończony pomyślnie!"
