<?php

declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['admin']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$currencySymbol = $settings['currency_symbol'] ?? 'S/';
$adminCssVersion = file_exists(__DIR__ . '/admin.css') ? filemtime(__DIR__ . '/admin.css') : time();
$pdo = app_db();
$message = (string) flash_get('admin_message', '');
$errors = flash_get('admin_errors', []);
$oldInput = flash_get('admin_old', []);

if (!is_array($errors)) {
    $errors = [];
}

if (!is_array($oldInput)) {
    $oldInput = [];
}

$roleLabels = array_map(
    static fn (array $item): string => (string) ($item['label'] ?? ''),
    app_roles()
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = trim((string) ($_POST['action'] ?? ''));
    $targetUsername = trim((string) ($_POST['target_username'] ?? ''));

    if (!csrf_validate((string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'La sesion de seguridad no es valida. Recarga la pagina e intenta nuevamente.';
    } else {
        try {
            if ($action === 'create_user') {
                $payload = [
                    'username' => trim((string) ($_POST['username'] ?? '')),
                    'nombre' => trim((string) ($_POST['nombre'] ?? '')),
                    'rol' => trim((string) ($_POST['rol'] ?? 'mesero')),
                ];
                $password = (string) ($_POST['password'] ?? '');
                $passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

                if ($password !== $passwordConfirm) {
                    throw new InvalidArgumentException('La confirmacion de clave no coincide.');
                }

                create_app_user($payload['username'], $payload['nombre'], $payload['rol'], $password);
                flash_set('admin_message', 'Usuario creado correctamente.');
                redirect('admin.php');
            }

            if ($action === 'toggle_user') {
                $active = (int) ($_POST['activo'] ?? 0) === 1;
                $targetUser = find_user_by_username($targetUsername);
                if ($targetUser === null) {
                    throw new InvalidArgumentException('Usuario no encontrado.');
                }

                if ($targetUsername === (string) ($user['username'] ?? '') && !$active) {
                    throw new InvalidArgumentException('No puedes desactivar tu propia cuenta.');
                }

                if ((string) ($targetUser['rol'] ?? '') === 'admin' && !$active) {
                    $activeAdmins = (int) $pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol = 'admin' AND activo = 1")->fetchColumn();
                    if ($activeAdmins <= 1) {
                        throw new InvalidArgumentException('Debe quedar al menos un administrador activo.');
                    }
                }

                update_app_user_status($targetUsername, $active);
                flash_set('admin_message', $active ? 'Usuario activado.' : 'Usuario desactivado.');
                redirect('admin.php');
            }

            if ($action === 'reset_password') {
                $newPassword = (string) ($_POST['new_password'] ?? '');
                $newPasswordConfirm = (string) ($_POST['new_password_confirm'] ?? '');

                if ($targetUsername === '') {
                    throw new InvalidArgumentException('Selecciona el usuario a actualizar.');
                }

                if ($newPassword !== $newPasswordConfirm) {
                    throw new InvalidArgumentException('La confirmacion de la nueva clave no coincide.');
                }

                update_app_user_password($targetUsername, $newPassword);
                flash_set('admin_message', 'Clave actualizada correctamente.');
                redirect('admin.php');
            }

            throw new InvalidArgumentException('Accion administrativa no valida.');
        } catch (Throwable $e) {
            $errors[] = $e->getMessage();
            flash_set('admin_errors', $errors);
            flash_set('admin_old', [
                'username' => trim((string) ($_POST['username'] ?? '')),
                'nombre' => trim((string) ($_POST['nombre'] ?? '')),
                'rol' => trim((string) ($_POST['rol'] ?? 'mesero')),
                'target_username' => $targetUsername,
            ]);
            redirect('admin.php');
        }
    }

    flash_set('admin_errors', $errors);
    redirect('admin.php');
}

$totales = [
    'usuarios' => (int) $pdo->query('SELECT COUNT(*) FROM usuarios WHERE activo = 1')->fetchColumn(),
    'mesas' => (int) $pdo->query('SELECT COUNT(*) FROM mesas WHERE activa = 1')->fetchColumn(),
    'pendientes' => (int) $pdo->query("SELECT COUNT(*) FROM pedidos WHERE estado IN ('pendiente', 'listo', 'entregado')")->fetchColumn(),
    'ventasHoy' => (float) $pdo->query("SELECT COALESCE(SUM(total), 0) FROM ventas WHERE DATE(fecha) = CURDATE()")->fetchColumn(),
    'ventasCountHoy' => (int) $pdo->query("SELECT COUNT(*) FROM ventas WHERE DATE(fecha) = CURDATE()")->fetchColumn(),
];

$topProducto = $pdo->query(
    "SELECT vd.producto, COUNT(*) AS cantidad
     FROM venta_detalles vd
     INNER JOIN ventas v ON v.id = vd.venta_id
     WHERE DATE(v.fecha) = CURDATE()
     GROUP BY vd.producto
     ORDER BY cantidad DESC, vd.producto ASC
     LIMIT 1"
)->fetch();

$usuarios = $pdo->query(
    'SELECT username, nombre, rol, activo, created_at
     FROM usuarios
     ORDER BY FIELD(rol, "admin", "caja", "mesero", "cocina", "entregas"), nombre ASC'
)->fetchAll();

$rolesResumen = $pdo->query(
    'SELECT rol, COUNT(*) AS total
     FROM usuarios
     WHERE activo = 1
     GROUP BY rol
     ORDER BY FIELD(rol, "admin", "caja", "mesero", "cocina", "entregas")'
)->fetchAll();

$auditoria = $pdo->query(
    'SELECT username, rol, evento, created_at
     FROM sesiones_auditoria
     ORDER BY id DESC
     LIMIT 8'
)->fetchAll();

$modulos = [
    [
        'href' => 'configuracion.php',
        'icon' => 'fa-sliders',
        'title' => 'Configuracion',
        'description' => 'Ajusta negocio, QR, moneda, reportes y tiempos de refresco.',
        'tone' => 'info',
    ],
    [
        'href' => 'api/backup.php',
        'icon' => 'fa-database',
        'title' => 'Respaldo SQL',
        'description' => 'Descarga una copia completa de la base para respaldo o migracion.',
        'tone' => 'warning',
    ],
    [
        'href' => 'caja.php',
        'icon' => 'fa-cash-register',
        'title' => 'Operacion Caja',
        'description' => 'Entra al modulo operativo de cobros, ventas y reportes diarios.',
        'tone' => 'success',
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Administracion - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="roles-theme.css">
<link rel="stylesheet" href="admin.css?v=<?php echo $adminCssVersion; ?>">
</head>
<body class="pantalla-caja admin-screen">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-user-shield me-2"></i><?= e($businessName) ?> - Administracion</span>
    <div class="d-flex gap-2">
      <span class="badge bg-light text-dark align-self-center px-3"><?= e((string) $user['nombre']) ?></span>
      <a href="index.php" class="btn btn-outline-light"><i class="fas fa-home me-2"></i>Accesos</a>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
</nav>

<main class="admin-main">
  <section class="admin-hero">
    <div class="admin-hero__backdrop">
      <img src="img/pizza2.jpg" alt="Panel administrativo">
    </div>
    <div class="admin-hero__overlay"></div>
    <div class="container admin-hero__content">
      <div class="admin-hero__copy">
        <span class="admin-eyebrow">Control del negocio</span>
        <h1><?= e($businessName) ?></h1>
        <p>Supervisa operacion, ventas, accesos y configuracion desde un solo panel pensado para decisiones rapidas y lectura clara.</p>
      </div>
      <div class="admin-hero__spotlight">
        <div class="admin-spotlight__label">Hoy</div>
        <div class="admin-spotlight__value"><?= $currencySymbol ?> <?= number_format($totales['ventasHoy'], 2) ?></div>
        <div class="admin-spotlight__meta">
          <?= $totales['ventasCountHoy'] ?> venta(s)
          <?php if ($topProducto): ?>
            | Top: <?= e((string) $topProducto['producto']) ?> (<?= (int) $topProducto['cantidad'] ?>)
          <?php endif; ?>
        </div>
      </div>
    </div>
  </section>

  <div class="container admin-layout">
    <section class="admin-stats">
      <article class="admin-stat">
        <span class="admin-stat__label">Usuarios activos</span>
        <strong class="admin-stat__value"><?= $totales['usuarios'] ?></strong>
        <span class="admin-stat__meta">Operando con acceso habilitado</span>
      </article>
      <article class="admin-stat">
        <span class="admin-stat__label">Mesas activas</span>
        <strong class="admin-stat__value"><?= $totales['mesas'] ?></strong>
        <span class="admin-stat__meta">Disponibles para servicio</span>
      </article>
      <article class="admin-stat">
        <span class="admin-stat__label">Pedidos abiertos</span>
        <strong class="admin-stat__value"><?= $totales['pendientes'] ?></strong>
        <span class="admin-stat__meta">Aun no cerrados en caja</span>
      </article>
      <article class="admin-stat">
        <span class="admin-stat__label">Zona horaria</span>
        <strong class="admin-stat__value admin-stat__value--small"><?= e((string) ($settings['timezone'] ?? 'America/Bogota')) ?></strong>
        <span class="admin-stat__meta">Base de cortes y reportes</span>
      </article>
    </section>

    <section class="admin-actions">
      <?php foreach ($modulos as $modulo): ?>
        <a href="<?= e($modulo['href']) ?>" class="admin-action admin-action--<?= e($modulo['tone']) ?>">
          <div class="admin-action__icon">
            <i class="fas <?= e($modulo['icon']) ?>"></i>
          </div>
          <div class="admin-action__body">
            <h2><?= e($modulo['title']) ?></h2>
            <p><?= e($modulo['description']) ?></p>
          </div>
          <div class="admin-action__arrow">
            <i class="fas fa-arrow-right"></i>
          </div>
        </a>
      <?php endforeach; ?>
    </section>

    <?php if ($message !== ''): ?>
      <div class="alert alert-success admin-alert mt-4"><?= e($message) ?></div>
    <?php endif; ?>

    <?php foreach ($errors as $error): ?>
      <div class="alert alert-danger admin-alert mt-3"><?= e((string) $error) ?></div>
    <?php endforeach; ?>

    <section class="admin-grid">
      <div class="admin-panel admin-panel--wide">
        <div class="admin-panel__header">
          <div>
            <span class="admin-panel__eyebrow">Equipo</span>
            <h2>Usuarios del sistema</h2>
          </div>
          <div class="admin-role-pills">
            <?php foreach ($rolesResumen as $rol): ?>
              <span class="admin-role-pill"><?= e((string) $rol['rol']) ?>: <?= (int) $rol['total'] ?></span>
            <?php endforeach; ?>
          </div>
        </div>
        <div class="table-responsive">
          <table class="table admin-table align-middle mb-0">
            <thead>
              <tr>
                <th>Usuario</th>
                <th>Nombre</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Alta</th>
                <th>Acciones</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($usuarios as $item): ?>
                <tr>
                  <td><strong><?= e((string) $item['username']) ?></strong></td>
                  <td><?= e((string) $item['nombre']) ?></td>
                  <td><span class="admin-badge admin-badge--neutral"><?= e((string) $item['rol']) ?></span></td>
                  <td>
                    <span class="admin-badge <?= (int) $item['activo'] === 1 ? 'admin-badge--success' : 'admin-badge--danger' ?>">
                      <?= (int) $item['activo'] === 1 ? 'Activo' : 'Inactivo' ?>
                    </span>
                  </td>
                  <td class="text-muted"><?= e((string) $item['created_at']) ?></td>
                  <td>
                    <form method="post" class="admin-inline-form">
                      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                      <input type="hidden" name="action" value="toggle_user">
                      <input type="hidden" name="target_username" value="<?= e((string) $item['username']) ?>">
                      <input type="hidden" name="activo" value="<?= (int) $item['activo'] === 1 ? '0' : '1' ?>">
                      <button type="submit" class="btn btn-sm <?= (int) $item['activo'] === 1 ? 'btn-outline-danger' : 'btn-outline-success' ?>">
                        <?= (int) $item['activo'] === 1 ? 'Desactivar' : 'Activar' ?>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__header">
          <div>
            <span class="admin-panel__eyebrow">Actividad</span>
            <h2>Registro reciente</h2>
          </div>
        </div>
        <div class="admin-timeline">
          <?php foreach ($auditoria as $evento): ?>
            <div class="admin-timeline__item">
              <div class="admin-timeline__dot"></div>
              <div class="admin-timeline__content">
                <div class="admin-timeline__top">
                  <strong><?= e((string) $evento['username']) ?></strong>
                  <span><?= e((string) $evento['created_at']) ?></span>
                </div>
                <div class="admin-timeline__meta">
                  <?= e((string) $evento['rol']) ?> | <?= e((string) $evento['evento']) ?>
                </div>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__header">
          <div>
            <span class="admin-panel__eyebrow">Ajustes activos</span>
            <h2>Resumen operativo</h2>
          </div>
        </div>
        <div class="admin-settings">
          <div class="admin-settings__item">
            <span>Moneda</span>
            <strong><?= e($currencySymbol) ?></strong>
          </div>
          <div class="admin-settings__item">
            <span>Refresco automatico</span>
            <strong><?= (int) ($settings['refresh_interval_seconds'] ?? 12) ?> s</strong>
          </div>
          <div class="admin-settings__item">
            <span>Reporte por defecto</span>
            <strong><?= e((string) ($settings['report_default_range'] ?? 'today')) ?></strong>
          </div>
          <div class="admin-settings__item">
            <span>Yape</span>
            <strong><?= e((string) ($settings['yape_identifier'] ?? '-')) ?></strong>
          </div>
          <div class="admin-settings__item">
            <span>Plin</span>
            <strong><?= e((string) ($settings['plin_identifier'] ?? '-')) ?></strong>
          </div>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__header">
          <div>
            <span class="admin-panel__eyebrow">Accesos</span>
            <h2>Crear usuario</h2>
          </div>
        </div>
        <div class="admin-form-wrap">
          <form method="post" class="admin-form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="create_user">
            <div>
              <label class="form-label">Nombre</label>
              <input type="text" name="nombre" class="form-control" value="<?= e((string) ($oldInput['nombre'] ?? '')) ?>" required>
            </div>
            <div>
              <label class="form-label">Usuario</label>
              <input type="text" name="username" class="form-control" value="<?= e((string) ($oldInput['username'] ?? '')) ?>" required>
            </div>
            <div>
              <label class="form-label">Rol</label>
              <select name="rol" class="form-select">
                <?php foreach (app_user_roles() as $role): ?>
                  <option value="<?= e($role) ?>" <?= (($oldInput['rol'] ?? 'mesero') === $role) ? 'selected' : '' ?>>
                    <?= e($roleLabels[$role] ?? ucfirst($role)) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="form-label">Clave inicial</label>
              <input type="password" name="password" class="form-control" minlength="8" required>
            </div>
            <div>
              <label class="form-label">Confirmar clave</label>
              <input type="password" name="password_confirm" class="form-control" minlength="8" required>
            </div>
            <div class="admin-form-actions">
              <button type="submit" class="btn btn-dark w-100">Crear usuario</button>
            </div>
          </form>
        </div>
      </div>

      <div class="admin-panel">
        <div class="admin-panel__header">
          <div>
            <span class="admin-panel__eyebrow">Seguridad</span>
            <h2>Cambiar clave</h2>
          </div>
        </div>
        <div class="admin-form-wrap">
          <form method="post" class="admin-form-grid">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="reset_password">
            <div>
              <label class="form-label">Usuario</label>
              <select name="target_username" class="form-select" required>
                <option value="">Selecciona</option>
                <?php foreach ($usuarios as $item): ?>
                  <option value="<?= e((string) $item['username']) ?>" <?= (($oldInput['target_username'] ?? '') === (string) $item['username']) ? 'selected' : '' ?>>
                    <?= e((string) $item['nombre']) ?> · <?= e((string) $item['username']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>
            <div>
              <label class="form-label">Nueva clave</label>
              <input type="password" name="new_password" class="form-control" minlength="8" required>
            </div>
            <div>
              <label class="form-label">Confirmar nueva clave</label>
              <input type="password" name="new_password_confirm" class="form-control" minlength="8" required>
            </div>
            <div class="admin-form-actions">
              <button type="submit" class="btn btn-outline-dark w-100">Actualizar clave</button>
            </div>
          </form>
        </div>
      </div>
    </section>
  </div>
</main>

<script src="pwa-register.js"></script>
</body>
</html>
