#!/usr/bin/env bash
# Installed outside the web root. cPanel cron invokes this every two minutes.
set -euo pipefail
export PATH=/opt/cpanel/ea-php83/root/usr/bin:/usr/local/bin:/usr/bin:/bin
base="$HOME/gamehot-deploy"
web="$HOME/gamehot"
api=https://api.github.com/repos/Redbulllab/Gamehtml5
mkdir -p "$base/releases"
exec 9>"$base/pull.lock"
flock -n 9 || exit 0
sha=$(curl -fsSL --retry 2 "$api/git/ref/heads/main" | php -r 'echo json_decode(stream_get_contents(STDIN),true)["object"]["sha"] ?? "";')
[[ "$sha" =~ ^[0-9a-f]{40}$ ]]
[[ "$(cat "$web/deployment-revision.txt" 2>/dev/null || true)" != "$sha" ]] || exit 0
work=$(mktemp -d "$base/releases/build-XXXXXXXX")
trap 'if [[ -n "${work:-}" ]]; then rm -rf -- "$work"; fi' EXIT
status=$(curl -sSL -o "$work/release.json" -w '%{http_code}' "$api/releases/tags/cpanel-$sha")
[[ "$status" != 404 ]] || exit 0
[[ "$status" == 200 ]]
digest=$(php -r 'foreach(json_decode(file_get_contents($argv[1]),true)["assets"] as $a) if($a["name"]==="site.tar.gz") echo $a["digest"];' "$work/release.json")
[[ "$digest" =~ ^sha256:[a-f0-9]{64}$ ]]
curl -fsSL --retry 2 "https://github.com/Redbulllab/Gamehtml5/releases/download/cpanel-$sha/site.tar.gz" -o "$work/site.tar.gz"
cd "$work"
echo "${digest#sha256:}  site.tar.gz" | sha256sum -c -
tar xzf site.tar.gz
rm site.tar.gz release.json
# Shared production data lives in the initial installation.
mv storage storage-template
ln -s "$web/source/storage" storage
ln -s "$web/source/.env" .env
composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php artisan migrate --force
php artisan config:cache
php artisan route:cache
test -s public/build/manifest.json
previous=$(readlink -f "$base/current")
# Keep the build directory name stable because Laravel caches absolute paths.
next="$work"
for f in public/*; do
  case "$f" in public/index.php|public/storage) continue;; esac
  cp -R "$f" "$web/"
done
ln -sfn "$next" "$base/next"
mv -Tf "$base/next" "$base/current"
work=''
if ! curl -fsS --max-time 20 https://gamehot.cc/up >/dev/null || ! curl -fsS --max-time 20 https://gamehot.cc/ >/dev/null; then
  ln -s "$previous" "$base/next"
  mv -Tf "$base/next" "$base/current"
  exit 1
fi
printf '%s\n' "$sha" > "$base/revision.tmp"
chmod 644 "$base/revision.tmp"
mv "$base/revision.tmp" "$web/deployment-revision.txt"
echo "Deployed $sha"
# Keep the current and previous releases, plus any recent failed run for diagnosis.
find "$base/releases" -mindepth 1 -maxdepth 1 -type d -name 'build-*' -mtime +7 ! -path "$next" ! -path "$previous" -exec rm -rf -- {} +
