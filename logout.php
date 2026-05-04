<?php

declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

app_session_start();
ensure_app_schema();
logout_user();
redirect('login.php?expired=1');
