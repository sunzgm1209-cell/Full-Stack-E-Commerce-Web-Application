/* ==========================================================================
   Gearbyte Admin — Quản lý Tin tức & Bình luận (Prototype trên trình duyệt)
   ========================================================================== */
document.addEventListener("DOMContentLoaded", () => {
  const page = document.body.dataset.page || "";

  const esc = (value) =>
    window.Gear && typeof window.Gear.esc === "function"
      ? window.Gear.esc(value)
      : String(value ?? "").replace(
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

  function notify(message) {
    const toast = document.getElementById("toast");
    if (!toast) return;
    toast.textContent = message;
    toast.hidden = false;
    clearTimeout(notify._timer);
    notify._timer = setTimeout(() => {
      toast.hidden = true;
    }, 3200);
  }

  function confirmAction(title, message, onConfirm) {
    const dialog = document.getElementById("admin-dialog");
    const titleEl = document.getElementById("admin-dialog-title");
    const bodyEl = document.getElementById("admin-dialog-body");
    if (!dialog || !bodyEl) {
      if (window.confirm(message)) onConfirm();
      return;
    }
    if (titleEl) titleEl.textContent = title;
    bodyEl.innerHTML = `
      <p style="margin: 0 0 18px; color: #475569;">${esc(message)}</p>
      <div style="display: flex; justify-content: flex-end; gap: 10px;">
        <button type="button" class="btn js-cancel-modal">Huỷ</button>
        <button type="button" class="btn btn-primary js-confirm-modal" style="background:#dc2626;border-color:#dc2626;">Xác nhận xoá</button>
      </div>
    `;
    dialog.showModal();
    bodyEl.querySelector(".js-cancel-modal")?.addEventListener("click", () => {
      dialog.close();
    });
    bodyEl.querySelector(".js-confirm-modal")?.addEventListener("click", () => {
      dialog.close();
      onConfirm();
    });
  }

  function slugify(text) {
    return text
      .toLowerCase()
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .replace(/đ/g, "d")
      .replace(/[^a-z0-9\s-]/g, "")
      .trim()
      .replace(/\s+/g, "-")
      .replace(/-+/g, "-");
  }

  /* ========================================================================
     1. DANH SÁCH BÀI VIẾT (quan-ly-tin-tuc.html)
     ======================================================================== */
  if (page === "news-list") {
    const searchInput = document.getElementById("news-search");
    const catSelect = document.getElementById("news-category-filter");
    const statusSelect = document.getElementById("news-status-filter");
    const resetBtn = document.getElementById("news-reset-btn");
    const tbody = document.getElementById("news-table-body");
    const countEl = document.getElementById("news-result-count");
    const checkAll = document.getElementById("news-check-all");
    const bulkForm = document.getElementById("news-bulk-form");
    const bulkSelect = document.getElementById("news-bulk-select");

    function filterNews() {
      if (!tbody) return;
      const q = (searchInput?.value || "").trim().toLowerCase();
      const cat = catSelect?.value || "all";
      const status = statusSelect?.value || "all";
      const rows = Array.from(tbody.querySelectorAll("tr"));
      let visible = 0;

      rows.forEach((row) => {
        const text = row.textContent.toLowerCase();
        const rowCat = row.dataset.category || "";
        const rowStatus = row.dataset.status || "";
        const matchQ = !q || text.includes(q);
        const matchCat = cat === "all" || rowCat === cat;
        const matchStatus = status === "all" || rowStatus === status;
        const show = matchQ && matchCat && matchStatus;
        row.hidden = !show;
        if (show) visible++;
      });

      if (countEl) {
        countEl.textContent = `Hiển thị ${visible} / ${rows.length} bài viết trên trang`;
      }
    }

    searchInput?.addEventListener("input", filterNews);
    catSelect?.addEventListener("change", filterNews);
    statusSelect?.addEventListener("change", filterNews);
    resetBtn?.addEventListener("click", () => {
      if (searchInput) searchInput.value = "";
      if (catSelect) catSelect.value = "all";
      if (statusSelect) statusSelect.value = "all";
      filterNews();
      notify("Đã đặt lại bộ lọc bài viết.");
    });

    checkAll?.addEventListener("change", () => {
      tbody?.querySelectorAll('input[name="ids[]"]').forEach((cb) => {
        if (!cb.closest("tr")?.hidden) cb.checked = checkAll.checked;
      });
    });

    tbody?.addEventListener("click", (e) => {
      const delBtn = e.target.closest(".js-delete-row");
      if (!delBtn) return;
      const row = delBtn.closest("tr");
      const name = delBtn.dataset.name || "bài viết này";
      confirmAction(
        "Xoá bài viết",
        `Bạn có chắc chắn muốn xoá "${name}"? Thao tác không thể hoàn tác.`,
        () => {
          row?.remove();
          filterNews();
          notify(`Đã xoá "${name}".`);
        }
      );
    });

    bulkForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      const action = bulkSelect?.value || "";
      const selected = Array.from(
        tbody?.querySelectorAll('input[name="ids[]"]:checked') || []
      );
      if (!action) {
        notify("Vui lòng chọn thao tác hàng loạt.");
        return;
      }
      if (selected.length === 0) {
        notify("Vui lòng chọn ít nhất 1 bài viết.");
        return;
      }

      if (action === "xoa") {
        confirmAction(
          "Xoá hàng loạt",
          `Bạn có chắc chắn muốn xoá ${selected.length} bài viết đã chọn?`,
          () => {
            selected.forEach((cb) => cb.closest("tr")?.remove());
            if (checkAll) checkAll.checked = false;
            filterNews();
            notify(`Đã xoá ${selected.length} bài viết.`);
          }
        );
        return;
      }

      selected.forEach((cb) => {
        const row = cb.closest("tr");
        const badge = row?.querySelector(".status-badge");
        if (!row || !badge) return;
        if (action === "dang") {
          row.dataset.status = "da-dang";
          badge.className = "status-badge status-active";
          badge.textContent = "Đã đăng";
        } else if (action === "an") {
          row.dataset.status = "an";
          badge.className = "status-badge status-out";
          badge.textContent = "Đã ẩn";
        }
        cb.checked = false;
      });
      if (checkAll) checkAll.checked = false;
      filterNews();
      notify(`Đã cập nhật trạng thái cho ${selected.length} bài viết.`);
    });
  }

  /* ========================================================================
     2. THÊM / SỬA BÀI VIẾT (them-bai-viet.html & sua-bai-viet.html)
     ======================================================================== */
  if (page === "news-create" || page === "news-edit") {
    const form = document.getElementById("news-editor-form");
    const titleInput = document.getElementById("tieu-de");
    const slugInput = document.getElementById("slug");
    const summaryInput = document.getElementById("tom-tat");
    const contentInput = document.getElementById("noi-dung");
    const metaTitleInput = document.getElementById("meta-title");
    const metaDescInput = document.getElementById("meta-desc");
    const thumbInput = document.getElementById("anh-dai-dien");
    const thumbPreview = document.getElementById("news-thumb-preview");

    const seoTitle = document.getElementById("seo-preview-title");
    const seoUrl = document.getElementById("seo-preview-url");
    const seoDesc = document.getElementById("seo-preview-desc");

    let slugTouched = page === "news-edit";

    function updateSeoPreview() {
      if (seoTitle) {
        const t =
          metaTitleInput?.value.trim() ||
          titleInput?.value.trim() ||
          "Tiêu đề bài viết";
        seoTitle.textContent = `${t} | Gearbyte`;
      }
      if (seoUrl) {
        const s = slugInput?.value.trim() || "duong-dan-bai-viet";
        seoUrl.textContent = `gearbyte.vn/tin-tuc/${s}`;
      }
      if (seoDesc) {
        const d =
          metaDescInput?.value.trim() ||
          summaryInput?.value.trim() ||
          "Mô tả ngắn của bài viết sẽ hiển thị ở đây.";
        seoDesc.textContent = d;
      }
    }

    slugInput?.addEventListener("input", () => {
      slugTouched = true;
      updateSeoPreview();
    });

    titleInput?.addEventListener("input", () => {
      if (!slugTouched && slugInput) {
        slugInput.value = slugify(titleInput.value);
      }
      updateSeoPreview();
    });

    [summaryInput, metaTitleInput, metaDescInput].forEach((el) =>
      el?.addEventListener("input", updateSeoPreview)
    );

    // Thanh công cụ chèn thẻ định dạng nhanh vào textarea
    document.querySelectorAll(".editor-toolbar button[data-tag]").forEach((btn) => {
      btn.addEventListener("click", () => {
        if (!contentInput) return;
        const tag = btn.dataset.tag;
        const start = contentInput.selectionStart;
        const end = contentInput.selectionEnd;
        const selected = contentInput.value.substring(start, end) || "Nội dung";
        let snippet = "";

        if (tag === "ul") {
          snippet = `\n<ul>\n  <li>${selected}</li>\n</ul>\n`;
        } else if (tag === "a") {
          snippet = `<a href="https://">${selected}</a>`;
        } else if (tag === "img") {
          snippet = `<img src="../assets/images/news-1.svg" alt="${selected}">`;
        } else {
          snippet = `<${tag}>${selected}</${tag}>`;
        }

        contentInput.setRangeText(snippet, start, end, "end");
        contentInput.focus();
      });
    });

    // Xem trước ảnh đại diện upload
    thumbInput?.addEventListener("change", () => {
      const file = thumbInput.files?.[0];
      if (!file || !thumbPreview) return;
      if (file.size > 2 * 1024 * 1024) {
        notify("Ảnh vượt quá dung lượng tối đa 2MB.");
        thumbInput.value = "";
        return;
      }
      const reader = new FileReader();
      reader.onload = () => {
        thumbPreview.innerHTML = `<img src="${reader.result}" width="240" height="180" alt="Xem trước ảnh đại diện">`;
      };
      reader.readAsDataURL(file);
    });

    // Kiểm tra hợp lệ form
    form?.addEventListener("submit", (e) => {
      e.preventDefault();
      let valid = true;

      form.querySelectorAll(".field").forEach((field) => {
        field.classList.remove("has-error");
        const errEl = field.querySelector(".field-error");
        if (errEl) errEl.textContent = "";
      });

      function setFieldError(input, msg) {
        if (!input) return;
        const field = input.closest(".field");
        field?.classList.add("has-error");
        const errEl = field?.querySelector(".field-error");
        if (errEl) errEl.textContent = msg;
        valid = false;
      }

      if (!titleInput?.value.trim() || titleInput.value.trim().length < 10) {
        setFieldError(titleInput, "Tiêu đề phải có ít nhất 10 ký tự.");
      }
      if (!slugInput?.value.trim() || !/^[a-z0-9]+(-[a-z0-9]+)*$/.test(slugInput.value.trim())) {
        setFieldError(slugInput, "Slug chỉ gồm chữ thường không dấu, số và dấu gạch ngang.");
      }
      if (!summaryInput?.value.trim()) {
        setFieldError(summaryInput, "Vui lòng nhập tóm tắt bài viết.");
      }
      if (!contentInput?.value.trim() || contentInput.value.trim().length < 50) {
        setFieldError(contentInput, "Nội dung bài viết cần tối thiểu 50 ký tự.");
      }
      const catInput = document.getElementById("danh-muc");
      if (!catInput?.value) {
        setFieldError(catInput, "Vui lòng chọn danh mục bài viết.");
      }
      if (page === "news-create" && (!thumbInput?.files || thumbInput.files.length === 0)) {
        setFieldError(thumbInput, "Vui lòng chọn ảnh đại diện cho bài viết mới.");
      }

      if (!valid) {
        notify("Vui lòng kiểm tra lại các trường đánh dấu đỏ.");
        return;
      }

      notify(
        page === "news-edit"
          ? "Đã cập nhật bài viết thành công (bản giao diện)."
          : "Đã lưu bài viết mới thành công (bản giao diện)."
      );
    });
  }

  /* ========================================================================
     3. QUẢN LÝ BÌNH LUẬN (quan-ly-binh-luan.html)
     ======================================================================== */
  if (page === "comment-list") {
    const searchInput = document.getElementById("comment-search");
    const postSelect = document.getElementById("comment-post-filter");
    const statusSelect = document.getElementById("comment-status-filter");
    const starSelect = document.getElementById("comment-star-filter");
    const resetBtn = document.getElementById("comment-reset-btn");
    const tbody = document.getElementById("comment-table-body");
    const countEl = document.getElementById("comment-result-count");
    const checkAll = document.getElementById("comment-check-all");
    const bulkForm = document.getElementById("comment-bulk-form");
    const bulkSelect = document.getElementById("comment-bulk-select");

    // Tự lọc nếu URL có ?bai-viet=...
    const params = new URLSearchParams(window.location.search);
    const postParam = params.get("bai-viet");
    if (postParam && postSelect) {
      postSelect.value = postParam;
    }

    function filterComments() {
      if (!tbody) return;
      const q = (searchInput?.value || "").trim().toLowerCase();
      const post = postSelect?.value || "all";
      const status = statusSelect?.value || "all";
      const stars = starSelect?.value || "all";
      const rows = Array.from(tbody.querySelectorAll("tr"));
      let visible = 0;

      rows.forEach((row) => {
        const text = row.textContent.toLowerCase();
        const matchQ = !q || text.includes(q);
        const matchPost = post === "all" || row.dataset.post === post;
        const matchStatus = status === "all" || row.dataset.status === status;
        const matchStars = stars === "all" || row.dataset.stars === stars;
        const show = matchQ && matchPost && matchStatus && matchStars;
        row.hidden = !show;
        if (show) visible++;
      });

      if (countEl) {
        countEl.textContent = `Hiển thị ${visible} / ${rows.length} bình luận trên trang`;
      }
    }

    filterComments();
    searchInput?.addEventListener("input", filterComments);
    postSelect?.addEventListener("change", filterComments);
    statusSelect?.addEventListener("change", filterComments);
    starSelect?.addEventListener("change", filterComments);

    resetBtn?.addEventListener("click", () => {
      if (searchInput) searchInput.value = "";
      if (postSelect) postSelect.value = "all";
      if (statusSelect) statusSelect.value = "all";
      if (starSelect) starSelect.value = "all";
      filterComments();
      notify("Đã đặt lại bộ lọc bình luận.");
    });

    checkAll?.addEventListener("change", () => {
      tbody?.querySelectorAll('input[name="ids[]"]').forEach((cb) => {
        if (!cb.closest("tr")?.hidden) cb.checked = checkAll.checked;
      });
    });

    tbody?.addEventListener("click", (e) => {
      // Nút duyệt / ẩn nhanh
      const toggleBtn = e.target.closest(".js-toggle-comment-status");
      if (toggleBtn) {
        const row = toggleBtn.closest("tr");
        const badge = row?.querySelector(".status-badge");
        if (!row || !badge) return;
        const action = toggleBtn.dataset.action;
        if (action === "approve") {
          row.dataset.status = "da-duyet";
          badge.className = "status-badge status-active";
          badge.textContent = "Đã duyệt";
          toggleBtn.dataset.action = "hide";
          toggleBtn.classList.remove("btn-primary");
          toggleBtn.textContent = "Ẩn";
          notify("Đã duyệt bình luận.");
        } else {
          row.dataset.status = "an";
          badge.className = "status-badge status-hidden";
          badge.textContent = "Đã ẩn";
          toggleBtn.dataset.action = "approve";
          toggleBtn.classList.add("btn-primary");
          toggleBtn.textContent = "Duyệt";
          notify("Đã ẩn bình luận.");
        }
        filterComments();
        return;
      }

      // Nút xoá
      const delBtn = e.target.closest(".js-delete-row");
      if (delBtn) {
        const row = delBtn.closest("tr");
        const name = delBtn.dataset.name || "bình luận này";
        confirmAction(
          "Xoá bình luận",
          `Bạn có chắc chắn muốn xoá ${name}? Thao tác không thể hoàn tác.`,
          () => {
            row?.remove();
            filterComments();
            notify(`Đã xoá ${name}.`);
          }
        );
      }
    });

    bulkForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      const action = bulkSelect?.value || "";
      const selected = Array.from(
        tbody?.querySelectorAll('input[name="ids[]"]:checked') || []
      );
      if (!action) {
        notify("Vui lòng chọn thao tác hàng loạt.");
        return;
      }
      if (selected.length === 0) {
        notify("Vui lòng chọn ít nhất 1 bình luận.");
        return;
      }

      if (action === "xoa") {
        confirmAction(
          "Xoá bình luận hàng loạt",
          `Bạn có chắc chắn muốn xoá ${selected.length} bình luận đã chọn?`,
          () => {
            selected.forEach((cb) => cb.closest("tr")?.remove());
            if (checkAll) checkAll.checked = false;
            filterComments();
            notify(`Đã xoá ${selected.length} bình luận.`);
          }
        );
        return;
      }

      selected.forEach((cb) => {
        const row = cb.closest("tr");
        const badge = row?.querySelector(".status-badge");
        const toggleBtn = row?.querySelector(".js-toggle-comment-status");
        if (!row || !badge) return;

        if (action === "duyet") {
          row.dataset.status = "da-duyet";
          badge.className = "status-badge status-active";
          badge.textContent = "Đã duyệt";
          if (toggleBtn) {
            toggleBtn.dataset.action = "hide";
            toggleBtn.classList.remove("btn-primary");
            toggleBtn.textContent = "Ẩn";
          }
        } else if (action === "an") {
          row.dataset.status = "an";
          badge.className = "status-badge status-hidden";
          badge.textContent = "Đã ẩn";
          if (toggleBtn) {
            toggleBtn.dataset.action = "approve";
            toggleBtn.classList.add("btn-primary");
            toggleBtn.textContent = "Duyệt";
          }
        } else if (action === "spam") {
          row.dataset.status = "spam";
          badge.className = "status-badge status-out";
          badge.textContent = "Spam";
          if (toggleBtn) {
            toggleBtn.dataset.action = "approve";
            toggleBtn.classList.add("btn-primary");
            toggleBtn.textContent = "Duyệt";
          }
        }
        cb.checked = false;
      });
      if (checkAll) checkAll.checked = false;
      filterComments();
      notify(`Đã cập nhật ${selected.length} bình luận.`);
    });
  }

  /* ========================================================================
     4. CHI TIẾT & TRẢ LỜI BÌNH LUẬN (chi-tiet-binh-luan.html)
     ======================================================================== */
  if (page === "comment-detail") {
    const sampleComments = {
      "101": {
        author: "Minh Tuấn",
        email: "tuan@gmail.com",
        stars: "★★★★★",
        post: "Top 10 gaming gear đáng mua nhất cuối năm 2026",
        content:
          "Bài viết rất chi tiết, mình đang phân vân giữa IPS và OLED, đọc xong thấy rõ hơn nhiều.",
        time: "16/11/2026 10:24",
        ip: "14.232.xx.xx",
        count: "3 bình luận",
        status: "da-duyet",
      },
      "102": {
        author: "Thu Hà",
        email: "ha.nguyen@gmail.com",
        stars: "★★★★☆",
        post: "Top 10 gaming gear đáng mua nhất cuối năm 2026",
        content:
          "Mong shop có thêm bài so sánh các mẫu tai nghe không dây tầm trung.",
        time: "15/11/2026 20:11",
        ip: "113.161.xx.xx",
        count: "7 bình luận",
        status: "cho-duyet",
      },
      "103": {
        author: "Quốc Bảo",
        email: "bao.qb@gmail.com",
        stars: "★★★★☆",
        post: "Đánh giá bàn phím cơ không dây layout 75%",
        content: "Switch linear gõ có ồn không ad? Mình hay chơi đêm.",
        time: "14/11/2026 22:05",
        ip: "171.244.xx.xx",
        count: "2 bình luận",
        status: "cho-duyet",
      },
    };

    const id = new URLSearchParams(window.location.search).get("id") || "102";
    const data = sampleComments[id] || sampleComments["102"];

    const statusBadge = document.getElementById("detail-status-badge");
    const statusSelect = document.getElementById("trang-thai");

    function applyStatusUI(statusVal) {
      if (!statusBadge) return;
      if (statusVal === "da-duyet") {
        statusBadge.className = "status-badge status-active";
        statusBadge.textContent = "Đã duyệt";
      } else if (statusVal === "cho-duyet") {
        statusBadge.className = "status-badge status-pending";
        statusBadge.textContent = "Chờ duyệt";
      } else if (statusVal === "an") {
        statusBadge.className = "status-badge status-hidden";
        statusBadge.textContent = "Đã ẩn";
      } else {
        statusBadge.className = "status-badge status-out";
        statusBadge.textContent = "Spam";
      }
      if (statusSelect) statusSelect.value = statusVal;
    }

    if (data) {
      const titleEl = document.getElementById("detail-title");
      if (titleEl) titleEl.textContent = `Bình luận #${id}`;
      const authorEl = document.getElementById("detail-author");
      if (authorEl) authorEl.textContent = data.author;
      const starsEl = document.getElementById("detail-stars");
      if (starsEl) starsEl.textContent = data.stars;
      const postEl = document.getElementById("detail-post-link");
      if (postEl) postEl.textContent = data.post;
      const contentEl = document.getElementById("detail-content");
      if (contentEl) contentEl.innerHTML = `<p>${esc(data.content)}</p>`;
      const uEl = document.getElementById("info-user");
      if (uEl) uEl.textContent = data.author;
      const eEl = document.getElementById("info-email");
      if (eEl) eEl.textContent = data.email;
      const tEl = document.getElementById("info-time");
      if (tEl) tEl.textContent = data.time;
      const ipEl = document.getElementById("info-ip");
      if (ipEl) ipEl.textContent = data.ip;
      const cEl = document.getElementById("info-count");
      if (cEl) cEl.textContent = data.count;
      applyStatusUI(data.status);
    }

    const replyForm = document.getElementById("comment-reply-form");
    const replyInput = document.getElementById("tra-loi");
    const repliesList = document.getElementById("admin-replies-list");
    const autoApprove = document.getElementById("duyet-luon");

    replyForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      const text = replyInput?.value.trim() || "";
      const field = replyInput?.closest(".field");
      const errEl = field?.querySelector(".field-error");
      field?.classList.remove("has-error");
      if (errEl) errEl.textContent = "";

      if (text.length < 2) {
        field?.classList.add("has-error");
        if (errEl) errEl.textContent = "Nội dung phản hồi cần ít nhất 2 ký tự.";
        return;
      }

      if (repliesList) {
        const item = document.createElement("div");
        item.className = "admin-reply-item";
        item.innerHTML = `<strong>Quản trị viên · Vừa xong</strong><p style="margin:4px 0 0;">${esc(text)}</p>`;
        repliesList.appendChild(item);
      }

      if (autoApprove?.checked) {
        applyStatusUI("da-duyet");
      }

      if (replyInput) replyInput.value = "";
      notify("Đã gửi phản hồi bình luận.");
    });

    const statusForm = document.getElementById("comment-status-form");
    statusForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      if (statusSelect) {
        applyStatusUI(statusSelect.value);
        notify("Đã cập nhật trạng thái bình luận.");
      }
    });

    document
      .getElementById("comment-delete-btn")
      ?.addEventListener("click", () => {
        confirmAction(
          "Xoá bình luận",
          `Bạn có chắc chắn muốn xoá bình luận #${id}? Thao tác không thể hoàn tác.`,
          () => {
            notify("Đã xoá bình luận. Đang quay lại danh sách...");
            setTimeout(() => {
              window.location.href = "quan-ly-binh-luan.html";
            }, 900);
          }
        );
      });
  }
});