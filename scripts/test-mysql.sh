#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
case "${1:-concurrency}" in
  concurrency) suite=tests/Concurrency ;;
  integration) suite=tests/Feature ;;
  *) echo "Usage: $0 [concurrency|integration]" >&2; exit 2 ;;
esac

# Use only the Sail PHP image. Neither container joins the project's network.
export WWWUSER=$(id -u) WWWGROUP=$(id -g)
image=$(docker compose images -q laravel.test | head -1)
: "${image:?Create the Sail laravel.test container first}"
db=
runner=
cleanup() {
    if [[ -n "$runner" ]]; then docker rm -fv "$runner" >/dev/null; fi
    if [[ -n "$db" ]]; then docker rm -fv "$db" >/dev/null; fi
}
trap cleanup EXIT
trap 'exit 130' INT TERM
db=$(docker create --network none --tmpfs /var/lib/mysql -e MYSQL_ALLOW_EMPTY_PASSWORD=yes \
    -e MYSQL_DATABASE=mts_isolated_test mysql:8.4 --skip-log-bin)
docker start "$db" >/dev/null
for ((attempt=0; attempt<90; attempt++)); do
    if docker exec "$db" mysql -h127.0.0.1 -uroot mts_isolated_test -e 'SELECT 1' >/dev/null 2>&1; then break; fi
    sleep 1
done

runner=$(docker create --network "container:$db" --mount "type=bind,src=$PWD,dst=/var/www/html,readonly" \
    --tmpfs /var/www/html/storage --tmpfs /var/www/html/bootstrap/cache -w /var/www/html \
    -e APP_ENV=testing -e APP_KEY="base64:$(openssl rand -base64 32)" -e APP_CONFIG_CACHE=/tmp/test-config.php \
    -e DB_URL= -e DB_SOCKET= -e DB_HOST=127.0.0.1 -e DB_PORT=3306 -e DB_CONNECTION=mysql \
    -e DB_DATABASE=mts_isolated_test -e DB_USERNAME=root -e DB_PASSWORD= -e DB_CONTAINER="${db:0:12}" \
    -e MAIL_MAILER=array -e CACHE_STORE=array -e QUEUE_CONNECTION=sync -e SESSION_DRIVER=array \
    -e TEST_REPEAT="${TEST_REPEAT:-2}" -e XDEBUG_MODE=off --entrypoint bash "$image" -ec '
    mkdir -p storage/framework/{cache/data,views,sessions} storage/logs
    php tests/Concurrency/verify.php
    php artisan migrate --no-interaction --quiet
    if [[ "$1" == tests/Concurrency ]]; then
        repeat="${TEST_REPEAT:-2}"
        [[ "$repeat" =~ ^[1-9][0-9]*$ ]] || exit 2
        for ((run=1; run<=repeat; run++)); do
            echo "Concurrency pass $run/$repeat"
            vendor/bin/phpunit --do-not-cache-result --colors=never "$1" || exit $?
        done
        exit 0
    fi
    if [[ "$1" == tests/Feature ]]; then
        set -- "$1" --filter "BusinessFlows|Checkout|Order|Payment|VNPay|Stock|Cart|Inventory|ImportReceipt|Coupon|ReturnRequest|ProductVariant|Dashboard|Review|Notification|ShippingFee|Invoice"
    fi
    exec vendor/bin/phpunit --do-not-cache-result --colors=never "$@"
' bash "$suite")
docker start -a "$runner"
exit "$(docker inspect --format '{{.State.ExitCode}}' "$runner")"
