#!/usr/bin/env bash
# Throwaway WordPress for checking the plugin by hand. Needs Docker only.
#
#   bin/wp-env.sh up            start WordPress + MariaDB with the packaged plugin (dist/) mounted and activated
#   bin/wp-env.sh wp <args>     run WP-CLI, e.g. bin/wp-env.sh wp plugin list
#   bin/wp-env.sh down          remove the containers, network and saved passwords
#
# Passwords are random per run, kept in .wp-env/ (git-ignored), and never printed.
set -euo pipefail
cd "$(dirname "$0")/.."

NAME=introtrace-wpt
PORT="${PORT:-9400}"
STATE=.wp-env
ROOT="$(pwd)"

wpcli() {
	docker run --rm --network "$NAME" --volumes-from "$NAME-wp" --user 33:33 -e HOME=/tmp \
		-e WORDPRESS_DB_HOST="$NAME-db" -e WORDPRESS_DB_USER=root \
		-e WORDPRESS_DB_PASSWORD="$(cat "$STATE/db.pw")" -e WORDPRESS_DB_NAME=wp \
		wordpress:cli-php8.3 wp --path=/var/www/html "$@"
}

case "${1:-}" in
up)
	bin/package.sh
	mkdir -p "$STATE" && chmod 700 "$STATE"
	docker rm -f "$NAME-wp" "$NAME-db" >/dev/null 2>&1 || true
	docker network rm "$NAME" >/dev/null 2>&1 || true
	docker network create "$NAME" >/dev/null
	head -c 12 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' >"$STATE/db.pw"
	head -c 12 /dev/urandom | base64 | tr -dc 'A-Za-z0-9' >"$STATE/admin.pw"
	chmod 600 "$STATE"/*.pw
	docker run -d --name "$NAME-db" --network "$NAME" -e MARIADB_ROOT_PASSWORD="$(cat "$STATE/db.pw")" -e MARIADB_DATABASE=wp mariadb:11 >/dev/null
	docker run -d --name "$NAME-wp" --network "$NAME" -p "127.0.0.1:$PORT:80" \
		-e WORDPRESS_DB_HOST="$NAME-db" -e WORDPRESS_DB_USER=root -e WORDPRESS_DB_PASSWORD="$(cat "$STATE/db.pw")" -e WORDPRESS_DB_NAME=wp \
		-v "$ROOT/dist/introtrace":/var/www/html/wp-content/plugins/introtrace:ro wordpress:php8.3-apache >/dev/null
	for _ in $(seq 1 40); do
		docker exec "$NAME-db" mariadb -uroot -p"$(cat "$STATE/db.pw")" -e 'select 1' >/dev/null 2>&1 && break
		sleep 3
	done
	for _ in $(seq 1 30); do
		[ "$(curl -s -o /dev/null -w '%{http_code}' "http://127.0.0.1:$PORT/" || true)" != "000" ] && break
		sleep 2
	done
	wpcli core install --url="http://127.0.0.1:$PORT" --title=Test --admin_user=admin --admin_password="$(cat "$STATE/admin.pw")" --admin_email=test@example.com --skip-email
	wpcli plugin activate introtrace
	echo "Up at http://127.0.0.1:$PORT (admin password is in $STATE/admin.pw)"
	;;
wp)
	shift
	wpcli "$@"
	;;
down)
	docker rm -f "$NAME-wp" "$NAME-db" >/dev/null 2>&1 || true
	docker network rm "$NAME" >/dev/null 2>&1 || true
	rm -rf "$STATE"
	echo "Removed."
	;;
*)
	echo "Usage: bin/wp-env.sh up|wp <args>|down" >&2
	exit 2
	;;
esac
