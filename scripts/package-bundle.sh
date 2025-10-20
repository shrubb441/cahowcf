#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
OUT_DIR="$ROOT_DIR/dist"
INSTALLER_DIR="$ROOT_DIR/wordpress/cahow-bundle"
PAYLOAD_DIR="$INSTALLER_DIR/payload"

THEME_ZIP="$OUT_DIR/cahow-theme.zip"
PLUGIN_ZIP="$OUT_DIR/cahow-wp-plugin.zip"
PAGES_XML="$ROOT_DIR/wordpress/cahow-wp/demo/pages.xml"

if [[ ! -f "$THEME_ZIP" || ! -f "$PLUGIN_ZIP" ]]; then
  echo "Building theme and plugin first..."
  bash "$ROOT_DIR/scripts/package-wp-theme.sh"
  bash "$ROOT_DIR/scripts/package-wp-plugin.sh"
fi

mkdir -p "$PAYLOAD_DIR"
cp "$THEME_ZIP" "$PAYLOAD_DIR/cahow-theme.zip"
cp "$PLUGIN_ZIP" "$PAYLOAD_DIR/cahow-wp-plugin.zip"
cp "$PAGES_XML" "$PAYLOAD_DIR/pages.xml"

mkdir -p "$OUT_DIR"
cd "$INSTALLER_DIR/.."
zip -r "$OUT_DIR/cahow-bundle.zip" "cahow-bundle" -x "**/.DS_Store" "**/.git*"
echo "Created $OUT_DIR/cahow-bundle.zip"

