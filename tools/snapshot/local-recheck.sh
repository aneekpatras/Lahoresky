#!/usr/bin/env bash
# Re-capture LOCAL pages only (no live requests) and diff against the existing frozen live baselines.
cd "$(dirname "$0")/../.."
for n in "$@"; do
  case $n in home) u=/;; *) u=/$(echo "$n" | sed 's#__#/#g')/;; esac
  node tools/snapshot/frozen.mjs capture http://127.0.0.1:8000$u comparison/frozen-local $n > /dev/null 2>&1 || echo "LOCAL FAILED $n"
  echo "== $n"; node tools/snapshot/frozen.mjs diff reference/frozen comparison/frozen-local $n 2>&1 | sed -E 's/ regions.*//'
done
