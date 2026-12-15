#!/usr/bin/env bash
# Publish the current version to the WordPress.org plugin directory with SVN.
#
#   bash bin/svn-release.sh            build, stage trunk + tag, show changes, ask, commit
#   bash bin/svn-release.sh --dry-run  same, but stop before the commit
#
# SVN asks for your WordPress.org SVN password itself; this script never sees
# or stores it. Set it at: Profile > Account & Security > SVN password.
set -euo pipefail

SLUG="nsol-margin-ledger-for-woocommerce"
SVN_USER="naumananwar"
SVN_URL="${SVN_URL:-https://plugins.svn.wordpress.org/$SLUG}"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
STAGE="$ROOT/build/$SLUG"
WC="$ROOT/build/svn"
DRY_RUN="${1:-}"

command -v svn >/dev/null || { echo "svn is not installed (brew install subversion)."; exit 1; }

# 1. Fresh release files (same files as the zip).
bash "$ROOT/bin/build-zip.sh"

VERSION="$(sed -n 's/^ \* Version: *//p' "$STAGE/$SLUG.php" | tr -d '[:space:]')"
STABLE="$(sed -n 's/^Stable tag: *//p' "$STAGE/readme.txt" | tr -d '[:space:]')"
[[ -n "$VERSION" ]] || { echo "Could not read the version from the plugin header."; exit 1; }
[[ "$VERSION" == "$STABLE" ]] || { echo "Version ($VERSION) and readme Stable tag ($STABLE) differ. Fix that first."; exit 1; }

# 2. Working copy of the WordPress.org repository.
if [[ -d "$WC/.svn" ]]; then
	# Drop anything staged by an earlier run (e.g. a dry run) and start clean.
	svn revert -q -R "$WC"
	svn cleanup --remove-unversioned "$WC"
	svn update "$WC"
else
	rm -rf "$WC"
	svn checkout "$SVN_URL" "$WC"
fi

if [[ -d "$WC/tags/$VERSION" ]]; then
	echo "tags/$VERSION already exists. Raise the version in the plugin header, Constants.php and readme.txt before releasing again."
	exit 1
fi

# 3. trunk = the release files.
rsync -a --delete --exclude=".svn" "$STAGE/" "$WC/trunk/"

# 4. Directory-page images (icon, banner, screenshots), if you have added any.
if [[ -d "$ROOT/.wordpress-org" ]]; then
	rsync -a --delete --exclude=".svn" --exclude=".DS_Store" "$ROOT/.wordpress-org/" "$WC/assets/"
fi

# 5. Tell SVN about added and removed files, then tag the version.
cd "$WC"
svn add --force trunk assets >/dev/null
# Images must be served as images, not downloads.
find assets -maxdepth 1 -name "*.png" -exec svn propset -q svn:mime-type image/png {} +
find assets -maxdepth 1 -name "*.jpg" -exec svn propset -q svn:mime-type image/jpeg {} +
svn status | awk '/^!/ { print substr($0, 9) }' | while IFS= read -r missing; do
	svn delete --force "$missing" >/dev/null
done
svn copy trunk "tags/$VERSION" >/dev/null

echo
echo "Changes to commit for version $VERSION:"
svn status | sed 's/^/  /' | head -60
echo "  ($(svn status | wc -l | tr -d ' ') entries)"
echo

if [[ "$DRY_RUN" == "--dry-run" ]]; then
	echo "Dry run: nothing was committed. Working copy: $WC"
	exit 0
fi

read -r -p "Publish version $VERSION to WordPress.org now? Type yes: " answer
[[ "$answer" == "yes" ]] || { echo "Stopped. Nothing was committed."; exit 0; }

svn commit --username "$SVN_USER" -m "Release $VERSION"
echo
echo "Published. https://wordpress.org/plugins/$SLUG/ updates within a few minutes."
