# FlipPlay — Module 6 (Laravel API + Frontend)

JWT authentication, role-based authorization, file upload, asset storage,
and a plain HTML/CSS/JS **frontend** in `frontend/` (register/login, token
storage & attachment, role-adaptive UI, Creator Studio, FormData upload,
loading states, error handling).
Test users: `budi` (role **user**), `sari` (role **creator**) — password `secret123`.

## Run locally (Windows: XAMPP + Composer)

1. Install **XAMPP** (PHP 8.2+ and MySQL/MariaDB) and **Composer**.
2. Start **Apache** and **MySQL** in XAMPP Control Panel.
3. Create the database (phpMyAdmin → SQL tab):
   ```sql
   CREATE DATABASE flipplay CHARACTER SET utf8mb4;
   ```
4. In the project folder (`FlipPlay-Laravel/`), one command per line (PowerShell):
   ```
   composer install
   copy .env.example .env
   php artisan key:generate
   php artisan jwt:secret --force
   ```
5. Edit `.env` DB section (XAMPP defaults):
   ```
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=flipplay
   DB_USERNAME=root
   DB_PASSWORD=
   ```
6. Migrate + storage link, then serve:
   ```
   php artisan migrate
   php artisan storage:link
   php artisan serve
   ```
   API base URL: `http://localhost:8000/api`

## Endpoints

Public (no token):
- `POST /api/register` — `{username, password, role?: user|creator}`
- `POST /api/login` — returns `{token, token_type, expires_in, user}`
- `GET /api/content`, `GET /api/content/{id}` — public content list/detail

Protected (Authorization: Bearer <token>):
- `GET /api/me` — current user (401 without/with invalid token)
- `POST /api/logout` — invalidates the token (reuse → 401)

Creator only (`role:creator` middleware):
- `GET/POST /api/studio/content`
- `PUT/DELETE /api/studio/content/{id}` (own content only)
- `POST /api/studio/content/{id}/image` — multipart field `image`

## Validation
- Roles: `user` / `creator`. Studio endpoints are 403 for non-creators; users can only edit/delete their own content.
- Uploads: only `jpeg, png, webp`, max **2 MB** (rule `image|max:2048`). Invalid type or oversize → `422`. Files > ~2 MB are also blocked by PHP's `upload_max_filesize` (422 "failed to upload") — both layers reject.
- Uploaded files stored in `storage/app/public/contents/`, exposed via `php artisan storage:link` at public URLs like `http://localhost:8000/storage/contents/<name>.png`.
- CORS: the API uses Laravel's default CORS (`api/*`, all origins) — for production, publish it (`php artisan config:publish cors`) and restrict `allowed_origins` to your frontend domain.

## Run the frontend (Module 6)

In a second terminal:

```
cd frontend
php -S localhost:3000
```

Then open `http://localhost:3000`. The API base URL is centralized in
`frontend/js/config.js` (see `frontend/.env.example`). Full flow and
documentation: see `frontend/README.md` and `docs/API.md`.

## Postman
Import `FlipPlay.postman_collection.json`. Run **Login as CREATOR** and **Login as USER** first — the test scripts save the Bearer tokens into collection variables automatically. Requests marked "-> 401/403/422" are negative tests that are *expected* to fail.

## Verified test results (all pass)
register both roles → 201 · login → token · `/api/me` with token → 200 · without/invalid token → 401 · studio as `user` role → 403 "Forbidden: requires role creator" · create/update/delete content → 201/200 · upload valid PNG → 200 + public URL → 200 · upload .txt → 422 · oversize 3 MB → 422 · logout → reuse token → 401.
