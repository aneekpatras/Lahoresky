#!/usr/bin/env bash
# Batch 5 screenshots (frozen carousels), local + live, 375/768/1440: exactly 6 live URLs, 3 loads each,
# 3 s pause between loads, one retry max (frozen.mjs default). Live raw HTML of the same loads goes to reference/html-b5/.
cd "$(dirname "$0")/../.."
PAGES="property:property property-item/1-bed-apartments-at-lahore-sky:property-item__1-bed-apartments-at-lahore-sky property-item/2-bed-apartment-on-installments-in-cheap-prices-at-lahore-sky:property-item__2-bed-apartment-on-installments-in-cheap-prices-at-lahore-sky how-to-buy-commercial-property-in-2024:how-to-buy-commercial-property-in-2024 studio-vs-1-bedroom-apartments:studio-vs-1-bedroom-apartments category/apartments:category__apartments"
for e in $PAGES; do
  u=${e%%:*}; n=${e#*:}
  node tools/snapshot/frozen.mjs capture http://127.0.0.1:8000/$u/ comparison/frozen-local $n > /dev/null 2>&1 || echo "LOCAL FAILED $n"
  FROZEN_SAVE_HTML=reference/html-b5 node tools/snapshot/frozen.mjs capture https://lahoresky.com.pk/$u/ reference/frozen $n > storage/logs/b5-live-$n.log 2>&1 || echo "LIVE FAILED $n"
  echo "captured $n"
done
for e in $PAGES; do n=${e#*:}; echo "== $n"; node tools/snapshot/frozen.mjs diff reference/frozen comparison/frozen-local $n 2>&1 | cut -c1-330; done
