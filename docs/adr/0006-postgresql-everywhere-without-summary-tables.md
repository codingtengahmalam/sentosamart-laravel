# PostgreSQL in every environment, including tests, with no pre-aggregated summaries

The monitoring rules depend on WIB date arithmetic, idempotent upserts of sale lines and per-day and per-time-of-day aggregates. SQLite behaves differently from PostgreSQL on all three, so tests run against PostgreSQL, the same as development and production. The starter kit's in-memory SQLite test setup is replaced.

Queries read raw sale lines through indexes, and there are no pre-aggregated summary tables. At demo volume (9 stores, 90 days of history) summaries would add the risk of totals silently drifting from the lines, with no speed benefit. This reverses the decision in the earlier Laravel attempt (sentosa-mart, ADR 0004), which planned hourly summaries for 50 stores and 13 months of history, and it matches sentosamart-next. If volume grows toward that scale, revisit this decision.

## Consequences

Every environment that runs the tests, including CI and remote agent sessions, needs a PostgreSQL server.
