#!/usr/bin/env bash
# Batch 4 screenshots: 5 new pages (local + live, frozen) and the one-time 180 s retry of 2 missing live baselines.
cd "$(dirname "$0")/../.."
PAGES="why-choose-us thank-you lahore-sky-live privacy-policy our-location"
for p in $PAGES; do
  node tools/snapshot/frozen.mjs capture http://127.0.0.1:8000/$p/ comparison/frozen-local $p > /dev/null 2>&1 || echo "LOCAL FAILED $p"
  node tools/snapshot/frozen.mjs capture https://lahoresky.com.pk/$p/ reference/frozen $p > /dev/null 2>&1 || echo "LIVE FAILED $p"
  echo "captured $p"
done
for p in lahore-sky-project studio-and-1-bedroom-apartments; do
  for vp in 375 768 1440; do
    if FROZEN_TIMEOUT=180000 FROZEN_NO_RETRY=1 node tools/snapshot/frozen.mjs capture https://lahoresky.com.pk/$p/ reference/frozen $p $vp > /dev/null 2>&1; then echo "RETRY OK $p $vp"; else echo "RETRY FAILED $p $vp"; fi
  done
done
for p in $PAGES; do echo "== $p"; node tools/snapshot/frozen.mjs diff reference/frozen comparison/frozen-local $p 2>&1 | cut -c1-330; done
for p in lahore-sky-project studio-and-1-bedroom-apartments; do
  if [ -f reference/frozen/375/$p.png ] && [ -f reference/frozen/768/$p.png ] && [ -f reference/frozen/1440/$p.png ]; then
    echo "== $p (frozen baseline)"; node tools/snapshot/frozen.mjs diff reference/frozen comparison/frozen-local $p 2>&1 | cut -c1-330
  fi
done
