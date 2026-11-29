#!/usr/bin/env bash
# Renders the WordPress.org directory images from assets-src/ with headless Chromium.
# These go in the WordPress.org SVN assets/ folder, not in the plugin zip.
set -euo pipefail
cd "$(dirname "$0")/.."

BROWSER="${BROWSER:-chromium}"
render() { # file width height output
	"$BROWSER" --headless=new --disable-gpu --hide-scrollbars --force-device-scale-factor=1 \
		--virtual-time-budget=15000 --default-background-color=0D0A1CFF \
		--window-size="$2,$3" --screenshot="$ROOT_OUT/$4" "file://$PWD/assets-src/$1" >/dev/null 2>&1
}
ROOT_OUT=assets
mkdir -p "$ROOT_OUT"
render icon.html   256 256 icon-256x256.png
render icon.html   128 128 icon-128x128.png
render banner.html 1544 500 banner-1544x500.png
render banner.html 772 250  banner-772x250.png

for f in "$ROOT_OUT"/*.png; do
	python3 - "$f" <<'PY'
import struct, sys
d = open(sys.argv[1], 'rb').read(24)
w, h = struct.unpack('>II', d[16:24])
print(f"{sys.argv[1]}: {w}x{h}")
PY
done
