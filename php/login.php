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

if (isset($_GET['logout'])) {
    session_start();
    $_SESSION = [];
    session_destroy();
    header('Location: ../index.html');
    exit;
}

$message = '';
$status = 200;

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Allow: POST');
    $message = 'Please use the log-in form.';
    $status = 405;
} else {
    $login = text($_POST, 'login');
    if ($login == '') {
        $login = text($_POST, 'email');
    }
    $password = text($_POST, 'password');

    if ($login == '' || $password == '') {
        $message = 'Please enter your email and password.';
        $status = 400;
    } else {
        try {
            $db = new SQLite3($db_file, SQLITE3_OPEN_READWRITE);
            $db->enableExceptions(true);
            $db->exec('PRAGMA foreign_keys = ON');
        } catch (Exception $e) {
            error_log('Playbase database error: ' . $e->getMessage());
            http_response_code(500);
            die('Sorry, the database is not available right now.');
        }

        $stmt = $db->prepare(
            'SELECT id, username, password_hash FROM users
             WHERE lower(email) = lower(:login) OR lower(username) = lower(:login)'
        );
        $stmt->bindValue(':login', $login, SQLITE3_TEXT);
        $user = $stmt->execute()->fetchArray(SQLITE3_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash'])) {
            $message = 'Incorrect email or password.';
            $status = 401;
        } else {
            session_start();
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            header('Location: ../index.html');
            exit;
        }
    }
}

http_response_code($status);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log in | Playbase</title>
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
    <section class="container page-title">
      <h1>Could not log in</h1>
    </section>
    <section class="container section" style="padding-top:0">
      <div class="panel">
        <p><?= e($message) ?></p>
        <p><a class="btn" href="../login.html">Back to log in</a></p>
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
</body>
</html>
