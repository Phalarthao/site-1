<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
  http_response_code(204);
  exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
  http_response_code(405);
  echo json_encode(['error' => 'Method not allowed']);
  exit;
}

$input = json_decode((string) file_get_contents('php://input'), true);
if (!is_array($input)) {
  http_response_code(400);
  echo json_encode(['error' => 'Invalid payload']);
  exit;
}

$domain = strtolower(trim((string) ($input['domain'] ?? '')));
$path = trim((string) ($input['path'] ?? '/'));
$referrer = trim((string) ($input['referrer'] ?? ''));
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';
$ip = $_SERVER['REMOTE_ADDR'] ?? '';

if ($domain === '' || !in_array($domain, ALLOWED_HOSTS, true)) {
  http_response_code(403);
  echo json_encode(['error' => 'Domain not allowed']);
  exit;
}

$day = (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d');
$visitorHash = hash_hmac('sha256', $day . '|' . $ip . '|' . $userAgent, ANALYTICS_SALT);

$pdo = db();
$pdo->beginTransaction();
try {
  $stmt = $pdo->prepare(
    'INSERT INTO pageviews (day, domain, path, views, uniques)
     VALUES (:day, :domain, :path, 1, 0)
     ON CONFLICT(day, domain, path) DO UPDATE SET views = views + 1'
  );
  $stmt->execute([
    ':day' => $day,
    ':domain' => $domain,
    ':path' => $path
  ]);

  $uniqueStmt = $pdo->prepare(
    'INSERT OR IGNORE INTO visitors (day, domain, path, visitor_hash)
     VALUES (:day, :domain, :path, :hash)'
  );
  $uniqueStmt->execute([
    ':day' => $day,
    ':domain' => $domain,
    ':path' => $path,
    ':hash' => $visitorHash
  ]);

  if ($uniqueStmt->rowCount() > 0) {
    $pdo->prepare(
      'UPDATE pageviews SET uniques = uniques + 1 WHERE day = :day AND domain = :domain AND path = :path'
    )->execute([
      ':day' => $day,
      ':domain' => $domain,
      ':path' => $path
    ]);
  }

  $pdo->commit();
} catch (Throwable $e) {
  $pdo->rollBack();
  http_response_code(500);
  echo json_encode(['error' => 'Server error']);
  exit;
}

echo json_encode([
  'ok' => true,
  'referrer' => $referrer !== ''
]);
