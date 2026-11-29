#!/usr/bin/env bash
# Builds exactly what ships to WordPress.org: runtime files only.
#   bin/package.sh   ->  dist/introtrace/  and  dist/introtrace.zip
set -euo pipefail
cd "$(dirname "$0")/.."

# Empty the folder instead of deleting it, so a running test site keeps its mount.
mkdir -p dist/introtrace
find dist/introtrace -mindepth 1 -delete
rm -f dist/introtrace.zip
cp introtrace.php uninstall.php readme.txt LICENSE dist/introtrace/
cp -R includes dist/introtrace/includes
(cd dist && python3 -m zipfile -c introtrace.zip introtrace)
echo "Packaged dist/introtrace.zip ($(find dist/introtrace -type f | wc -l | tr -d ' ') files)"
