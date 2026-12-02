#!/bin/sh
set -eu
cd "$(dirname "$0")/.."
version=$(cat redis/version)
mkdir -p dist
rm -f "dist/redis-$version.pkg" dist/redis.pkg
zip -qrX "dist/redis-$version.pkg" redis -x '*.DS_Store'
cp "dist/redis-$version.pkg" dist/redis.pkg
echo "dist/redis-$version.pkg"
