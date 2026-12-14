// Renders product cards on three pages:
//   index.html    -> #featured-grid (top-rated games)
//   products.html -> #catalog-grid with genre filters and sorting
//   search.html   -> #search-results, instant results while you type
// Each block only runs if its container exists on the current page.

document.addEventListener("DOMContentLoaded", () => {
  renderFeatured();
  setupCatalog();
  setupInstantSearch();
});

// ---------- Homepage ----------
// Staff picks show our short note under each game, and the genre list
// links into the catalog with that genre already selected.
function renderFeatured() {
  const grid = document.getElementById("featured-grid");
  if (!grid) return;
  grid.innerHTML = STAFF_PICKS.map(id => productCardHtml(findProduct(id), true)).join("");

  // Three cases leaning on the shelf in the hero.
  const shelf = document.getElementById("hero-shelf");
  if (shelf) shelf.innerHTML = [3, 1, 7].map(id => coverHtml(findProduct(id))).join("");

  const genres = document.getElementById("genre-list");
  if (genres) {
    genres.innerHTML = GENRES.map(g => {
      const count = PRODUCTS.filter(p => p.genre === g).length;
      return `<li><a href="products.html?genre=${encodeURIComponent(g)}">${g}</a> <span>${count}</span></li>`;
    }).join("");
  }
}

// ---------- Catalog ----------
function setupCatalog() {
  const grid = document.getElementById("catalog-grid");
  if (!grid) return;

  const chips = document.getElementById("genre-chips");
  const sortSelect = document.getElementById("sort");
  const countLabel = document.getElementById("catalog-count");
  // A genre link from the homepage opens the catalog already filtered.
  const fromUrl = new URLSearchParams(location.search).get("genre");
  let activeGenre = GENRES.includes(fromUrl) ? fromUrl : "All";

  // One filter button per genre, plus "All".
  chips.innerHTML = ["All", ...GENRES]
    .map(g => `<button type="button" class="chip${g === activeGenre ? " active" : ""}" data-genre="${g}">${g}</button>`)
    .join("");

  chips.addEventListener("click", event => {
    const chip = event.target.closest(".chip");
    if (!chip) return;
    activeGenre = chip.dataset.genre;
    chips.querySelectorAll(".chip").forEach(c => c.classList.toggle("active", c === chip));
    draw();
  });

  sortSelect.addEventListener("change", draw);

  function draw() {
    let list = PRODUCTS.filter(p => activeGenre === "All" || p.genre === activeGenre);
    list = sortProducts(list, sortSelect.value);
    grid.innerHTML = list.map(p => productCardHtml(p)).join("");
    countLabel.textContent = `Showing ${list.length} of ${PRODUCTS.length}`;
  }

  draw();
}

function sortProducts(list, how) {
  const sorted = [...list];
  if (how === "price-asc") sorted.sort((a, b) => a.price - b.price);
  else if (how === "price-desc") sorted.sort((a, b) => b.price - a.price);
  else if (how === "newest") sorted.sort((a, b) => b.year - a.year);
  else sorted.sort((a, b) => a.title.localeCompare(b.title));
  return sorted;
}

// ---------- Search ----------
// The form itself submits to php/search.php, which searches the SQLite
// database. While the shopper types, this shows a preview from PRODUCTS.
function setupInstantSearch() {
  const form = document.getElementById("search-form");
  const results = document.getElementById("search-results");
  if (!form || !results) return;

  const genreSelect = form.elements.genre;
  genreSelect.innerHTML = `<option value="">All genres</option>` +
    GENRES.map(g => `<option value="${g}">${g}</option>`).join("");

  // Fill the form from the address bar (search.html?q=star), so links work.
  const params = new URLSearchParams(location.search);
  if (params.get("q")) form.elements.q.value = params.get("q");

  function draw() {
    const q = form.elements.q.value.trim().toLowerCase();
    const genre = genreSelect.value;
    const maxPrice = parseFloat(form.elements.max_price.value);

    const list = PRODUCTS.filter(p =>
      (!q || p.title.toLowerCase().includes(q) || p.description.toLowerCase().includes(q)) &&
      (!genre || p.genre === genre) &&
      (isNaN(maxPrice) || p.price <= maxPrice)
    );

    document.getElementById("result-count").textContent =
      list.length === PRODUCTS.length ? "All games" : `${list.length} game${list.length === 1 ? "" : "s"} found`;
    results.innerHTML = list.length
      ? list.map(p => productCardHtml(p)).join("")
      : `<p class="empty">Nothing matches that yet. Try a shorter word, or clear the genre and price.</p>`;
  }

  form.addEventListener("input", draw);
  draw();
}
