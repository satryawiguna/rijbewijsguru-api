---
name: security-review
description: Perform a security review of API changes using STRIDE, authz checks, and data-flow analysis. Use for auth, payments, partner data, uploads, and admin features.
---

# Security Review

## Read first

- **Security**, `routes/api.php`, controllers, services, middleware, and tests.

## Steps

1. Identify assets, actors, and entry points.
2. Apply STRIDE.
3. Verify authentication and authorization for every route.
4. Check IDOR and tenant/partner isolation.
5. Check input validation, mass assignment, upload handling, and output encoding.
6. Check payment/webhook signature, idempotency, and state transitions.
7. Check PII in logs, responses, and storage.
8. Check rate limits and abuse paths.
9. Check dependency and secret exposure.
10. Rank findings and define tests.

## Output

- Threat model.
- Findings with severity and `file:line`.
- Required tests.
- Remediation priority.

## Rules

- Do not mark something secure without evidence.
- Do not edit code; report findings.
- Do not include secrets or PII in the report.
- Stop and escalate for Critical findings.
