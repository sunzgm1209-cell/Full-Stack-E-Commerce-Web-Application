"use strict";
(function (G) {
  const script = document.currentScript;
  const backend = new URL("../../backend/public/", script.src);
  const page = document.body.dataset.page;
  const accountPages = {
    login: "login.php",
    register: "register.php",
    profile: "profile.php",
  };

  function backendRoute(href) {
    const target = new URL(href, window.location.href);
    const path = target.pathname.toLowerCase();
    const file = path.slice(path.lastIndexOf("/") + 1);
    if (path.includes("/admin/")) {
      return new URL("admin/index.php", backend);
    }
    if (file === "login.html") return new URL("login.php", backend);
    if (file === "register.html") return new URL("register.php", backend);
    if (file === "profile.html") return new URL("profile.php", backend);
    if (file === "index.html") {
      const products = new URL("products.php", backend);
      const query = target.searchParams.get("q");
      if (query) products.searchParams.set("q", query);
      const category = target.searchParams.get("category");
      if (category) products.searchParams.set("category", category);
      return products;
    }
    if (file === "san-pham.html") {
      const product = new URL("product.php", backend);
      const slug = target.searchParams.get("id");
      if (slug) product.searchParams.set("slug", slug);
      return product;
    }
    if (file === "gio-hang.html") return new URL("cart.php", backend);
    if (file === "tin-tuc.html") return new URL("news.php", backend);
    if (file === "bai-viet.html") {
      const article = new URL("article.php?slug=bat-dau-xay-dung-goc-setup", backend);
      return article;
    }
    if (file === "hoi-dap.html") return new URL("faq.php", backend);
    if (file === "lien-he.html") return new URL("contact.php", backend);
    if (file === "gioi-thieu.html") return new URL("about.php", backend);
    return null;
  }

  function routeAnchor(anchor) {
    const destination = backendRoute(anchor.getAttribute("href") || "");
    if (destination) {
      anchor.href = destination.href;
    }
  }

  async function addServerCart(button) {
    const quantityId = button.dataset.quantityId;
    const quantityInput = quantityId ? document.getElementById(quantityId) : null;
    const quantity = quantityInput ? Number(quantityInput.value) : 1;
    button.disabled = true;
    try {
      const tokenResponse = await fetch(new URL("cart-token.php", backend), {
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      if (!tokenResponse.ok) throw new Error("Không lấy được phiên giỏ hàng.");
      const tokenData = await tokenResponse.json();
      const body = new URLSearchParams({
        csrf: tokenData.csrf,
        product: button.dataset.addCart,
        quantity: String(quantity),
      });
      const response = await fetch(new URL("cart-add-api.php", backend), {
        method: "POST",
        credentials: "same-origin",
        headers: {
          Accept: "application/json",
          "Content-Type": "application/x-www-form-urlencoded;charset=UTF-8",
        },
        body,
      });
      const result = await response.json();
      if (!response.ok || !result.ok) throw new Error(result.message || "Không thể thêm sản phẩm.");
      document.querySelectorAll("[data-cart-count]").forEach((item) => {
        item.textContent = String(result.count);
      });
      G.toast?.(result.message);
    } catch (error) {
      G.toast?.(error.message || "Không thể kết nối giỏ hàng. Hãy thử lại.");
    } finally {
      button.disabled = false;
    }
  }

  if (accountPages[page]) {
    window.location.replace(new URL(accountPages[page], backend).href);
    return;
  }
  if (window.location.pathname.toLowerCase().includes("/admin/")) {
    window.location.replace(new URL("admin/index.php", backend).href);
    return;
  }

  const directRoute = backendRoute(window.location.href);
  if (directRoute) {
    window.location.replace(directRoute.href);
    return;
  }

  document.querySelectorAll("a[href]").forEach(routeAnchor);
  document.addEventListener(
    "click",
    (event) => {
      const anchor = event.target.closest("a[href]");
      if (!anchor) return;
      const destination = backendRoute(anchor.getAttribute("href") || "");
      if (destination) {
        event.preventDefault();
        window.location.assign(destination.href);
      }
    },
    true
  );
  document.addEventListener(
    "click",
    (event) => {
      const button = event.target.closest("[data-add-cart]");
      if (!button) return;
      event.preventDefault();
      event.stopImmediatePropagation();
      addServerCart(button);
    },
    true
  );

  G.auth = {
    logout() {
      window.location.assign(new URL("login.php", backend).href);
    },
    enforceAdminGuard() {},
    syncHeaderAccount() {},
  };
})(window.Gear);
