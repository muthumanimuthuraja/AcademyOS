& {
    $ErrorActionPreference = 'Stop'
    $repo = 'muthumanimuthuraja/AcademyOS'
    $rev = 'f014b8ac3a05480dc85bc1855261b4afac8373cc'
    $names = @(
        '2026_12_04_000001_add_student_contact_fields.php'
        '2026_12_04_000001_add_student_temporary_passwords.php'
    )

    $script = @'
set -euo pipefail
umask 077
cd "$HOME/academyos"
exec 9>deploy.lock
flock -w 30 9 || { echo "Stopped: production deployment lock is busy."; exit 1; }
work=$(mktemp -d "$HOME/academyos-automation/roster-production.XXXXXXXX")
cd current
'@

    foreach ($name in $names) {
        $sha = gh api "repos/$repo/contents/database/migrations/${name}?ref=$rev" --jq .sha
        if ($LASTEXITCODE -ne 0 -or $sha -notmatch '^[0-9a-f]{40}$') {
            throw "Could not verify $name"
        }
        $step = @'
for src in "$HOME"/academyos-staging/roster-migration.*/__NAME__; do
    if [[ -f "$src" ]] && [[ "$(git hash-object "$src")" == "__SHA__" ]]; then
        cp -- "$src" "$work/__NAME__"
        break
    fi
done
test -f "$work/__NAME__" || { echo "Stopped: verified __NAME__ missing."; exit 1; }
test "$(git hash-object "$work/__NAME__")" = "__SHA__"
php -l "$work/__NAME__"
'@
        $script += "`n" + $step.Replace('__NAME__', $name).Replace('__SHA__', $sha)
    }

    $script += "`n" + @'
export ROSTER_BACKUP="$work/database-before.sqlite"
php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$staging = realpath(getenv('HOME').'/academyos-staging/shared/database.sqlite');
$expected = realpath(getenv('HOME').'/academyos/shared/database.sqlite');
if (!$app->environment('production') || config('database.default') !== 'sqlite'
    || rtrim(config('app.url'), '/') !== 'https://chakraa.online'
    || !$expected || !$staging || $expected === $staging) {
    throw new RuntimeException('Stopped: production database location could not be confirmed.');
}
$pdo = DB::connection()->getPdo();
$files = array_column($pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC), 'file', 'name');
if (empty($files['main']) || realpath($files['main']) !== $expected) {
    throw new RuntimeException('Stopped: connected database differs from the expected production file.');
}
$file = getenv('ROSTER_BACKUP');
$pdo->exec('VACUUM INTO '.$pdo->quote($file));
$copy = new PDO('sqlite:'.$file);
if ($copy->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    throw new RuntimeException('Stopped: production backup integrity check failed.');
}
echo "Verified production backup: $file\n";
PHP
for migration in "$work"/*.php; do
    php artisan migrate --force --realpath --path="$migration"
    php artisan migrate:status --realpath --path="$migration"
done
echo 'Production student migrations complete.'
'@

    $encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($script.Replace("`r", '')))
    $encoded | ssh -o StrictHostKeyChecking=yes -p 65002 u849866291@46.28.45.92 'base64 -di | bash'
    if ($LASTEXITCODE -ne 0) { throw 'Production stopped. Share the last server error.' }

}
