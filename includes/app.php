<?php
// Çdo faqe e projektit e fillon me këtë skedar.
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/session_store.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/guard.php';
require_once __DIR__ . '/admin_access.php';
require_once __DIR__ . '/uploads.php';
require_once __DIR__ . '/layout.php';
require_once __DIR__ . '/admin_layout.php';
require_once __DIR__ . '/legal.php';

start_app_session();
