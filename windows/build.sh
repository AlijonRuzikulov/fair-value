#!/usr/bin/env bash
# Builds the package for running Fair Value on a Windows computer (Laravel Herd gives it PHP):
#   fair-value-windows.zip      everything, with a first .env (no key: each copy makes its own)
#   fair-value-yangilanish.zip  the same without .env: unpacked over a working copy, it keeps its settings and data
# Usage: windows/build.sh [output folder, default windows/dist]. Needs php, composer and zip; packs HEAD.
set -euo pipefail

repo="$(cd "$(dirname "$0")/.." && pwd)"
out="${1:-$repo/windows/dist}"
mkdir -p "$out"
out="$(cd "$out" && pwd)"
work="$(mktemp -d)"
trap 'rm -rf "$work"' EXIT
app="$work/fair-value"

echo "Files of $(git -C "$repo" log -1 --format='%h %s')"
git -C "$repo" archive --format=tar --prefix=fair-value/ HEAD | tar -x -C "$work"

# vendor without the packages only the tests and tools need (with them it is several GB) and without the
# history of packages installed from git.
mapfile -t dev < <(php -r 'foreach (json_decode(file_get_contents($argv[1]), true)["packages-dev"] as $p) echo $p["name"], PHP_EOL;' "$repo/composer.lock")
excludes=(--exclude=.git)
for package in "${dev[@]}"; do excludes+=(--exclude="./$package"); done
tar -C "$repo/vendor" "${excludes[@]}" -cf - . | tar -C "$app" --one-top-level=vendor -xf -
# Composer forgets the dev packages and writes the autoloader without them; nothing is downloaded.
(cd "$app" && COMPOSER_ALLOW_SUPERUSER=1 composer install --no-dev --no-scripts --no-interaction --optimize-autoloader --quiet)
(cd "$app" && php artisan package:discover --quiet && php artisan --version)

# The start files at the top of the folder, with Windows line ends.
for file in "$app"/windows/*.bat "$app"/windows/*.txt; do
    sed 's/\r$//; s/$/\r/' "$file" > "$app/$(basename "$file")"
done
# What only the development and the servers need.
rm -rf "$app/windows" "$app/tests" "$app/.github" "$app/cloudflare" "$app/server" "$app/.devcontainer" \
    "$app/wrangler.jsonc" "$app/deploy.sh" "$app/phpunit.xml" "$app/CLAUDE.md"

# The first settings: this computer only, the first administrator's password to change at the first sign-in.
set_env() {
    if grep -q "^$1=" "$app/.env"; then
        sed -i "s|^$1=.*|$1=$2|" "$app/.env"
    else
        echo "$1=$2" >> "$app/.env"
    fi
}
cp "$app/.env.example" "$app/.env"
set_env APP_ENV local
set_env APP_DEBUG false
set_env APP_URL http://127.0.0.1:8000
set_env ADMIN_PASSWORD admin12345
set_env PUBLIC_SITE false
set_env DEMO_MODE false

rm -f "$out/fair-value-windows.zip" "$out/fair-value-yangilanish.zip"
(cd "$work" && zip -qr -X "$out/fair-value-windows.zip" fair-value)
(cd "$work" && zip -qr -X "$out/fair-value-yangilanish.zip" fair-value -x 'fair-value/.env')
ls -lh "$out"/fair-value-*.zip
