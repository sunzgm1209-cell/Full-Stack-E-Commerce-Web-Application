"use strict";
(function (G) {
  const $ = (selector, scope = document) => scope.querySelector(selector);
  const $$ = (selector, scope = document) => [
    ...scope.querySelectorAll(selector),
  ];
  const esc = (value) =>
    String(value ?? "").replace(
      /[&<>"']/g,
      (c) =>
        ({
          "&": "&amp;",
          "<": "&lt;",
          ">": "&gt;",
          '"': "&quot;",
          "'": "&#39;",
        }[c])
    );
  const money = (value) =>
    new Intl.NumberFormat("vi-VN", {
      style: "currency",
      currency: "VND",
      maximumFractionDigits: 0,
    }).format(value);
  const icon = (name) =>
    `<svg class="icon" aria-hidden="true"><use href="#i-${esc(
      name
    )}"></use></svg>`;
  const fold = (value) =>
    String(value)
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .replace(/đ/g, "d")
      .replace(/Đ/g, "D")
      .toLowerCase();
  const image = (p, prefix = "") =>
    G.imageSafe(p.image)
      ? /^data:/.test(p.image)
        ? p.image
        : prefix + p.image
      : prefix + "assets/images/keyboard.svg";
  let toastTimer;
  const toast = (message) => {
    const el = $("#toast");
    if (!el) return;
    clearTimeout(toastTimer);
    el.textContent = message;
    el.hidden = false;
    toastTimer = setTimeout(() => {
      el.hidden = true;
    }, 4800);
  };
  const products = () => G.state.products.filter((p) => p.active);
  const cartItems = () =>
    G.state.cart
      .map((row) => ({
        product: G.state.products.find((p) => p.id === row.productId),
        quantity: row.quantity,
      }))
      .filter((row) => row.product);
  const updateCount = () =>
    $$("[data-cart-count]").forEach((el) => {
      el.textContent = G.state.cart.reduce((sum, x) => sum + x.quantity, 0);
    });
  const total = (items) =>
    items.reduce((sum, x) => sum + x.price * x.quantity, 0);
  const paginate = (container, current, pages, onChange) => {
    if (!container) return;
    container.replaceChildren();
    if (pages <= 1) return;
    const button = (label, page, disabled = false, aria = "") => {
      const b = document.createElement("button");
      b.type = "button";
      b.textContent = label;
      b.disabled = disabled;
      if (aria) b.setAttribute("aria-label", aria);
      if (page === current && !aria) b.setAttribute("aria-current", "page");
      b.addEventListener("click", () => onChange(page));
      container.append(b);
    };
    button("‹", current - 1, current === 1, "Trang trước");
    for (let page = 1; page <= pages; page++) button(String(page), page);
    button("›", current + 1, current === pages, "Trang sau");
  };
  const card = (p) =>
    `<article class="product-card"><a class="product-visual" href="san-pham.html?id=${encodeURIComponent(
      p.id
    )}"><img src="${esc(image(p))}" width="480" height="300" alt="${esc(
      p.name
    )}" loading="lazy">${
      p.badge ? `<span class="product-badge">${esc(p.badge)}</span>` : ""
    }</a><p class="product-brand">${esc(
      p.brand
    )}</p><h3><a href="san-pham.html?id=${encodeURIComponent(p.id)}">${esc(
      p.name
    )}</a></h3><p class="product-meta">${esc(
      p.features
    )}</p><div class="product-bottom"><div class="price">${money(p.price)}${
      p.oldPrice > p.price
        ? `<span class="old-price">${money(p.oldPrice)}</span>`
        : ""
    }</div><button class="add-cart" type="button" data-add-cart="${esc(
      p.id
    )}" aria-label="Thêm ${esc(p.name)} vào giỏ hàng" ${
      p.stock === 0 ? "disabled" : ""
    }>${icon("plus")}</button></div>${
      p.stock === 0 ? '<span class="small muted">Tạm hết hàng</span>' : ""
    }</article>`;
  const addCart = (id, quantity = 1) => {
    const p = G.state.products.find((p) => p.id === id && p.active);
    const existing =
      G.state.cart.find((x) => x.productId === id)?.quantity || 0;
    if (!p || !p.stock) {
      toast("Sản phẩm hiện không có sẵn.");
      return false;
    }
    if (
      !Number.isInteger(quantity) ||
      quantity < 1 ||
      quantity + existing > p.stock
    ) {
      toast(
        `Có thể mua tối đa ${p.stock} sản phẩm; trong giỏ đang có ${existing}.`
      );
      return false;
    }
    const ok = G.commit((next) => {
      const row = next.cart.find((x) => x.productId === id);
      if (row) row.quantity += quantity;
      else next.cart.push({ productId: id, quantity });
      G.syncCart(next);
    });
    if (ok) {
      updateCount();
      toast(`Đã thêm ${p.name} vào giỏ hàng.`);
    }
    return ok;
  };
  Object.assign(G, {
    $,
    $$,
    esc,
    money,
    icon,
    fold,
    image,
    toast,
    products,
    cartItems,
    updateCount,
    total,
    paginate,
    card,
    addCart,
  });
  updateCount();
  $("#menu-toggle")?.addEventListener("click", (event) => {
    const open = $("#main-nav").classList.toggle("open");
    event.currentTarget.setAttribute("aria-expanded", String(open));
    event.currentTarget.setAttribute(
      "aria-label",
      open ? "Đóng menu" : "Mở menu"
    );
  });
  document.addEventListener("click", (event) => {
    const add = event.target.closest("[data-add-cart]");
    if (add) {
      const input = add.dataset.quantityId
        ? document.getElementById(add.dataset.quantityId)
        : null;
      if (input && !input.reportValidity()) return;
      addCart(add.dataset.addCart, input ? Number(input.value) : 1);
    }
    const close = event.target.closest(".close-dialog");
    if (close) close.closest("dialog")?.close();
    const step = event.target.closest("[data-step]");
    if (step) {
      const input = document.getElementById(step.dataset.target);
      if (!input) return;
      const min = Number(input.min) || 1,
        max = Number(input.max) || 99999;
      input.value = Math.min(
        max,
        Math.max(min, (Number(input.value) || min) + Number(step.dataset.step))
      );
      input.dispatchEvent(new Event("change", { bubbles: true }));
    }
  });
  $$("dialog").forEach((dialog) =>
    dialog.addEventListener("click", (event) => {
      if (event.target === dialog) {
        const r = dialog.getBoundingClientRect();
        if (
          event.clientX < r.left ||
          event.clientX > r.right ||
          event.clientY < r.top ||
          event.clientY > r.bottom
        )
          dialog.close();
      }
    })
  );
  if (G.storageWarning) toast(G.storageWarning);
})(window.Gear);
