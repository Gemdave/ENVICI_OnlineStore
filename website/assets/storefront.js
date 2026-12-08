function element(tag, className, text = "") {
  const node = document.createElement(tag);
  if (className) node.className = className;
  node.textContent = text;
  return node;
}

async function loadStorefrontAccount() {
  const status = document.querySelector("#store-account-status");
  const signInLink = document.querySelector("#store-nav-account");
  const signInButton = document.querySelector("#store-signin");
  const message = document.querySelector("#store-account-message");
  const signOutButton = document.querySelector("#store-sign-out");

  try {
    const response = await fetch("api/session.php", { credentials: "same-origin", cache: "no-store" });
    if (!response.ok) return;
    const session = await response.json();
    if (!session.user) return;

    const name = session.user.full_name || session.user.email;
    signInLink.textContent = `Hello, ${name}`;
    signInLink.href = "#store-account-status";
    signInButton.hidden = true;
    message.textContent = new URLSearchParams(location.search).has("welcome")
      ? `Welcome to ENVICI, ${name}. Your customer account is ready and you’re signed in.`
      : `You’re signed in as ${name}.`;
    status.hidden = false;

    signOutButton.addEventListener("click", async () => {
      signOutButton.disabled = true;
      try {
        const logout = await fetch("api/auth.php", {
          method: "POST",
          credentials: "same-origin",
          headers: { "Content-Type": "application/json", "X-CSRF-Token": session.csrfToken },
          body: JSON.stringify({ action: "logout" }),
        });
        if (!logout.ok) throw new Error("Sign out could not be completed.");
        location.replace("store.html");
      } catch (error) {
        message.textContent = error.message || "Sign out could not be completed. Try again.";
        signOutButton.disabled = false;
      }
    });
  } catch {
    // Keep the public storefront controls visible if account status cannot load.
  }
}

async function loadStorefrontProducts() {
  const emptyState = document.querySelector("#store-empty-state");
  const grid = document.querySelector("#store-product-grid");
  try {
    const response = await fetch("api/products.php", { cache: "no-store" });
    if (!response.ok) return;
    const { products } = await response.json();
    if (!Array.isArray(products) || products.length === 0) return;
    grid.replaceChildren();
    products.forEach((product) => {
      const card = element("article", "store-product-card");
      if (product.image_url) {
        const imageWrap = element("div", "store-product-image");
        const image = document.createElement("img");
        image.src = product.image_url;
        image.alt = product.name;
        image.loading = "lazy";
        imageWrap.append(image);
        card.append(imageWrap);
      } else {
        const placeholder = element("div", "store-product-image store-product-placeholder", "ENVICI");
        placeholder.setAttribute("aria-hidden", "true");
        card.append(placeholder);
      }
      const details = element("div", "store-product-details");
      details.append(element("p", "store-product-category", product.category));
      details.append(element("h3", "", product.name));
      details.append(element("p", "store-product-summary", product.summary));
      if (product.description) details.append(element("p", "store-product-description", product.description));
      card.append(details);
      grid.append(card);
    });
    emptyState.hidden = true;
  } catch {
    // Keep the empty storefront state if the database is not configured or reachable.
  }
}

loadStorefrontProducts();
loadStorefrontAccount();
