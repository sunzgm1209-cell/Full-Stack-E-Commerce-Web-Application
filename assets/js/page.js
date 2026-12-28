"use strict";
(function (G) {
  if (!G) return;
  const { $, $$, toast } = G;
  const page = document.body.dataset.page;

  // 1. Trang liên hệ: Kiểm tra dữ liệu form và phản hồi giao diện
  if (page === "contact") {
    const form = $("#contact-form");
    const errorBox = $("#contact-error");
    const successBox = $("#contact-success");

    form?.addEventListener("submit", (event) => {
      event.preventDefault();
      errorBox.hidden = true;
      successBox.hidden = true;

      if (!form.reportValidity()) return;

      const data = Object.fromEntries(new FormData(form));
      const fullName = String(data.fullName || "").trim();
      const email = String(data.email || "").trim();
      const phone = String(data.phone || "").trim();
      const subject = String(data.subject || "").trim();
      const message = String(data.message || "").trim();

      if (fullName.length < 2) {
        errorBox.textContent = "Vui lòng nhập họ và tên tối thiểu 2 ký tự.";
        errorBox.hidden = false;
        return;
      }
      if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        errorBox.textContent = "Địa chỉ email không đúng định dạng.";
        errorBox.hidden = false;
        return;
      }
      if (phone && !/^(?:0[35789]\d{8}|\+84[35789]\d{8})$/.test(phone)) {
        errorBox.textContent =
          "Số điện thoại Việt Nam gồm 10 số hoặc bắt đầu bằng +84.";
        errorBox.hidden = false;
        return;
      }
      if (subject.length < 4 || message.length < 15) {
        errorBox.textContent =
          "Vui lòng nhập tiêu đề (tối thiểu 4 ký tự) và nội dung (tối thiểu 15 ký tự).";
        errorBox.hidden = false;
        return;
      }

      form.reset();
      successBox.textContent =
        "Bản demo đã ghi nhận yêu cầu của " +
        fullName +
        " trong giao diện. Yêu cầu chưa được gửi đến cửa hàng vì website chưa có backend.";
      successBox.hidden = false;
      toast("Đã gửi liên hệ thành công!");
    });
  }

  if (page === "news") {
    const form = $(".search-form");
    const searchInput = $("#search-input");
    const categoryInput = form?.querySelector('select[name="danh-muc"]');
    const cards = $$(".post-card");
    const featured = $(".featured-post");
    const resultCount = $(".result-count");
    const emptyState = $("#news-empty");
    const pagination = $(".news-page .pagination");
    if (
      !form ||
      !searchInput ||
      !categoryInput ||
      !resultCount ||
      !emptyState
    ) {
      return;
    }

    const applyFilters = () => {
      const query = G.fold(searchInput.value.trim());
      const category = G.fold(
        categoryInput.selectedOptions[0]?.textContent || ""
      );
      let visibleCards = 0;
      cards.forEach((card) => {
        const categoryMatches =
          !categoryInput.value ||
          G.fold(card.querySelector(".tag")?.textContent || "") === category;
        const queryMatches = !query || G.fold(card.textContent).includes(query);
        card.hidden = !categoryMatches || !queryMatches;
        if (!card.hidden) visibleCards++;
      });

      const featuredCategoryMatches =
        !categoryInput.value ||
        G.fold(featured?.querySelector(".tag")?.textContent || "") === category;
      const featuredQueryMatches =
        !query || G.fold(featured?.textContent || "").includes(query);
      if (featured) {
        featured.hidden = !featuredCategoryMatches || !featuredQueryMatches;
      }

      const visibleCount =
        visibleCards + (featured && !featured.hidden ? 1 : 0);
      resultCount.textContent = `Hiển thị ${visibleCount} bài viết phù hợp`;
      emptyState.hidden = visibleCount > 0;
      if (pagination) pagination.hidden = Boolean(query || categoryInput.value);
    };

    const params = new URLSearchParams(window.location.search);
    searchInput.value = params.get("q") || "";
    categoryInput.value = params.get("danh-muc") || "";
    applyFilters();

    form.addEventListener("submit", (event) => {
      event.preventDefault();
      const nextParams = new URLSearchParams();
      const query = searchInput.value.trim();
      if (query) nextParams.set("q", query);
      if (categoryInput.value) {
        nextParams.set("danh-muc", categoryInput.value);
      }
      const search = nextParams.toString();
      window.history.replaceState(
        null,
        "",
        `${window.location.pathname}${search ? `?${search}` : ""}`
      );
      applyFilters();
    });

    window.addEventListener("popstate", () => {
      const current = new URLSearchParams(window.location.search);
      searchInput.value = current.get("q") || "";
      categoryInput.value = current.get("danh-muc") || "";
      applyFilters();
    });
  }
})(window.Gear);
