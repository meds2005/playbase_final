// Shopping cart page (cart.html).
// Shows each game in the cart with quantity buttons, line totals,
// subtotal, NY sales tax, and the order total. At checkout the cart
// is copied into a hidden field and the form posts to php/cart.php.

const TAX_RATE = 0.08875; // New York City sales tax

document.addEventListener("DOMContentLoaded", () => {
  const body = document.getElementById("cart-body");
  if (!body) return;

  // Quantity buttons and remove links all go through one listener.
  body.addEventListener("click", event => {
    const button = event.target.closest("button[data-action]");
    if (!button) return;
    const id = Number(button.dataset.id);
    const line = Cart.items().find(i => i.id === id);
    if (!line) return;

    if (button.dataset.action === "plus") Cart.setQty(id, line.qty + 1);
    if (button.dataset.action === "minus") Cart.setQty(id, line.qty - 1);
    if (button.dataset.action === "remove") Cart.remove(id);
    renderCart();
  });

  document.getElementById("clear-cart").addEventListener("click", () => {
    Cart.clear();
    renderCart();
  });

  // Before the checkout form is sent, put the cart into the hidden field.
  // validation.js checks the shopper's details first and stops the submit
  // if anything is wrong.
  const checkout = document.getElementById("checkout-form");
  checkout.addEventListener("submit", event => {
    const items = Cart.items();
    if (items.length === 0) {
      event.preventDefault();
      showToast("Add a game before checking out");
      return;
    }
    checkout.elements.cart_json.value = JSON.stringify(
      items.map(i => {
        const p = findProduct(i.id);
        return { product_id: i.id, title: p.title, price: p.price, quantity: i.qty };
      })
    );
    checkout.elements.order_total.value = totals().total.toFixed(2);
  });

  renderCart();
});

// Work out subtotal, tax, and total from the current cart.
function totals() {
  const subtotal = Cart.items().reduce((sum, i) => {
    const p = findProduct(i.id);
    return p ? sum + p.price * i.qty : sum;
  }, 0);
  const tax = subtotal * TAX_RATE;
  return { subtotal, tax, total: subtotal + tax };
}

function renderCart() {
  const items = Cart.items().filter(i => findProduct(i.id));
  const body = document.getElementById("cart-body");
  const layout = document.getElementById("cart-layout");
  const empty = document.getElementById("cart-empty");

  layout.hidden = items.length === 0;
  empty.hidden = items.length > 0;

  body.innerHTML = items.map(i => {
    const p = findProduct(i.id);
    return `
      <tr>
        <td data-label="Game">
          <div class="cart-game">
            <span class="mini-cover" aria-hidden="true">${coverHtml(p, "cover-small")}</span>
            <div>
              <strong>${escapeHtml(p.title)}</strong>
              <small>${escapeHtml(p.platform)}</small>
            </div>
          </div>
        </td>
        <td data-label="Price">${formatPrice(p.price)}</td>
        <td data-label="Quantity">
          <div class="qty">
            <button type="button" data-action="minus" data-id="${p.id}" aria-label="One fewer ${escapeHtml(p.title)}">−</button>
            <span>${i.qty}</span>
            <button type="button" data-action="plus" data-id="${p.id}" aria-label="One more ${escapeHtml(p.title)}" ${i.qty >= 10 ? "disabled" : ""}>+</button>
          </div>
        </td>
        <td data-label="Total">${formatPrice(p.price * i.qty)}</td>
        <td><button type="button" class="link-btn" data-action="remove" data-id="${p.id}">Remove</button></td>
      </tr>`;
  }).join("");

  const t = totals();
  document.getElementById("subtotal").textContent = formatPrice(t.subtotal);
  document.getElementById("tax").textContent = formatPrice(t.tax);
  document.getElementById("total").textContent = formatPrice(t.total);
}
