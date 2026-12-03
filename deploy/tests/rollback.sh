#!/usr/bin/env bash
# Exercise release switching in a disposable home with simulated HTTP and PHP.
set -euo pipefail
launcher="$(realpath deploy/activate-release.sh)"
sandbox="$(mktemp -d)"
trap 'rm -rf -- "$sandbox"' EXIT
export HOME="$sandbox/home"
root="$HOME/academyos-staging"
old=$(printf '%040d' 1)
new=$(printf '%040d' 2)
mkdir -p "$root/releases/$old/public" "$root/shared/storage" "$root/shared" "$sandbox"/{bin,artifact/public}
touch "$root/shared/database.sqlite"
touch "$root/releases/$old/public/index.php" "$root/shared/.env" "$sandbox/artifact/public/index.php"
printf '%s\n' "$old" > "$root/releases/$old/public/release-revision.txt"
printf '%s\n' "$new" > "$sandbox/artifact/public/release-revision.txt"
ln -s "releases/$old" "$root/current"
tar -C "$sandbox/artifact" -czf "$sandbox/release.tgz" .
export ACADEMYOS_PHP="$sandbox/bin/php"
cat > "$ACADEMYOS_PHP" <<'SH'
#!/usr/bin/env bash
set -euo pipefail
if [[ ${1:-} == */artisan ]]; then
    exit 0
fi
source="$(cat)"
if [[ ${PREFLIGHT_BROKEN:-} == yes ]]; then
    echo 'Simulated PHP error with a zero exit code'
elif [[ "$source" == *"VACUUM INTO"* ]]; then
    mkdir -p "$(dirname "$ACADEMYOS_DB_BACKUP")"
    printf ok > "$ACADEMYOS_DB_BACKUP"
    echo 'Database backup integrity verified'
else
    echo 'AcademyOS preflight passed'
fi
SH
chmod +x "$ACADEMYOS_PHP"
export PATH="$sandbox/bin:$PATH"
export FAIL_REVISION="$new"
cat > "$sandbox/bin/curl" <<'SH'
#!/usr/bin/env bash
set -eu
active=$(cat "$HOME/academyos-staging/current/public/release-revision.txt")
case "${!#}" in
    */release-revision.txt*) echo "$active" ;;
    */up) [[ "$active" != "$FAIL_REVISION" ]] && echo 200 ;;
    */login) echo 200 ;;
    */mock-tests) echo 200 ;;
    *) exit 1 ;;
esac
SH
chmod +x "$sandbox/bin/curl"
if PREFLIGHT_BROKEN=yes bash "$launcher" "$new" staging < "$sandbox/release.tgz" > "$sandbox/result" 2>&1; then
    echo "Expected activation to fail without an explicit PHP success response"
    exit 1
fi
[[ "$(readlink "$root/current")" == "releases/$old" ]]
grep -Fq 'Deployment preflight failed.' "$sandbox/result"
if bash "$launcher" "$new" staging < "$sandbox/release.tgz" > "$sandbox/result" 2>&1; then
    echo "Expected candidate activation to fail"
    exit 1
fi
[[ "$(readlink "$root/current")" == "releases/$old" ]]
grep -Fqx "Verified rollback to $old." "$sandbox/result"
export FAIL_REVISION=''
bash "$launcher" "$new" staging < "$sandbox/release.tgz" > "$sandbox/result"
[[ "$(cat "$root/current/public/release-revision.txt")" == "$new" ]]
bash "$launcher" "$new" staging < "$sandbox/release.tgz"
