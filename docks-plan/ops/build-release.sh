#!/usr/bin/env bash
#
# Builds the zip to upload to a cPanel server (docks-plan/ops/cpanel.md). Run it on your own
# machine, in Git Bash, from the project folder:
#
#   bash docks-plan/ops/build-release.sh            # the last commit
#   bash docks-plan/ops/build-release.sh v1.0.0     # a tag or another commit
#
# It works on a clean copy of the commit in a temporary folder, so your own vendor/,
# node_modules/ and .env are not touched and nothing uncommitted is shipped. The zip goes to
# ~/tawasol-releases, or to OUTPUT_DIR.
set -euo pipefail

commit=$(git rev-parse --verify --short "${1:-HEAD}^{commit}")
root=$(git rev-parse --show-toplevel)
output="${OUTPUT_DIR:-$HOME/tawasol-releases}"
work=$(mktemp -d)
trap 'rm -rf "$work"' EXIT

mkdir -p "$output"
output=$(cd "$output" && pwd)
echo "Building $commit..."
git -C "$root" archive "$commit" | tar -x -C "$work"

cd "$work"
composer install --no-dev --optimize-autoloader --no-interaction --no-progress --quiet
npm ci --no-audit --no-fund --silent
npm run build --silent > build.log 2>&1 || { cat build.log; exit 1; }
rm -rf node_modules tests docks-plan .github build.log
rm -f bootstrap/cache/*.php

zip="$output/tawasol-$commit.zip"
rm -f "$zip"
php -d memory_limit=512M -r '
    [$script, $source, $target] = $argv;
    $zip = new ZipArchive;
    $zip->open($target, ZipArchive::CREATE) === true || exit(1);
    $source = str_replace("\\", "/", (string) realpath($source));
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($source, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        $path = str_replace("\\", "/", $file->getPathname());
        $name = substr($path, strlen($source) + 1);
        $zip->addFile($path, $name);
        $zip->setExternalAttributesName($name, ZipArchive::OPSYS_UNIX, 0100644 << 16);
    }
    $zip->close() || exit(1);
' -- "$work" "$zip"

echo "Ready: $zip ($(du -h "$zip" | cut -f1))"
