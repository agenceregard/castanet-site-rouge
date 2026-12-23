#!/usr/bin/env bash
# Installe un WordPress local jetable (SQLite, sans base à créer) avec le thème et le contenu de départ,
# puis le sert sur http://localhost:8088. Sert uniquement à générer site/ (voir exporter-site.py).
# Besoins : php 8 (sqlite3), node/npm, unzip.
set -euo pipefail
DEPOT="$(cd "$(dirname "$0")/.." && pwd)"
WP="${1:-/tmp/acr-wordpress}"
rm -rf "$WP" && mkdir -p "$WP/paquet"
(cd "$WP/paquet" && npm pack --silent @wp-playground/wordpress-builds@0.9.19 >/dev/null && tar xzf ./*.tgz)
unzip -q "$WP/paquet/package/src/wordpress/wp-6.5.zip" -d "$WP/www"
unzip -q "$WP/paquet/package/src/sqlite-database-integration/sqlite-database-integration.zip" -d "$WP/www/wp-content/plugins"
EXT="$WP/www/wp-content/plugins/sqlite-database-integration"
mv "$EXT-main" "$EXT" 2>/dev/null || true
sed "s#{SQLITE_IMPLEMENTATION_FOLDER_PATH}#$EXT#; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#" "$EXT/db.copy" > "$WP/www/wp-content/db.php"
ln -s "$DEPOT/theme/acr" "$WP/www/wp-content/themes/acr"
sed "s#^define( 'WP_DEBUG', false );#define( 'WP_DEBUG', false ); define( 'WP_HOME', 'http://localhost:8088' ); define( 'WP_SITEURL', 'http://localhost:8088' ); define( 'DISABLE_WP_CRON', true ); define( 'WP_HTTP_BLOCK_EXTERNAL', true );#" "$WP/www/wp-config-sample.php" > "$WP/www/wp-config.php"
rm -rf "$WP/paquet"
php "$DEPOT/outils/installer-contenu.php" "$WP/www" theme
php "$DEPOT/outils/installer-contenu.php" "$WP/www" contenu
echo "WordPress prêt : http://localhost:8088 (Ctrl+C pour arrêter)"
exec php -d memory_limit=512M -S localhost:8088 -t "$WP/www"
