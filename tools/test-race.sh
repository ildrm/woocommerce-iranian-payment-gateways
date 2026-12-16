#!/usr/bin/env bash
set -euo pipefail
site=${IRPG_WP_PATH:?Set IRPG_WP_PATH to the disposable WordPress site}
root=$(cd "$(dirname "$0")/.." && pwd)
worker() { wp --path="$site" eval-file "$root/tests/wp-race.php" "$@"; }
id=$(worker create | awk '/^[0-9]+$/ {print}')
[[ $id =~ ^[0-9]+$ ]]
dir=$(mktemp -d)
cleanup() {
    worker cleanup "$id"
    rm -f "$dir/left" "$dir/right"
    rmdir "$dir"
}
trap cleanup EXIT
worker left "$id" > "$dir/left" &
left=$!
worker right "$id" > "$dir/right" &
right=$!
wait "$left"
wait "$right"
cat "$dir/left" "$dir/right" | awk '
/^claim=[01] verify=[01]$/ { workers++; claims+=($1=="claim=1"); verifies+=($2=="verify=1"); }
END { if (workers!=2 || claims!=1 || verifies!=1) exit 1; print "PASS concurrent initiation and verification claims"; }'
