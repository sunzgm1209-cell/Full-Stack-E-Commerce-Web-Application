"use strict";
(function (G) {
  const { $, $$, esc, money, icon } = G;
  const page = document.body.dataset.page;
  const params = new URLSearchParams(location.search);
  const quantityControl = (id, value, max) =>
    `<div class="quantity"><button type="button" data-step="-1" data-target="${esc(
      id
    )}" aria-label="Giảm số lượng">−</button><label class="sr-only" for="${esc(
      id
    )}">Số lượng</label><input type="number" id="${esc(
      id
    )}" min="1" max="${max}" step="1" value="${value}" required><button type="button" data-step="1" data-target="${esc(
      id
    )}" aria-label="Tăng số lượng">+</button></div>`;

  function catalog() {
    const form = $("#filter-form"),
      search = $("#search"),
      sort = $("#sort");
    search.value = (params.get("q") || "").slice(0, 100);
    if ([...sort.options].some((x) => x.value === params.get("sort")))
      sort.value = params.get("sort");
    const selectedCategories = (params.get("category") || "").split(",");
    const selectedBrands = (params.get("brand") || "").split(",");
    $$("input[name=category]", form).forEach((el) => {
      el.checked = selectedCategories.includes(el.value);
    });
    $$("input[name=brand]", form).forEach((el) => {
      el.checked = selectedBrands.includes(el.value);
    });
    const price = $("#price-filter");
    if ([...price.options].some((x) => x.value === params.get("price")))
      price.value = params.get("price");
    $("input[name=inStock]", form).checked = params.get("stock") === "1";
    let current = Math.max(1, Number.parseInt(params.get("page"), 10) || 1);
    const pageSize = 9;
    Object.entries(G.categories).forEach(([key]) => {
      const el = $(`[data-category-count="${key}"]`);
      if (el)
        el.textContent = String(
          G.products().filter((p) => p.category === key).length
        ).padStart(2, "0");
    });
    function render() {
      const cats = $$("input[name=category]:checked", form).map((x) => x.value),
        brands = $$("input[name=brand]:checked", form).map((x) => x.value);
      const q = G.fold(search.value.trim()),
        onlyStock = $("input[name=inStock]", form).checked;
      const matches = G.products().filter(
        (p) =>
          (!q ||
            G.fold(
              [
                p.name,
                p.sku,
                p.brand,
                p.features,
                G.categories[p.category],
              ].join(" ")
            ).includes(q)) &&
          (!cats.length || cats.includes(p.category)) &&
          (!brands.length || brands.includes(p.brand)) &&
          (!onlyStock || p.stock > 0) &&
          (price.value === "all" ||
            (price.value === "under500" && p.price < 500000) ||
            (price.value === "500to1500" &&
              p.price >= 500000 &&
              p.price <= 1500000) ||
            (price.value === "over1500" && p.price > 1500000))
      );
      if (sort.value === "price-asc") matches.sort((a, b) => a.price - b.price);
      if (sort.value === "price-desc")
        matches.sort((a, b) => b.price - a.price);
      if (sort.value === "name")
        matches.sort((a, b) => a.name.localeCompare(b.name, "vi"));
      if (sort.value === "newest")
        matches.sort((a, b) => b.createdAt - a.createdAt);
      const pages = Math.ceil(matches.length / pageSize);
      current = Math.min(current, pages || 1);
      const start = (current - 1) * pageSize,
        visible = matches.slice(start, start + pageSize);
      $("#product-grid").innerHTML = visible.length
        ? visible.map(G.card).join("")
        : `<div class="empty-state"><h2>Chưa tìm thấy sản phẩm</h2><p>Thử từ khóa khác hoặc bỏ bớt bộ lọc để xem thêm gear.</p><button type="button" class="btn" id="reset-search">Xóa tìm kiếm & bộ lọc</button></div>`;
      $("#result-count").textContent = matches.length
        ? `Hiển thị ${start + 1}–${start + visible.length} / ${
            matches.length
          } sản phẩm`
        : "0 sản phẩm phù hợp";
      G.paginate($("#pagination"), current, pages, (p) => {
        current = p;
        render();
        $("#result-count").scrollIntoView({ block: "center" });
      });
      $$("[data-quick-category]").forEach((a) => {
        const active =
          a.dataset.quickCategory === "all"
            ? !cats.length
            : cats.length === 1 && cats[0] === a.dataset.quickCategory;
        a.classList.toggle("active", active);
        if (active) a.setAttribute("aria-current", "true");
        else a.removeAttribute("aria-current");
      });
      const query = new URLSearchParams();
      if (search.value.trim()) query.set("q", search.value.trim());
      if (cats.length) query.set("category", cats.join(","));
      if (brands.length) query.set("brand", brands.join(","));
      if (price.value !== "all") query.set("price", price.value);
      if (onlyStock) query.set("stock", "1");
      if (sort.value !== "featured") query.set("sort", sort.value);
      if (current > 1) query.set("page", current);
      try {
        history.replaceState(
          null,
          "",
          location.pathname +
            (query.size ? "?" + query.toString() : "") +
            location.hash
        );
      } catch (_) {
        /* Ouverture directe sur file:// : le filtrage reste disponible. */
      }
      $("#reset-search")?.addEventListener("click", reset);
    }
    function reset() {
      form.reset();
      search.value = "";
      sort.value = "featured";
      current = 1;
      render();
    }
    let timer;
    search.addEventListener("input", () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        current = 1;
        render();
      }, 180);
    });
    $("#search-form").addEventListener("submit", (event) => {
      event.preventDefault();
      current = 1;
      render();
    });
    sort.addEventListener("change", () => {
      current = 1;
      render();
    });
    form.addEventListener("change", () => {
      current = 1;
      render();
    });
    form.addEventListener("reset", () => {
      setTimeout(() => {
        current = 1;
        render();
      }, 0);
    });
    $("#filter-toggle").addEventListener("click", (event) => {
      const open = $("#filters").classList.toggle("open");
      event.currentTarget.setAttribute("aria-expanded", String(open));
    });
    render();
  }

  function detail() {
    const id = params.get("id") || G.products()[0]?.id;
    const p = G.products().find((x) => x.id === id);
    if (!p) {
      $("#product-detail").innerHTML =
        '<div class="empty-state"><h1>Không tìm thấy sản phẩm</h1><p>Sản phẩm có thể đã được ẩn hoặc xóa khỏi danh mục.</p><a class="btn" href="index.html">Khám phá sản phẩm khác</a></div>';
      $("#related-section").hidden = true;
      return;
    }
    document.title = p.name + " | Gearbyte";
    $("meta[name=description]").content = p.description.slice(0, 160);
    $("#breadcrumb-name").textContent = p.name;
    $(
      "#product-detail"
    ).innerHTML = `<section class="detail-layout" aria-labelledby="detail-title"><div class="detail-visual"><img src="${esc(
      G.image(p)
    )}" width="480" height="300" alt="${esc(p.name)}">${
      p.badge ? `<span class="product-badge">${esc(p.badge)}</span>` : ""
    }</div><div class="detail-copy"><p class="eyebrow accent">${esc(
      p.brand
    )} / ${esc(G.categories[p.category])}</p><h1 id="detail-title">${esc(
      p.name
    )}</h1><p class="small muted">Mã sản phẩm: ${esc(
      p.sku
    )} <span aria-hidden="true">·</span> Bảo hành ${
      p.warranty
    } tháng</p><div class="price">${money(p.price)}${
      p.oldPrice > p.price
        ? `<span class="old-price">${money(p.oldPrice)}</span>`
        : ""
    }</div><p class="detail-description">${esc(
      p.features
    )}. Một lựa chọn để hoàn thiện góc setup theo phong cách của bạn.</p><p class="${
      p.stock ? "stock-line" : "small muted"
    }">${
      p.stock ? `Còn hàng — ${p.stock} sản phẩm` : "Sản phẩm tạm hết hàng"
    }</p><hr class="detail-divider"><div class="choice-label">Màu sắc: <span class="muted">${esc(
      p.color
    )}</span></div><div class="choice-label" style="margin-top:20px">Số lượng</div><div class="buy-row">${quantityControl(
      "detail-quantity",
      1,
      Math.max(1, p.stock)
    )}<button class="btn btn-primary" type="button" data-add-cart="${esc(
      p.id
    )}" data-quantity-id="detail-quantity" ${p.stock ? "" : "disabled"}>${icon(
      "cart"
    )} Thêm vào giỏ hàng</button></div><ul class="product-promises"><li>${icon(
      "shield"
    )} Bảo hành ${p.warranty} tháng</li><li>${icon(
      "truck"
    )} Giao hàng toàn quốc</li><li>${icon(
      "box"
    )} Kiểm tra sản phẩm khi nhận hàng</li></ul></div></section><section aria-label="Thông tin sản phẩm"><div class="tabs" role="tablist" aria-label="Nội dung chi tiết"><button id="tab-description" role="tab" aria-selected="true" aria-controls="panel-description" type="button" tabindex="0">Mô tả sản phẩm</button><button id="tab-specs" role="tab" aria-selected="false" aria-controls="panel-specs" type="button" tabindex="-1">Thông số kỹ thuật</button><button id="tab-shipping" role="tab" aria-selected="false" aria-controls="panel-shipping" type="button" tabindex="-1">Giao hàng & bảo hành</button></div><div class="tab-content" id="panel-description" role="tabpanel" aria-labelledby="tab-description" tabindex="0"><h2>${esc(
      p.name
    )} — Hoàn thiện góc setup</h2><p>${esc(
      p.description
    )}</p><p><strong>Điểm nổi bật:</strong> ${esc(
      p.features
    )}.</p></div><div class="tab-content" id="panel-specs" role="tabpanel" aria-labelledby="tab-specs" tabindex="0" hidden><table class="spec-table"><caption class="sr-only">Thông số ${esc(
      p.name
    )}</caption><tbody>${[
      ["Thương hiệu", p.brand],
      ["Mã sản phẩm", p.sku],
      ["Danh mục", G.categories[p.category]],
      ["Kết nối", p.connection],
      ["Màu sắc", p.color],
      ["Đặc điểm", p.features],
      ["Bảo hành", p.warranty + " tháng"],
    ]
      .map(([a, b]) => `<tr><td>${esc(a)}</td><td>${esc(b)}</td></tr>`)
      .join(
        ""
      )}</tbody></table></div><div class="tab-content" id="panel-shipping" role="tabpanel" aria-labelledby="tab-shipping" tabindex="0" hidden><h2>Giao hàng & bảo hành</h2><p>Phí giao hàng minh họa: 30.000đ/đơn, miễn phí cho đơn từ 1.500.000đ. Sản phẩm được đóng gói cẩn thận trước khi giao.</p><p>Thời hạn bảo hành: ${
      p.warranty
    } tháng. Giữ thông tin đơn hàng và mã sản phẩm để được hỗ trợ. Các chính sách này là nội dung mẫu của bài tập.</p></div></section>`;
    const tabs = $$("[role=tab]");
    function activate(tab, focus = false) {
      tabs.forEach((t) => {
        const selected = t === tab;
        t.setAttribute("aria-selected", String(selected));
        t.tabIndex = selected ? 0 : -1;
        document.getElementById(t.getAttribute("aria-controls")).hidden =
          !selected;
      });
      if (focus) tab.focus();
    }
    tabs.forEach((tab, i) => {
      tab.addEventListener("click", () => activate(tab));
      tab.addEventListener("keydown", (event) => {
        let index;
        if (event.key === "ArrowRight") index = (i + 1) % tabs.length;
        if (event.key === "ArrowLeft")
          index = (i + tabs.length - 1) % tabs.length;
        if (event.key === "Home") index = 0;
        if (event.key === "End") index = tabs.length - 1;
        if (index !== undefined) {
          event.preventDefault();
          activate(tabs[index], true);
        }
      });
    });
    const related = G.products()
      .filter((x) => x.id !== p.id)
      .sort(
        (a, b) =>
          Number(b.category === p.category) - Number(a.category === p.category)
      )
      .slice(0, 4);
    $("#related-products").innerHTML = related.map(G.card).join("");
    if (!related.length) $("#related-section").hidden = true;
  }

  function cart() {
    const container = $("#cart-content"),
      dialog = $("#checkout-dialog"),
      form = $("#checkout-form");
    const shippingFor = (subtotal) => (subtotal >= 1500000 ? 0 : 30000);
    function render() {
      const rows = G.cartItems();
      G.updateCount();
      if (!rows.length) {
        container.innerHTML = `<div class="empty-state cart-empty">${icon(
          "cart"
        )}<h2>Giỏ hàng đang trống</h2><p>Góc setup của bạn đang chờ một mảnh ghép mới.</p><a class="btn btn-primary" href="index.html">Khám phá sản phẩm ${icon(
          "arrow"
        )}</a></div>`;
        $("#cart-subtitle").textContent =
          "Chọn gear bạn thích và thêm vào giỏ hàng.";
        return;
      }
      const subtotal = rows.reduce(
          (sum, row) => sum + row.product.price * row.quantity,
          0
        ),
        shipping = shippingFor(subtotal);
      const invalid = rows.some(
        (row) => !row.product.active || row.product.stock < row.quantity
      );
      $("#cart-subtitle").textContent = `${rows.reduce(
        (sum, row) => sum + row.quantity,
        0
      )} sản phẩm đang chờ cùng bạn nâng cấp góc setup.`;
      container.innerHTML = `<div class="cart-layout"><section aria-label="Sản phẩm trong giỏ">${rows
        .map(
          ({ product: p, quantity: q }) =>
            `<article class="cart-item"><a href="san-pham.html?id=${encodeURIComponent(
              p.id
            )}" tabindex="-1" aria-hidden="true"><img src="${esc(
              G.image(p)
            )}" width="85" height="85" alt=""></a><div><h2><a href="san-pham.html?id=${encodeURIComponent(
              p.id
            )}">${esc(
              p.name
            )}</a></h2><p class="small muted" style="margin-bottom:0">${esc(
              p.color
            )} · ${esc(p.sku)}</p><div data-cart-quantity="${esc(
              p.id
            )}">${quantityControl(
              "qty-" + p.id,
              q,
              Math.max(1, p.stock)
            )}</div>${
              !p.active || p.stock < q
                ? `<p class="error-message">${
                    !p.active
                      ? "Sản phẩm đã ngừng bán."
                      : `Chỉ còn ${p.stock} sản phẩm. Vui lòng cập nhật số lượng.`
                  }</p>`
                : ""
            }</div><div class="item-total"><span class="price">${money(
              p.price * q
            )}</span><button type="button" class="btn-link remove-item" data-remove="${esc(
              p.id
            )}">Xóa</button></div></article>`
        )
        .join(
          ""
        )}<div class="cart-caption"><a href="index.html" class="flex">${icon(
        "arrow"
      )} Tiếp tục mua sắm</a><button type="button" class="btn-link muted" id="clear-cart">Xóa toàn bộ giỏ</button></div></section><aside class="panel order-summary"><h2>Tóm tắt đơn hàng</h2><div class="summary-row"><span>Tạm tính</span><strong>${money(
        subtotal
      )}</strong></div><div class="summary-row"><span>Phí giao hàng</span><span>${
        shipping ? money(shipping) : "Miễn phí"
      }</span></div><p class="small muted">Miễn phí giao hàng từ 1.500.000đ.</p><div class="summary-row summary-total"><span>Tổng cộng</span><span class="accent">${money(
        subtotal + shipping
      )}</span></div><button type="button" class="btn btn-primary" id="open-checkout" ${
        invalid ? "disabled" : ""
      }>Tiến hành đặt hàng ${icon(
        "arrow"
      )}</button><small>Đơn hàng minh họa · Chưa thanh toán</small></aside></div>`;
      $("#open-checkout")?.addEventListener("click", () => {
        form.reset();
        $("#checkout-error").hidden = true;
        dialog.showModal();
      });
      $("#clear-cart")?.addEventListener("click", () => {
        if (
          G.commit((next) => {
            next.cart = [];
            G.syncCart(next);
          })
        ) {
          render();
          G.toast("Đã xóa toàn bộ sản phẩm khỏi giỏ.");
        }
      });
    }
    container.addEventListener("click", (event) => {
      const button = event.target.closest("[data-remove]");
      if (!button) return;
      if (
        G.commit((next) => {
          next.cart = next.cart.filter(
            (x) => x.productId !== button.dataset.remove
          );
          G.syncCart(next);
        })
      ) {
        render();
        G.toast("Đã xóa sản phẩm khỏi giỏ hàng.");
      }
    });
    container.addEventListener("change", (event) => {
      const input = event.target.closest("[data-cart-quantity] input");
      if (!input) return;
      const id = input.closest("[data-cart-quantity]").dataset.cartQuantity,
        p = G.state.products.find((p) => p.id === id),
        quantity = Number(input.value);
      if (
        !p ||
        !Number.isInteger(quantity) ||
        quantity < 1 ||
        quantity > p.stock
      ) {
        G.toast(`Số lượng phải từ 1 đến ${p?.stock || 0}.`);
        render();
        return;
      }
      if (
        G.commit((next) => {
          const row = next.cart.find((x) => x.productId === id);
          if (row) row.quantity = quantity;
          G.syncCart(next);
        })
      )
        render();
    });
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const values = Object.fromEntries(new FormData(form));
      Object.keys(values).forEach((k) => {
        values[k] = String(values[k]).trim();
      });
      const error = $("#checkout-error");
      error.hidden = true;
      if (
        values.name.length < 2 ||
        values.address.length < 10 ||
        !/^(?:0[35789]\d{8}|\+84[35789]\d{8})$/.test(values.phone)
      ) {
        error.textContent =
          "Vui lòng kiểm tra họ tên, số điện thoại và địa chỉ nhận hàng.";
        error.hidden = false;
        return;
      }
      const rows = G.cartItems();
      if (
        !rows.length ||
        rows.some(
          (row) => !row.product.active || row.product.stock < row.quantity
        )
      ) {
        error.textContent =
          "Giỏ hàng đã thay đổi hoặc không đủ tồn kho. Vui lòng kiểm tra lại.";
        error.hidden = false;
        return;
      }
      const items = rows.map((row) => G.snapshot(row.product, row.quantity)),
        subtotal = G.total(items);
      const order = {
        id: "GB-" + Date.now().toString(36).toUpperCase(),
        createdAt: Date.now(),
        customer: values,
        items,
        shipping: shippingFor(subtotal),
        status: "pending",
      };
      if (
        !G.commit((next) => {
          next.orders.unshift(order);
          const local = next.managedCarts.find((x) => x.id === "GH-LOCAL");
          if (local) {
            local.id = "GH-" + Date.now().toString(36).toUpperCase();
            local.status = "converted";
            local.customer = values.name;
            local.updatedAt = Date.now();
          }
          next.cart = [];
        })
      ) {
        error.textContent = "Chưa lưu được đơn hàng. Vui lòng thử lại.";
        error.hidden = false;
        return;
      }
      dialog.close();
      render();
      container.innerHTML = `<div class="empty-state cart-empty confirmation">${icon(
        "check"
      )}<h2>Đã tạo đơn minh họa!</h2><p>Mã đơn: <strong>${esc(
        order.id
      )}</strong><br>Thông tin được lưu trên trình duyệt này. Chưa gửi đơn hàng thực tế.</p><a class="btn btn-primary" href="index.html">Tiếp tục khám phá ${icon(
        "arrow"
      )}</a><a class="btn" href="admin/orders.html" style="margin-left:10px">Xem đơn trong quản trị</a></div>`;
      $("#cart-subtitle").textContent = "Cảm ơn bạn đã trải nghiệm Gearbyte.";
    });
    render();
  }
  if (page === "catalog") catalog();
  if (page === "detail") detail();
  if (page === "cart") cart();
})(window.Gear);
