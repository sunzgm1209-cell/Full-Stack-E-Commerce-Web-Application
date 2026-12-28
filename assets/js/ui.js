/* Shared presentation and accessible navigation. Business logic stays in modules. */
"use strict";
(() => {
  const menu = document.getElementById("main-nav");
  const toggle = document.getElementById("menu-toggle");
  function closeMenu() {
    if (!menu || !toggle) return;
    menu.classList.remove("open");
    toggle.setAttribute("aria-expanded", "false");
    toggle.setAttribute("aria-label", "Mở menu");
  }
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeMenu();
  });
  document.addEventListener("click", (event) => {
    if (
      menu?.classList.contains("open") &&
      !menu.contains(event.target) &&
      !toggle.contains(event.target)
    )
      closeMenu();
  });
  const search = document.getElementById("header-search-input");
  if (search) {
    search.value =
      document.body.dataset.page === "catalog"
        ? new URLSearchParams(location.search).get("q") || ""
        : "";
  }
})();
