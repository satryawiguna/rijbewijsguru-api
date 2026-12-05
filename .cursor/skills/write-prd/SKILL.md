---
name: write-prd
description: Write or update a Product Requirements Document with testable requirements. Use after discovery is approved or when an existing behavior needs a precise contract.
---

# Write PRD

## Read first

- **Discover** and **PRD**.
- Relevant code, routes, migrations, and `api.json`.

## Steps

1. Write context and problem statement.
2. Define goals, non-goals, and success metrics.
3. List personas and user stories.
4. Write functional requirements as `FR-XX`, each independently testable.
5. Write non-functional requirements: performance, security, reliability, localization, accessibility.
6. Define happy path and error/edge flows.
7. Analyze API, data, security, and analytics impact.
8. Write Given/When/Then acceptance criteria.
9. Add traceability from requirement to test and endpoint.
10. List open questions with owners.

## Output

A PRD following **PRD**, with a traceability table.

## Rules

- No requirement without acceptance criteria.
- No solution detail that belongs in architecture.
- Mark assumptions explicitly.
- Prefer additive, backward-compatible changes.
- Stop if success criteria cannot be measured.
