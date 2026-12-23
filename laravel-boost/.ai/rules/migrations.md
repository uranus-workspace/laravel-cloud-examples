---
paths:
  - 'database/migrations/**'
---

# Migrations

## Expand, then contract
Never rename or drop a column in the same deploy as the code change. Add the new column and write both, backfill, switch reads, and drop the old column in a later deploy. See the zero-downtime migrations tutorial: a one-step rename caused 163 errors from the old release.
