"use strict";
(function (G) {
  const { $, $$, esc, money, icon } = G;
  const kind = document.body.dataset.page;
  const dialog = $("#admin-dialog");
  const date = (value) =>
    new Intl.DateTimeFormat("vi-VN", {
      day: "2-digit",
      month: "2-digit",
      year: "numeric",
    }).format(new Date(value));
  const statusOptions = (options, current) =>
    Object.entries(options)
      .map(
        ([value, label]) =>
          `<option value="${value}" ${
            value === current ? "selected" : ""
          }>${esc(label)}</option>`
      )
      .join("");
  const badge = (value, label) =>
    `<span class="status-badge status-${esc(value)}">${esc(label)}</span>`;
  const productStatus = (p) =>
    !p.active ? "hidden" : p.stock === 0 ? "out" : "active";
  const productLabels = {
    active: "Đang bán",
    out: "Hết hàng",
    hidden: "Đã ẩn",
  };
  const showDialog = (title, html) => {
    $("#admin-dialog-title").textContent = title;
    $("#admin-dialog-body").innerHTML = html;
    dialog.showModal();
  };
  const showError = (el, message) => {
    el.textContent = message;
    el.hidden = false;
    el.scrollIntoView({ block: "center" });
  };
  const sidebar = $("#admin-sidebar"),
    toggle = $("#admin-menu-toggle");
  const adminHeaderTools = $(".admin-header > div:last-child");
  if (adminHeaderTools && !$("#admin-logout")) {
    const logoutButton = document.createElement("button");
    logoutButton.type = "button";
    logoutButton.id = "admin-logout";
    logoutButton.className = "btn btn-small";
    logoutButton.textContent = "Đăng xuất";
    logoutButton.addEventListener("click", () => {
      G.auth.logout();
      window.location.replace("../login.html");
    });
    adminHeaderTools.append(logoutButton);
  }
  toggle.addEventListener("click", () => {
    const open = sidebar.classList.toggle("open");
    toggle.setAttribute("aria-expanded", String(open));
    toggle.setAttribute(
      "aria-label",
      open ? "Đóng menu quản trị" : "Mở menu quản trị"
    );
  });
  document.addEventListener("click", (event) => {
    if (
      sidebar.classList.contains("open") &&
      !sidebar.contains(event.target) &&
      !toggle.contains(event.target)
    ) {
      sidebar.classList.remove("open");
      toggle.setAttribute("aria-expanded", "false");
    }
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") {
      sidebar.classList.remove("open");
      toggle.setAttribute("aria-expanded", "false");
    }
  });

  function listing() {
    let current = 1;
    const pageSize = 6,
      search = $("#admin-search"),
      status = $("#admin-status");
    const isProducts = kind === "products",
      isOrders = kind === "orders";
    const source = () =>
      isProducts
        ? G.state.products
        : isOrders
        ? G.state.orders
        : G.state.managedCarts;
    function renderStats() {
      let stats;
      if (isProducts)
        stats = [
          ["box", "Tổng sản phẩm", source().length],
          [
            "check",
            "Đang bán",
            source().filter((p) => p.active && p.stock > 0).length,
          ],
          ["grid", "Danh mục", Object.keys(G.categories).length],
        ];
      else if (isOrders)
        stats = [
          ["orders", "Tổng đơn hàng", source().length],
          [
            "box",
            "Chờ xác nhận",
            source().filter((x) => x.status === "pending").length,
          ],
          [
            "truck",
            "Đang giao",
            source().filter((x) => x.status === "shipping").length,
          ],
        ];
      else
        stats = [
          ["cart", "Tổng giỏ hàng", source().length],
          [
            "check",
            "Đang hoạt động",
            source().filter((x) => x.status === "active").length,
          ],
          [
            "orders",
            "Đã tạo đơn",
            source().filter((x) => x.status === "converted").length,
          ],
        ];
      $("#admin-stats").innerHTML = stats
        .map(
          ([i, label, value]) =>
            `<div class="stat-card">${icon(
              i
            )}<div><span class="stat-label">${label}</span><strong>${value}</strong></div></div>`
        )
        .join("");
    }
    function productRow(p) {
      const s = productStatus(p);
      return `<tr><td><div class="table-product"><img src="${esc(
        G.image(p, "../")
      )}" width="47" height="47" alt=""><div><strong>${esc(
        p.name
      )}</strong><small>${esc(G.categories[p.category])} · ${esc(
        p.brand
      )}</small></div></div></td><td>${esc(
        p.sku
      )}</td><td class="table-price">${money(p.price)}</td><td>${
        p.stock
      }</td><td>${badge(
        s,
        productLabels[s]
      )}</td><td><div class="table-actions"><button type="button" class="icon-btn" data-view-product="${esc(
        p.id
      )}" aria-label="Xem ${esc(p.name)}">${icon(
        "eye"
      )}</button><a class="icon-btn" href="product-form.html?id=${encodeURIComponent(
        p.id
      )}" aria-label="Sửa ${esc(p.name)}">${icon(
        "edit"
      )}</a><button type="button" class="icon-btn delete-action" data-delete-product="${esc(
        p.id
      )}" aria-label="Xóa ${esc(p.name)}">${icon(
        "trash"
      )}</button></div></td></tr>`;
    }
    function recordRow(record) {
      const name = isOrders ? record.customer.name : record.customer,
        options = isOrders ? G.orderStatuses : G.cartStatuses;
      return `<tr><td class="table-code"><strong>${esc(
        record.id
      )}</strong><small>${date(
        isOrders ? record.createdAt : record.updatedAt
      )}</small></td><td><div class="table-customer"><strong>${esc(
        name
      )}</strong><small>${
        isOrders
          ? esc(record.customer.phone)
          : record.id === "GH-LOCAL"
          ? "Giỏ của phiên mua sắm hiện tại"
          : "Khách hàng minh họa"
      }</small></div></td><td>${record.items.reduce(
        (sum, x) => sum + x.quantity,
        0
      )} sản phẩm</td><td class="table-price">${money(
        G.total(record.items) + (isOrders ? record.shipping : 0)
      )}</td><td>${badge(
        record.status,
        options[record.status] || "Chưa xác định"
      )}</td><td><button type="button" class="icon-btn" data-view-record="${esc(
        record.id
      )}" aria-label="Xem và cập nhật ${esc(record.id)}">${icon(
        "eye"
      )}</button></td></tr>`;
    }
    function render() {
      renderStats();
      const q = G.fold(search.value.trim());
      const matches = source().filter((row) => {
        const text = isProducts
          ? [row.name, row.sku, row.brand, G.categories[row.category]].join(" ")
          : [
              row.id,
              isOrders ? row.customer.name : row.customer,
              isOrders ? row.customer.phone : "",
              ...row.items.map((x) => x.name),
            ].join(" ");
        return (
          (!q || G.fold(text).includes(q)) &&
          (status.value === "all" ||
            (isProducts ? productStatus(row) : row.status) === status.value)
        );
      });
      const pages = Math.ceil(matches.length / pageSize);
      current = Math.min(current, pages || 1);
      const start = (current - 1) * pageSize,
        visible = matches.slice(start, start + pageSize);
      $("#admin-table-body").innerHTML = visible.length
        ? visible.map(isProducts ? productRow : recordRow).join("")
        : '<tr><td class="empty-row" colspan="6">Không có kết quả phù hợp. Hãy thử từ khóa hoặc trạng thái khác.</td></tr>';
      $("#admin-result-count").textContent = matches.length
        ? `Hiển thị ${start + 1}–${start + visible.length} / ${
            matches.length
          } kết quả`
        : "0 kết quả";
      G.paginate($("#admin-pagination"), current, pages, (p) => {
        current = p;
        render();
      });
    }
    let timer;
    search.addEventListener("input", () => {
      clearTimeout(timer);
      timer = setTimeout(() => {
        current = 1;
        render();
      }, 180);
    });
    status.addEventListener("change", () => {
      current = 1;
      render();
    });
    $("#admin-search-form").addEventListener("submit", (event) => {
      event.preventDefault();
      current = 1;
      render();
    });
    $("#admin-table-body").addEventListener("click", (event) => {
      const viewProduct = event.target.closest("[data-view-product]"),
        remove = event.target.closest("[data-delete-product]"),
        recordButton = event.target.closest("[data-view-record]");
      if (viewProduct) {
        const p = G.state.products.find(
          (p) => p.id === viewProduct.dataset.viewProduct
        );
        if (!p) return;
        showDialog(
          "Thông tin sản phẩm",
          `<div class="flex" style="align-items:start;margin-bottom:20px"><img src="${esc(
            G.image(p, "../")
          )}" width="150" height="110" style="object-fit:contain" alt="${esc(
            p.name
          )}"><div><h3>${esc(p.name)}</h3><p class="small muted">${esc(
            p.sku
          )} · ${esc(p.brand)}</p><span class="price">${money(
            p.price
          )}</span></div></div><div class="record-meta"><p><strong>Danh mục</strong>${esc(
            G.categories[p.category]
          )}</p><p><strong>Tồn kho</strong>${
            p.stock
          } sản phẩm</p><p><strong>Màu sắc</strong>${esc(
            p.color
          )}</p><p><strong>Trạng thái</strong>${badge(
            productStatus(p),
            productLabels[productStatus(p)]
          )}</p></div><p class="small">${esc(
            p.description
          )}</p><div class="form-actions"><button class="btn close-dialog" type="button">Đóng</button><a class="btn btn-primary" href="product-form.html?id=${encodeURIComponent(
            p.id
          )}">Chỉnh sửa</a></div>`
        );
      }
      if (remove) {
        const p = G.state.products.find(
          (p) => p.id === remove.dataset.deleteProduct
        );
        if (!p) return;
        showDialog(
          "Xóa sản phẩm?",
          `<p>Bạn đang xóa <strong>${esc(p.name)}</strong> (${esc(
            p.sku
          )}).</p><p class="small muted">Sản phẩm sẽ được xóa khỏi danh mục và giỏ hàng hiện tại. Thông tin sản phẩm trong đơn hàng cũ vẫn được giữ.</p><div class="form-actions"><button type="button" class="btn close-dialog">Giữ lại</button><button type="button" class="btn btn-primary" id="confirm-delete">Xóa sản phẩm</button></div>`
        );
        $("#confirm-delete").addEventListener("click", () => {
          if (
            G.commit((next) => {
              next.products = next.products.filter((x) => x.id !== p.id);
              next.cart = next.cart.filter((x) => x.productId !== p.id);
              G.syncCart(next);
            })
          ) {
            dialog.close();
            render();
            G.toast("Đã xóa sản phẩm.");
          }
        });
      }
      if (recordButton) {
        const record = source().find(
          (x) => x.id === recordButton.dataset.viewRecord
        );
        if (!record) return;
        const options = isOrders ? G.orderStatuses : G.cartStatuses;
        const customer = isOrders ? record.customer : null;
        const meta = isOrders
          ? `<p><strong>Khách hàng</strong>${esc(
              customer.name
            )}</p><p><strong>Số điện thoại</strong>${esc(
              customer.phone
            )}</p><p><strong>Email</strong>${esc(
              customer.email
            )}</p><p><strong>Địa chỉ</strong>${esc(customer.address)}</p>`
          : `<p><strong>Khách hàng</strong>${esc(
              record.customer
            )}</p><p><strong>Cập nhật</strong>${date(record.updatedAt)}</p>`;
        showDialog(
          `${isOrders ? "Đơn hàng" : "Giỏ hàng"} ${record.id}`,
          `<div class="record-meta">${meta}</div>${
            customer?.note
              ? `<p class="small"><strong>Ghi chú:</strong> ${esc(
                  customer.note
                )}</p>`
              : ""
          }<table class="dialog-table"><caption class="sr-only">Sản phẩm trong ${esc(
            record.id
          )}</caption><thead><tr><th scope="col">Sản phẩm</th><th scope="col">SL</th><th scope="col">Thành tiền</th></tr></thead><tbody>${record.items
            .map(
              (item) =>
                `<tr><td>${esc(item.name)}<br><span class="muted">${esc(
                  item.sku
                )} · ${money(item.price)}</span></td><td>${
                  item.quantity
                }</td><td>${money(item.price * item.quantity)}</td></tr>`
            )
            .join(
              ""
            )}</tbody></table><div class="summary-row" style="margin-top:20px"><span>Tạm tính</span><strong>${money(
            G.total(record.items)
          )}</strong></div>${
            isOrders
              ? `<div class="summary-row"><span>Giao hàng</span><span>${money(
                  record.shipping
                )}</span></div>`
              : ""
          }<div class="summary-row summary-total"><span>Tổng cộng</span><span>${money(
            G.total(record.items) + (isOrders ? record.shipping : 0)
          )}</span></div><form id="record-status-form" class="status-form"><div class="flex"><label class="field" for="record-status">Trạng thái<select id="record-status">${statusOptions(
            options,
            record.status
          )}</select></label><button class="btn btn-primary" type="submit">Lưu trạng thái</button></div><p class="small muted" style="margin-top:10px">Cập nhật trạng thái cho dữ liệu minh họa trên trình duyệt.</p></form>`
        );
        $("#record-status-form").addEventListener("submit", (e) => {
          e.preventDefault();
          const nextStatus = $("#record-status").value;
          if (!(nextStatus in options)) return;
          if (
            G.commit((next) => {
              const list = isOrders ? next.orders : next.managedCarts;
              const target = list.find((x) => x.id === record.id);
              if (target) {
                target.status = nextStatus;
                if (!isOrders) target.updatedAt = Date.now();
              }
            })
          ) {
            dialog.close();
            render();
            G.toast("Đã cập nhật trạng thái.");
          }
        });
      }
    });
    render();
  }

  function productForm() {
    const form = $("#product-form"),
      error = $("#product-form-error"),
      file = $("#product-image"),
      preview = $("#upload-preview");
    const id = new URLSearchParams(location.search).get("id");
    const original = id ? G.state.products.find((p) => p.id === id) : null;
    let selectedImage = original?.image || "",
      reading = false;
    const field = (name) => form.elements.namedItem(name);
    const submit = $("button[type=submit]", form);
    function showPreview() {
      preview.innerHTML = selectedImage
        ? `<img src="${esc(
            /^data:/.test(selectedImage) ? selectedImage : "../" + selectedImage
          )}" width="240" height="180" alt="Xem trước ảnh sản phẩm">`
        : `${icon("upload")}<span>Chưa có ảnh sản phẩm</span>`;
    }
    if (id && !original) {
      showError(error, "Không tìm thấy sản phẩm. Vui lòng quay về danh sách.");
      submit.disabled = true;
      return;
    }
    if (original) {
      $("#product-form-title").textContent = "Chỉnh sửa sản phẩm";
      document.title = "Sửa " + original.name + " | Gearbyte";
      [
        "name",
        "sku",
        "brand",
        "category",
        "stock",
        "price",
        "oldPrice",
        "description",
        "features",
        "connection",
        "color",
        "warranty",
        "active",
      ].forEach((name) => {
        field(name).value = String(original[name] ?? "");
      });
      if (!original.oldPrice) field("oldPrice").value = "";
    } else file.required = true;
    showPreview();
    file.addEventListener("change", async () => {
      error.hidden = true;
      const image = file.files[0];
      if (!image) return;
      const oldImage = selectedImage;
      if (
        !["image/jpeg", "image/png", "image/webp"].includes(image.type) ||
        image.size > 2 * 1024 * 1024
      ) {
        file.value = "";
        showError(error, "Chỉ nhận ảnh JPG, PNG hoặc WebP tối đa 2 MB.");
        return;
      }
      reading = true;
      submit.disabled = true;
      try {
        const result = await new Promise((resolve, reject) => {
          const reader = new FileReader();
          reader.onload = () => resolve(reader.result);
          reader.onerror = reject;
          reader.readAsDataURL(image);
        });
        await new Promise((resolve, reject) => {
          const check = new Image();
          check.onload = () => (check.naturalWidth > 0 ? resolve() : reject());
          check.onerror = reject;
          check.src = result;
        });
        selectedImage = result;
        showPreview();
      } catch (_) {
        selectedImage = oldImage;
        file.value = "";
        showError(
          error,
          "Không thể đọc ảnh. Vui lòng chọn một tệp ảnh hợp lệ."
        );
      } finally {
        reading = false;
        submit.disabled = false;
      }
    });
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      error.hidden = true;
      if (reading || !form.reportValidity()) return;
      const v = Object.fromEntries(new FormData(form));
      ["name", "sku", "description", "features", "connection", "color"].forEach(
        (name) => {
          v[name] = String(v[name]).trim();
        }
      );
      v.sku = v.sku.toUpperCase();
      const price = Number(v.price),
        oldPrice = v.oldPrice === "" ? 0 : Number(v.oldPrice),
        stock = Number(v.stock),
        warranty = Number(v.warranty);
      if (
        v.name.length < 5 ||
        v.description.length < 20 ||
        v.features.length < 5 ||
        !v.connection ||
        !v.color
      ) {
        showError(
          error,
          "Vui lòng nhập đầy đủ nội dung, không dùng khoảng trắng cho các trường bắt buộc."
        );
        return;
      }
      if (
        G.state.products.some(
          (p) => p.id !== id && p.sku.toUpperCase() === v.sku
        )
      ) {
        showError(error, "Mã SKU đã tồn tại. Hãy chọn mã khác cho sản phẩm.");
        field("sku").focus();
        return;
      }
      if (
        !Number.isInteger(price) ||
        price < 1000 ||
        price > 999999999 ||
        price % 1000 ||
        !Number.isInteger(stock) ||
        stock < 0 ||
        stock > 99999 ||
        !Number.isInteger(warranty) ||
        warranty < 0 ||
        warranty > 60
      ) {
        showError(error, "Giá, tồn kho hoặc thời hạn bảo hành không hợp lệ.");
        return;
      }
      if (
        oldPrice &&
        (!Number.isInteger(oldPrice) ||
          oldPrice <= price ||
          oldPrice > 999999999 ||
          oldPrice % 1000)
      ) {
        showError(
          error,
          "Giá gốc phải lớn hơn giá bán và là bội số của 1.000đ."
        );
        field("oldPrice").focus();
        return;
      }
      if (
        !(v.category in G.categories) ||
        !["NOVA", "PULSE", "VORTEX", "CORE"].includes(v.brand) ||
        !G.imageSafe(selectedImage)
      ) {
        showError(
          error,
          "Vui lòng chọn danh mục, thương hiệu và ảnh sản phẩm hợp lệ."
        );
        return;
      }
      const product = {
        id: original?.id || "p-" + Date.now().toString(36),
        name: v.name,
        sku: v.sku,
        brand: v.brand,
        category: v.category,
        price,
        oldPrice,
        stock,
        image: selectedImage,
        features: v.features,
        color: v.color,
        connection: v.connection,
        warranty,
        active: v.active === "true",
        description: v.description,
        badge: original?.badge || "Mới",
        createdAt: original?.createdAt || Date.now(),
      };
      if (
        G.commit((next) => {
          const index = next.products.findIndex((p) => p.id === product.id);
          if (index < 0) next.products.unshift(product);
          else next.products[index] = product;
          G.syncCart(next);
        })
      ) {
        location.href = "products.html";
      } else
        showError(
          error,
          "Không thể lưu sản phẩm. Bộ nhớ có thể đã đầy hoặc bị chặn; thử dùng ảnh nhỏ hơn."
        );
    });
  }
  if (kind === "product-form") productForm();
  else if (["products", "carts", "orders"].includes(kind)) listing();
})(window.Gear);