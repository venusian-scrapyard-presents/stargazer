#!/usr/bin/env bash
# Builds one Stargazer package, from a clean checkout, and leaves it in dist/:
#
#   .github/build-release.sh macos | gtk-linux | qt-linux
#
# A build is composer.<build>.json (composer.json for macOS) with build.<build>.json. This puts them in place as
# composer.json and build.json, so run it in a copy, never in the folder you work in. A Linux package is built for
# the CPU of the machine that runs this. The PHP that runs the build decides the PHP that is packaged.
set -euo pipefail

build="${1:?usage: build-release.sh macos | gtk-linux | qt-linux}"
[[ -f "build.$build.json" ]] || { echo "There is no build.$build.json" >&2; exit 1; }

# The app's workers and its drawings are threads. Without them each would be a process, and an icon in the Dock.
php -r 'exit(PHP_ZTS && extension_loaded("parallel") ? 0 : 1);' \
    || { echo "$(command -v php) is not a thread-safe PHP with ext-parallel" >&2; exit 1; }

# The tag, the app and its package say the same version.
version="$(jq -r .version "build.$build.json")"
if [[ "${GITHUB_REF_TYPE:-}" == tag && "$GITHUB_REF_NAME" != "v$version" ]]; then
    echo "The tag is $GITHUB_REF_NAME and build.$build.json says $version" >&2
    exit 1
fi

target=macos-arm64
if [[ "$build" == *-linux ]]; then
    case "$(uname -m)" in
        x86_64) target=linux-x86_64 ;;
        aarch64|arm64) target=linux-arm64 ;;
        *) echo "No Linux build for $(uname -m)" >&2; exit 1 ;;
    esac
    cp "composer.$build.json" composer.json
fi
jq --arg target "$target" '.targets = [$target]' "build.$build.json" > build.json

# What ships in the package is the example's settings, never a developer's own .env: build.json has what a release changes.
id="$(jq -r .id build.json)"
name="$(jq -r .name build.json)"
key="$(openssl rand -base64 32)"
sed -e "s|^APP_ID=.*|APP_ID=$id|" -e "s|^APP_NAME=.*|APP_NAME=\"$name\"|" -e "s|^APP_KEY=.*|APP_KEY=base64:$key|" .env.example > .env
touch database/database.sqlite

# The app's extensions are compiled into the package, so the PHP that runs the build need not have them.
export COMPOSER_IGNORE_PLATFORM_REQS=1
composer update --no-interaction --no-progress --no-scripts
venusian build --no-interaction

mkdir -p dist
find build -maxdepth 1 -type f \( -name '*.dmg' -o -name '*.deb' \) -exec cp {} dist/ \;
ls -l dist
