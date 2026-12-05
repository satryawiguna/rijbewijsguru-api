---
name: implement-feature
description: Implement an approved task in the RijbewijsGuru API. Use only after the PRD, architecture, and plan are approved. Produces code, tests, and evidence in one worktree.
---

# Implement Feature

## Preconditions

- Approved task contract.
- Architecture/ADR decided if material.
- Test plan available.
- Clean worktree.

## Steps

1. Read `AGENTS.md`, rules, task contract, PRD, ADR, and related files.
2. Write or update failing tests first where practical.
3. Implement the smallest change by layer.
4. Run focused tests.
5. Run the full suite, Pint, and static analysis.
6. Export `api.json` if the contract changed.
7. Self-review the diff.
8. Write the PR summary with evidence and risks.

## Output

- Summary.
- Files changed.
- Tests and output.
- API/data impact.
- Risks and rollback.

## Rules

- No scope creep.
- No edits to `vendor/`, generated files, or secrets.
- Do not weaken security or tests.
- Do not claim success without output.
- Stop if the task conflicts with the plan.
