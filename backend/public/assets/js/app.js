"use strict";

document.querySelectorAll("[data-password-toggle]").forEach((button) => {
  button.addEventListener("click", () => {
    const input = document.getElementById(button.dataset.passwordToggle);
    const visible = input.type === "password";
    input.type = visible ? "text" : "password";
    button.setAttribute("aria-pressed", String(visible));
    button.setAttribute(
      "aria-label",
      visible ? "Ẩn mật khẩu" : "Hiện mật khẩu"
    );
  });
});

const newPassword = document.getElementById("new-password");
const confirmPassword = document.getElementById("confirm-password");
function checkPassword() {
  const password = newPassword.value;
  const rules = {
    length:
      password.length >= 10 &&
      password.length <= 64 &&
      new TextEncoder().encode(password).length <= 72,
    upper: /[A-Z]/.test(password),
    lower: /[a-z]/.test(password),
    number: /[0-9]/.test(password),
  };
  Object.entries(rules).forEach(([rule, valid]) => {
    document
      .querySelector(`[data-rule="${rule}"]`)
      .classList.toggle("valid", valid);
  });
  newPassword.setCustomValidity(
    password && !rules.length
      ? "Mật khẩu cần 10–64 ký tự và không quá 72 byte."
      : ""
  );
  confirmPassword.setCustomValidity(
    confirmPassword.value && confirmPassword.value !== password
      ? "Xác nhận mật khẩu chưa khớp."
      : ""
  );
}
newPassword?.addEventListener("input", checkPassword);
confirmPassword?.addEventListener("input", checkPassword);

const profileForm = document.getElementById("profile-form");
if (profileForm) {
  const email = profileForm.elements.email;
  const original = profileForm.dataset.originalEmail || email.defaultValue;
  email.addEventListener("input", () => {
    profileForm.elements.current_password.required =
      email.value.trim().toLowerCase() !== original.toLowerCase();
  });
}

const avatarFile = document.getElementById("avatar-file");
if (avatarFile) {
  const preview = document.getElementById("avatar-preview");
  const original = preview.src;
  const message = document.getElementById("avatar-client-error");
  const filename = document.getElementById("avatar-filename");
  let objectURL;
  let selection = 0;
  avatarFile.addEventListener("change", async () => {
    const attempt = ++selection;
    const file = avatarFile.files[0];
    if (objectURL) URL.revokeObjectURL(objectURL);
    preview.src = original;
    avatarFile.setCustomValidity("");
    message.hidden = true;
    filename.textContent = "Chưa chọn ảnh mới.";
    if (!file) return;
    const error = (text) => {
      message.textContent = text;
      message.hidden = false;
      avatarFile.setCustomValidity(text);
      filename.textContent = "Chọn tệp khác để tiếp tục.";
    };
    if (
      !["image/jpeg", "image/png", "image/webp"].includes(file.type) ||
      file.size > 2097152 ||
      !file.size
    ) {
      error("Chọn ảnh JPG, PNG hoặc WebP có dung lượng tối đa 2 MB.");
      return;
    }
    objectURL = URL.createObjectURL(file);
    const image = new Image();
    image.onload = () => {
      if (attempt !== selection) return;
      const w = image.naturalWidth,
        h = image.naturalHeight;
      if (w < 32 || h < 32 || w > 4096 || h > 4096 || w * h > 8000000) {
        error(
          "Ảnh cần ít nhất 32 × 32 px, mỗi cạnh tối đa 4096 px và không quá 8 triệu điểm ảnh."
        );
        return;
      }
      preview.src = image.src;
      filename.textContent = `${file.name} · ${Math.ceil(
        file.size / 1024
      )} KB · ${w} × ${h} px`;
    };
    image.onerror = () => {
      if (attempt === selection)
        error("Không đọc được nội dung ảnh. Hãy chọn tệp khác.");
    };
    image.src = objectURL;
  });
  window.addEventListener("pagehide", () => {
    if (objectURL) URL.revokeObjectURL(objectURL);
  });
}

const menuToggle = document.getElementById("menu-toggle");
const sidebar = document.getElementById("admin-sidebar");
function closeMenu() {
  sidebar?.classList.remove("open");
  menuToggle?.setAttribute("aria-expanded", "false");
}
menuToggle?.addEventListener("click", () => {
  const open = sidebar.classList.toggle("open");
  menuToggle.setAttribute("aria-expanded", String(open));
});
document.addEventListener("click", (event) => {
  if (
    sidebar?.classList.contains("open") &&
    !sidebar.contains(event.target) &&
    !menuToggle.contains(event.target)
  )
    closeMenu();
});
document.addEventListener("keydown", (event) => {
  if (event.key === "Escape") closeMenu();
});

document
  .querySelectorAll('form input[name="action"][value="delete"]')
  .forEach((input) => {
    input.form?.addEventListener("submit", (event) => {
      if (!window.confirm("Bạn chắc chắn muốn xóa mục này? Thao tác không thể hoàn tác.")) {
        event.preventDefault();
      }
    });
  });

const confirmDialog = document.getElementById("confirm-dialog");
if (confirmDialog) {
  let pendingForm;
  document.querySelectorAll("form[data-confirm]").forEach((form) => {
    form.addEventListener("submit", (event) => {
      event.preventDefault();
      pendingForm = form;
      document.getElementById("confirm-message").textContent =
        form.dataset.confirm;
      confirmDialog.showModal();
      document.getElementById("cancel-confirm").focus();
    });
  });
  document.getElementById("cancel-confirm").addEventListener("click", () => {
    confirmDialog.close();
    pendingForm = null;
  });
  document.getElementById("accept-confirm").addEventListener("click", () => {
    if (pendingForm) {
      document.getElementById("accept-confirm").disabled = true;
      pendingForm.submit();
    }
  });
}

document
  .getElementById("copy-password")
  ?.addEventListener("click", async () => {
    const feedback = document.getElementById("copy-feedback");
    try {
      await navigator.clipboard.writeText(
        document.getElementById("temporary-password").textContent
      );
      feedback.textContent = "Đã sao chép mật khẩu tạm.";
    } catch (_) {
      feedback.textContent =
        "Không thể sao chép tự động. Hãy chọn và sao chép mật khẩu ở trên.";
    }
  });
