#!/usr/bin/env bash
#
# Installs a new release on the cPanel server (docks-plan/ops/cpanel.md, "Every update").
# Upload the zip and this script, then in cPanel's Terminal:
#
#   bash cpanel-deploy.sh tawasol-abc1234.zip
#
# The app's folder is replaced as a whole, so no file of the old release stays behind. The
# uploads and backups (storage/) and the settings (.env) move to the new one. The old release
# is kept beside it, as tawasol-old, to go back to.
#
# APP is the app's folder (default ~/tawasol) and PHP the command line PHP 8.3 (default php).
set -euo pipefail

zip=$(realpath "${1:?Usage: bash cpanel-deploy.sh <release.zip>}")
APP="${APP:-$HOME/tawasol}"
PHP="${PHP:-php}"
new="$APP-new"
old="$APP-old"

stop() { echo "Stopped: $1" >&2; exit 1; }

[ -f "$APP/.env" ] || stop "$APP/.env was not found. For the first install, follow cpanel.md."
[ -d "$APP/storage" ] || stop "$APP/storage was not found. An earlier update may have stopped half way: see cpanel.md."
[ ! -e "$new" ] || stop "$new is left from an earlier try. Check it, delete it, then run this again."
[ ! -e "$old/storage" ] || stop "$old/storage holds files of an update that stopped half way: see cpanel.md."

echo "Unpacking..."
unzip -q "$zip" -d "$new"
[ -f "$new/artisan" ] && [ -f "$new/vendor/autoload.php" ] || stop "the zip is not a Tawasol release."
cp -p "$APP/.env" "$new/.env"

"$PHP" "$APP/artisan" backup:run --no-files
"$PHP" "$APP/artisan" down --retry=60
trap 'echo "The update did not finish and the site is still in maintenance mode. See \"If an update fails\" in cpanel.md." >&2' ERR

rm -rf "$old" "$new/storage"
mv "$APP" "$old"
mv "$new" "$APP"
mv "$old/storage" "$APP/storage"

cd "$APP"
ln -sfn ../storage/app/public public/storage   # storage:link needs symlink() or exec(), which hosts often turn off
"$PHP" artisan migrate --force
"$PHP" artisan billing:sync-plans
"$PHP" artisan optimize
"$PHP" artisan queue:restart
"$PHP" artisan up
trap - ERR

echo "The new release is live. Checking the server:"
"$PHP" artisan app:check-server
