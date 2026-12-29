// ============================================================
// FlipPlay — shared API client
// - reads the base URL from js/config.js (centralized config)
// - stores / removes the JWT token in localStorage
// - attaches "Authorization: Bearer <token>" to every request
// - normalizes loading state + error messages (incl. 422 validation)
// ============================================================

const CFG = window.FLIPPLAY_CONFIG;

// ---------- token storage ----------
const TOKEN_KEY = "flipplay_token";
const USER_KEY = "flipplay_user";

function saveSession(token, user) {
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(user));
}
function getToken() {
  return localStorage.getItem(TOKEN_KEY);
}
function getStoredUser() {
  try { return JSON.parse(localStorage.getItem(USER_KEY)); } catch { return null; }
}
function clearSession() {
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}

// ---------- low-level request ----------
/**
 * apiFetch(path, { method, body, formData, auth })
 * Returns { ok, status, data }. Never throws on HTTP errors.
 * - formData: a FormData instance -> sent as multipart (file upload)
 * - auth: attach Bearer token (default true if a token exists)
 */
async function apiFetch(path, { method = "GET", body = null, formData = null, auth = true } = {}) {
  const headers = {};
  if (auth && getToken()) headers["Authorization"] = "Bearer " + getToken();
  if (body) headers["Content-Type"] = "application/json";
  if (formData) headers.delete?.("Content-Type"); // let the browser set multipart boundary

  let res;
  try {
    res = await fetch(CFG.API_BASE_URL + path, {
      method,
      headers,
      body: formData ? formData : body ? JSON.stringify(body) : undefined,
    });
  } catch (networkErr) {
    return { ok: false, status: 0, data: { error: "Cannot reach the API at " + CFG.API_BASE_URL } };
  }

  let data = null;
  try { data = await res.json(); } catch { data = null; }
  return { ok: res.ok, status: res.status, data };
}

// ---------- error message formatting (incl. 422 validation) ----------
function formatError(res) {
  if (!res) return "Unknown error";
  const d = res.data || {};
  if (res.status === 422 && d.errors) {
    // Laravel validation: { message, errors: { field: [msg, ...] } }
    const lines = Object.values(d.errors).flat();
    return "Validation failed: " + lines.join(" · ");
  }
  if (res.status === 401) return d.error || "Unauthorized — please log in.";
  if (res.status === 403) return d.error || d.message || "Forbidden — you do not have access to this resource.";
  return d.error || d.message || ("Request failed (HTTP " + res.status + ")");
}

// ---------- loading state helper ----------
function setLoading(el, on, text = "Loading…") {
  if (!el) return;
  el.classList.toggle("show", !!on);
  if (on) {
    const t = el.querySelector(".spinner-text");
    if (t) t.textContent = text;
  }
}

// ---------- auth API ----------
async function apiLogin(username, password) {
  return apiFetch("/login", { method: "POST", body: { username, password }, auth: false });
}
async function apiRegister(username, password, role) {
  return apiFetch("/register", { method: "POST", body: { username, password, role }, auth: false });
}
async function apiLogout() {
  // call the logout endpoint, then drop the stored token
  const res = await apiFetch("/logout", { method: "POST" });
  clearSession();
  return res;
}
async function apiMe() {
  return apiFetch("/me");
}
async function apiContentList() {
  return apiFetch("/content", { auth: false });
}
async function apiStudioContent() {
  return apiFetch("/studio/content");
}
async function apiStudioCreate(title, description) {
  return apiFetch("/studio/content", { method: "POST", body: { title, description } });
}
async function apiStudioUploadImage(id, file) {
  const fd = new FormData();
  fd.append("image", file); // multipart field name must be "image"
  return apiFetch(`/studio/content/${id}/image`, { method: "POST", formData: fd });
}
async function apiStudioDelete(id) {
  return apiFetch(`/studio/content/${id}`, { method: "DELETE" });
}
// ---------- Quiz "Guess the Title" ----------
async function apiQuizNewQuestion() {
  return apiFetch("/quiz/question", { method: "POST" });
}
async function apiQuizAnswer(questionId, optionId) {
  return apiFetch(`/quiz/question/${questionId}/answer`, { method: "POST", body: { option_id: optionId } });
}
async function apiQuizScore() {
  return apiFetch("/quiz/score");
}
async function apiQuizShowQuestion(questionId) {
  return apiFetch(`/quiz/questions/${questionId}`);
}
