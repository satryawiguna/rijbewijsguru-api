---
name: design-database
description: Design database schema and migrations safely. Use for new tables, columns, indexes, backfills, or data model changes.
---

# Design Database

## Read first

- **Database**, relevant migrations, models, repositories, and factories.
- Current query patterns and `api.json`.

## Steps

1. Model entities and relationships.
2. Choose IDs, types, nullability, defaults, and constraints.
3. Plan expand, backfill, and contract phases.
4. Define indexes for known queries.
5. Define soft delete and translation behavior.
6. Write rollback plan and data safety notes.
7. Identify affected queries, models, factories, and tests.
8. Provide migration and verification commands.

## Output

- ERD changes.
- Table/column specification.
- Migration plan.
- Index plan.
- Backfill and rollback.
- Test plan.

## Rules

- Do not edit existing production migrations.
- Do not add `NOT NULL` without default/backfill.
- Do not use MySQL enum for volatile values without discussion.
- Do not drop columns/data without explicit approval.
- Every migration must have a safe `down()`.
