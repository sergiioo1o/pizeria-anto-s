<?php

declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

app_session_start();
ensure_app_schema();

if (is_logged_in()) {
    $user = current_user();
    redirect(role_home((string) ($user['rol'] ?? 'admin')));
}

$roles = app_roles();
$error = (string) flash_get('login_error', '');
$oldLogin = flash_get('login_old', []);
$selectedRole = trim((string) ($oldLogin['rol'] ?? $_GET['rol'] ?? 'mesero'));
$username = trim((string) ($oldLogin['username'] ?? $_GET['username'] ?? $selectedRole));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate((string) ($_POST['csrf_token'] ?? ''))) {
        flash_set('login_error', 'La sesion de seguridad no es valida. Recarga la pagina e intenta de nuevo.');
        flash_set('login_old', [
            'rol' => trim((string) ($_POST['rol'] ?? 'mesero')),
            'username' => trim((string) ($_POST['username'] ?? '')),
        ]);
        redirect('login.php');
    }

    $selectedRole = trim((string) ($_POST['rol'] ?? 'mesero'));
    $username = trim((string) ($_POST['username'] ?? $selectedRole));
    $password = trim((string) ($_POST['password'] ?? ''));

    if ($username === '' || $password === '') {
        flash_set('login_error', 'Completa usuario y contrasena para entrar.');
        flash_set('login_old', [
            'rol' => $selectedRole,
            'username' => $username,
        ]);
        redirect('login.php');
    } elseif (!login_user($username, $password)) {
        flash_set('login_error', 'Usuario o contrasena incorrectos.');
        flash_set('login_old', [
            'rol' => $selectedRole,
            'username' => $username,
        ]);
        redirect('login.php');
    } else {
        redirect(role_home((string) (current_user()['rol'] ?? 'admin')));
    }
}

$businessName = app_name();
$tagline = app_tagline();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title><?= e($businessName) ?> - Ingreso</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="roles-theme.css">
</head>
<body class="pantalla-inicio text-white">
<div class="position-fixed top-0 start-0 w-100 h-100" style="z-index: -2;">
  <img src="img/pizza1.jpg" class="w-100 h-100 object-fit-cover" alt="Fondo">
</div>

<div class="container min-vh-100 d-flex align-items-center py-5">
  <div class="row g-4 w-100 justify-content-center align-items-stretch">
    <div class="col-xl-6">
      <div class="role-card p-4 p-lg-5 rounded-4 shadow-lg h-100">
        <div class="mb-4">
          <h1 class="display-6 fw-bold mb-2"><i class="fas fa-pizza-slice text-warning me-2"></i><?= e($businessName) ?></h1>
          <p class="mb-0 text-white-50"><?= e($tagline) ?></p>
        </div>

        <div class="row g-3">
          <?php foreach ($roles as $roleKey => $role): ?>
            <div class="col-md-6">
              <button
                type="button"
                class="role-card w-100 text-start border-0 p-3 rounded-4 bg-dark-subtle text-white"
                onclick="seleccionarRol('<?= e($roleKey) ?>')"
              >
                <div class="d-flex justify-content-between align-items-center">
                  <strong><?= e($role['label']) ?></strong>
                  <span class="badge bg-secondary text-uppercase"><?= e($roleKey) ?></span>
                </div>
                <small class="text-white-50 d-block mt-2">Usuario sugerido: <?= e($roleKey) ?></small>
              </button>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="alert alert-dark border-0 mt-4 mb-0">
          <strong>Acceso operativo:</strong>
          <div class="small mt-2">Cada rol entra con su usuario autorizado. Para negocio real, cambia las claves iniciales antes de usar el sistema en produccion.</div>
        </div>
      </div>
    </div>

    <div class="col-xl-5">
      <div class="card shadow-lg border-0 rounded-4">
        <div class="card-body p-4 p-lg-5">
          <div class="text-center mb-4">
            <h2 class="h3 text-dark fw-bold mb-2">Entrar al sistema</h2>
            <p class="text-muted mb-0">Cada area entra por su cuenta y conserva su propio flujo.</p>
          </div>

          <?php if ($error !== ''): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endif; ?>

          <?php if (isset($_GET['expired'])): ?>
            <div class="alert alert-warning">Tu sesion termino. Vuelve a entrar.</div>
          <?php endif; ?>

          <form method="post" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="mb-3">
              <label class="form-label">Rol</label>
              <select name="rol" id="rol" class="form-select" onchange="sincronizarUsuario()">
                <?php foreach ($roles as $roleKey => $role): ?>
                  <option value="<?= e($roleKey) ?>" <?= $selectedRole === $roleKey ? 'selected' : '' ?>>
                    <?= e($role['label']) ?>
                  </option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="mb-3">
              <label class="form-label">Usuario</label>
              <input type="text" name="username" id="username" class="form-control" value="<?= e($username) ?>" required>
            </div>

            <div class="mb-4">
              <label class="form-label">Contrasena</label>
              <input type="password" name="password" class="form-control" required>
            </div>

            <button type="submit" class="btn btn-warning w-100 py-3 fw-semibold">
              <i class="fas fa-right-to-bracket me-2"></i>Ingresar
            </button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const knownRoles = <?= json_encode(array_values(array_keys($roles)), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;

function seleccionarRol(rol) {
  document.getElementById('rol').value = rol;
  document.getElementById('username').value = rol;
}

function sincronizarUsuario() {
  const rol = document.getElementById('rol').value;
  const username = document.getElementById('username');
  if (username.value.trim() === '' || knownRoles.includes(username.value.trim())) {
    username.value = rol;
  }
}
</script>
<script src="pwa-register.js"></script>
</body>
</html>
