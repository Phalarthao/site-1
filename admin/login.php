<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

if (is_logged_in()) {
  header('Location: dashboard.php', true, 302);
  exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = sanitize_email($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  $token = $_POST['csrf_token'] ?? '';
  $ip = $_SERVER['REMOTE_ADDR'] ?? '';

  if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    $error = 'Invalid session token.';
  } elseif (is_rate_limited($email, $ip)) {
    $error = 'Too many attempts. Try again in 10 minutes.';
  } else {
    log_attempt($email, $ip);
    if ($email === ADMIN_EMAIL && ADMIN_PASSWORD_HASH !== 'CHANGE_ME' && password_verify($password, ADMIN_PASSWORD_HASH)) {
      session_regenerate_id(true);
      $_SESSION['auth'] = true;
      $_SESSION['email'] = $email;
      header('Location: dashboard.php', true, 302);
      exit;
    }
    $error = 'Invalid credentials.';
  }
}
?>
<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Phalarthao Admin Login</title>
    <link
      href="https://fonts.googleapis.com/css2?family=Sora:wght@400;600;700&family=Source+Sans+3:wght@300;400;500;600&display=swap"
      rel="stylesheet"
    />
    <link rel="stylesheet" href="admin.css" />
  </head>
  <body class="auth-page">
    <main class="auth-card">
      <h1>Admin Login</h1>
      <p>Sign in to access analytics.</p>

      <?php if ($error): ?>
        <div class="alert"><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div>
      <?php endif; ?>

      <form method="post" class="auth-form">
        <label>
          Email
          <input type="email" name="email" required autocomplete="email" />
        </label>
        <label>
          Password
          <input type="password" name="password" required autocomplete="current-password" />
        </label>
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>" />
        <button type="submit">Log in</button>
      </form>
    </main>
  </body>
</html>
