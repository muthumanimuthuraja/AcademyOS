$ErrorActionPreference = 'Stop'
$folder = Join-Path ([IO.Path]::GetTempPath()) ([Guid]::NewGuid().ToString())
$null = New-Item -ItemType Directory -Path $folder
Push-Location $folder
try {
    # cmd redirects the zip as bytes on Windows PowerShell 5.1.
    cmd.exe /d /c 'gh api repos/muthumanimuthuraja/AcademyOS/actions/artifacts/15747115303/zip > release.zip'
    if ($LASTEXITCODE -ne 0) { throw 'GitHub artifact download failed.' }
    if ((Get-FileHash release.zip).Hash -ne '5d97072fd1ae9b4b0e59a3c23d73e565e098ad25d7b341181edc56166abea957') {
        throw 'Downloaded release failed its GitHub SHA-256 check.'
    }
    Expand-Archive release.zip -DestinationPath extracted
    $archive = (Resolve-Path extracted/academyos.tar.gz).Path
    $script = @'
set -euo pipefail
umask 077
root="$HOME/academyos-staging"
cd "$root"
work=$(mktemp -d "$root/jee-rehearsal.XXXXXXXX")
archive="$work/release.tgz"
base64 -di > "$archive"
trap 'rm -f -- "$archive"' EXIT
echo "__DIGEST__  $archive" | sha256sum -c -
revision=$(tar -xOzf "$archive" public/release-revision.txt)
case "$revision" in
  e170ac99ace56f71077f29c36cda82b21a9e43a1|e77d3eb19270cf0599a31dcb33b46b10b74ff8a0) ;;
  *) echo "Unexpected archive revision: $revision"; exit 1 ;;
esac
file=2026_12_03_000003_create_jee_mock_tables.php
tar -xOzf "$archive" "database/migrations/$file" > "$work/$file"
test "$(git hash-object "$work/$file")" = 899d69de578cfacaa9f65feed727e73c2652dcf3
php -l "$work/$file"
(
  flock -w 30 9
  cd "$root/current"
  current=$(cat public/release-revision.txt)
  if [[ "$current" != 72ab54f86d6a1987457317670b12e9ad23f648db && "$current" != "$revision" ]]; then
    echo "Staging has a different release: $current. Recheck before publishing."
    exit 1
  fi
  export JEE_BACKUP="$work/database-before.sqlite"
  php <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$expected = realpath(getenv('HOME').'/academyos-staging/shared/database.sqlite');
$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$main = array_column($pdo->query('PRAGMA database_list')->fetchAll(PDO::FETCH_ASSOC), 'file', 'name')['main'] ?? '';
if (!$app->environment('staging') || config('app.debug') || config('database.default') !== 'sqlite' ||
    !$expected || realpath($main) !== $expected || rtrim(config('app.url'), '/') !== 'https://staging.chakraa.online') {
    throw new RuntimeException('Staging database identity check failed.');
}
$path = getenv('JEE_BACKUP');
$pdo->exec('VACUUM INTO '.$pdo->quote($path));
if ((new PDO('sqlite:'.$path))->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    throw new RuntimeException('Backup integrity check failed.');
}
echo "Verified staging backup at $path\n";
PHP
  php artisan migrate --force --realpath --path="$work/$file"
  php artisan migrate:status --realpath --path="$work/$file"
) 9>"$root/deploy.lock"
bash "$root/bin/activate-release" "$revision" staging < "$archive"
test "$(curl -fsS --max-time 20 "https://staging.chakraa.online/release-revision.txt?verify=$revision")" = "$revision"
cd "$root/current"
php artisan route:list --path=jee | grep -F 'jee'
echo "AcademyOS JEE staging release verified."
'@
    $script = $script.Replace('__DIGEST__', (Get-FileHash $archive).Hash.ToLowerInvariant()).Replace("`r",'')
    $encoded = [Convert]::ToBase64String([Text.Encoding]::UTF8.GetBytes($script))
    $command = 'umask 077; f=$(mktemp) || exit 1; printf %s ' + $encoded + ' | base64 -d > "$f" && bash -n "$f" && bash "$f"; code=$?; rm -f -- "$f"; exit $code'
    [Convert]::ToBase64String([IO.File]::ReadAllBytes($archive), [Base64FormattingOptions]::InsertLineBreaks) | ssh -T -o StrictHostKeyChecking=yes -p 65002 u849866291@46.28.45.92 $command
    if ($LASTEXITCODE -ne 0) { throw 'Staging rehearsal stopped. See the last server message above.' }
} finally {
    Pop-Location
    Remove-Item -LiteralPath $folder -Recurse -Force
}
