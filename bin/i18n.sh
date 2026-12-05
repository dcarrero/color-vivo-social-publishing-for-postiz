#!/usr/bin/env bash
#
# Regenerates the bundled translations in languages/ from the sources.
#
#   1. languages/<domain>.pot from the PHP and the compiled JavaScript in build/.
#   2. Every languages/<domain>-<locale>.po updated against the new .pot.
#   3. Compiled files WordPress loads: .l10n.php and .mo for PHP, and one JSON per
#      script in build/ (named with the md5 of its path, as WordPress expects).
#
# The .po files are the source of truth and are kept in git; the compiled files too,
# so a checkout works without this script. Run it after changing translatable strings
# or a .po, after `npm run build` (the JSON names depend on build/*.js).
#
# Needs Docker (official wordpress:cli image), or WP-CLI as `wp` on the PATH.
#
# Usage: bin/i18n.sh

set -euo pipefail

DOMAIN="color-vivo-social-publishing-for-postiz"
ROOT="$(cd "$(dirname "$0")/.." && pwd)"
cd "$ROOT"

test -f build/editor-panel.js && test -f build/settings.js && test -f build/log.js || {
	echo "Error: run npm run build first (the JavaScript strings come from build/)" >&2
	exit 1
}

if command -v wp >/dev/null 2>&1; then
	wp() { command wp "$@"; }
else
	wp() { docker run --rm --user "$(id -u):$(id -g)" -e HOME=/tmp -v "$ROOT:/app" -w /app wordpress:cli wp "$@"; }
fi

VERSION="$(grep -E '^\s*\*\s*Version:' "$DOMAIN.php" | awk '{print $NF}')"

# 1. Template. assets/src is left out: the same strings are read from build/, whose
# file names are the ones WordPress hashes for the JSON files.
wp i18n make-pot . "languages/$DOMAIN.pot" \
	--slug="$DOMAIN" --domain="$DOMAIN" \
	--exclude=vendor,node_modules,tests,dist,languages,assets \
	--package-name="Color Vivo Social Publishing for Postiz $VERSION" \
	--headers='{"Report-Msgid-Bugs-To":"https://wordpress.org/support/plugin/color-vivo-social-publishing-for-postiz"}' \
	--skip-audit

# 2. Catalogues. New strings arrive untranslated; removed ones are dropped.
wp i18n update-po "languages/$DOMAIN.pot" languages/

# 3. Compiled files, rebuilt from scratch in a fresh folder and then moved into
# languages/ (writing over files just deleted through a Docker bind mount can fail).
TMP=".i18n-build-$$"
rm -rf "$TMP"
mkdir "$TMP"
trap 'rm -rf "$ROOT/$TMP"' EXIT
cp languages/*.po "$TMP/"
wp i18n make-mo "$TMP/" "$TMP/"
wp i18n make-php "$TMP/"
wp i18n make-json "$TMP/"
rm -f languages/*.mo languages/*.l10n.php languages/*.json "$TMP"/*.po
mv "$TMP"/* languages/

# Only the JSON of the scripts WordPress enqueues (build/*.js) are kept.
md5hex() {
	if command -v md5sum >/dev/null 2>&1; then
		printf '%s' "$1" | md5sum | cut -d' ' -f1
	else
		printf '%s' "$1" | md5 -q
	fi
}
keep=""
for script in build/editor-panel.js build/settings.js build/log.js; do
	keep="$keep $(md5hex "$script")"
done
for json in languages/*.json; do
	hash="${json##*-}"
	hash="${hash%.json}"
	case " $keep " in
		*" $hash "*) ;;
		*) rm -f "$json" ;;
	esac
done

ls languages/*.po | wc -l | xargs echo "Locales:"
ls languages/*.json | wc -l | xargs echo "JSON files:"
