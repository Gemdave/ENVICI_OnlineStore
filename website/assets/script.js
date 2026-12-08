const menuToggle = document.querySelector(".menu-toggle");
const navigation = document.querySelector(".primary-navigation");

if (menuToggle && navigation) {
  menuToggle.addEventListener("click", () => {
    const isOpen = menuToggle.getAttribute("aria-expanded") === "true";
    menuToggle.setAttribute("aria-expanded", String(!isOpen));
    menuToggle.setAttribute("aria-label", isOpen ? "Open navigation" : "Close navigation");
    navigation.classList.toggle("is-open", !isOpen);
  });

  navigation.querySelectorAll("a").forEach((link) => {
    link.addEventListener("click", () => {
      menuToggle.setAttribute("aria-expanded", "false");
      menuToggle.setAttribute("aria-label", "Open navigation");
      navigation.classList.remove("is-open");
    });
  });
}

const year = document.querySelector("#current-year");
if (year) year.textContent = String(new Date().getFullYear());

const basketDialog = document.querySelector("#quote-basket");
const basketButton = document.querySelector(".basket-button");
const basketClose = document.querySelector(".basket-close");

if (basketDialog && basketButton && basketClose) {
  basketButton.addEventListener("click", () => basketDialog.showModal());
  basketClose.addEventListener("click", () => basketDialog.close());
  basketDialog.addEventListener("click", (event) => {
    if (event.target === basketDialog) basketDialog.close();
  });
}
