#!/usr/bin/env bash
# Run privately as the hosting user: bash deploy/init-staging.sh <tested-archive> <commit-sha>
set -euo pipefail
umask 077
archive=$(realpath -- "${1:?Expected tested release archive}")
revision=${2:?Expected release revision}
[[ $revision =~ ^[0-9a-f]{40}$ && -f $archive ]]
launcher="$(dirname "$(realpath "$0")")/activate-release.sh"
php_bin="$(command -v "${ACADEMYOS_PHP:-php}")"
root="$HOME/academyos-staging"
exec 9>"$HOME/.academyos-staging-init.lock"
flock -w 30 9
if [[ -L $root || ! -d $root || -n $(ls -A -- "$root") ]]; then
    echo "Expected an existing empty, non-symlink staging directory." >&2
    exit 1
fi

work=$(mktemp -d "$HOME/.academyos-stage-build.XXXXXXXX")
trap 'rm -rf -- "$work"' EXIT
release="$work/releases/$revision"
mkdir -p "$release" "$work/bin" "$work/shared/storage/"{app/private,app/public,framework/cache/data,framework/sessions,framework/views,logs}
tar -xzf "$archive" -C "$release"
[[ $(cat "$release/public/release-revision.txt") == "$revision" ]]
install -m 700 "$launcher" "$work/bin/activate-release"
touch "$work/shared/database.sqlite"
cat > "$work/shared/.env" <<EOF
APP_NAME=AcademyOS
APP_ENV=staging
APP_DEBUG=false
APP_KEY=
APP_URL=https://staging.chakraa.online
DB_CONNECTION=sqlite
DB_DATABASE="$root/shared/database.sqlite"
SESSION_DRIVER=file
CACHE_STORE=file
QUEUE_CONNECTION=sync
MAIL_MAILER=log
EOF
ln -s ../../shared/.env "$release/.env"
ln -s ../../shared/storage "$release/storage"
(
    cd "$release"
    clean_env=(env -i "HOME=$HOME" "PATH=$PATH" "DB_DATABASE=$work/shared/database.sqlite")
    "${clean_env[@]}" "$php_bin" artisan key:generate --force --no-interaction
    "${clean_env[@]}" "$php_bin" artisan migrate --force --no-interaction
)
ln -s "releases/$revision" "$work/current"
# A same-filesystem rename can replace only an empty directory.
mv -T -- "$work" "$root"
echo "Prepared private staging revision $revision."
