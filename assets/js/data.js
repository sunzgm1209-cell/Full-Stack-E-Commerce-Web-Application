/* Dữ liệu giao diện mẫu. Không thay thế PHP/MySQL hoặc phân quyền phía server. */
"use strict";
(function () {
  const categories = {
    keyboard: "Bàn phím cơ",
    mouse: "Chuột gaming",
    audio: "Tai nghe & âm thanh",
    controller: "Tay cầm",
    accessory: "Phụ kiện setup",
  };
  const rows = [
    [
      "nova-k75",
      "Bàn phím cơ NOVA K75",
      "NVA-K75",
      "NOVA",
      "keyboard",
      1490000,
      1790000,
      24,
      "keyboard",
      "75% layout · Hot-swap · 3 chế độ",
      "Trắng / Cam",
      "USB-C / Bluetooth / 2.4GHz",
      "Nổi bật",
    ],
    [
      "pulse-x1",
      "Chuột gaming PULSE X1",
      "PLS-X1",
      "PULSE",
      "mouse",
      890000,
      1090000,
      35,
      "mouse",
      "56g siêu nhẹ · 26.000 DPI",
      "Đen / Cam",
      "USB-C / 2.4GHz",
      "Bán chạy",
    ],
    [
      "vortex-h7",
      "Tai nghe gaming VORTEX H7",
      "VTX-H7",
      "VORTEX",
      "audio",
      1290000,
      1490000,
      18,
      "headset",
      "Âm thanh vòm · Micro chống ồn",
      "Đen",
      "USB-C / 3.5mm",
      "Mới",
    ],
    [
      "core-hub7",
      "Hub USB-C CORE 7-in-1",
      "COR-HUB7",
      "CORE",
      "accessory",
      650000,
      790000,
      42,
      "hub",
      "7 cổng kết nối · HDMI · USB-C PD",
      "Xám",
      "USB-C",
      "",
    ],
    [
      "nova-t68",
      "Bàn phím cơ NOVA T68",
      "NVA-T68",
      "NOVA",
      "keyboard",
      1190000,
      1390000,
      16,
      "keyboard-dark",
      "65% layout · Gasket mount",
      "Xám đen",
      "USB-C / Bluetooth",
      "",
    ],
    [
      "pulse-padpro",
      "Tay cầm PULSE Pad Pro",
      "PLS-PADPRO",
      "PULSE",
      "controller",
      990000,
      1190000,
      21,
      "controller",
      "Hall Effect · Rung kép · Đa nền tảng",
      "Trắng / Cam",
      "USB-C / Bluetooth",
      "Nổi bật",
    ],
    [
      "core-matxl",
      "Lót chuột CORE Deskmat XL",
      "COR-MATXL",
      "CORE",
      "accessory",
      290000,
      390000,
      60,
      "deskmat",
      "900 × 400 mm · Viền may · Chống trượt",
      "Đen / Cam",
      "Không áp dụng",
      "",
    ],
    [
      "pulse-air",
      "Chuột không dây PULSE Air",
      "PLS-AIR",
      "PULSE",
      "mouse",
      590000,
      690000,
      28,
      "mouse-white",
      "62g · Thiết kế công thái học",
      "Trắng",
      "Bluetooth / 2.4GHz",
      "Mới",
    ],
    [
      "vortex-s2",
      "Loa để bàn VORTEX S2",
      "VTX-S2",
      "VORTEX",
      "audio",
      790000,
      990000,
      13,
      "speaker",
      "Âm thanh stereo · Gọn gàng cho setup",
      "Đen",
      "USB / 3.5mm",
      "",
    ],
    [
      "core-stand",
      "Giá đỡ laptop CORE Lift",
      "COR-LIFT",
      "CORE",
      "accessory",
      450000,
      550000,
      37,
      "stand",
      "Hợp kim nhôm · Thoáng khí",
      "Bạc",
      "Không áp dụng",
      "",
    ],
    [
      "nova-k98",
      "Bàn phím cơ NOVA K98",
      "NVA-K98",
      "NOVA",
      "keyboard",
      1890000,
      2190000,
      9,
      "keyboard",
      "98 phím · Núm xoay · Hot-swap",
      "Trắng / Cam",
      "USB-C / Bluetooth / 2.4GHz",
      "",
    ],
    [
      "vortex-h3",
      "Tai nghe VORTEX H3 Lite",
      "VTX-H3",
      "VORTEX",
      "audio",
      490000,
      590000,
      0,
      "headset",
      "Đệm tai mềm · Micro tháo rời",
      "Đen",
      "3.5mm",
      "",
    ],
    [
      "pulse-x2",
      "Chuột gaming PULSE X2 Pro",
      "PLS-X2P",
      "PULSE",
      "mouse",
      1690000,
      1890000,
      11,
      "mouse",
      "49g · Cảm biến quang học · 4K polling",
      "Đen / Cam",
      "USB-C / 2.4GHz",
      "Mới",
    ],
    [
      "core-hub4",
      "Hub USB-C CORE Mini 4",
      "COR-HUB4",
      "CORE",
      "accessory",
      350000,
      450000,
      30,
      "hub",
      "4 cổng USB · Vỏ nhôm nhỏ gọn",
      "Xám",
      "USB-C",
      "",
    ],
    [
      "nova-k87",
      "Bàn phím cơ NOVA K87",
      "NVA-K87",
      "NOVA",
      "keyboard",
      990000,
      1190000,
      19,
      "keyboard-dark",
      "TKL layout · LED trắng · Hot-swap",
      "Xám đen",
      "USB-C",
      "",
    ],
    [
      "pulse-padmini",
      "Tay cầm PULSE Pad Mini",
      "PLS-PADMINI",
      "PULSE",
      "controller",
      690000,
      790000,
      15,
      "controller",
      "Gọn nhẹ · Đa nền tảng · Pin 12 giờ",
      "Trắng / Cam",
      "USB-C / Bluetooth",
      "",
    ],
    [
      "core-matm",
      "Lót chuột CORE Deskmat M",
      "COR-MATM",
      "CORE",
      "accessory",
      190000,
      250000,
      48,
      "deskmat",
      "450 × 400 mm · Cao su chống trượt",
      "Đen / Cam",
      "Không áp dụng",
      "",
    ],
    [
      "vortex-s4",
      "Loa Bluetooth VORTEX S4",
      "VTX-S4",
      "VORTEX",
      "audio",
      1590000,
      1790000,
      8,
      "speaker",
      "Stereo · Bluetooth · Điều chỉnh bass",
      "Đen",
      "Bluetooth / USB / 3.5mm",
      "Nổi bật",
    ],
  ];
  const products = rows.map((r, index) => ({
    id: r[0],
    name: r[1],
    sku: r[2],
    brand: r[3],
    category: r[4],
    price: r[5],
    oldPrice: r[6],
    stock: r[7],
    image: `assets/images/${r[8]}.svg`,
    features: r[9],
    color: r[10],
    connection: r[11],
    badge: r[12],
    warranty: 12,
    active: true,
    createdAt: Date.UTC(2026, 10, 1 + index),
    description: `${r[1]} là mảnh ghép dành cho góc làm việc và giải trí của bạn. ${r[9]}. Thiết kế chú trọng sự tiện dụng, giúp bạn hoàn thiện bộ phụ kiện theo phong cách riêng. Thông tin và giá trên website là dữ liệu minh họa của bài tập lớn.`,
  }));
  const snapshot = (p, quantity) => ({
    productId: p.id,
    name: p.name,
    sku: p.sku,
    price: p.price,
    quantity,
    image: p.image,
  });
  const customers = [
    "Nguyễn Minh An",
    "Trần Gia Huy",
    "Lê Hoàng Nam",
    "Phạm Ngọc Linh",
    "Võ Tuấn Anh",
    "Đặng Thanh Hà",
    "Bùi Quang Minh",
    "Ngô Hải Yến",
    "Đỗ Đức Anh",
    "Hoàng Thảo Vy",
    "Lý Minh Khang",
    "Phan Bảo Ngọc",
  ];
  const orderStatuses = {
    pending: "Chờ xác nhận",
    confirmed: "Đã xác nhận",
    shipping: "Đang giao",
    completed: "Hoàn thành",
    cancelled: "Đã hủy",
  };
  const cartStatuses = {
    active: "Đang hoạt động",
    contacted: "Đã liên hệ",
    converted: "Đã tạo đơn",
    abandoned: "Đã bỏ giỏ",
  };
  const orders = customers.map((name, i) => ({
    id: `GB-${String(1001 + i)}`,
    createdAt: Date.UTC(2026, 10, 13 - i, 3 + (i % 8)),
    customer: {
      name,
      phone: `090000${String(i + 1).padStart(4, "0")}`,
      email: `khach${i + 1}@example.com`,
      address: "Địa chỉ minh họa, Thành phố Hồ Chí Minh",
      note: "",
    },
    items: [
      snapshot(products[i % products.length], i % 3 === 0 ? 2 : 1),
      ...(i % 2 === 0
        ? [snapshot(products[(i + 6) % products.length], 1)]
        : []),
    ],
    shipping: 30000,
    status: Object.keys(orderStatuses)[i % 5],
  }));
  const managedCarts = customers
    .slice(0, 10)
    .map((name, i) => ({
      id: `GH-${String(2001 + i)}`,
      updatedAt: Date.UTC(2026, 10, 13 - i, 5),
      customer: name,
      items: [snapshot(products[(i + 2) % products.length], 1)],
      status: Object.keys(cartStatuses)[i % 4],
    }));
  const seed = { version: 1, products, cart: [], orders, managedCarts };
  const key = "gearbyte.demo.v1";
  const clone = (value) => JSON.parse(JSON.stringify(value));
  const imageSafe = (src) =>
    typeof src === "string" &&
    (/^assets\/images\/[a-z0-9-]+\.svg$/.test(src) ||
      /^data:image\/(png|jpeg|webp);base64,[A-Za-z0-9+/=]+$/.test(src));
  let state = clone(seed);
  let storageWarning = "";
  try {
    const saved = localStorage.getItem(key);
    if (saved) {
      const parsed = JSON.parse(saved);
      const validProduct = (p) =>
        p &&
        typeof p.id === "string" &&
        typeof p.name === "string" &&
        typeof p.sku === "string" &&
        p.category in categories &&
        Number.isInteger(p.price) &&
        p.price >= 1000 &&
        Number.isInteger(p.stock) &&
        p.stock >= 0 &&
        imageSafe(p.image) &&
        typeof p.active === "boolean";
      if (
        parsed.version !== 1 ||
        !Array.isArray(parsed.products) ||
        !parsed.products.every(validProduct) ||
        !Array.isArray(parsed.cart) ||
        !parsed.cart.every(
          (x) =>
            x &&
            typeof x.productId === "string" &&
            Number.isInteger(x.quantity) &&
            x.quantity > 0
        ) ||
        !Array.isArray(parsed.orders) ||
        !Array.isArray(parsed.managedCarts)
      )
        throw Error("Dữ liệu mẫu không hợp lệ");
      state = parsed;
    }
  } catch (_) {
    storageWarning =
      "Không đọc được dữ liệu đã lưu. Đang dùng bộ dữ liệu mẫu ban đầu.";
  }
  window.Gear = {
    categories,
    orderStatuses,
    cartStatuses,
    key,
    storageWarning,
    imageSafe,
    get state() {
      return state;
    },
    commit(mutator) {
      const next = clone(state);
      mutator(next);
      try {
        localStorage.setItem(key, JSON.stringify(next));
        state = next;
        return true;
      } catch (_) {
        window.Gear.toast?.(
          "Không thể lưu dữ liệu. Bộ nhớ trình duyệt có thể đã đầy hoặc bị chặn. Hãy thử ảnh nhỏ hơn."
        );
        return false;
      }
    },
    snapshot,
    syncCart(next) {
      const existing = next.managedCarts.find((x) => x.id === "GH-LOCAL");
      const items = next.cart
        .map((row) => {
          const p = next.products.find((p) => p.id === row.productId);
          return p ? snapshot(p, row.quantity) : null;
        })
        .filter(Boolean);
      if (!items.length) {
        next.managedCarts = next.managedCarts.filter(
          (x) => x.id !== "GH-LOCAL"
        );
        return;
      }
      const cart = {
        id: "GH-LOCAL",
        updatedAt: Date.now(),
        customer: "Khách trên trình duyệt này",
        items,
        status: existing?.status || "active",
      };
      const index = next.managedCarts.findIndex((x) => x.id === "GH-LOCAL");
      if (index < 0) next.managedCarts.unshift(cart);
      else next.managedCarts[index] = cart;
    },
  };
})();
