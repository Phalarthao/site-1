<?php

declare(strict_types=1);

$plain = $argv[1] ?? '';
if ($plain === '') {
  fwrite(STDERR, "Usage: php generate_hash.php your-password\n");
  exit(1);
}

echo password_hash($plain, PASSWORD_DEFAULT) . PHP_EOL;
