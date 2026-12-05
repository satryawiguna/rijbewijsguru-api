---
name: design-architecture
description: Design and evaluate system architecture for a Laravel API change. Use before large features, cross-layer changes, migrations, auth, or payment work.
---

# Design Architecture

## Read first

- **PRD**, **Architecture & ADRs**, **API**, **Database**, **Security**.
- Current implementation and tests.

## Steps

1. State constraints and quality attributes.
2. Describe the current architecture with file references.
3. Draw context, container, and sequence diagrams for the change.
4. Propose at least two options.
5. Compare trade-offs: complexity, coupling, performance, security, operability, migration.
6. Recommend one option and write an ADR.
7. Define blast radius, rollout, rollback, and test implications.
8. List open questions.

## Output

- Current state.
- Options and trade-offs.
- ADR draft.
- Diagrams.
- Risks and rollback.
- Test implications.

## Rules

- Do not edit code.
- Prefer existing patterns; justify new abstractions.
- Every claim must cite a file path or line.
- Do not design for hypothetical scale without evidence.
- Stop if a required decision belongs to a human.
