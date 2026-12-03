#!/usr/bin/env bash
# Run from a reviewed private directory containing the three migration files.
set -euo pipefail
umask 077

source_dir="$(pwd -P)"
staging_root="$HOME/academyos-staging"
php_bin="${ACADEMYOS_PHP:-php}"
migration_files=(
    2026_12_01_000001_create_student_result_publication_tables.php
    2026_12_03_000001_create_faculty_work_logs_table.php
    2026_12_03_000002_create_team_messages_table.php
)

cd "$staging_root"
[[ -L current && -f shared/database.sqlite && -f current/artisan ]]
exec 9> deploy.lock
flock -w 30 9
work="$(mktemp -d "$staging_root/workspace-migration.XXXXXXXX")"
for file in "${migration_files[@]}"; do
    install -m 600 "$source_dir/$file" "$work/$file"
    "$php_bin" -l "$work/$file"
done

export ACADEMYOS_EXPECTED_DB="$staging_root/shared/database.sqlite"
export ACADEMYOS_BACKUP_DB="$work/database-before.sqlite"
cd current
"$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$expected = realpath(getenv('ACADEMYOS_EXPECTED_DB'));
$db = realpath((string) config('database.connections.sqlite.database'));
if (!$app->environment('staging') || config('app.debug')
    || config('database.default') !== 'sqlite' || !$expected || $db !== $expected) {
    fwrite(fopen('php://stderr', 'w'), "The active release does not use the expected staging database.\n");
    exit(1);
}

$pdo = Illuminate\Support\Facades\DB::connection()->getPdo();
$backupName = getenv('ACADEMYOS_BACKUP_DB');
$pdo->exec('VACUUM INTO '.$pdo->quote($backupName));
$backup = new PDO('sqlite:'.$backupName);
if ($backup->query('PRAGMA integrity_check')->fetchColumn() !== 'ok') {
    fwrite(fopen('php://stderr', 'w'), "The staging backup failed its integrity check.\n");
    exit(1);
}
echo "Verified staging backup at $backupName\n";
PHP

[[ -s "$ACADEMYOS_BACKUP_DB" ]]
for file in "${migration_files[@]}"; do
    "$php_bin" artisan migrate --force --realpath --path="$work/$file"
done
export ACADEMYOS_MIGRATION_DIR="$work"
"$php_bin" <<'PHP'
<?php
require 'vendor/autoload.php';
$app = require 'bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$migrator = $app->make('migrator');
$expected = array_keys($migrator->getMigrationFiles([getenv('ACADEMYOS_MIGRATION_DIR')]));
$repository = $migrator->getRepository();
if (count($expected) !== 3 || array_diff($expected, $repository->getRan())) {
    fwrite(fopen('php://stderr', 'w'), "Staging migration verification failed.\n");
    exit(1);
}
echo "AcademyOS staging workspace migrations verified.\n";
PHP
