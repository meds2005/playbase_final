<?php

$db_file = getenv('HOME') . '/playbase-data/playbase.db';

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function text($data, $key) {
    if (isset($data[$key]) && is_string($data[$key])) {
        return trim($data[$key]);
    }
    return '';
}

try {
    $db = new SQLite3($db_file, SQLITE3_OPEN_READWRITE);
    $db->enableExceptions(true);
    $db->exec('PRAGMA foreign_keys = ON');
} catch (Exception $e) {
    error_log('Playbase database error: ' . $e->getMessage());
    http_response_code(500);
    die('Sorry, the database is not available right now.');
}

$genres = [];
$result = $db->query('SELECT DISTINCT genre FROM products ORDER BY genre');
while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $genres[] = $row['genre'];
}

$q = text($_GET, 'q');
$genre = text($_GET, 'genre');
$price = text($_GET, 'max_price');

$searched = isset($_GET['q']) || isset($_GET['genre']) || isset($_GET['max_price']);
$errors = [];
$games = [];

if ($searched) {
    if ($q == '' && $genre == '' && $price == '') {
        $errors[] = 'Type a game name or pick a genre.';
    }
    if (strlen($q) > 100) {
        $errors[] = 'Search words must be 100 characters or fewer.';
    }
    if ($genre != '' && !in_array($genre, $genres)) {
        $errors[] = 'Please pick a genre from the list.';
    }
    if ($price != '' && (!is_numeric($price) || $price < 1 || $price > 1000)) {
        $errors[] = 'Maximum price must be a number from 1 to 1000.';
    }
}

if ($searched && count($errors) == 0) {
    $max_price = 0;
    if ($price != '') {
        $max_price = (float) $price;
    }

    $stmt = $db->prepare(
        "SELECT id, name, description, platform, genre, price FROM products
         WHERE (name LIKE :q OR description LIKE :q)
           AND (:genre = '' OR genre = :genre)
           AND (:max_price = 0 OR price <= :max_price)
         ORDER BY name"
    );
    $stmt->bindValue(':q', '%' . $q . '%', SQLITE3_TEXT);
    $stmt->bindValue(':genre', $genre, SQLITE3_TEXT);
    $stmt->bindValue(':max_price', $max_price, SQLITE3_FLOAT);
    $result = $stmt->execute();
    while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
        $games[] = $row;
    }
}

if (!$searched) {
    $heading = 'Search the catalog';
} elseif (count($errors) > 0) {
    $heading = 'Check your search';
} elseif (count($games) == 1) {
    $heading = '1 game found';
} else {
    $heading = count($games) . ' games found';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Search | Playbase</title>
  <link rel="stylesheet" href="../css/style.css">
</head>
<body>
  <header class="site-header">
    <div class="container header-inner">
      <a class="logo" href="../index.html">Play<span>base</span></a>
      <button class="nav-toggle" aria-expanded="false" aria-controls="site-nav">Menu</button>
      <nav id="site-nav" aria-label="Main">
        <a href="../index.html">Home</a>
        <a href="../products.html">Catalog</a>
        <a href="../search.html" aria-current="page">Search</a>
        <a href="../game.html">Memory Game</a>
        <a href="../login.html">Log In</a>
        <a href="../cart.html" class="cart-link">Cart<span class="cart-count" hidden>0</span></a>
        <a href="../signup.html" class="nav-cta">Sign Up</a>
      </nav>
    </div>
  </header>

  <main>
    <section class="container page-title">
      <h1>Search</h1>
      <p>Look up a game by name or description, then narrow it by genre and price.</p>
    </section>

    <section class="container">
      <form id="search-form" class="panel search-panel" action="search.php" method="get" role="search" novalidate data-validate>
        <div class="field">
          <label for="q">Title or keyword</label>
          <input id="q" name="q" type="search" value="<?= e($q) ?>" placeholder="Try “zelda” or “racing”" autocomplete="off">
          <small class="error"></small>
        </div>
        <div class="field">
          <label for="genre">Genre</label>
          <select id="genre" name="genre">
            <option value="">All genres</option>
            <?php foreach ($genres as $g): ?>
              <option value="<?= e($g) ?>" <?php if ($g === $genre) echo 'selected'; ?>><?= e($g) ?></option>
            <?php endforeach; ?>
          </select>
          <small class="error"></small>
        </div>
        <div class="field">
          <label for="max_price">Spend up to ($)</label>
          <input id="max_price" name="max_price" type="number" min="1" max="1000" step="1" value="<?= e($price) ?>" placeholder="No limit">
          <small class="error"></small>
        </div>
        <button class="btn" type="submit">Search</button>
      </form>
    </section>

    <section class="section" style="padding-top:2.5rem">
      <div class="container">
        <div class="section-head"><h2 id="result-count"><?= e($heading) ?></h2></div>
        <div class="grid" id="search-results">
          <?php foreach ($errors as $message): ?>
            <p class="empty error"><?= e($message) ?></p>
          <?php endforeach; ?>

          <?php if (!$searched): ?>
            <p class="empty">Enter a word, pick a genre, or set a price limit, then press Search.</p>
          <?php elseif (count($errors) == 0 && count($games) == 0): ?>
            <p class="empty">Nothing matches that yet. Try a shorter word, or clear the genre and price.</p>
          <?php endif; ?>

          <?php foreach ($games as $game): ?>
            <article class="product">
              <div class="product-art" data-id="<?= (int) $game['id'] ?>">
                <span class="sticker">$<?= number_format($game['price'], 2) ?></span>
              </div>
              <h3><?= e($game['name']) ?></h3>
              <p class="meta"><?= e($game['genre']) ?> &middot; <?= e($game['platform']) ?></p>
              <p class="desc"><?= e($game['description']) ?></p>
              <button class="btn add-to-cart" type="button" data-id="<?= (int) $game['id'] ?>">Add to cart</button>
            </article>
          <?php endforeach; ?>
        </div>
      </div>
    </section>
  </main>

  <footer class="site-footer">
    <div class="container footer-inner">
      <p>&copy; <span id="year"></span> Playbase. Made by Medhya and Nadav for our web development class.</p>
      <p><a href="../products.html">Catalog</a><a href="../game.html">Memory Game</a><a href="../signup.html">Sign Up</a></p>
    </div>
  </footer>

  <script src="../js/products.js"></script>
  <script src="../js/main.js"></script>
  <script src="../js/validation.js"></script>
  <script>
    document.querySelectorAll(".product-art[data-id]").forEach(function (art) {
      var game = findProduct(art.dataset.id);
      if (game) art.insertAdjacentHTML("afterbegin", coverHtml(game));
    });
  </script>
</body>
</html>
