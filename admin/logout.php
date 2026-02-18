<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

session_unset();
session_destroy();

header('Location: login.php', true, 302);
exit;
