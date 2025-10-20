#!/usr/bin/env bash
set -euo pipefail

ROOT_DIR="$(cd "$(dirname "$0")/.." && pwd)"
THEME_DIR="$ROOT_DIR/wordpress/cahow-theme"
OUT_DIR="$ROOT_DIR/dist"
ZIP_NAME="cahow-theme.zip"

mkdir -p "$OUT_DIR"
cd "$THEME_DIR/.."
zip -r "$OUT_DIR/$ZIP_NAME" "cahow-theme" -x "**/.DS_Store" "**/.git*"
echo "Created $OUT_DIR/$ZIP_NAME"

