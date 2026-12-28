#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")/.."
version=$(cat VERSION)
test "$version" = "2.1.0"
if [[ "${GITHUB_REF:-}" == refs/tags/* ]]; then test "$GITHUB_REF_NAME" = "v$version"; fi
mkdir -p dist
archive="mail-forge-$version.tar.gz"
git archive --format=tar --prefix="mail-forge-$version/" HEAD | gzip -n >"dist/$archive"
cd dist
tar -tzf "$archive" | grep -Fx "mail-forge-$version/public/index.php"
sha256sum "$archive" > SHA256SUMS
sha256sum -c SHA256SUMS
