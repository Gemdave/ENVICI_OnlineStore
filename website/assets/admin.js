let csrfToken = "";
let products = [];
let connections = [];

function tell(text, kind = "") {
  const message = document.querySelector("#admin-message");
  message.textContent = text;
  message.className = `admin-message${kind ? ` ${kind}` : ""}`;
}

async function api(url, options = {}) {
  const headers = new Headers(options.headers || {});
  if (options.body && !(options.body instanceof FormData)) headers.set("Content-Type", "application/json");
  if (options.method && options.method !== "GET") headers.set("X-CSRF-Token", csrfToken);
  const response = await fetch(url, { ...options, headers, credentials: "same-origin", cache: "no-store" });
  const result = await response.json();
  if (!response.ok) throw new Error(result.error || "The request could not be completed.");
  return result;
}

function addText(parent, tag, className, text) {
  const element = document.createElement(tag);
  if (className) element.className = className;
  element.textContent = text ?? "";
  parent.append(element);
  return element;
}

function actionButton(parent, label, onClick, className = "plain-button") {
  const button = addText(parent, "button", className, label);
  button.type = "button";
  button.addEventListener("click", onClick);
  return button;
}

function renderProducts() {
  const list = document.querySelector("#product-list");
  document.querySelector("#product-count").textContent = String(products.length);
  list.replaceChildren();
  if (!products.length) {
    addText(list, "p", "empty-list", "Products you add will appear here.");
    return;
  }
  products.forEach((product) => {
    const row = document.createElement("article");
    row.className = "admin-product-row";
    if (product.image_url) {
      const image = document.createElement("img");
      image.src = product.image_url;
      image.alt = "";
      row.append(image);
    } else {
      const placeholder = addText(row, "span", "admin-product-placeholder", "✳");
      placeholder.setAttribute("aria-hidden", "true");
    }
    const content = document.createElement("div");
    content.className = "admin-product-copy";
    addText(content, "strong", "", product.name);
    addText(content, "span", "", product.category);
    const status = addText(content, "span", `product-status${Number(product.is_published) ? " is-live" : ""}`, Number(product.is_published) ? "Published" : "Draft");
    status.setAttribute("aria-label", Number(product.is_published) ? "Published on storefront" : "Not published");
    row.append(content);
    const actions = document.createElement("div");
    actions.className = "row-actions";
    actionButton(actions, "Edit", () => loadProduct(product.id));
    actionButton(actions, Number(product.is_published) ? "Unpublish" : "Publish", () => toggleProduct(product), "plain-button");
    row.append(actions);
    list.append(row);
  });
}

async function loadProducts() {
  const result = await api("api/admin-products.php");
  products = result.products ?? [];
  renderProducts();
}

function resetProductForm() {
  document.querySelector("#product-form").reset();
  document.querySelector("#product-id").value = "";
  document.querySelector("#product-form-title").textContent = "Add a product";
  document.querySelector("#cancel-product-edit").hidden = true;
}

function loadProduct(id) {
  const product = products.find((item) => Number(item.id) === Number(id));
  if (!product) return;
  document.querySelector("#product-id").value = product.id;
  document.querySelector("#product-name").value = product.name;
  document.querySelector("#product-category").value = product.category;
  document.querySelector("#product-summary").value = product.summary;
  document.querySelector("#product-description").value = product.description ?? "";
  document.querySelector("#product-published").checked = Number(product.is_published) === 1;
  document.querySelector("#product-form-title").textContent = "Edit product";
  document.querySelector("#cancel-product-edit").hidden = false;
  document.querySelector("#product-form").scrollIntoView({ behavior: "smooth", block: "start" });
}

async function uploadImage(file) {
  if (!file) return "";
  const body = new FormData();
  body.append("image", file);
  const result = await api("api/upload-product-image.php", { method: "POST", body });
  return result.imageUrl;
}

document.querySelector("#product-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  const button = document.querySelector("#save-product");
  button.disabled = true;
  button.textContent = "Saving…";
  try {
    const id = document.querySelector("#product-id").value;
    const current = products.find((item) => Number(item.id) === Number(id));
    const uploaded = await uploadImage(document.querySelector("#product-image").files[0]);
    const payload = {
      id: id ? Number(id) : undefined,
      name: document.querySelector("#product-name").value.trim(),
      category: document.querySelector("#product-category").value.trim(),
      summary: document.querySelector("#product-summary").value.trim(),
      description: document.querySelector("#product-description").value.trim(),
      imageUrl: uploaded || current?.image_url || "",
      isPublished: document.querySelector("#product-published").checked,
    };
    await api("api/admin-products.php", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) });
    resetProductForm();
    await loadProducts();
    tell("Product saved.", "success");
  } catch (error) {
    tell(error.message, "error");
  } finally {
    button.disabled = false;
    button.innerHTML = 'Save product <span aria-hidden="true">→</span>';
  }
});

async function toggleProduct(product) {
  try {
    const publish = Number(product.is_published) !== 1;
    await api("api/admin-products.php", { method: "PATCH", body: JSON.stringify({ id: Number(product.id), isPublished: publish }) });
    await loadProducts();
    tell(publish ? "Product published on the storefront." : "Product unpublished.", "success");
  } catch (error) {
    tell(error.message, "error");
  }
}

function renderConnections() {
  const list = document.querySelector("#connection-list");
  document.querySelector("#connection-count").textContent = String(connections.length);
  list.replaceChildren();
  if (!connections.length) {
    addText(list, "p", "empty-list", "No API access has been saved.");
    return;
  }
  connections.forEach((connection) => {
    const row = document.createElement("article");
    row.className = "admin-connection-row";
    const content = document.createElement("div");
    addText(content, "strong", "", connection.name);
    addText(content, "span", "connection-provider", `${connection.provider} · ${connection.base_url}`);
    addText(content, "span", `product-status${Number(connection.is_enabled) ? " is-live" : ""}`, Number(connection.is_enabled) ? "Enabled" : "Disabled");
    addText(content, "span", "credential-status", Number(connection.has_credential) ? "API credential saved securely" : "No credential");
    row.append(content);
    const actions = document.createElement("div");
    actions.className = "row-actions";
    actionButton(actions, "Edit", () => loadConnection(connection.id));
    actionButton(actions, "Remove", () => removeConnection(connection), "plain-button danger-link");
    row.append(actions);
    list.append(row);
  });
}

async function loadConnections() {
  const result = await api("api/supplier-apis.php");
  connections = result.connections ?? [];
  renderConnections();
}

function resetConnectionForm() {
  document.querySelector("#connection-form").reset();
  document.querySelector("#connection-id").value = "";
  document.querySelector("#connection-form-title").textContent = "Add API access";
  document.querySelector("#cancel-connection-edit").hidden = true;
}

function loadConnection(id) {
  const connection = connections.find((item) => Number(item.id) === Number(id));
  if (!connection) return;
  document.querySelector("#connection-id").value = connection.id;
  document.querySelector("#connection-name").value = connection.name;
  document.querySelector("#connection-provider").value = connection.provider;
  document.querySelector("#connection-url").value = connection.base_url;
  document.querySelector("#connection-key").value = "";
  document.querySelector("#connection-enabled").checked = Number(connection.is_enabled) === 1;
  document.querySelector("#connection-form-title").textContent = "Edit API access";
  document.querySelector("#cancel-connection-edit").hidden = false;
  document.querySelector("#connections-panel").scrollIntoView({ behavior: "smooth", block: "start" });
}

document.querySelector("#connection-form").addEventListener("submit", async (event) => {
  event.preventDefault();
  const id = document.querySelector("#connection-id").value;
  const apiKey = document.querySelector("#connection-key").value;
  if (!id && !apiKey) {
    tell("Enter an API key or token for a new connection.", "error");
    return;
  }
  const button = document.querySelector("#save-connection");
  button.disabled = true;
  button.textContent = "Encrypting and saving…";
  try {
    const payload = {
      id: id ? Number(id) : undefined,
      name: document.querySelector("#connection-name").value.trim(),
      provider: document.querySelector("#connection-provider").value.trim(),
      baseUrl: document.querySelector("#connection-url").value.trim(),
      apiKey,
      isEnabled: document.querySelector("#connection-enabled").checked,
    };
    await api("api/supplier-apis.php", { method: id ? "PUT" : "POST", body: JSON.stringify(payload) });
    resetConnectionForm();
    await loadConnections();
    tell("API access saved. The credential will not be displayed again.", "success");
  } catch (error) {
    tell(error.message, "error");
  } finally {
    button.disabled = false;
    button.innerHTML = 'Save API access <span aria-hidden="true">→</span>';
  }
});

async function removeConnection(connection) {
  if (!window.confirm(`Remove API access for ${connection.name}? Its encrypted credential will also be deleted.`)) return;
  try {
    await api("api/supplier-apis.php", { method: "DELETE", body: JSON.stringify({ id: Number(connection.id) }) });
    await loadConnections();
    tell("API access and its saved credential were removed.", "success");
  } catch (error) {
    tell(error.message, "error");
  }
}

document.querySelectorAll(".admin-tab").forEach((tab) => {
  tab.addEventListener("click", () => {
    document.querySelectorAll(".admin-tab").forEach((item) => {
      const active = item === tab;
      item.classList.toggle("is-active", active);
      item.setAttribute("aria-selected", String(active));
      document.querySelector(`#${item.getAttribute("aria-controls")}`).hidden = !active;
    });
  });
});

document.querySelector("#cancel-product-edit").addEventListener("click", resetProductForm);
document.querySelector("#cancel-connection-edit").addEventListener("click", resetConnectionForm);
document.querySelector("#sign-out").addEventListener("click", async () => {
  try {
    await api("api/auth.php", { method: "POST", body: JSON.stringify({ action: "logout" }) });
  } finally {
    location.replace("login.html");
  }
});

async function startAdmin() {
  try {
    const response = await fetch("api/session.php", { credentials: "same-origin", cache: "no-store" });
    const session = await response.json();
    if (!response.ok) throw new Error(session.error || "The account service is not configured.");
    if (!session.user || session.user.role !== "admin") {
      location.replace("login.html");
      return;
    }
    csrfToken = session.csrfToken;
    document.querySelector("#admin-email").textContent = session.user.email;
    await Promise.all([loadProducts(), loadConnections()]);
  } catch (error) {
    tell(error.message || "The administrator workspace could not be loaded.", "error");
  }
}

startAdmin();
