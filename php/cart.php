<?php

$db_file = getenv('HOME') . '/playbase-data/playbase.db';
$tax_rate = 0.08875;
$max_qty = 10;

function e($text) {
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function text($data, $key) {
    if (isset($data[$key]) && is_string($data[$key])) {
        return trim($data[$key]);
    }
    return '';
}

$errors = [];
$status = 400;
$title = 'Could not place your order';
$back_link = '../cart.html';
$back_text = 'Back to your cart';

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Allow: POST');
    $errors[] = 'Please place your order from the cart page.';
    $status = 405;
    $title = 'Checkout';
    $back_text = 'Go to your cart';
} else {
    $full_name = text($_POST, 'full_name');
    $email = text($_POST, 'email');
    $phone = text($_POST, 'phone');
    $address = text($_POST, 'address');
    $zip = text($_POST, 'zip');
    $cart_json = text($_POST, 'cart_json');

    if (!preg_match("/^[A-Za-z][A-Za-z' -]{1,49}$/", $full_name)) {
        $errors[] = 'Enter your full name (letters, spaces, apostrophes, and hyphens only).';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[0-9 ().-]+$/', $phone) || strlen(preg_replace('/[^0-9]/', '', $phone)) != 10) {
        $errors[] = 'Phone number mus have 10 digits.';
    }
    if (strlen($address) < 5 || strlen($address) > 100) {
        $errors[] = 'Enter your street address (5 to 100 characters).';
    }
    if (!preg_match('/^\d{5}(-\d{4})?$/', $zip)) {
        $errors[] = 'ZIP code must be 5 digits.';
    }

    $cart = json_decode($cart_json, true);

    if (!is_array($cart) || count($cart) == 0) {
        $errors = ['Add a game to your cart before checking out.'];
        $title = 'Your cart is empty';
        $back_link = '../products.html';
        $back_text = 'Browse games';
    } else {
        foreach ($cart as $line) {
            $valid = true;

            if (!is_array($line) || !isset($line['product_id']) || !isset($line['quantity'])) {
                $valid = false;
            } elseif (!is_numeric($line['product_id']) || !is_numeric($line['quantity'])) {
                $valid = false;
            } elseif ($line['product_id'] != (int) $line['product_id'] || $line['quantity'] != (int) $line['quantity']) {
                $valid = false;
            } elseif ($line['quantity'] < 1 || $line['quantity'] > $max_qty) {
                $valid = false;
            }

            if (!$valid) {
                $errors[] = 'Each game needs a valid product and a quantity from 1 to ' . $max_qty . '.';
                break;
            }
        }
    }

    if (count($errors) == 0) {
        try {
            $db = new SQLite3($db_file, SQLITE3_OPEN_READWRITE);
            $db->enableExceptions(true);
            $db->exec('PRAGMA foreign_keys = ON');
        } catch (Exception $e) {
            error_log('Playbase database error: ' . $e->getMessage());
            http_response_code(500);
            die('Sorry, the database is not available right now.');
        }

        $items = [];
        $subtotal = 0;
        foreach ($cart as $line) {
            $stmt = $db->prepare('SELECT id, name, platform, price FROM products WHERE id = :id');
            $stmt->bindValue(':id', (int) $line['product_id'], SQLITE3_INTEGER);
            $product = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

            if (!$product) {
                $errors[] = 'One of the games in your cart is no longer available.';
                break;
            }

            $quantity = (int) $line['quantity'];
            $line_total = round($product['price'] * $quantity, 2);
            $items[] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'platform' => $product['platform'],
                'price' => $product['price'],
                'quantity' => $quantity,
                'line_total' => $line_total,
            ];
            $subtotal = $subtotal + $line_total;
        }
    }

    if (count($errors) == 0) {
        $subtotal = round($subtotal, 2);
        $tax = round($subtotal * $tax_rate, 2);
        $total = round($subtotal + $tax, 2);

        session_start();
        $user_id = null;
        if (isset($_SESSION['user_id'])) {
            $user_id = (int) $_SESSION['user_id'];
        }

        try {
            $db->exec('BEGIN');

            $stmt = $db->prepare(
                'INSERT INTO orders (user_id, full_name, email, phone, address, zip, total)
                 VALUES (:user_id, :full_name, :email, :phone, :address, :zip, :total)'
            );
            $stmt->bindValue(':user_id', $user_id);
            $stmt->bindValue(':full_name', $full_name, SQLITE3_TEXT);
            $stmt->bindValue(':email', $email, SQLITE3_TEXT);
            $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
            $stmt->bindValue(':address', $address, SQLITE3_TEXT);
            $stmt->bindValue(':zip', $zip, SQLITE3_TEXT);
            $stmt->bindValue(':total', $total, SQLITE3_FLOAT);
            $stmt->execute();
            $order_id = $db->lastInsertRowID();

            foreach ($items as $item) {
                $stmt = $db->prepare(
                    'INSERT INTO order_items (order_id, product_id, quantity, price)
                     VALUES (:order_id, :product_id, :quantity, :price)'
                );
                $stmt->bindValue(':order_id', $order_id, SQLITE3_INTEGER);
                $stmt->bindValue(':product_id', $item['id'], SQLITE3_INTEGER);
                $stmt->bindValue(':quantity', $item['quantity'], SQLITE3_INTEGER);
                $stmt->bindValue(':price', $item['price'], SQLITE3_FLOAT);
                $stmt->execute();
            }

            $db->exec('COMMIT');
            $order_date = $db->querySingle('SELECT order_date FROM orders WHERE id = ' . (int) $order_id);
        } catch (Exception $e) {
            $db->exec('ROLLBACK');
            error_log('Playbase checkout error: ' . $e->getMessage());
            $errors[] = 'Something went wrong and your order was not saved. Please try again.';
            $status = 500;
        }
    }
}

if (count($errors) > 0) {
    http_response_code($status);
} else {
    $title = 'Order confirmed';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title) ?> | Playbase</title>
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
        <a href="../search.html">Search</a>
        <a href="../game.html">Memory Game</a>
        <a href="../login.html">Log In</a>
        <a href="../cart.html" class="cart-link">Cart<span class="cart-count" hidden>0</span></a>
        <a href="../signup.html" class="nav-cta">Sign Up</a>
      </nav>
    </div>
  </header>

  <main>
<?php if (count($errors) > 0): ?>
    <section class="container page-title">
      <h1><?= e($title) ?></h1>
    </section>
    <section class="container section" style="padding-top:0">
      <div class="panel">
        <?php foreach ($errors as $message): ?>
          <p class="error"><?= e($message) ?></p>
        <?php endforeach; ?>
        <p><a class="btn" href="<?= e($back_link) ?>"><?= e($back_text) ?></a></p>
      </div>
    </section>
<?php else: ?>
    <section class="container page-title">
      <h1>Thank you, <?= e(strtok($full_name, ' ')) ?>!</h1>
      <p>Your order is confirmed.</p>
    </section>

    <section class="container section" style="padding-top:0">
      <div class="panel">
        <h2>Order #<?= (int) $order_id ?></h2>
        <p class="meta">Placed <?= e($order_date) ?> UTC &middot; Confirmation for <?= e($email) ?></p>

        <table class="cart-table">
          <thead>
            <tr><th>Game</th><th>Price</th><th>Quantity</th><th>Total</th></tr>
          </thead>
          <tbody>
            <?php foreach ($items as $item): ?>
              <tr>
                <td data-label="Game">
                  <div class="cart-game">
                    <span class="mini-cover" data-id="<?= (int) $item['id'] ?>" aria-hidden="true"></span>
                    <div>
                      <strong><?= e($item['name']) ?></strong>
                      <small><?= e($item['platform']) ?></small>
                    </div>
                  </div>
                </td>
                <td data-label="Price">$<?= number_format($item['price'], 2) ?></td>
                <td data-label="Quantity"><?= (int) $item['quantity'] ?></td>
                <td data-label="Total">$<?= number_format($item['line_total'], 2) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>

        <div style="max-width:22rem; margin-left:auto; margin-top:1.5rem">
          <div class="summary-row"><span>Subtotal</span><span>$<?= number_format($subtotal, 2) ?></span></div>
          <div class="summary-row"><span>NY sales tax (8.875%)</span><span>$<?= number_format($tax, 2) ?></span></div>
          <div class="summary-row total"><span>Total</span><span>$<?= number_format($total, 2) ?></span></div>
        </div>

        <p><a class="btn" href="../products.html">Keep shopping</a></p>
      </div>
    </section>
<?php endif; ?>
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
<?php if (count($errors) == 0): ?>
  <script>
    Cart.clear();
    document.querySelectorAll(".mini-cover[data-id]").forEach(function (box) {
      var game = findProduct(box.dataset.id);
      if (game) box.innerHTML = coverHtml(game, "cover-small");
    });
  </script>
<?php endif; ?>
</body>
</html>
