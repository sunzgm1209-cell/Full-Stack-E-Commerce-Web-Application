"use strict";
(function (G) {
  if (!G || document.body.dataset.page !== "home") return;

  const productsBox = G.$("#home-featured-products");
  const productsStatus = G.$("#home-products-status");
  const articlesBox = G.$("#home-news-grid");
  const articlesStatus = G.$("#home-news-status");

  const productCard = (product) => {
    const id = G.esc(product.id);
    const name = G.esc(product.name);
    const url = G.esc(product.url);
    const stock = Number(product.stock);
    const price = Number(product.price);
    const oldPrice = Number(product.oldPrice);
    return `<article class="product-card"><a class="product-visual" href="${url}"><img src="${G.esc(
      product.image
    )}" width="480" height="300" alt="${name}" loading="lazy">${
      product.badge
        ? `<span class="product-badge">${G.esc(product.badge)}</span>`
        : ""
    }</a><p class="product-brand">${G.esc(
      product.brand
    )}</p><h3><a href="${url}">${name}</a></h3><p class="product-meta">${G.esc(
      product.features
    )}</p><div class="product-bottom"><div class="price">${G.money(price)}${
      oldPrice > price
        ? `<span class="old-price">${G.money(oldPrice)}</span>`
        : ""
    }</div><button class="add-cart" type="button" data-add-cart="${id}" aria-label="Thêm ${name} vào giỏ hàng" ${
      stock < 1 ? "disabled" : ""
    }>${G.icon("plus")}</button></div>${
      stock < 1 ? '<span class="small muted">Tạm hết hàng</span>' : ""
    }</article>`;
  };

  const articleCard = (article) => {
    const title = G.esc(article.title);
    const url = G.esc(article.url);
    return `<article class="home-news-card"><a aria-label="${title}" href="${url}"><img alt="" height="360" loading="lazy" src="${G.esc(
      article.image
    )}" width="640"></a><div><span class="eyebrow accent">${G.esc(
      article.published
    )}</span><h3><a href="${url}">${title}</a></h3><p>${G.esc(
      article.excerpt
    )}</p><a class="text-link" href="${url}">Đọc bài viết</a></div></article>`;
  };

  const showError = (element, message) => {
    if (!element) return;
    element.textContent = message;
    element.hidden = false;
  };

  fetch("backend/public/home-feed.php", {
    credentials: "same-origin",
    headers: { Accept: "application/json" },
  })
    .then(async (response) => {
      const payload = await response.json();
      if (!response.ok || payload.ok !== true) {
        throw new Error(payload.message || "Không thể tải nội dung cửa hàng.");
      }
      if (!Array.isArray(payload.products) || !Array.isArray(payload.articles)) {
        throw new Error("Dữ liệu trang chủ không hợp lệ.");
      }
      return payload;
    })
    .then((payload) => {
      const intro = G.$("[data-home-intro]");
      if (intro) intro.textContent = payload.aboutIntro;

      const phone = G.$("#site-contact-phone");
      if (phone) {
        phone.textContent = payload.contactPhone;
        phone.href = payload.contactPhoneHref
          ? `tel:${payload.contactPhoneHref}`
          : "#";
      }
      const address = G.$("#site-contact-address");
      if (address) address.textContent = payload.contactAddress;

      if (productsStatus) productsStatus.hidden = true;
      if (productsBox) {
        productsBox.innerHTML = payload.products.map(productCard).join("");
      }
      const spotlight = payload.products[0];
      const stage = G.$(".store-hero-stage");
      if (spotlight && stage) {
        const image = G.$("img", stage);
        image.src = spotlight.image;
        image.alt = spotlight.name;
        G.$(".hero-product-label", stage).textContent =
          `${spotlight.brand} COLLECTION`;
        G.$(".hero-product-meta strong", stage).textContent = spotlight.name;
        G.$(".hero-product-meta span", stage).textContent =
          spotlight.features;
        G.$(".hero-product-meta a", stage).href = spotlight.url;
      } else if (stage) {
        stage.hidden = true;
      }
      if (!payload.products.length) {
        showError(productsStatus, "Hiện chưa có sản phẩm đang kinh doanh.");
      }

      if (articlesStatus) articlesStatus.hidden = true;
      if (articlesBox) {
        articlesBox.innerHTML = payload.articles.map(articleCard).join("");
      }
      if (!payload.articles.length) {
        showError(articlesStatus, "Hiện chưa có bài viết được xuất bản.");
      }
    })
    .catch((error) => {
      showError(
        productsStatus,
        error.message || "Không thể tải sản phẩm. Vui lòng tải lại trang."
      );
      showError(
        articlesStatus,
        error.message || "Không thể tải bài viết. Vui lòng tải lại trang."
      );
      if (productsBox) productsBox.replaceChildren();
      if (articlesBox) articlesBox.replaceChildren();
      const stage = G.$(".store-hero-stage");
      if (stage) stage.hidden = true;
    });
})(window.Gear);
