const form = document.querySelector("#auth-form");
const message = document.querySelector("#auth-message");
const submitButton = document.querySelector("#auth-submit");
const toggleButton = document.querySelector("#auth-mode-toggle");
const fullName = document.querySelector("#auth-name");
let csrfToken = "";
let createAccount = false;

function tell(text, kind = "") {
  message.textContent = text;
  message.className = `form-message${kind ? ` ${kind}` : ""}`;
}

async function sendAuth(action) {
  const response = await fetch("api/auth.php", {
    method: "POST",
    credentials: "same-origin",
    headers: { "Content-Type": "application/json", "X-CSRF-Token": csrfToken },
    body: JSON.stringify({
      action,
      email: form.elements.email.value.trim(),
      password: form.elements.password.value,
      fullName: fullName.value.trim(),
    }),
  });
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || "Sign in could not be completed.");
  csrfToken = result.csrfToken || csrfToken;
  const destination = result.user?.role === "admin"
    ? "admin.html"
    : action === "signup" ? "store.html?welcome=1" : "store.html?signed-in=1";
  location.replace(destination);
}

async function loadSession() {
  try {
    const response = await fetch("api/session.php", { credentials: "same-origin", cache: "no-store" });
    const result = await response.json();
    if (!response.ok) throw new Error(result.error || "The account service is unavailable.");
    csrfToken = result.csrfToken;
    if (result.user) location.replace(result.user.role === "admin" ? "admin.html" : "store.html");
  } catch (error) {
    const notice = document.querySelector("#account-setup");
    notice.hidden = false;
    notice.querySelector("span").textContent = error.message || "The account service is not ready yet.";
  }
}

toggleButton.addEventListener("click", () => {
  createAccount = !createAccount;
  fullName.hidden = !createAccount;
  fullName.required = createAccount;
  document.querySelector('label[for="auth-name"]').hidden = !createAccount;
  document.querySelector("#account-title").innerHTML = createAccount ? 'Create your<br /><span>account.</span>' : 'Welcome<br /><span>back.</span>';
  document.querySelector("#auth-password").autocomplete = createAccount ? "new-password" : "current-password";
  submitButton.innerHTML = createAccount ? 'Create account <span aria-hidden="true">→</span>' : 'Sign in <span aria-hidden="true">→</span>';
  document.querySelector("#switch-caption").textContent = createAccount ? "Already have an account?" : "New to ENVICI?";
  toggleButton.textContent = createAccount ? "Sign in" : "Create an account";
  tell("");
});

form.addEventListener("submit", async (event) => {
  event.preventDefault();
  if (!csrfToken) {
    tell("The account service is not connected yet. Refresh this page and try again.", "error");
    return;
  }
  submitButton.disabled = true;
  tell(createAccount ? "Creating your account…" : "Signing in…");
  try {
    await sendAuth(createAccount ? "signup" : "login");
  } catch (error) {
    tell(error.message, "error");
  } finally {
    submitButton.disabled = false;
  }
});

loadSession();
