#!/usr/bin/env bash
set -euo pipefail
umask 027

revision=${1:?Expected a Git commit SHA}
[[ $revision =~ ^[0-9a-f]{40}$ ]]
root="$HOME/academyos"
base_url='https://chakraa.online'
php_bin=${ACADEMYOS_PHP:-php}
cd "$root"
exec 9> deploy.lock
flock -w 30 9

previous="$(readlink current)"
[[ $previous =~ ^releases/[A-Za-z0-9._-]+$ && -f "current/public/index.php" ]]
[[ -f shared/.env && -d shared/storage ]]
release="releases/$revision"
# Retry an already active release with the same external smoke checks.
smoke() {
    local live_revision
    live_revision="$(curl -fsS --max-time 15 -H 'Cache-Control: no-cache' "$base_url/release-revision.txt?rev=$revision")" &&
        [[ $live_revision == "$revision" ]] &&
        [[ "$(curl -fsS --max-time 15 -o /dev/null -w '%{http_code}' "$base_url/up")" == 200 ]] &&
        [[ "$(curl -fsS --max-time 15 -o /dev/null -w '%{http_code}' "$base_url/login")" == 200 ]]
}
if [[ "$previous" == "$release" || "$previous" == "$release".* ]]; then
    cat >/dev/null
    smoke
    exit
fi

candidate="$(mktemp -d "releases/.${revision}.XXXXXX")"
pending_link="$candidate.link"
activated=false
complete=false

cleanup() {
    if [[ "$activated" == true && "$complete" == false ]]; then
        if ln -s "$previous" "$pending_link" && mv -Tf "$pending_link" current; then
            echo "Restored $previous after the release failed." >&2
        else
            echo "Automatic rollback failed. Restore current to $previous immediately." >&2
        fi
    fi
    rm -f -- "$pending_link"
    rm -rf -- "$candidate"
}
trap cleanup EXIT
trap 'exit 1' HUP INT TERM

tar -xzf - -C "$candidate"
[[ "$(cat "$candidate/public/release-revision.txt")" == "$revision" ]]
ln -s "$root/shared/.env" "$candidate/.env"
ln -s "$root/shared/storage" "$candidate/storage"

# Schema changes require a separate backup and migration window.
(
    cd "$candidate"
    "$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (! $app->environment('production') || config('app.debug')) {
    fwrite(STDERR, "Expected APP_ENV=production and APP_DEBUG=false.\n");
    exit(1);
}

$migrator = $app->make('migrator');
$repository = $migrator->getRepository();
if (! $repository->repositoryExists()
    || array_diff(array_keys($migrator->getMigrationFiles([database_path('migrations')])), $repository->getRan())) {
    fwrite(STDERR, "Scheduled database migration required before this release can be activated.\n");
    exit(1);
}
PHP
)

# Preserve existing release directories for rollback. Use a unique path when retrying
# a SHA whose earlier activation failed, since an active reader may still hold files.
if [[ -e "$release" ]]; then
    release="releases/${candidate#releases/.}"
fi
mv -T "$candidate" "$release"
ln -s "$release" "$pending_link"
activated=true
mv -Tf "$pending_link" current
for attempt in {1..5}; do
    if smoke; then
        complete=true
        echo "Activated $revision"
        exit 0
    fi
    sleep 2
done
echo "Smoke checks failed for $revision." >&2
exit 1
