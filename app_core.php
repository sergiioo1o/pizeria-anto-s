<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function app_session_start(): void
{
    if (session_status() !== PHP_SESSION_ACTIVE) {
        ini_set('session.use_strict_mode', '1');
        $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $savePath = session_save_path();
        if ($savePath === '' || !is_dir($savePath) || !is_writable($savePath)) {
            $fallback = __DIR__ . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR . 'sessions';
            if (!is_dir($fallback)) {
                mkdir($fallback, 0777, true);
            }
            session_save_path($fallback);
        }
        session_start();
    }
}

function csrf_token(): string
{
    app_session_start();

    $token = $_SESSION['csrf_token'] ?? null;
    if (!is_string($token) || $token === '') {
        $token = bin2hex(random_bytes(32));
        $_SESSION['csrf_token'] = $token;
    }

    return $token;
}

function csrf_validate(?string $token): bool
{
    app_session_start();
    $sessionToken = $_SESSION['csrf_token'] ?? '';

    return is_string($token)
        && is_string($sessionToken)
        && $sessionToken !== ''
        && hash_equals($sessionToken, $token);
}

function app_db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4',
        DB_HOST,
        DB_PORT,
        DB_NAME
    );

    $pdo = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    return $pdo;
}

function app_roles(): array
{
    return [
        'mesero' => [
            'label' => 'Mesero',
            'home' => 'mesas.php',
        ],
        'cocina' => [
            'label' => 'Cocina',
            'home' => 'cocina.php',
        ],
        'entregas' => [
            'label' => 'Entregas',
            'home' => 'entregas.php',
        ],
        'caja' => [
            'label' => 'Caja',
            'home' => 'caja.php',
        ],
        'admin' => [
            'label' => 'Administrador',
            'home' => 'admin.php',
        ],
    ];
}

function app_default_settings(): array
{
    return [
        'business_name' => "Pizzeria Anto'S",
        'business_tagline' => 'Operacion por roles para mesas, cocina, entregas y caja.',
        'currency_symbol' => 'S/',
        'yape_receiver' => "Pizzeria Anto'S",
        'yape_identifier' => '945000123',
        'yape_qr_path' => '',
        'plin_receiver' => "Pizzeria Anto'S",
        'plin_identifier' => '945000123',
        'plin_qr_path' => '',
        'refresh_interval_seconds' => '12',
        'report_default_range' => 'today',
        'timezone' => 'America/Bogota',
    ];
}

function ensure_app_schema(): void
{
    static $done = false;

    if ($done) {
        return;
    }

    $pdo = app_db();

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS usuarios (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL UNIQUE,
            nombre VARCHAR(120) NOT NULL,
            password_hash VARCHAR(255) NOT NULL,
            rol ENUM('mesero', 'cocina', 'entregas', 'caja', 'admin') NOT NULL,
            activo TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS configuracion_negocio (
            clave VARCHAR(80) PRIMARY KEY,
            valor TEXT NOT NULL,
            updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS sesiones_auditoria (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) NOT NULL,
            rol VARCHAR(20) NOT NULL,
            evento VARCHAR(20) NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $ventasColumns = [
        'referencia_pago' => "ALTER TABLE ventas ADD COLUMN referencia_pago VARCHAR(100) NULL AFTER metodo",
        'verificado_por' => "ALTER TABLE ventas ADD COLUMN verificado_por VARCHAR(50) NULL AFTER referencia_pago",
        'tipo_comprobante' => "ALTER TABLE ventas ADD COLUMN tipo_comprobante VARCHAR(20) NOT NULL DEFAULT 'boleta' AFTER verificado_por",
        'serie_comprobante' => "ALTER TABLE ventas ADD COLUMN serie_comprobante VARCHAR(10) NOT NULL DEFAULT 'B001' AFTER tipo_comprobante",
        'numero_comprobante' => "ALTER TABLE ventas ADD COLUMN numero_comprobante INT NOT NULL DEFAULT 1 AFTER serie_comprobante",
        'cliente_nombre' => "ALTER TABLE ventas ADD COLUMN cliente_nombre VARCHAR(160) NULL AFTER numero_comprobante",
        'cliente_doc_tipo' => "ALTER TABLE ventas ADD COLUMN cliente_doc_tipo VARCHAR(10) NULL AFTER cliente_nombre",
        'cliente_doc_numero' => "ALTER TABLE ventas ADD COLUMN cliente_doc_numero VARCHAR(20) NULL AFTER cliente_doc_tipo",
    ];

    foreach ($ventasColumns as $column => $sql) {
        $columnStmt = $pdo->prepare(
            'SELECT COUNT(*)
             FROM information_schema.columns
             WHERE table_schema = DATABASE()
               AND table_name = :table_name
               AND column_name = :column_name'
        );
        $columnStmt->execute([
            ':table_name' => 'ventas',
            ':column_name' => $column,
        ]);

        if ((int) $columnStmt->fetchColumn() === 0) {
            $pdo->exec($sql);
        }
    }

    $insertUserStmt = $pdo->prepare(
        'INSERT INTO usuarios (username, nombre, password_hash, rol, activo)
         VALUES (:username, :nombre, :password_hash, :rol, 1)'
    );

    $seedUsers = [
        ['username' => 'mesero', 'nombre' => 'Mesero Principal', 'rol' => 'mesero', 'password' => 'mesero123'],
        ['username' => 'cocina', 'nombre' => 'Cocina Principal', 'rol' => 'cocina', 'password' => 'cocina123'],
        ['username' => 'entregas', 'nombre' => 'Entregas Principal', 'rol' => 'entregas', 'password' => 'entregas123'],
        ['username' => 'caja', 'nombre' => 'Caja Principal', 'rol' => 'caja', 'password' => 'caja123'],
        ['username' => 'admin', 'nombre' => 'Administrador', 'rol' => 'admin', 'password' => 'admin123'],
    ];

    $existsStmt = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE username = :username');
    foreach ($seedUsers as $user) {
        $existsStmt->execute([':username' => $user['username']]);
        if ((int) $existsStmt->fetchColumn() > 0) {
            continue;
        }

        $insertUserStmt->execute([
            ':username' => $user['username'],
            ':nombre' => $user['nombre'],
            ':password_hash' => password_hash($user['password'], PASSWORD_DEFAULT),
            ':rol' => $user['rol'],
        ]);
    }

    $insertSettingStmt = $pdo->prepare(
        'INSERT INTO configuracion_negocio (clave, valor)
         VALUES (:clave, :valor)
         ON DUPLICATE KEY UPDATE valor = configuracion_negocio.valor'
    );

    foreach (app_default_settings() as $key => $value) {
        $insertSettingStmt->execute([
            ':clave' => $key,
            ':valor' => $value,
        ]);
    }

    $done = true;
}

function app_settings(): array
{
    if (isset($GLOBALS['app_settings_cache']) && is_array($GLOBALS['app_settings_cache'])) {
        return $GLOBALS['app_settings_cache'];
    }

    ensure_app_schema();
    $settings = app_default_settings();

    $stmt = app_db()->query('SELECT clave, valor FROM configuracion_negocio');
    foreach ($stmt->fetchAll() as $row) {
        $settings[(string) $row['clave']] = (string) $row['valor'];
    }

    $GLOBALS['app_settings_cache'] = $settings;

    return $settings;
}

function update_app_settings(array $values): void
{
    ensure_app_schema();

    $allowedKeys = array_keys(app_default_settings());
    $stmt = app_db()->prepare(
        'INSERT INTO configuracion_negocio (clave, valor)
         VALUES (:clave, :valor)
         ON DUPLICATE KEY UPDATE valor = VALUES(valor)'
    );

    foreach ($values as $key => $value) {
        if (!in_array($key, $allowedKeys, true)) {
            continue;
        }

        $stmt->execute([
            ':clave' => (string) $key,
            ':valor' => (string) $value,
        ]);
    }

    unset($GLOBALS['app_settings_cache']);
}

function app_name(): string
{
    $settings = app_settings();
    return $settings['business_name'] ?? "Pizzeria Anto'S";
}

function app_timezone(): string
{
    $settings = app_settings();
    $timezone = trim((string) ($settings['timezone'] ?? 'America/Bogota'));
    return $timezone !== '' ? $timezone : 'America/Bogota';
}

function app_tagline(): string
{
    $settings = app_settings();
    return $settings['business_tagline'] ?? '';
}

function app_frontend_config(array $extra = []): array
{
    $settings = app_settings();

    $base = [
        'businessName' => $settings['business_name'] ?? "Pizzeria Anto'S",
        'currencySymbol' => $settings['currency_symbol'] ?? 'S/',
        'refreshIntervalSeconds' => (int) ($settings['refresh_interval_seconds'] ?? 12),
        'csrfToken' => csrf_token(),
    ];

    return array_replace_recursive($base, $extra);
}

function current_user(): ?array
{
    app_session_start();
    ensure_app_schema();

    $user = $_SESSION['auth_user'] ?? null;
    return is_array($user) ? $user : null;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function has_role(array|string $roles): bool
{
    $user = current_user();
    if ($user === null) {
        return false;
    }

    $roles = (array) $roles;
    if (($user['rol'] ?? '') === 'admin') {
        return true;
    }

    return in_array($user['rol'] ?? '', $roles, true);
}

function login_user(string $username, string $password): bool
{
    app_session_start();
    ensure_app_schema();

    $stmt = app_db()->prepare(
        'SELECT id, username, nombre, password_hash, rol, activo
         FROM usuarios
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    if (!$user || (int) $user['activo'] !== 1) {
        return false;
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        return false;
    }

    session_regenerate_id(true);
    $_SESSION['auth_user'] = [
        'id' => (int) $user['id'],
        'username' => (string) $user['username'],
        'nombre' => (string) $user['nombre'],
        'rol' => (string) $user['rol'],
    ];

    app_db()->prepare(
        'INSERT INTO sesiones_auditoria (username, rol, evento) VALUES (:username, :rol, :evento)'
    )->execute([
        ':username' => (string) $user['username'],
        ':rol' => (string) $user['rol'],
        ':evento' => 'login',
    ]);

    return true;
}

function app_user_roles(): array
{
    return ['mesero', 'cocina', 'entregas', 'caja', 'admin'];
}

function find_user_by_username(string $username): ?array
{
    ensure_app_schema();

    $stmt = app_db()->prepare(
        'SELECT id, username, nombre, rol, activo, created_at
         FROM usuarios
         WHERE username = :username
         LIMIT 1'
    );
    $stmt->execute([':username' => $username]);
    $user = $stmt->fetch();

    return $user ?: null;
}

function create_app_user(string $username, string $nombre, string $rol, string $password): void
{
    ensure_app_schema();

    $username = trim($username);
    $nombre = trim($nombre);
    $rol = trim($rol);

    if ($username === '' || !preg_match('/^[a-zA-Z0-9._-]{3,40}$/', $username)) {
        throw new InvalidArgumentException('El usuario debe tener entre 3 y 40 caracteres y solo usar letras, numeros, punto, guion o guion bajo.');
    }

    if ($nombre === '' || mb_strlen($nombre) < 3) {
        throw new InvalidArgumentException('El nombre del usuario debe tener al menos 3 caracteres.');
    }

    if (!in_array($rol, app_user_roles(), true)) {
        throw new InvalidArgumentException('Rol no valido.');
    }

    if (strlen($password) < 8) {
        throw new InvalidArgumentException('La clave debe tener al menos 8 caracteres.');
    }

    if (find_user_by_username($username) !== null) {
        throw new InvalidArgumentException('Ese usuario ya existe.');
    }

    $stmt = app_db()->prepare(
        'INSERT INTO usuarios (username, nombre, password_hash, rol, activo)
         VALUES (:username, :nombre, :password_hash, :rol, 1)'
    );
    $stmt->execute([
        ':username' => $username,
        ':nombre' => $nombre,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':rol' => $rol,
    ]);
}

function update_app_user_status(string $username, bool $active): void
{
    ensure_app_schema();

    $stmt = app_db()->prepare(
        'UPDATE usuarios
         SET activo = :activo
         WHERE username = :username'
    );
    $stmt->execute([
        ':activo' => $active ? 1 : 0,
        ':username' => $username,
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new InvalidArgumentException('No se pudo actualizar el estado del usuario.');
    }
}

function update_app_user_password(string $username, string $password): void
{
    ensure_app_schema();

    if (strlen($password) < 8) {
        throw new InvalidArgumentException('La nueva clave debe tener al menos 8 caracteres.');
    }

    $stmt = app_db()->prepare(
        'UPDATE usuarios
         SET password_hash = :password_hash
         WHERE username = :username'
    );
    $stmt->execute([
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':username' => $username,
    ]);

    if ($stmt->rowCount() !== 1) {
        throw new InvalidArgumentException('No se pudo actualizar la clave del usuario.');
    }
}

function logout_user(): void
{
    $user = current_user();
    if ($user !== null) {
        app_db()->prepare(
            'INSERT INTO sesiones_auditoria (username, rol, evento) VALUES (:username, :rol, :evento)'
        )->execute([
            ':username' => (string) ($user['username'] ?? ''),
            ':rol' => (string) ($user['rol'] ?? ''),
            ':evento' => 'logout',
        ]);
    }

    app_session_start();
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }

    session_destroy();
}

function redirect(string $location): never
{
    header('Location: ' . $location);
    exit;
}

function require_login(array|string $roles = []): array
{
    $user = current_user();
    if ($user === null) {
        redirect('login.php');
    }

    $roles = (array) $roles;
    if ($roles !== [] && !has_role($roles)) {
        redirect('index.php?denied=1');
    }

    return $user;
}

function role_home(string $role): string
{
    $roles = app_roles();
    return $roles[$role]['home'] ?? 'index.php';
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function flash_set(string $key, mixed $value): void
{
    app_session_start();
    $_SESSION['_flash'][$key] = $value;
}

function flash_get(string $key, mixed $default = null): mixed
{
    app_session_start();
    if (!isset($_SESSION['_flash'][$key])) {
        return $default;
    }

    $value = $_SESSION['_flash'][$key];
    unset($_SESSION['_flash'][$key]);

    return $value;
}
