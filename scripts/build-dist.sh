#!/usr/bin/env bash
#
# Build a self-contained, deployable release of the app into dist/.
#
# The result has production Composer dependencies (vendor/) and compiled
# frontend assets (public/build/) already in place, so the target server only
# needs PHP and its extensions: no Composer, Node.js or git.
#
# Output (VERSION defaults to package.json "version"):
#   dist/filesharing-VERSION/          ready-to-copy folder
#   dist/filesharing-VERSION.tar.gz    archive of that folder (unless --no-archive)
#   dist/filesharing-VERSION.zip       with --zip
#   dist/*.sha256                      checksums for each archive
#
# The release never contains .env, storage/content, logs or caches, so it can
# be unpacked next to (or over) an existing install without touching its data.
#
# Usage: scripts/build-dist.sh [options]
#   --version NAME     release name (default: package.json version)
#   --output DIR       output directory (default: dist)
#   --build-frontend   run `npm ci && npm run build` first instead of using the
#                      committed public/build
#   --zip              also produce a .zip (handy for Windows / IIS hosts)
#   --no-archive       only produce the folder
#   --allow-dirty      build even if tracked files have uncommitted changes
#   -h, --help         show this help

set -euo pipefail

ROOT="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
cd "$ROOT"

VERSION=""
OUTPUT="dist"
BUILD_FRONTEND=0
MAKE_ZIP=0
MAKE_ARCHIVE=1
ALLOW_DIRTY=0

usage() {
    sed -n '3,/^set -euo/p' "$0" | sed '$d' | sed 's/^# \{0,1\}//'
}

while [[ $# -gt 0 ]]; do
    case "$1" in
        --version) VERSION="${2:?--version needs a value}"; shift 2 ;;
        --output) OUTPUT="${2:?--output needs a value}"; shift 2 ;;
        --build-frontend) BUILD_FRONTEND=1; shift ;;
        --zip) MAKE_ZIP=1; shift ;;
        --no-archive) MAKE_ARCHIVE=0; shift ;;
        --allow-dirty) ALLOW_DIRTY=1; shift ;;
        -h|--help) usage; exit 0 ;;
        *) echo "Unknown option: $1" >&2; usage >&2; exit 1 ;;
    esac
done

log() { printf '\033[1;34m==>\033[0m %s\n' "$*"; }
die() { printf '\033[1;31mError:\033[0m %s\n' "$*" >&2; exit 1; }

for cmd in git php composer tar; do
    command -v "$cmd" >/dev/null 2>&1 || die "'$cmd' is required but not installed."
done
if [[ $MAKE_ZIP -eq 1 ]]; then
    command -v zip >/dev/null 2>&1 || die "'zip' is required for --zip."
fi

if [[ -z "$VERSION" ]]; then
    VERSION="$(php -r 'echo json_decode(file_get_contents("package.json"), true)["version"] ?? "";')"
    [[ -n "$VERSION" ]] || die "Could not read version from package.json; pass --version."
fi
[[ "$VERSION" =~ ^[A-Za-z0-9._-]+$ ]] || die "Version '$VERSION' may only contain letters, digits, '.', '_' and '-'."

if [[ $ALLOW_DIRTY -eq 0 ]] && ! git diff --quiet HEAD -- 2>/dev/null; then
    die "Tracked files have uncommitted changes. Commit them or pass --allow-dirty."
fi

NAME="filesharing-$VERSION"
mkdir -p "$OUTPUT"
OUTPUT="$(cd "$OUTPUT" && pwd)"
case "$OUTPUT/" in
    "$ROOT/"|"$ROOT/app/"*|"$ROOT/public/"*|"$ROOT/vendor/"*) die "Refusing to use '$OUTPUT' as the output directory." ;;
esac
TARGET="$OUTPUT/$NAME"

if [[ $BUILD_FRONTEND -eq 1 ]]; then
    command -v npm >/dev/null 2>&1 || die "'npm' is required for --build-frontend."
    log "Building frontend assets"
    npm ci
    npm run build
fi
[[ -f public/build/manifest.json ]] || die "public/build/manifest.json is missing. Run with --build-frontend."

log "Preparing $TARGET"
rm -rf "$TARGET" "$OUTPUT/$NAME.tar.gz" "$OUTPUT/$NAME.zip" "$OUTPUT/$NAME".*.sha256
mkdir -p "$TARGET"

# Files that are only needed to develop, test or build the app.
EXCLUDES=(
    '.github' '.docker' '.dockerignore' 'Dockerfile'
    '.editorconfig' '.gitattributes' '.styleci.yml'
    'tests' 'phpunit.xml'
    'package.json' 'package-lock.json' 'vite.config.js' 'postcss.config.cjs' 'tailwind.config.js'
    'resources/js' 'resources/css'
    'scripts'
)

log "Copying tracked application files"
# Tracked files only, so .env, node_modules, vendor and uploaded content never
# leak in. Files deleted in the working tree (with --allow-dirty) are skipped.
git ls-files -z --cached \
    | while IFS= read -r -d '' file; do
        [[ -e "$file" || -L "$file" ]] || continue
        for ex in "${EXCLUDES[@]}"; do
            [[ "$file" == "$ex" || "$file" == "$ex/"* ]] && continue 2
        done
        printf '%s\0' "$file"
    done \
    | tar --null -T - -cf - \
    | tar -xf - -C "$TARGET"

# public/build is committed, but copy it explicitly in case --build-frontend
# produced files that are not tracked yet.
rm -rf "$TARGET/public/build"
cp -R public/build "$TARGET/public/build"

log "Installing production Composer dependencies"
# --no-scripts: package discovery and Filament asset publishing need a
# configured app. Laravel rebuilds bootstrap/cache/packages.php on first boot,
# and the Filament assets are already committed under public/.
(
    cd "$TARGET"
    COMPOSER_ALLOW_SUPERUSER="${COMPOSER_ALLOW_SUPERUSER:-1}" composer install \
        --no-dev --no-interaction --prefer-dist --no-progress \
        --optimize-autoloader --classmap-authoritative --no-scripts
)
rm -f "$TARGET/composer.phar"

# If Composer could not download a package archive it falls back to a git
# clone. Strip the VCS metadata so it does not bloat the release.
vcs_dirs="$(find "$TARGET/vendor" -type d \( -name .git -o -name .svn -o -name .hg \) -prune | wc -l | tr -d ' ')"
if [[ "$vcs_dirs" -gt 0 ]]; then
    log "Removing VCS metadata from $vcs_dirs vendor packages installed from source"
    find "$TARGET/vendor" -type d \( -name .git -o -name .svn -o -name .hg \) -prune -exec rm -rf {} +
fi

COMMIT="$(git rev-parse --short HEAD 2>/dev/null || echo unknown)"
DIRTY=""
git diff --quiet HEAD -- 2>/dev/null || DIRTY=" (with uncommitted changes)"
cat > "$TARGET/BUILD_INFO" <<EOF
name=$NAME
version=$VERSION
commit=$COMMIT$DIRTY
built_at=$(date -u +%Y-%m-%dT%H:%M:%SZ)
php_build_version=$(php -r 'echo PHP_VERSION;')
EOF

cd "$OUTPUT"
if [[ $MAKE_ARCHIVE -eq 1 ]]; then
    log "Creating $NAME.tar.gz"
    tar -czf "$NAME.tar.gz" "$NAME"
    if command -v sha256sum >/dev/null 2>&1; then
        sha256sum "$NAME.tar.gz" > "$NAME.tar.gz.sha256"
    else
        shasum -a 256 "$NAME.tar.gz" > "$NAME.tar.gz.sha256"
    fi
fi
if [[ $MAKE_ZIP -eq 1 ]]; then
    log "Creating $NAME.zip"
    zip -qr -y "$NAME.zip" "$NAME"
    if command -v sha256sum >/dev/null 2>&1; then
        sha256sum "$NAME.zip" > "$NAME.zip.sha256"
    else
        shasum -a 256 "$NAME.zip" > "$NAME.zip.sha256"
    fi
fi

log "Done"
du -sh "$NAME" 2>/dev/null | sed 's/^/   folder:  /'
for f in "$NAME.tar.gz" "$NAME.zip"; do
    [[ -f "$f" ]] && du -h "$f" | sed 's/^/   archive: /'
done
echo "   output:  $OUTPUT"
