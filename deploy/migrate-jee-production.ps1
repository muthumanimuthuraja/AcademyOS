$ErrorActionPreference = 'Stop'
$runId = 47146841967
$artifactId = 15746194346
$expectedZip = '4a39e65aee1f6d01177df4a6b9dabc146d70bf6def7bc4ee8edd35ea7d23dc1e'
$expectedRelease = 'c2bd4bd109bdcc03cf680a6ed34afb6b95b92dd5'
$expectedMigration = '899d69de578cfacaa9f65feed727e73c2652dcf3'
$temp = Join-Path ([IO.Path]::GetTempPath()) ('academy-production-migration-' + [Guid]::NewGuid().ToString('N'))
$null = New-Item -ItemType Directory -Path $temp
Push-Location $temp
try {
    cmd.exe /d /c ('gh api repos/muthumanimuthuraja/AcademyOS/actions/artifacts/' + $artifactId + '/zip > artifact.zip')
    if ($LASTEXITCODE -ne 0) { throw 'Could not download the tested production release.' }
    if ((Get-FileHash artifact.zip).Hash.ToLowerInvariant() -ne $expectedZip) { throw 'Release artifact SHA-256 did not match GitHub.' }
    Expand-Archive artifact.zip -DestinationPath extracted
    $releaseArchive = (Resolve-Path extracted/academyos.tar.gz).Path
    $null = New-Item -ItemType Directory -Path payload
    tar.exe -xzf $releaseArchive -C payload database/migrations/2026_12_03_000003_create_jee_mock_tables.php public/release-revision.txt
    if ($LASTEXITCODE -ne 0) { throw 'Could not extract the verified migration from the release.' }
    if ((Get-Content payload/public/release-revision.txt -Raw).Trim() -ne $expectedRelease) { throw 'Release revision verification failed.' }
    $migrationPath = 'payload/database/migrations/2026_12_03_000003_create_jee_mock_tables.php'
    if ((git hash-object $migrationPath) -ne $expectedMigration) { throw 'Migration Git blob verification failed.' }
    $migrationBase64 = [Convert]::ToBase64String([IO.File]::ReadAllBytes((Resolve-Path $migrationPath)))
    $remote = @'
set -euo pipefail
umask 077
root="$HOME/academyos"
cd "$root"
work=$(mktemp -d "$HOME/academyos-automation/jee-production-migration.XXXXXXXX")
file="$work/2026_12_03_000003_create_jee_mock_tables.php"
printf '%s' '__MIGRATION_BASE64__' | base64 -d > "$file"
test "$(git hash-object "$file")" = '__EXPECTED_MIGRATION__'
php -l "$file"
(
  flock -w 30 9
  cd "$root/current"
  export ACADEMYOS_JEE_BACKUP="$work/database-before.sqlite"
  php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$path = (string) config('database.connections.sqlite.database');
$database = realpath($path);
$staging = realpath(getenv('HOME').'/academyos-staging/shared/database.sqlite');
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$main = array_column($pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC), 'file', 'name')['main'] ?? '';
if (!$app->environment('production') || config('app.debug') ||
    rtrim((string) config('app.url'), '/') !== 'https://chakraa.online' ||
    config('database.default') !== 'sqlite' || !$database || !is_file($database) ||
    !$staging || $database === $staging || realpath($main) !== $database) {
    throw new RuntimeException('Production database identity check failed.');
}
$backupPath = getenv('ACADEMYOS_JEE_BACKUP');
$pdo->exec('VACUUM INTO '.$pdo->quote($backupPath));
if ((new PDO('sqlite:'.$backupPath))->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    throw new RuntimeException('Production backup failed integrity check.');
}
echo "Verified production backup at $backupPath\n";
PHP
  test -s "$ACADEMYOS_JEE_BACKUP"
  php artisan migrate --force --realpath --path="$file"
  php artisan migrate:status --realpath --path="$file"
  php artisan migrate:status --realpath --path="$file" | grep -F '2026_12_03_000003_create_jee_mock_tables' | grep -F 'Ran'
) 9>"$root/deploy.lock"
echo 'AcademyOS production JEE migration verified'
'@
    $remote = $remote.Replace('__MIGRATION_BASE64__', $migrationBase64).Replace('__EXPECTED_MIGRATION__', $expectedMigration).Replace("`r",'')
    $remoteEncoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($remote))
    $sshCommand = 'umask 077; f=$(mktemp) || exit 1; printf %s ' + $remoteEncoded + ' | base64 -d > "$f" && bash -n "$f" && bash "$f"; code=$?; rm -f -- "$f"; exit $code'
    ssh -tt -o StrictHostKeyChecking=yes -p 65002 u849866291@46.28.45.92 $sshCommand
    if ($LASTEXITCODE -ne 0) { throw 'Production migration stopped. Do not rerun deployment yet.' }
    gh run rerun $runId --failed --repo muthumanimuthuraja/AcademyOS
    if ($LASTEXITCODE -ne 0) { throw 'Migration succeeded. GitHub rerun did not start, run the release workflow again.' }
    Write-Host 'Production migration verified and guarded deployment rerun started.'
} finally {
    Pop-Location
    Remove-Item -LiteralPath $temp -Recurse -Force
}
