---
name: design-uiux
description: Design the user journey and state contract for API consumers. Use when a flow, screen, error state, or localization changes, even though this repo is API-only.
---

# Design UI/UX

## Read first

- **UI/UX**, **API**, and relevant endpoints.

## Steps

1. Identify persona and job-to-be-done.
2. Map the journey step by step.
3. Define states: loading, empty, success, validation error, unauthorized, forbidden, not found, conflict, expired, rate limited, server error.
4. Map each UI need to API fields.
5. Write copy in EN and NL.
6. Define accessibility and localization requirements.
7. Define analytics events.
8. List gaps in the API contract.

## Output

- Journey map.
- State matrix.
- API field mapping.
- Copy deck.
- Analytics events.
- Open questions.

## Rules

- Do not design screens that the API cannot support.
- Do not hide error states.
- Do not hardcode user-facing copy in controllers.
- Keep terminology consistent with the domain.
