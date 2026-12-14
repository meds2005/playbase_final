// Shared behavior loaded on every page:
//   - the Cart helper (saved in the browser with localStorage)
//   - the mobile menu button
//   - the cart count badge in the navigation
//   - small helpers used by the other scripts

// ---------- Cart storage ----------
// The cart is an array of { id, qty } saved under one localStorage key.
// php/cart.php receives a copy of it when the shopper checks out.
const Cart = {
  KEY: "playbase_cart",

  // Read the cart. Returns [] if nothing is saved or storage is blocked.
  items() {
    try {
      const saved = JSON.parse(localStorage.getItem(this.KEY));
      return Array.isArray(saved) ? saved : [];
    } catch (e) {
      return [];
    }
  },

  save(items) {
    try {
      localStorage.setItem(this.KEY, JSON.stringify(items));
    } catch (e) {
      // Private browsing can block storage; the page still works for this visit.
    }
    updateCartBadge();
  },

  add(id, qty = 1) {
    const items = this.items();
    const line = items.find(i => i.id === id);
    if (line) {
      line.qty = Math.min(line.qty + qty, 10);
    } else {
      items.push({ id, qty });
    }
    this.save(items);
  },

  setQty(id, qty) {
    let items = this.items();
    if (qty <= 0) {
      items = items.filter(i => i.id !== id);
    } else {
      const line = items.find(i => i.id === id);
      if (line) line.qty = Math.min(qty, 10);
    }
    this.save(items);
  },

  remove(id) {
    this.save(this.items().filter(i => i.id !== id));
  },

  clear() {
    this.save([]);
  },

  // Total number of copies in the cart (for the badge).
  count() {
    return this.items().reduce((sum, i) => sum + i.qty, 0);
  }
};

// ---------- Helpers ----------
function formatPrice(amount) {
  return "$" + amount.toFixed(2);
}

// Escape text before putting it into HTML.
function escapeHtml(text) {
  const div = document.createElement("div");
  div.textContent = text;
  return div.innerHTML;
}

// Small pop-up message in the corner ("Added to cart", etc.).
function showToast(message) {
  let toast = document.getElementById("toast");
  if (!toast) {
    toast = document.createElement("div");
    toast.id = "toast";
    toast.className = "toast";
    toast.setAttribute("role", "status");
    document.body.appendChild(toast);
  }
  toast.textContent = message;
  toast.classList.add("show");
  clearTimeout(showToast.timer);
  showToast.timer = setTimeout(() => toast.classList.remove("show"), 2200);
}

function updateCartBadge() {
  document.querySelectorAll(".cart-count").forEach(badge => {
    const count = Cart.count();
    badge.textContent = count;
    badge.hidden = count === 0;
  });
}

// Cover art for a game. Uses the box art in images/covers. If a game has no
// image yet, it falls back to a colored case with the title printed on it.
function coverHtml(p, size = "") {
  if (p.cover) {
    return `<img class="cover cover-img ${size}" src="${p.cover}" alt="${escapeHtml(p.title)} cover art" loading="lazy">`;
  }
  return `
    <div class="cover pattern-${p.id % 4} ${size}" style="--c1:${p.colors[0]};--c2:${p.colors[1]}">
      <span class="cover-band">${escapeHtml(p.platform)}</span>
      <span class="cover-title">${escapeHtml(p.title)}</span>
    </div>`;
}

// Shared HTML for one product. Used by the homepage, catalog, and search.
// With showNote, our staff note replaces the description (homepage picks).
function productCardHtml(p, showNote = false) {
  const text = showNote && p.note
    ? `<p class="note">“${escapeHtml(p.note)}”</p>`
    : `<p class="desc">${escapeHtml(p.description)}</p>`;
  return `
    <article class="product">
      <div class="product-art">
        ${coverHtml(p)}
        <span class="sticker">${formatPrice(p.price)}</span>
      </div>
      <h3>${escapeHtml(p.title)}</h3>
      <p class="meta">${escapeHtml(p.genre)}, ${p.year}, on ${escapeHtml(p.platform)}</p>
      ${text}
      <button class="btn add-to-cart" data-id="${p.id}">Add to cart</button>
    </article>`;
}

// One click handler for every "Add to cart" button on the page,
// including buttons added later by search results.
document.addEventListener("click", event => {
  const button = event.target.closest(".add-to-cart");
  if (!button) return;
  const product = findProduct(button.dataset.id);
  if (!product) return;
  Cart.add(product.id);
  showToast(`${product.title} added to cart`);
});

// ---------- Page setup ----------
document.addEventListener("DOMContentLoaded", () => {
  // Mobile menu: the button shows and hides the nav links on small screens.
  const toggle = document.querySelector(".nav-toggle");
  const nav = document.getElementById("site-nav");
  if (toggle && nav) {
    toggle.addEventListener("click", () => {
      const open = nav.classList.toggle("open");
      toggle.setAttribute("aria-expanded", open);
    });
  }

  // Highlight the link for the current page.
  const page = location.pathname.split("/").pop() || "index.html";
  document.querySelectorAll("#site-nav a").forEach(link => {
    if (link.getAttribute("href") === page) link.setAttribute("aria-current", "page");
  });

  const year = document.getElementById("year");
  if (year) year.textContent = new Date().getFullYear();

  updateCartBadge();
});
