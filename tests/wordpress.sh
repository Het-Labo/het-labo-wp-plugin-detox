#!/usr/bin/env bash
# Test de extra Markdown voor AI-agents in een echte WordPress (SQLite, ingebouwde server van PHP): tests/wordpress.sh
# Haalt WordPress en de SQLite-plugin van GitHub; met WP_BRON en SQLITE_BRON gebruik je een map die er al staat.
set -euo pipefail
plugin="$(cd "$(dirname "$0")/.." && pwd)"
werk="$(mktemp -d)"
server=
trap '[ -z "$server" ] || kill "$server" 2>/dev/null; rm -rf "$werk"' EXIT
wp="$werk/wp"; mkdir -p "$wp" "$werk/sqlite"
if [ -n "${WP_BRON:-}" ]; then cp -r "$WP_BRON/." "$wp"; else
  curl -fsSL "https://codeload.github.com/WordPress/WordPress/tar.gz/refs/tags/${WP_VERSIE:-6.8}" | tar xz -C "$wp" --strip-components=1; fi
if [ -n "${SQLITE_BRON:-}" ]; then cp -r "$SQLITE_BRON/." "$werk/sqlite"; else
  curl -fsSL https://codeload.github.com/WordPress/sqlite-database-integration/tar.gz/refs/tags/v2.1.16 | tar xz -C "$werk/sqlite" --strip-components=1; fi

mkdir -p "$wp/wp-content/plugins/het-labo-wp-reset"
cp -r "$werk/sqlite" "$wp/wp-content/plugins/sqlite-database-integration"
sed -e "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$wp/wp-content/plugins/sqlite-database-integration#" -e 's#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#' \
  "$werk/sqlite/db.copy" > "$wp/wp-content/db.php"
cp -r "$plugin"/{het-labo-wp-reset.php,includes,assets} "$wp/wp-content/plugins/het-labo-wp-reset/"
poort="$(php -r '$s=stream_socket_server("tcp://127.0.0.1:0"); echo explode(":", stream_socket_get_name($s, false))[1];')"
b="http://127.0.0.1:$poort"
cat > "$wp/wp-config.php" <<PHP
<?php
define( 'DB_NAME', 'x' ); define( 'DB_USER', 'x' ); define( 'DB_PASSWORD', 'x' ); define( 'DB_HOST', 'x' );
define( 'DB_CHARSET', 'utf8mb4' ); define( 'DB_COLLATE', '' );
define( 'WP_HOME', '$b' ); define( 'WP_SITEURL', '$b' );
define( 'WP_DEBUG', true ); define( 'WP_DEBUG_DISPLAY', false ); define( 'WP_DEBUG_LOG', '$werk/debug.log' );
define( 'DISABLE_WP_CRON', true ); define( 'WP_HTTP_BLOCK_EXTERNAL', true );
\$table_prefix = 'wp_';
if ( ! defined( 'ABSPATH' ) ) define( 'ABSPATH', __DIR__ . '/' );
require_once ABSPATH . 'wp-settings.php';
PHP
php -r 'define("WP_INSTALLING", true); $_SERVER["HTTP_HOST"] = "127.0.0.1"; require $argv[1] . "/wp-load.php"; require ABSPATH . "wp-admin/includes/upgrade.php";
  wp_install( "Testsite", "admin", "a@example.com", true, "", "geheim" );
  update_option( "permalink_structure", "/%postname%/" );
  $id = wp_insert_post( array( "post_type" => "page", "post_status" => "publish", "post_title" => "Welkom", "post_content" => "<p>Hallo <strong>wereld</strong>, <a href=\"/over/\">over ons</a>.</p>" ) );
  update_option( "show_on_front", "page" ); update_option( "page_on_front", $id );
  update_option( "active_plugins", array( "het-labo-wp-reset/het-labo-wp-reset.php" ) );' "$wp" > /dev/null
cat > "$werk/router.php" <<'PHP'
<?php
$f = $_SERVER['DOCUMENT_ROOT'] . parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH );
if ( is_file( $f ) ) { return false; }
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
require $_SERVER['DOCUMENT_ROOT'] . '/index.php';
PHP
wpdo() { php -r '$_SERVER["HTTP_HOST"] = "127.0.0.1"; require $argv[1] . "/wp-load.php"; eval( $argv[2] );' "$wp" "$1"; }
wpdo 'flush_rewrite_rules();'
php -S "127.0.0.1:$poort" -t "$wp" "$werk/router.php" > "$werk/server.log" 2>&1 & server=$!
for _ in $(seq 50); do curl -s -o /dev/null "$b/" && break; sleep 0.2; done

fout=0; n=0
haal() { curl -sS -D "$werk/kop" -o "$werk/lijf" "$@"; tr -d '\r' < "$werk/kop" > "$werk/k"; }
toets() { n=$((n+1)); if ! eval "$2"; then fout=$((fout+1)); echo "FOUT  $1"; sed 's/^/    /' "$werk/k"; head -c 400 "$werk/lijf"; echo; fi; }
status() { head -1 "$werk/k" | grep -q " $1 "; }
kop() { grep -qiE "^$1\$" "$werk/k"; }
geen_kop() { ! grep -qiE "^$1" "$werk/k"; }
lijf() { grep -qF -- "$1" "$werk/lijf"; }
md='Accept: text/markdown'

# Standaard uit: niets verandert.
haal -H "$md" "$b/"; toets 'uit: blijft HTML' 'status 200 && kop "content-type: text/html; charset=UTF-8" && geen_kop "vary: accept$"'
haal -H 'Accept: text/html' "$b/"; cp "$werk/lijf" "$werk/voor.html"
haal -H "$md" "$b/bestaat-niet"; toets 'uit: 404 blijft HTML' 'status 404 && kop "content-type: text/html; charset=UTF-8"'

# De schakelaar, zoals het formulier hem bewaart.
wpdo 'do_action( "admin_init" ); $_POST = array( "option_page" => "hlwr", "hlwr_extra" => array( "menu", "volgorde", "markdown" ) );
  update_option( "hlwr_extra_uit", null ); update_option( "hlwr_extra_bewust_aan", null );
  echo json_encode( array( get_option( "hlwr_extra_uit" ), get_option( "hlwr_extra_bewust_aan" ) ) );' > "$werk/lijf" 2>> "$werk/debug.log"; : > "$werk/k"
toets 'de schakelaar bewaart' 'lijf "[[\"dupliceren\"],[\"markdown\"]]"'

haal -H "$md" "$b/"; toets 'homepage in Markdown' 'status 200 && kop "content-type: text/markdown; charset=utf-8" && kop "vary: accept" && lijf "Hallo **wereld**, [over ons]($b/over/)." && ! lijf "<"'
toets 'Markdown wordt niet bewaard' 'kop "cache-control: max-age=0" && kop "expires: .* GMT"'
haal -H 'Accept: text/html' "$b/"; toets 'homepage in HTML, met Vary' 'status 200 && kop "content-type: text/html; charset=UTF-8" && kop "vary: accept"'
toets 'de HTML is dezelfde als zonder de extra' 'cmp -s "$werk/voor.html" "$werk/lijf"'
haal -H 'Accept:' "$b/"; toets 'zonder Accept: HTML' 'kop "content-type: text/html; charset=UTF-8"'
haal "$b/"; toets '*/*: HTML' 'kop "content-type: text/html; charset=UTF-8"'
haal -H 'Accept: text/markdown, text/html, */*' "$b/hello-world/"; toets 'bericht, Accept van Claude Code' 'status 200 && kop "content-type: text/markdown; charset=utf-8" && lijf "# Hello world!"'
haal -I -H "$md" "$b/"; toets 'HEAD zoals GET' 'status 200 && kop "content-type: text/markdown; charset=utf-8" && kop "vary: accept"'
toets 'HEAD: zelfde bewaartijd' 'kop "cache-control: max-age=0" && kop "expires: .* GMT"'
haal -H 'Accept: application/pdf' "$b/"; toets '406' 'status 406 && kop "content-type: text/plain; charset=utf-8" && kop "vary: accept" && kop "cache-control: no-store" && lijf "- text/markdown"'
haal -X POST -H "$md" "$b/"; toets 'POST blijft HTML' 'kop "content-type: text/html; charset=UTF-8"'

haal -L -H "$md" "$b/bestaat-niet"; toets '404 in Markdown' 'status 404 && kop "content-type: text/markdown; charset=utf-8" && kop "vary: accept" && lijf "# 404: page not found" && lijf "[Sitemap]($b/wp-sitemap.xml)" && ! lijf "llms.txt" && ! lijf "<"'
toets '404 houdt de no-store van WordPress' 'grep -qiE "^cache-control:.*no-store" "$werk/k" && geen_kop "cache-control: max-age=0$"'
echo x > "$wp/llms.txt"
haal -H "$md" "$b/bestaat-niet"; toets '404 verwijst naar llms.txt als die bestaat' 'lijf "($b/llms.txt)"'
haal -I -H "$md" "$b/bestaat-niet"; toets '404 bij HEAD' 'status 404 && kop "content-type: text/markdown; charset=utf-8"'
haal -H 'Accept: text/html' "$b/bestaat-niet"; toets '404 in HTML' 'status 404 && kop "content-type: text/html; charset=UTF-8" && kop "vary: accept"'
haal -H 'Accept: image/png' "$b/weg.png"; toets '404 gaat voor op 406' 'status 404'

haal -H "$md" "$b/feed/"; toets 'feed blijft RSS' 'kop "content-type: application/rss\+xml; charset=UTF-8"'
haal -H "$md" "$b/robots.txt"; toets 'robots.txt blijft' 'kop "content-type: text/plain; charset=utf-8"'
haal -H "$md" "$b/wp-sitemap.xml"; toets 'sitemap blijft XML' 'kop "content-type: application/xml; charset=UTF-8"'
haal -I -H "$md" "$b/wp-sitemap.xml"; toets 'sitemap bij HEAD' 'kop "content-type: application/xml; charset=UTF-8"'
haal -H "$md" "$b/wp-json/"; toets 'REST API blijft JSON' 'kop "content-type: application/json; charset=UTF-8"'
haal -H "$md" "$b/hello-world"; toets 'doorverwijzing blijft' 'status 301'
if grep -q 'het-labo-wp-reset' "$werk/debug.log" 2>/dev/null; then fout=$((fout+1)); echo 'FOUT  meldingen van PHP:'; grep 'het-labo-wp-reset' "$werk/debug.log" | sort -u; fi
[ "$fout" = 0 ] && echo "Alle $n tests in WordPress goed" || { echo "$fout fout, $n tests"; exit 1; }
