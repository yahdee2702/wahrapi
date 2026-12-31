#!/usr/bin/env bash
# Helper development & deployment Laravel (Docker Compose)
set -euo pipefail

cd "$(dirname "${BASH_SOURCE[0]}")"
ENV_FILE=.env.docker

info() { printf '\033[1;34m==>\033[0m %s\n' "$*"; }
die()  { printf '\033[1;31mError:\033[0m %s\n' "$*" >&2; exit 1; }

usage() {
    cat <<USAGE
Pemakaian: ./docker.sh <perintah> [argumen]

  dev:setup                 build & jalankan semua container (source di-mount)
  dev:delete [-y]           hapus container, image hasil build, dan volume DEV
  dev:migrate [fresh] [...] php artisan migrate / migrate:fresh
  dev:seed [NamaSeeder]     php artisan db:seed
  prod:setup                build & jalankan semua container produksi
  prod:nginx                buat ulang file konfigurasi Nginx untuk server
  prod:migrate [fresh] [...]
  prod:seed [NamaSeeder]

Contoh:
  ./docker.sh dev:migrate fresh --seed
  ./docker.sh prod:seed RoleSeeder
USAGE
}

# Ambil nilai dari .env.docker tanpa mengeksekusi isinya
get_env() { sed -n "s/^$1=//p" "$ENV_FILE" | tail -n1 | tr -d '\r'; }

set_env() {
    local tmp
    tmp=$(mktemp)
    awk -v k="$1" -v v="$2" \
        'index($0, k "=") == 1 { print k "=" v; found=1; next } { print }
         END { if (!found) print k "=" v }' "$ENV_FILE" >"$tmp"
    cat "$tmp" >"$ENV_FILE"
    rm -f "$tmp"
}

fill_if_empty() {
    if [[ -z "$(get_env "$1")" ]]; then set_env "$1" "$2"; fi
}

init_env() {
    command -v openssl >/dev/null || die "openssl belum terpasang"
    if [[ ! -f $ENV_FILE ]]; then
        (umask 077; cp .env.docker.example "$ENV_FILE")
        info "$ENV_FILE dibuat"
    fi
    # Jangan sampai rahasia ikut ter-commit
    if [[ -f .gitignore ]] && ! grep -qxF "$ENV_FILE" .gitignore; then
        printf '\n%s\n' "$ENV_FILE" >>.gitignore
    fi
    fill_if_empty APP_KEY "base64:$(openssl rand -base64 32)"
    fill_if_empty DB_PASSWORD "$(openssl rand -hex 16)"
    fill_if_empty DB_ROOT_PASSWORD "$(openssl rand -hex 16)"
    # User root di container MariaDB selalu memakai DB_ROOT_PASSWORD
    if [[ "$(get_env DB_USERNAME)" == root && -z "$(get_env DEV_DB_HOST)" ]]; then
        set_env DB_PASSWORD "$(get_env DB_ROOT_PASSWORD)"
    fi
    fill_if_empty WAHA_API_KEY "$(openssl rand -hex 24)"
    fill_if_empty WAHA_DASHBOARD_PASSWORD "$(openssl rand -hex 12)"
    fill_if_empty REVERB_APP_KEY "$(openssl rand -hex 16)"
    fill_if_empty REVERB_APP_SECRET "$(openssl rand -hex 20)"
    fill_if_empty REVERB_APP_ID "${RANDOM}${RANDOM}"
    fill_if_empty BROADCAST_CONNECTION reverb
    fill_if_empty REVERB_PORT 8081
    fill_if_empty REVERB_FORWARD_PORT 8081
}

preflight() {
    command -v docker >/dev/null || die "docker belum terpasang"
    docker compose version >/dev/null 2>&1 || die "plugin 'docker compose' belum terpasang"
    [[ -f artisan ]] || die "file 'artisan' tidak ditemukan; taruh docker.sh di root project Laravel"

    # UID/GID pemilik file di host (tetap benar walau dipanggil lewat sudo)
    HOST_UID=${SUDO_UID:-$(id -u)}
    HOST_GID=${SUDO_GID:-$(id -g)}
    if [[ $HOST_UID == 0 ]]; then HOST_UID=1000; HOST_GID=1000; fi
    export HOST_UID HOST_GID
}

# Nama project dipisah (-dev / -prod) agar volume keduanya tidak pernah tercampur
compose() {
    local mode=$1 name
    shift
    name=$(get_env COMPOSE_PROJECT_NAME)
    docker compose -p "${name:-laravelapp}-$mode" --env-file "$ENV_FILE" \
        -f docker-compose.yml -f "docker-compose.$mode.yml" "$@"
}

require_setup() {
    [[ -f $ENV_FILE ]] || die "belum di-setup; jalankan ./docker.sh $1:setup"
    [[ -n "$(compose "$1" ps -q --status running app)" ]] \
        || die "container app tidak berjalan; jalankan ./docker.sh $1:setup"
}

# Jalankan perintah di container app sebagai www-data
app_exec() {
    local mode=$1
    shift
    local tty=()
    [[ -t 0 && -t 1 ]] || tty=(-T)
    compose "$mode" exec ${tty[@]+"${tty[@]}"} --user www-data -e HOME=/tmp app "$@"
}

confirm() {
    local answer
    read -r -p "$1 Ketik '$2' untuk lanjut: " answer || die "dibatalkan"
    [[ $answer == "$2" ]] || die "dibatalkan"
}

dev_setup() {
    init_env
    local profile=()
    [[ -f package.json ]] && profile=(--profile vite)
    if [[ -z "$(get_env DEV_DB_HOST)" ]]; then
        profile+=(--profile db)
    else
        info "Memakai MariaDB yang sudah ada ($(get_env DEV_DB_HOST):$(get_env DEV_DB_PORT))"
        # hapus container MariaDB project ini bila pernah dibuat
        compose dev --profile db rm --stop --force mariadb
    fi

    info "Build image development"
    compose dev build app

    # Siapkan folder yang harus bisa ditulis
    compose dev run --rm --no-deps --user root app sh -c \
        "mkdir -p vendor bootstrap/cache storage/app/public storage/logs \
             storage/framework/cache/data storage/framework/sessions storage/framework/views
         chown -R www-data:www-data storage bootstrap/cache
         chown www-data:www-data vendor"

    info "composer install"
    compose dev run --rm --no-deps --user www-data -e HOME=/tmp app \
        composer install --no-interaction

    info "Menjalankan container"
    compose dev ${profile[@]+"${profile[@]}"} up -d --wait --remove-orphans

    # Symlink relatif supaya valid di container maupun host
    app_exec dev sh -c '[ -e public/storage ] || ln -s ../storage/app/public public/storage'

    info "Aplikasi : http://$(get_env APP_DOMAIN):$(get_env DEV_HTTP_PORT)"
    info "WAHA     : http://127.0.0.1:$(get_env WAHA_PORT)/dashboard (login ada di $ENV_FILE)"
    info "Lanjutkan: ./docker.sh dev:migrate"
}

dev_delete() {
    [[ -f $ENV_FILE ]] || die "$ENV_FILE tidak ada; tidak ada yang bisa dihapus"
    if [[ ${1:-} != "-y" ]]; then
        confirm "Semua container, image build, database, dan sesi WhatsApp DEV akan dihapus." "hapus"
    fi
    compose dev --profile vite --profile db down --volumes --rmi local --remove-orphans
    rm -f public/hot
    info "Environment dev sudah dihapus (source code dan $ENV_FILE tetap ada)"
}

# Buat konfigurasi reverse proxy untuk Nginx yang terpasang di server
nginx_config() {
    [[ -f $ENV_FILE ]] || die "$ENV_FILE belum ada; jalankan ./docker.sh prod:setup"
    local domain port reverb_port out
    domain=$(get_env APP_DOMAIN)
    port=$(get_env PROD_APP_PORT)
    reverb_port=$(get_env REVERB_FORWARD_PORT)
    [[ $domain =~ ^[A-Za-z0-9.-]+$ && $domain != localhost ]] \
        || die "isi APP_DOMAIN di $ENV_FILE dengan domain produksi (tanpa http://)"
    out="docker/nginx/$domain.conf"
    sed -e "s/__DOMAIN__/$domain/g" -e "s/__PORT__/${port:-8000}/g" \
        -e "s/__REVERB_PORT__/${reverb_port:-8081}/g" \
        docker/nginx/site.conf.template >"$out"

    info "Konfigurasi Nginx dibuat: $out"
    cat <<STEPS
Pasang sekali saja di server:
  sudo cp $out /etc/nginx/sites-available/$domain
  sudo ln -s /etc/nginx/sites-available/$domain /etc/nginx/sites-enabled/
  sudo nginx -t && sudo systemctl reload nginx
HTTPS (opsional):
  sudo certbot --nginx -d $domain
STEPS
}

prod_setup() {
    init_env
    local domain
    domain=$(get_env APP_DOMAIN)
    [[ -n $domain && $domain != localhost ]] \
        || die "isi APP_DOMAIN di $ENV_FILE dengan domain produksi, lalu jalankan lagi"
    [[ -f composer.lock ]] || die "composer.lock tidak ada; commit dulu dari environment dev"

    info "Build image produksi"
    compose prod build --pull
    info "Menjalankan container"
    compose prod up -d --wait --remove-orphans

    nginx_config
    info "Lanjutkan: ./docker.sh prod:migrate"
}

migrate() {
    local mode=$1 command=migrate
    shift
    if [[ ${1:-} == fresh || ${1:-} == --fresh ]]; then
        command=migrate:fresh
        shift
    fi
    require_setup "$mode"

    local args=("$@")
    if [[ $mode == prod ]]; then
        if [[ $command == migrate:fresh ]]; then
            confirm "PERINGATAN: semua tabel PRODUKSI akan dihapus." "$(get_env APP_DOMAIN)"
        fi
        args+=(--force)
    fi
    app_exec "$mode" php artisan "$command" ${args[@]+"${args[@]}"}
}

seed() {
    local mode=$1
    shift
    require_setup "$mode"

    local args=()
    # Argumen tanpa '-' dianggap nama class seeder
    if [[ -n ${1:-} && $1 != -* ]]; then
        args+=("--class=$1")
        shift
    fi
    args+=("$@")
    [[ $mode == prod ]] && args+=(--force)
    app_exec "$mode" php artisan db:seed ${args[@]+"${args[@]}"}
}

main() {
    local cmd=${1:-help}
    [[ $# -gt 0 ]] && shift
    case $cmd in
        prod:nginx) nginx_config; return ;;
        help|-h|--help) usage; return ;;
        dev:setup|dev:delete|dev:migrate|dev:seed|prod:setup|prod:migrate|prod:seed) preflight ;;
        *) usage >&2; die "perintah tidak dikenal: $cmd" ;;
    esac

    case $cmd in
        dev:setup)    dev_setup ;;
        dev:delete)   dev_delete "$@" ;;
        dev:migrate)  migrate dev "$@" ;;
        dev:seed)     seed dev "$@" ;;
        prod:setup)   prod_setup ;;
        prod:migrate) migrate prod "$@" ;;
        prod:seed)    seed prod "$@" ;;
    esac
}

main "$@"
