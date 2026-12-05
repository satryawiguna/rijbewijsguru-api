---
name: release-merge
description: Prepare and verify a merge. Use when a PR is approved and ready to merge, or when producing release notes and rollback plans.
---

# Release Merge

1. Confirm CI green: tests, Pint, static analysis, audit, OpenAPI diff.
2. Confirm reviewer approval and no unresolved Critical/High.
3. Confirm migration plan and rollback.
4. Confirm feature flag/rollout if risky.
5. Squash/merge according to team policy.
6. Tag/release notes if needed.
7. Verify post-merge health and logs.
8. Update Notion changelog and ADR status.
