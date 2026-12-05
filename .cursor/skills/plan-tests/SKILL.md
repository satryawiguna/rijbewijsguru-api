---
name: plan-tests
description: Turn acceptance criteria into automated tests and run them. Use before implementation for test design, and after implementation for verification.
---

# Plan Tests

## Read first

- **PRD**, **Testing**, relevant code and factories.

## Steps

1. Map each acceptance criterion to a test.
2. Choose layer: unit, feature, contract, security, smoke.
3. Define fixtures and fakes.
4. Write happy path, validation, authorization, and edge cases.
5. Run the smallest relevant test first.
6. Run the full suite.
7. Report real output and coverage gaps.

## Output

- Test matrix.
- Tests added/updated.
- Command output.
- Gaps and flaky risks.

## Rules

- Tests may only change under `tests/` and `database/factories/`.
- Do not call real Stripe or external services.
- Do not use sleeps; use time travel/fakes.
- Do not weaken assertions to pass.
- A test that cannot fail is not a test.
