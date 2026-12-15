#!/bin/bash
set -euo pipefail
export PATH=/usr/local/bin:/usr/bin:/bin
base="$(cd "$(dirname "$0")/.." && pwd -P)"
prefix="cd $base/datos/prensa/"
command_line="${SSH_ORIGINAL_COMMAND:-}"
if [[ "$command_line" == 'los350:comprobar' ]]; then
    printf '%s\n' 'los350:ok'
    exit
fi
[[ "$command_line" == "$prefix"* ]] || exit 126
command_line="${command_line#"$prefix"}"
day="${command_line%% *}"
[[ "$day" =~ ^[0-9]{4}-[0-9]{2}-[0-9]{2}$ ]] || exit 126
operation="${command_line#"$day && "}"
cd "$base/datos/prensa/$day"
for suffix in "" "-12"; do
    revision="revision$suffix"
    case "$operation" in
        "test -f $revision.json") test -f "$revision.json"; exit ;;
        "cat lote$suffix.json") cat "lote$suffix.json"; exit ;;
        "umask 077 && cat > $revision.tmp && php ../../../bin/indexar.php $revision.tmp && mv $revision.tmp $revision.json")
            umask 077
            # Write a bounded private file and reject concurrent or repeat submissions.
            (
                flock -n 9
                test ! -f "$revision.json"
                head -c 2097153 > "$revision.tmp"
                test "$(wc -c < "$revision.tmp")" -le 2097152
                php ../../../bin/indexar.php "$revision.tmp"
                mv "$revision.tmp" "$revision.json"
            ) 9>"$revision.lock"
            exit ;;
    esac
done
exit 126
