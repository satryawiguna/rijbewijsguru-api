---
name: review-code
description: Review a diff for correctness, architecture, security, tests, and conventions. Use before merge or when asked to review a PR.
---

# Review Code

## Steps

1. Read the task contract, PRD, ADR, and rules.
2. Inspect the diff and surrounding code.
3. Verify acceptance criteria.
4. Check layer boundaries and API compatibility.
5. Check authz, validation, data exposure, and secrets.
6. Check tests and missing cases.
7. Check performance and operability.
8. Rank findings.

## Output

Verdict, findings by severity, missing tests, residual risks.

## Rules

- Do not edit code.
- Cite `file:line`.
- Separate must-fix from nits.
- Block on Critical/High.
