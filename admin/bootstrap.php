<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

define('APP_BOOTSTRAPPED', true);

if (FORCE_HTTPS && (!isset($_SERVER['HTTPS']) || $_SERVER['HTTPS'] === 'off')) {
  $host = $_SERVER['HTTP_HOST'] ?? '';
  $uri = $_SERVER['REQUEST_URI'] ?? '/';
  header('Location: https://' . $host . $uri, true, 302);
  exit;
}

ini_set('session.use_strict_mode', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Strict');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
  ini_set('session.cookie_secure', '1');
}

session_start();

$csrfToken = $_SESSION['csrf_token'] ?? bin2hex(random_bytes(32));
$_SESSION['csrf_token'] = $csrfToken;

function db(): PDO {
  static $pdo = null;
  if ($pdo) {
    return $pdo;
  }

  $pdo = new PDO('sqlite:' . DB_PATH, null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
  ]);

  $pdo->exec('PRAGMA journal_mode = WAL;');
  $pdo->exec('PRAGMA foreign_keys = ON;');

  $pdo->exec(
    'CREATE TABLE IF NOT EXISTS pageviews (
      day TEXT NOT NULL,
      domain TEXT NOT NULL,
      path TEXT NOT NULL,
      views INTEGER NOT NULL DEFAULT 0,
      uniques INTEGER NOT NULL DEFAULT 0,
      PRIMARY KEY (day, domain, path)
    );'
  );

  $pdo->exec(
    'CREATE TABLE IF NOT EXISTS visitors (
      day TEXT NOT NULL,
      domain TEXT NOT NULL,
      path TEXT NOT NULL,
      visitor_hash TEXT NOT NULL,
      PRIMARY KEY (day, domain, path, visitor_hash)
    );'
  );

  $pdo->exec(
    'CREATE TABLE IF NOT EXISTS login_attempts (
      email TEXT NOT NULL,
      ip TEXT NOT NULL,
      attempt_at INTEGER NOT NULL
    );'
  );

  return $pdo;
}

function is_logged_in(): bool {
  return !empty($_SESSION['auth']) && $_SESSION['auth'] === true;
}

function require_login(): void {
  if (!is_logged_in()) {
    header('Location: login.php', true, 302);
    exit;
  }
}

function sanitize_email(string $email): string {
  return strtolower(trim($email));
}

function is_rate_limited(string $email, string $ip): bool {
  $pdo = db();
  $window = time() - 600;
  $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM login_attempts WHERE attempt_at > :window AND (email = :email OR ip = :ip)');
  $stmt->execute([
    ':window' => $window,
    ':email' => $email,
    ':ip' => $ip
  ]);
  $count = (int) $stmt->fetchColumn();
  return $count >= 6;
}

function log_attempt(string $email, string $ip): void {
  $pdo = db();
  $stmt = $pdo->prepare('INSERT INTO login_attempts (email, ip, attempt_at) VALUES (:email, :ip, :attempt_at)');
  $stmt->execute([
    ':email' => $email,
    ':ip' => $ip,
    ':attempt_at' => time()
  ]);
}

function security_headers(): void {
  header('X-Frame-Options: DENY');
  header('X-Content-Type-Options: nosniff');
  header('Referrer-Policy: same-origin');
  header('Permissions-Policy: geolocation=()');
}

security_headers();
