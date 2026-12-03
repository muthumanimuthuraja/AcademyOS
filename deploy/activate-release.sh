#!/usr/bin/env bash
set -euo pipefail
umask 027

revision=${1:?Expected a Git commit SHA}
[[ $revision =~ ^[0-9a-f]{40}$ ]]
root="$HOME/academyos"
base_url='https://chakraa.online'
export ACADEMYOS_TARGET=${2:-production}
case "$ACADEMYOS_TARGET" in
    staging)
        root="$HOME/academyos-staging"
        base_url='https://staging.chakraa.online'
        ;;
    production) ;;
    *) echo "Unknown deployment environment." >&2; exit 1 ;;
esac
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
    local expected=$1 live_revision
    live_revision="$(curl -fsS --max-time 15 -H 'Cache-Control: no-cache' "$base_url/release-revision.txt?rev=$expected")" &&
        [[ $live_revision == "$expected" ]] &&
        [[ "$(curl -fsS --max-time 15 -o /dev/null -w '%{http_code}' "$base_url/up")" == 200 ]] &&
        [[ "$(curl -fsS --max-time 15 -o /dev/null -w '%{http_code}' "$base_url/login")" == 200 ]] &&
        [[ "$(curl -fsS --max-time 15 -o /dev/null -w '%{http_code}' "$base_url/mock-tests")" == 200 ]]
}
if [[ "$previous" == "$release" || "$previous" == "$release".* ]]; then
    cat >/dev/null
    smoke "$revision"
    exit
fi

# Keep the live release available for rollback and reclaim only inactive release
# directories from this AcademyOS root before unpacking a new full artifact.
while IFS= read -r -d '' stale; do
    [[ "$stale" == "$previous" ]] && continue
    name=${stale##*/}
    if [[ $name =~ ^[0-9a-f]{40}(\.[A-Za-z0-9_-]+)?$ || $name =~ ^\.[0-9a-f]{40}\.[A-Za-z0-9_-]+$ ]]; then
        rm -rf -- "$stale"
        printf 'Removed inactive AcademyOS release folder: %s\n' "$name"
    fi
done < <(find releases -mindepth 1 -maxdepth 1 -type d -print0)

previous_revision="$(cat current/public/release-revision.txt)"
[[ $previous_revision =~ ^[0-9a-f]{40}$ ]] || {
    echo "Previous release has no verifiable revision. Activation stopped." >&2
    exit 1
}

candidate="$(mktemp -d "releases/.${revision}.XXXXXX")"
pending_link="$candidate.link"
activated=false
complete=false

cleanup() {
    if [[ "$activated" == true && "$complete" == false ]]; then
        if ln -s "$previous" "$pending_link" && mv -Tf "$pending_link" current; then
            for attempt in {1..5}; do
                if smoke "$previous_revision"; then
                    echo "Verified rollback to $previous_revision." >&2
                    break
                fi
                if [[ $attempt == 5 ]]; then
                    echo "Previous release selected, but external recovery checks failed." >&2
                else
                    sleep 2
                fi
            done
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


# Validate target environment, take a staging SQLite backup, and run pending migrations.
preflight=$(
    cd "$candidate"
    ACADEMYOS_DB_BACKUP="${backup_file:-}" "$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment(getenv('ACADEMYOS_TARGET')) || config('app.debug')) {
    fwrite(fopen('php://stderr', 'w'), "Release environment mismatch or debugging enabled.\n");
    exit(1);
}
$target = getenv('ACADEMYOS_TARGET');
$root = getenv('HOME').($target === 'staging' ? '/academyos-staging' : '/academyos');
$expectedUrl = $target === 'staging' ? 'https://staging.chakraa.online' : 'https://chakraa.online';
$expected = realpath($root.'/shared/database.sqlite');
$staging = realpath(getenv('HOME').'/academyos-staging/shared/database.sqlite');
$actual = realpath((string) config('database.connections.sqlite.database'));
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$files = array_column($pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC), 'file', 'name');
if (config('database.default') !== 'sqlite'
    || rtrim((string) config('app.url'), '/') !== $expectedUrl
    || !$expected || !$actual || $actual !== $expected
    || empty($files['main']) || realpath($files['main']) !== $expected
    || ($target === 'production' && $expected === $staging)) {
    fwrite(fopen('php://stderr', 'w'), "Target database/environment verification failed. No migration was run.\n");
    exit(1);
}
echo "AcademyOS preflight passed\n";
PHP
) || { printf '%s\n' "$preflight" >&2; exit 1; }
[[ "$preflight" == 'AcademyOS preflight passed' ]] || { echo "Deployment preflight failed." >&2; exit 1; }

mkdir -p "$root/shared/backups"
backup_file="$root/shared/backups/$revision-$(date -u +%Y%m%dT%H%M%SZ).sqlite"
export ACADEMYOS_DB_BACKUP="$backup_file"
(
    cd "$candidate"
    "$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
if (! $app->environment(getenv('ACADEMYOS_TARGET'))) {
    throw new RuntimeException('Target environment changed after preflight.');
}
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$target = getenv('ACADEMYOS_DB_BACKUP');
$pdo->exec('VACUUM INTO '.$pdo->quote($target));
$copy = new PDO('sqlite:'.$target);
if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    throw new RuntimeException('Database backup integrity check failed.');
}
echo "Database backup integrity verified\n";
PHP
)
[[ -s "$backup_file" ]]
"$php_bin" "$candidate/artisan" migrate --force --no-interaction
"$php_bin" "$candidate/artisan" migrate:status --no-interaction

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
    if smoke "$revision"; then
        complete=true
        echo "Activated $revision"
        exit 0
    fi
    sleep 2
done
echo "Smoke checks failed for $revision." >&2
exit 1
