document.addEventListener("DOMContentLoaded", function () {
  // ===== 1. TÌM KIẾM, LỌC DANH MỤC, PHÂN TRANG =====
  var paginationBox = document.getElementById("faq-pagination");

  if (paginationBox) {
    var ITEMS_PER_PAGE = 8;
    var urlParams = new URLSearchParams(window.location.search);

    var keyword = urlParams.get("q") !== null ? urlParams.get("q").trim() : "";
    var category = urlParams.get("cat") !== null ? urlParams.get("cat") : "";
    var currentPage =
      urlParams.get("page") !== null ? parseInt(urlParams.get("page"), 10) : 1;

    document.getElementById("faq-keyword").value = keyword;
    document.getElementById("faq-cat").value = category;

    var allItems = document.querySelectorAll(".faq-item");
    var matchedItems = [];

    for (var i = 0; i < allItems.length; i++) {
      var item = allItems[i];
      item.hidden = true;
      item.open = false;

      var categoryOk =
        category === "" || item.getAttribute("data-cat") === category;
      var content = item.textContent.toLowerCase();
      var keywordOk =
        keyword === "" || content.indexOf(keyword.toLowerCase()) !== -1;

      if (categoryOk && keywordOk) {
        matchedItems.push(item);
      }
    }

    var totalPages = Math.ceil(matchedItems.length / ITEMS_PER_PAGE);
    if (totalPages < 1) totalPages = 1;

    if (isNaN(currentPage) || currentPage < 1) currentPage = 1;
    if (currentPage > totalPages) currentPage = totalPages;

    var start = (currentPage - 1) * ITEMS_PER_PAGE;
    var end = Math.min(start + ITEMS_PER_PAGE, matchedItems.length);

    for (var j = start; j < end; j++) {
      matchedItems[j].hidden = false;
    }

    if (matchedItems.length > 0) {
      matchedItems[start].open = true;
    }

    document.getElementById("faq-empty").hidden = matchedItems.length !== 0;

    if (keyword !== "") {
      var resultText = document.getElementById("faq-result");
      resultText.textContent =
        "Tìm thấy " +
        matchedItems.length +
        ' kết quả cho từ khóa "' +
        keyword +
        '"';
      resultText.hidden = false;
    }

    var tabLinks = document.querySelectorAll(".faq-tabs a");
    for (var k = 0; k < tabLinks.length; k++) {
      var tab = tabLinks[k];
      var tabCategory = new URL(tab.href).searchParams.get("cat") || "";

      tab.classList.toggle("active", tabCategory === category);

      var newLink = "hoi-dap.html?cat=" + encodeURIComponent(tabCategory);
      if (keyword !== "") {
        newLink += "&q=" + encodeURIComponent(keyword);
      }
      tab.href = newLink;
    }

    if (totalPages > 1) {
      var pageList = document.createElement("ul");

      if (currentPage > 1) {
        pageList.appendChild(createPageButton("« Trước", currentPage - 1));
      }
      for (var p = 1; p <= totalPages; p++) {
        pageList.appendChild(createPageButton(String(p), p));
      }
      if (currentPage < totalPages) {
        pageList.appendChild(createPageButton("Sau »", currentPage + 1));
      }

      paginationBox.appendChild(pageList);
    }

    function createPageButton(text, pageNumber) {
      var li = document.createElement("li");
      if (pageNumber === currentPage) {
        var span = document.createElement("span");
        span.className = "active";
        span.setAttribute("aria-current", "page");
        span.textContent = text;
        li.appendChild(span);
      } else {
        var pageParams = new URLSearchParams(window.location.search);
        pageParams.set("page", pageNumber);
        var link = document.createElement("a");
        link.href = "?" + pageParams.toString();
        link.textContent = text;
        li.appendChild(link);
      }
      return li;
    }
  }

  // ===== 2. KIỂM TRA FORM GỬI CÂU HỎI =====
  var form = document.getElementById("ask-form");
  if (!form) return;

  var nameInput = document.getElementById("asker_name");
  var emailInput = document.getElementById("asker_email");
  var questionInput = document.getElementById("question");
  var charCount = document.getElementById("question-count");
  var successBox = document.getElementById("ask-success");

  function showError(input, message) {
    var group = input.closest(".form-group");
    var errorText = group.querySelector(".error-text");
    errorText.textContent = message;
    group.classList.toggle("has-error", message !== "");
  }

  function checkName() {
    var name = nameInput.value.trim();
    if (name.length < 2 || name.length > 100) {
      showError(nameInput, "Họ tên phải từ 2 đến 100 ký tự.");
      return false;
    }
    showError(nameInput, "");
    return true;
  }

  function checkEmail() {
    var email = emailInput.value.trim();
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    if (!emailPattern.test(email)) {
      showError(emailInput, "Email không hợp lệ.");
      return false;
    }
    showError(emailInput, "");
    return true;
  }

  function checkQuestion() {
    var question = questionInput.value.trim();
    if (question.length < 10 || question.length > 500) {
      showError(questionInput, "Câu hỏi phải từ 10 đến 500 ký tự.");
      return false;
    }
    showError(questionInput, "");
    return true;
  }

  function updateCharCount() {
    charCount.textContent = questionInput.value.length;
  }

  nameInput.addEventListener("blur", checkName);
  emailInput.addEventListener("blur", checkEmail);
  questionInput.addEventListener("blur", checkQuestion);
  questionInput.addEventListener("input", updateCharCount);
  updateCharCount();

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    successBox.hidden = true;

    var nameOk = checkName();
    var emailOk = checkEmail();
    var questionOk = checkQuestion();

    if (nameOk && emailOk && questionOk) {
      successBox.hidden = false;
      form.reset();
      updateCharCount();
    } else {
      var firstError = form.querySelector(
        ".has-error input, .has-error textarea"
      );
      if (firstError) firstError.focus();
    }
  });
});