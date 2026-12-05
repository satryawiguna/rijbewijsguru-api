---
name: design-api
description: Design or change an HTTP API contract. Use when adding endpoints, changing request/response, auth, pagination, or error behavior.
---

# Design API

## Read first

- **API**, **Security**, `routes/api.php`, relevant controller and resource.
- `api.json` for the current contract.

## Steps

1. Define the use case and consumer.
2. Choose method, path, and auth.
3. Define request schema and validation.
4. Define success response using the standard envelope.
5. Define error cases and status codes.
6. Define pagination/filter/sort if list.
7. Check backward compatibility and versioning.
8. Define rate limits and authorization.
9. Provide a curl example and test cases.
10. Plan the `api.json` export and docs update.

## Output

- Endpoint contract.
- Request/response examples.
- Error table.
- Auth and rate-limit rules.
- Breaking-change assessment.
- Test checklist.

## Rules

- Do not invent fields not supported by code/data.
- Do not return 200 for errors.
- Do not expose internal IDs or stack traces unnecessarily.
- Additive changes first; breaking changes need a migration plan.
