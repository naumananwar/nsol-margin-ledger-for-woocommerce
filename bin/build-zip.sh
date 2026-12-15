#!/usr/bin/env bash
# Build the WordPress.org release zip: build/nsol-margin-ledger-for-woocommerce.zip
# The folder inside the zip is named after the slug, whatever this checkout is called.
set -euo pipefail

SLUG="nsol-margin-ledger-for-woocommerce"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
OUT="$ROOT/build"
STAGE="$OUT/$SLUG"

rm -rf "$STAGE" "$OUT/$SLUG.zip"
mkdir -p "$STAGE"

EXCLUDES=()
while IFS= read -r line; do
	[[ -z "$line" || "$line" == \#* ]] && continue
	EXCLUDES+=( "--exclude=$line" )
done < "$ROOT/.distignore"

rsync -a "${EXCLUDES[@]}" --exclude=".DS_Store" "$ROOT/" "$STAGE/"

( cd "$OUT" && zip -rq "$SLUG.zip" "$SLUG" )
echo "Built $OUT/$SLUG.zip"
