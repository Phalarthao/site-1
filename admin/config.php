<?php
// Update these values before deploying.
// Move this file outside the web root if your host allows it, and update bootstrap.php accordingly.

declare(strict_types=1);

const ADMIN_EMAIL = 'phalarthao@gmail.com';
const ADMIN_PASSWORD_HASH = 'CHANGE_ME';
const ANALYTICS_SALT = 'CHANGE_ME_TOO';

// Allowed domains for tracking requests.
const ALLOWED_HOSTS = [
  'phalarthao.ro',
  'www.phalarthao.ro'
];

// True to force HTTPS for admin pages.
const FORCE_HTTPS = true;

// SQLite database path. Ensure this is not publicly accessible.
const DB_PATH = __DIR__ . '/data/analytics.sqlite';
