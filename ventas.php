<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

require_login(['caja']);

header('Location: reportes.php', true, 302);
exit;
