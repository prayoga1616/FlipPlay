# FlipPlay API — Endpoint Documentation (Module 6)

Base URL (local): `http://localhost:8000/api`
Configured centrally in the frontend at `frontend/js/config.js`.

All responses are JSON. Protected routes require the header:
`Authorization: Bearer <token>` (JWT returned by `POST /login`).

| Method | Endpoint                      | Auth  | Role     | Description |
|--------|-------------------------------|-------|----------|-------------|
| POST   | `/api/register`               | No    | —        | Register a new account. Body: `{username, password, role?}` (`user` or `creator`, default `user`). 422 on validation errors (duplicate username, short password, invalid role). |
| POST   | `/api/login`                  | No    | —        | Log in. Body: `{username, password}`. Returns `{token, token_type, expires_in, user}`. The frontend stores `token` + `user` in `localStorage`. 401 on invalid credentials. |
| GET    | `/api/content`                | No    | —        | List all published content (id, title, description, image_url, creator). Used by the home page. |
| GET    | `/api/content/{id}`           | No    | —        | Content detail by id. 404 if not found. |
| GET    | `/api/me`                     | Yes   | any      | Current authenticated user (from the Bearer token). 401 without/with invalid token. |
| POST   | `/api/logout`                 | Yes   | any      | Invalidate the current JWT (blacklist). The frontend removes the stored token and any reuse returns 401. |
| GET    | `/api/studio/content`         | Yes   | creator  | List the creator's own content (Creator Studio). 403 for `user` role, 401 for guests. |
| POST   | `/api/studio/content`         | Yes   | creator  | Create new content. Body: `{title, description?}`. 422 validation. |
| PUT    | `/api/studio/content/{id}`    | Yes   | creator  | Update own content. 403 if not owner. |
| DELETE | `/api/studio/content/{id}`    | Yes   | creator  | Delete own content. 403 if not owner. |
| POST   | `/api/studio/content/{id}/image` | Yes | creator | Upload a cover image via **multipart FormData**, field `image` (jpeg/png/webp, max 2 MB). Returns the content with a public `image_url` like `http://localhost:8000/storage/contents/<file>`. 422 on invalid type/size. |

## Access-control matrix

| Caller                    | GET /content | GET /me | POST /logout | GET /studio/content | POST /studio/content | POST …/image |
|---------------------------|--------------|---------|--------------|---------------------|----------------------|--------------|
| Not logged in             | 200          | 401     | 401          | 401                 | 401                  | 401          |
| Logged in, role `user`    | 200          | 200     | 200          | **403**             | **403**              | **403**      |
| Logged in, role `creator` | 200          | 200     | 200          | 200                 | 201                  | 200          |
| Logged out (old token)    | 200          | 401     | 401          | 401                 | 401                  | 401          |

## Error format

- Validation (422): `{"message": "The title field is required.", "errors": {"title": ["The title field is required."]}}`
- Auth (401): `{"error": "Not authenticated"}` / `{"error": "Token has expired"}` …
- Forbidden (403): `{"error": "This action is unauthorized."}` or `{"error": "Creator role required"}`

## Test users (after seeding)

| Username | Role    | Password  |
|----------|---------|-----------|
| `budi`   | user    | `secret123` |
| `sari`   | creator | `secret123` |
