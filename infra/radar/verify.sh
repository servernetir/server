#!/bin/bash
set -euo pipefail
umask 077
cd /vmstore/backup/dump
shopt -s nullglob
latest=
for f in vzdump-qemu-*.vma.zst;do
 [[ -f "$f" && ! -L "$f" ]] || continue
 if [[ -z "$latest" || "$f" -nt "$latest" ]]; then latest=$f; fi
done
[[ -n "$latest" ]] || exit 0
age=$(stat -c %Y "$latest")
(( $(date +%s) - age > 3600 )) || exit 0
ok=0
if ionice -c3 nice -n 19 zstd -dc -- "$latest" | ionice -c3 nice -n 19 vma verify - >/dev/null;then ok=1;fi
state=/var/lib/servernet-radar
printf '{"mtime":%s,"ok":%s,"at":%s}\n' "$age" "$ok" "$(date +%s)" >"$state/verify.tmp"
mv "$state/verify.tmp" "$state/verify.json"
