---
name: discover
description: Explore and frame a problem before writing a PRD. Use when a feature is new, ambiguous, or the root cause is unclear. Produces evidence-backed discovery, not solutions.
---

# Discover

## When to use

- New feature or major change.
- Repeated bug with unclear root cause.
- Stakeholder request without a clear problem.

## Read first

- `AGENTS.md` and **Discover**.
- Relevant routes, controllers, services, models, migrations, tests, and `api.json`.

## Steps

1. Restate the problem in one paragraph: who, what, why now.
2. Map the current flow from route to database.
3. List evidence with file paths, endpoints, tickets, or interviews.
4. Separate facts from assumptions.
5. Map stakeholders and their jobs.
6. Identify constraints, risks, and open questions with owners.
7. Recommend: proceed to PRD, run an experiment, or stop.

## Output

- Problem statement.
- Current flow.
- Evidence table.
- Personas and jobs.
- Assumptions and risks.
- Open questions with owners.
- Recommendation.

## Rules

- Do not propose a detailed solution.
- Do not invent data. Mark missing evidence.
- Do not copy PII or secrets into the output.
- Stop if the problem cannot be stated without a solution.
