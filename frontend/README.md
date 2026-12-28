# FlipPlay Frontend (Module 6)

Plain HTML/CSS/JavaScript frontend for the FlipPlay Laravel API (Module 5).
No build step required — any static file server works.

## Pages

| Page           | File            | Purpose |
|----------------|-----------------|---------|
| Home / feed    | `index.html`    | Public content list; nav adapts to session/role |
| Register       | `register.html` | Create a new account (choose role `user`/`creator`) |
| Login          | `login.html`    | Login; stores JWT token + user in `localStorage` |
| Creator Studio | `studio.html`   | **Creator role only** — create content, upload cover image via FormData, delete |

## How it fulfills the requirements

- **JWT on the frontend** — `js/api.js` stores the token in `localStorage`
  (`flipplay_token`), attaches `Authorization: Bearer <token>` to every
  authenticated request, and `Logout` calls `POST /api/logout` then removes
  the token. Reusing the token afterwards returns 401.
- **Role-based UI** — `js/nav.js` shows the "Creator Studio" link only for
  role `creator`; `studio.html` is guarded client-side (`requireCreator()`)
  and server-side by the `role:creator` middleware (403).
- **File upload** — `FormData` with field `image`, sent via `fetch` to
  `POST /api/studio/content/{id}/image`; the returned `image_url` is shown
  on the home feed and in the Studio.
- **Loading states & errors** — spinner on every fetch/upload; errors
  (network, 401, 403, 422 Laravel validation messages) rendered in alert boxes.
- **Centralized API base URL** — single source of truth in `js/config.js`
  (`window.FLIPPLAY_CONFIG.API_BASE_URL`). See `.env.example`.

## Run locally

1. Run the backend first (see the repo root `README.md`): `php artisan serve`
   → API at `http://localhost:8000/api`.
2. Serve this folder from a second terminal (PowerShell):
   ```
   cd frontend
   php -S localhost:3000
   ```
   (or `python -m http.server 3000`, or npx serve, …)
3. Open `http://localhost:3000`. CORS is pre-configured in the API for `api/*`.

### Test users (after backend seeding)

| Username | Role    | Password  |
|----------|---------|-----------|
| `budi`   | user    | `secret123` (no Studio link, /studio/content → 403) |
| `sari`   | creator | `secret123` (Studio visible, can create + upload) |

## Deploying (extra credit)

1. Deploy the Laravel backend (Railway/Render/Fly.io…) → public API URL.
2. Edit `frontend/js/config.js`: set `API_BASE_URL` to the public URL.
3. Deploy `frontend/` as a static site (Vercel / Netlify / Cloudflare Pages).
4. On the backend, set `CORS_ALLOWED_ORIGINS=https://your-frontend-domain`
   (or edit `config/cors.php` allowed_origins) so the browser accepts the
   cross-origin calls.
