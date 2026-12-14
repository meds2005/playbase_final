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

$title = 'Could not create account';
$messages = [];
$success = false;
$status = 400;

if ($_SERVER['REQUEST_METHOD'] != 'POST') {
    header('Allow: POST');
    $title = 'Sign up';
    $messages[] = 'Please use the sign-up form to create an account.';
    $status = 405;
} else {
    $username = text($_POST, 'username');
    $name = text($_POST, 'name');
    $email = text($_POST, 'email');
    $phone = text($_POST, 'phone');
    $zip = text($_POST, 'zip');
    $password = text($_POST, 'password');
    $confirm = text($_POST, 'confirm_password');

    if ($username == '' || $email == '' || $phone == '' || $zip == '' || $password == '' || $confirm == '') {
        $messages[] = 'Please fill in all required fields.';
    }
    if ($username != '' && !preg_match('/^[A-Za-z0-9_]{3,20}$/', $username)) {
        $messages[] = 'Username must be 3-20 letters, numbers, or underscores.';
    }
    if (strlen($name) > 100) {
        $messages[] = 'Name must be 100 characters or fewer.';
    }
    if ($email != '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $messages[] = 'Please enter a valid email address.';
    }
    if ($phone != '' && strlen(preg_replace('/[^0-9]/', '', $phone)) != 10) {
        $messages[] = 'Phone number must have 10 digits.';
    }
    if ($zip != '' && !preg_match('/^\d{5}(-\d{4})?$/', $zip)) {
        $messages[] = 'ZIP code must be 5 digits (or ZIP+4, like 10003-1234).';
    }
    if ($password != '' && (strlen($password) < 8 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password))) {
        $messages[] = 'Password must be at least 8 characters with a letter and a number.';
    }
    if ($password != $confirm) {
        $messages[] = 'Passwords do not match.';
    }

    if (count($messages) == 0) {
        try {
            $db = new SQLite3($db_file, SQLITE3_OPEN_READWRITE);
            $db->enableExceptions(true);
            $db->exec('PRAGMA foreign_keys = ON');
        } catch (Exception $e) {
            error_log('Playbase database error: ' . $e->getMessage());
            http_response_code(500);
            die('Sorry, the database is not available right now.');
        }

        $stmt = $db->prepare('SELECT id FROM users WHERE lower(email) = lower(:email)');
        $stmt->bindValue(':email', $email, SQLITE3_TEXT);
        if ($stmt->execute()->fetchArray()) {
            $messages[] = 'That email is already registered.';
        }

        $stmt = $db->prepare('SELECT id FROM users WHERE lower(username) = lower(:username)');
        $stmt->bindValue(':username', $username, SQLITE3_TEXT);
        if ($stmt->execute()->fetchArray()) {
            $messages[] = 'That username is already taken.';
        }

        if (count($messages) > 0) {
            $status = 409;
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);

            try {
                $stmt = $db->prepare(
                    'INSERT INTO users (username, name, email, phone, zip, password_hash)
                     VALUES (:username, :name, :email, :phone, :zip, :hash)'
                );
                $stmt->bindValue(':username', $username, SQLITE3_TEXT);
                if ($name == '') {
                    $stmt->bindValue(':name', null);
                } else {
                    $stmt->bindValue(':name', $name, SQLITE3_TEXT);
                }
                $stmt->bindValue(':email', $email, SQLITE3_TEXT);
                $stmt->bindValue(':phone', $phone, SQLITE3_TEXT);
                $stmt->bindValue(':zip', $zip, SQLITE3_TEXT);
                $stmt->bindValue(':hash', $hash, SQLITE3_TEXT);
                $stmt->execute();

                $success = true;
                $status = 200;
                $title = 'Account created';
                $messages[] = 'Welcome to Playbase, ' . $username . '! Your account is ready.';
            } catch (Exception $e) {
                error_log('Playbase signup error: ' . $e->getMessage());
                $messages[] = 'That email or username may already be registered.';
                $status = 409;
            }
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
    <section class="container page-title">
      <h1><?= e($title) ?></h1>
    </section>
    <section class="container section" style="padding-top:0">
      <div class="panel">
        <?php foreach ($messages as $message): ?>
          <p><?= e($message) ?></p>
        <?php endforeach; ?>
        <p>
          <?php if ($success): ?>
            <a class="btn" href="../login.html">Log in</a>
          <?php else: ?>
            <a class="btn" href="../signup.html">Back to sign up</a>
          <?php endif; ?>
        </p>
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
