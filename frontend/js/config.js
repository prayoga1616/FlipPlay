// ============================================================
// FlipPlay — Centralized API configuration
// The ONLY place where the API base URL is defined.
// Change API_BASE_URL here when moving to another host
// (local dev vs production). See .env.example for the
// environment-variable convention used to generate this value.
// ============================================================
window.FLIPPLAY_CONFIG = {
  // Local development (php artisan serve on the Laravel backend):
  API_BASE_URL: "http://localhost:8000/api",
};
