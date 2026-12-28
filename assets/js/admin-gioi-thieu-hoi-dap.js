document.addEventListener("DOMContentLoaded", () => {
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

  const notify = (msg) => {
    if (window.Gear && typeof window.Gear.toast === "function") {
      window.Gear.toast(msg);
    }
  };

  let onFaqRowRemoved = null;

  // 1. Xác nhận trước khi xóa (.js-delete)
  document.addEventListener("click", (e) => {
    const deleteBtn = e.target.closest(".js-delete");
    if (!deleteBtn) return;

    const confirmMsg =
      deleteBtn.dataset.confirm ||
      `Bạn có chắc chắn muốn xóa ${deleteBtn.dataset.name || "mục này"}? Hành động này không thể hoàn tác.`;

    if (!window.confirm(confirmMsg)) {
      e.preventDefault();
      return;
    }

    const parentForm = deleteBtn.closest("form");
    if (!parentForm && deleteBtn.tagName === "BUTTON") {
      const row = deleteBtn.closest("tr");
      if (row) {
        row.remove();
        if (typeof onFaqRowRemoved === "function") {
          onFaqRowRemoved();
        }
      }
      notify("Đã xóa mục đã chọn.");
    }
  });

  // 2. Xem trước ảnh tải lên (input[type="file"][data-preview]) ở admin/about.html
  document.querySelectorAll('input[type="file"][data-preview]').forEach((input) => {
    input.addEventListener("change", () => {
      const targetSelector = input.dataset.preview;
      const previewImg = targetSelector ? document.querySelector(targetSelector) : null;
      const file = input.files && input.files[0];

      if (previewImg && file) {
        previewImg.src = URL.createObjectURL(file);
        previewImg.style.display = "block";
      }
    });
  });

  // 3. Kiểm tra dữ liệu form (.validate-form)
  const setFieldError = (field, message) => {
    const container = field.closest(".field") || field.parentElement;
    let errorEl = container ? container.querySelector(".field-error") : null;
    if (!errorEl && container) {
      errorEl = document.createElement("small");
      errorEl.className = "field-error";
      container.appendChild(errorEl);
    }
    if (errorEl) errorEl.textContent = message;
    field.setAttribute("aria-invalid", "true");
  };

  const clearFormErrors = (form) => {
    form.querySelectorAll(".field-error").forEach((el) => {
      el.textContent = "";
    });
    form.querySelectorAll('[aria-invalid="true"]').forEach((el) => {
      el.removeAttribute("aria-invalid");
    });
  };

  document.querySelectorAll("form.validate-form").forEach((form) => {
    form.addEventListener("submit", (e) => {
      clearFormErrors(form);
      let firstInvalid = null;

      form.querySelectorAll("[required], [data-min]").forEach((field) => {
        const val = (field.value || "").trim();
        const label = field.dataset.label || "Trường này";
        const minLen = Number(field.dataset.min || 0);
        const maxLen = Number(field.dataset.max || 0);

        if (field.hasAttribute("required") && !val) {
          setFieldError(field, `${label} không được để trống.`);
          if (!firstInvalid) firstInvalid = field;
        } else if (minLen > 0 && val.length < minLen) {
          setFieldError(field, `${label} phải có ít nhất ${minLen} ký tự.`);
          if (!firstInvalid) firstInvalid = field;
        } else if (maxLen > 0 && val.length > maxLen) {
          setFieldError(field, `${label} không được vượt quá ${maxLen} ký tự.`);
          if (!firstInvalid) firstInvalid = field;
        }
      });

      const statusField = form.querySelector('[name="status"], #status');
      const answerField = form.querySelector('[name="answer"], #answer');
      if (statusField && answerField && statusField.value === "published" && !answerField.value.trim()) {
        setFieldError(answerField, "Cần nhập nội dung trả lời trước khi chuyển sang trạng thái Hiển thị.");
        if (!firstInvalid) firstInvalid = answerField;
      }

      if (firstInvalid) {
        e.preventDefault();
        firstInvalid.focus();
        return;
      }

      // Xử lý minh họa trực tiếp trên giao diện tĩnh (action="#")
      if (form.getAttribute("action") === "#") {
        e.preventDefault();
        if (form.id === "category-form") {
          handleCategorySave(form);
        } else {
          notify("Đã lưu thay đổi (bản giao diện minh họa).");
        }
      }
    });
  });

  // 4. Tìm kiếm, lọc & phân trang bảng câu hỏi ở admin/faqs.html
  const filterForm = document.querySelector("#faq-filter-form, .admin-toolbar[action='faqs.html']");
  const searchInput = document.querySelector("#q, #faq-search, #admin-search");
  const categorySelect = document.querySelector("#cat, #faq-category-filter, #filter-category");
  const statusSelect = document.querySelector("#status, #faq-status-filter, #filter-status");
  const faqTableBody = document.querySelector("#faq-table-body");
  const emptyRow = document.querySelector("#faq-empty");
  const summaryEl = document.querySelector("#faq-summary");
  const paginationEl = document.querySelector("#faq-pagination");

  if (faqTableBody) {
    const params = new URLSearchParams(window.location.search);
    if (searchInput && params.has("q")) {
      searchInput.value = params.get("q") || "";
    }
    if (statusSelect && params.has("status")) {
      statusSelect.value = params.get("status") || "";
    }
    if (categorySelect && params.has("cat")) {
      categorySelect.value = params.get("cat") || "";
    }

    const pageSize = Number(faqTableBody.dataset.pageSize) || 10;
    let currentPage = 1;

    const getDataRows = () =>
      Array.from(faqTableBody.querySelectorAll("tr.faq-row"));

    const getFilteredRows = () => {
      const keyword = (searchInput?.value || "").trim().toLowerCase();
      const catVal = (categorySelect?.value || "").trim().toLowerCase();
      const statusVal = (statusSelect?.value || "").trim().toLowerCase();

      return getDataRows().filter((row) => {
        const rowText = row.textContent.toLowerCase();
        const rowCat = (row.dataset.cat || row.dataset.category || "").toLowerCase();
        const rowStatus = (row.dataset.status || "").toLowerCase();

        const matchKeyword = !keyword || rowText.includes(keyword);
        const matchCat = !catVal || catVal === "all" || rowCat === catVal;
        const matchStatus = !statusVal || statusVal === "all" || rowStatus === statusVal;
        return matchKeyword && matchCat && matchStatus;
      });
    };

    const renderPaginationFallback = (totalPages) => {
      if (!paginationEl) return;
      paginationEl.replaceChildren();
      if (totalPages <= 1) return;

      const makeBtn = (label, targetPage, disabled, ariaLabel) => {
        const btn = document.createElement("button");
        btn.type = "button";
        btn.textContent = label;
        btn.disabled = disabled;
        if (ariaLabel) btn.setAttribute("aria-label", ariaLabel);
        if (targetPage === currentPage && !ariaLabel) {
          btn.setAttribute("aria-current", "page");
        }
        btn.addEventListener("click", () => {
          currentPage = targetPage;
          renderTable();
        });
        paginationEl.appendChild(btn);
      };

      makeBtn("‹", currentPage - 1, currentPage === 1, "Trang trước");
      for (let p = 1; p <= totalPages; p++) {
        makeBtn(String(p), p, false, "");
      }
      makeBtn("›", currentPage + 1, currentPage === totalPages, "Trang sau");
    };

    const renderTable = () => {
      const allRows = getDataRows();
      const filtered = getFilteredRows();
      const totalPages = Math.max(1, Math.ceil(filtered.length / pageSize));
      if (currentPage > totalPages) currentPage = totalPages;

      const start = (currentPage - 1) * pageSize;
      const end = start + pageSize;
      const visibleSlice = filtered.slice(start, end);
      const visibleSet = new Set(visibleSlice);

      allRows.forEach((row) => {
        const show = visibleSet.has(row);
        row.hidden = !show;
        row.style.display = show ? "" : "none";
      });

      if (emptyRow) {
        emptyRow.hidden = filtered.length > 0;
      }

      if (summaryEl) {
        if (filtered.length === 0) {
          summaryEl.textContent = "Không có câu hỏi nào phù hợp";
        } else {
          const fromIdx = start + 1;
          const toIdx = start + visibleSlice.length;
          summaryEl.textContent = `Hiển thị ${fromIdx} - ${toIdx} trên tổng ${filtered.length} câu hỏi`;
        }
      }

      if (window.Gear && typeof window.Gear.paginate === "function") {
        window.Gear.paginate(paginationEl, currentPage, totalPages, (nextPage) => {
          currentPage = nextPage;
          renderTable();
        });
      } else {
        renderPaginationFallback(totalPages);
      }
    };

    const onFilterChange = () => {
      currentPage = 1;
      renderTable();
    };

    onFaqRowRemoved = renderTable;

    filterForm?.addEventListener("submit", (e) => {
      e.preventDefault();
      onFilterChange();
    });
    searchInput?.addEventListener("input", onFilterChange);
    categorySelect?.addEventListener("change", onFilterChange);
    statusSelect?.addEventListener("change", onFilterChange);
    renderTable();
  }

  // 5. Thêm / Sửa danh mục trực tiếp ở admin/faq-categories.html
  const catForm = document.querySelector("#category-form");
  const idInput = document.querySelector("#cat-id");
  const nameInput = document.querySelector("#name");
  const orderInput = document.querySelector("#sort_order");
  const formTitle = document.querySelector("#sec-add-cat");
  const submitBtn = document.querySelector("#cat-submit-btn");
  const cancelBtn = document.querySelector("#cat-cancel-btn");

  const resetCategoryForm = () => {
    if (!catForm) return;
    catForm.reset();
    if (idInput) idInput.value = "";
    if (orderInput) orderInput.value = "0";
    if (formTitle) formTitle.textContent = "Thêm danh mục";
    if (submitBtn) {
      submitBtn.innerHTML =
        '<svg class="icon" aria-hidden="true"><use href="#i-plus"></use></svg> Thêm danh mục';
    }
    if (cancelBtn) cancelBtn.hidden = true;
    clearFormErrors(catForm);
  };

  function handleCategorySave(form) {
    const tbody = document.querySelector("#category-table tbody");
    if (!tbody || !nameInput) return;

    const editId = idInput ? idInput.value.trim() : "";
    const catName = nameInput.value.trim();
    const catOrder = orderInput ? orderInput.value.trim() || "0" : "0";
    const safeName = esc(catName);
    const safeOrder = esc(catOrder);

    if (editId) {
      const targetRow = tbody.querySelector(`tr[data-cat-row="${CSS.escape(editId)}"]`);
      if (targetRow) {
        const cells = targetRow.querySelectorAll("td");
        if (cells[0]) cells[0].innerHTML = `<strong>${safeOrder}</strong>`;
        if (cells[1]) cells[1].innerHTML = `<strong>${safeName}</strong>`;
        const editBtn = targetRow.querySelector(".js-edit-cat");
        if (editBtn) {
          editBtn.dataset.name = catName;
          editBtn.dataset.order = catOrder;
        }
      }
      notify(`Đã cập nhật danh mục "${catName}".`);
    } else {
      const newId = String(Date.now());
      const tr = document.createElement("tr");
      tr.dataset.catRow = newId;
      tr.innerHTML = `
        <td class="table-code"><strong>${safeOrder}</strong></td>
        <td><strong>${safeName}</strong></td>
        <td><a class="table-link" href="faqs.html?cat=${encodeURIComponent(newId)}">0 câu hỏi</a></td>
        <td>
          <div class="table-actions">
            <button type="button" class="icon-btn js-edit-cat" data-id="${esc(newId)}" data-name="${safeName}" data-order="${safeOrder}" title="Sửa danh mục">
              <svg class="icon" aria-hidden="true"><use href="#i-edit"></use></svg>
            </button>
            <button type="button" class="icon-btn delete-action js-delete" title="Xoá danh mục" data-confirm="Xoá danh mục &quot;${safeName}&quot;?">
              <svg class="icon" aria-hidden="true"><use href="#i-trash"></use></svg>
            </button>
          </div>
        </td>
      `;
      tbody.appendChild(tr);
      notify(`Đã thêm danh mục "${catName}".`);
    }

    resetCategoryForm();
  }

  document.addEventListener("click", (e) => {
    const editBtn = e.target.closest(".js-edit-cat");
    if (!editBtn) return;

    e.preventDefault();
    if (idInput) idInput.value = editBtn.dataset.id || "";
    if (nameInput) {
      nameInput.value = editBtn.dataset.name || "";
      nameInput.focus();
    }
    if (orderInput) orderInput.value = editBtn.dataset.order || "0";
    if (formTitle) formTitle.textContent = "Cập nhật danh mục";
    if (submitBtn) {
      submitBtn.innerHTML =
        '<svg class="icon" aria-hidden="true"><use href="#i-check"></use></svg> Lưu thay đổi';
    }
    if (cancelBtn) cancelBtn.hidden = false;
  });

  cancelBtn?.addEventListener("click", resetCategoryForm);
});