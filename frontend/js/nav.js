// FlipPlay — shared navigation (role-aware UI)
// Renders the top navbar according to the stored session:
// - logged out      -> Login / Register links
// - user role       -> username + badge, Logout (NO Studio link)
// - creator role    -> username + badge, Studio link, Logout
function renderNav() {
  const nav = document.getElementById("nav");
  if (!nav) return;
  const user = getStoredUser();
  const token = getToken();

  if (!token || !user) {
    nav.innerHTML = `
      <a class="brand" href="index.html">Flip<span>Play</span></a>
      <nav>
        <a href="login.html">Login</a>
        <a href="register.html" class="btn">Register</a>
      </nav>`;
    return;
  }

  const isCreator = user.role === "creator";
  nav.innerHTML = `
    <a class="brand" href="index.html">Flip<span>Play</span></a>
    <nav>
      <a href="index.html">Home</a>
      <a href="quiz.html">Quiz</a>
      ${isCreator ? `<a href="studio.html">Creator Studio</a>` : ""}
      <span class="user-chip">
        ${user.username} <span class="badge ${user.role}">${user.role}</span>
      </span>
      <a href="#" id="nav-logout">Logout</a>
    </nav>`;

  document.getElementById("nav-logout").addEventListener("click", async (e) => {
    e.preventDefault();
    await apiLogout(); // calls POST /logout then clears localStorage
    window.location.href = "login.html";
  });
}

// Guard: redirect to login when a page requires auth.
function requireAuth() {
  if (!getToken()) { window.location.href = "login.html"; return false; }
  return true;
}

// Guard for Creator Studio: must be logged in AND have role "creator".
// Users without access rights never see the Studio link (renderNav),
// and direct URL access is also blocked here.
function requireCreator() {
  if (!requireAuth()) return false;
  const user = getStoredUser();
  if (!user || user.role !== "creator") {
    window.location.href = "index.html?denied=1";
    return false;
  }
  return true;
}
