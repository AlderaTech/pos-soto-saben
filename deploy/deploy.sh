#!/usr/bin/env bash
set -euo pipefail
umask 077
release=$(cd "$(dirname "$0")" && pwd)
app=/opt/pos-soto-saben
exec 9>"$app/deploy.lock"
flock -w 600 9
cd "$release"
if [[ -f duitku.env ]]; then
    mv duitku.env "$app/duitku.env"
fi
compose=(docker compose --env-file image.env)
"${compose[@]}" pull web
"${compose[@]}" up -d --wait --wait-timeout 240 db

if [[ ! -f "$app/seed-on-first-deploy" ]]; then
    backup="$app/backups/$(date -u +%Y%m%dT%H%M%SZ).sql.gz"
    "${compose[@]}" exec -T db sh -ec 'MYSQL_PWD=$MYSQL_PASSWORD exec mysqldump -u"$MYSQL_USER" --single-transaction --no-tablespaces --set-gtid-purged=OFF "$MYSQL_DATABASE"' | gzip > "$backup.partial"
    mv "$backup.partial" "$backup"
    find "$app/backups" -name '*.sql.gz' -type f -mtime +14 -delete
fi

"${compose[@]}" run --rm --no-deps -T web php artisan migrate --force
if [[ -f "$app/seed-on-first-deploy" ]]; then
    set -a
    source "$app/initial-accounts.env"
    set +a
    "${compose[@]}" run --rm --no-deps -T -e POS_OWNER_PASSWORD -e POS_CASHIER_PASSWORD web php artisan db:seed --force
    mv "$app/seed-on-first-deploy" "$app/seed-complete"
    unlink "$app/initial-accounts.env"
fi

"${compose[@]}" up -d --wait --wait-timeout 180
ln -sfn "$release" "$app/current"
