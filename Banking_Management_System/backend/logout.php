<?php
/**
 * logout.php
 * Terminates user/admin session and redirects to index.php.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/auth.php';

logout();
