<?php

declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['admin']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$message = (string) flash_get('config_message', '');
$errors = flash_get('config_errors', []);
$oldInput = flash_get('config_old', []);

if (!is_array($errors)) {
    $errors = [];
}

if (is_array($oldInput) && $oldInput !== []) {
    $settings = array_merge($settings, $oldInput);
    $businessName = $settings['business_name'] ?? $businessName;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_validate((string) ($_POST['csrf_token'] ?? ''))) {
        $errors[] = 'La sesion de seguridad no es valida. Recarga la pagina e intenta nuevamente.';
    } else {
        $payload = [
            'business_name' => trim((string) ($_POST['business_name'] ?? $businessName)),
            'business_tagline' => trim((string) ($_POST['business_tagline'] ?? ($settings['business_tagline'] ?? ''))),
            'currency_symbol' => trim((string) ($_POST['currency_symbol'] ?? ($settings['currency_symbol'] ?? 'S/'))),
            'yape_receiver' => trim((string) ($_POST['yape_receiver'] ?? ($settings['yape_receiver'] ?? $businessName))),
            'yape_identifier' => trim((string) ($_POST['yape_identifier'] ?? ($settings['yape_identifier'] ?? ''))),
            'plin_receiver' => trim((string) ($_POST['plin_receiver'] ?? ($settings['plin_receiver'] ?? $businessName))),
            'plin_identifier' => trim((string) ($_POST['plin_identifier'] ?? ($settings['plin_identifier'] ?? ''))),
            'refresh_interval_seconds' => trim((string) ($_POST['refresh_interval_seconds'] ?? ($settings['refresh_interval_seconds'] ?? '12'))),
            'report_default_range' => trim((string) ($_POST['report_default_range'] ?? ($settings['report_default_range'] ?? 'today'))),
            'timezone' => trim((string) ($_POST['timezone'] ?? ($settings['timezone'] ?? 'America/Bogota'))),
        ];

        if ($payload['business_name'] === '') {
            $errors[] = 'El nombre del negocio es obligatorio.';
        }

        if (!in_array($payload['report_default_range'], ['today', 'week', 'month'], true)) {
            $payload['report_default_range'] = 'today';
        }

        $refresh = (int) $payload['refresh_interval_seconds'];
        $payload['refresh_interval_seconds'] = (string) max(5, min(60, $refresh > 0 ? $refresh : 12));

        $uploadTargets = [
            'qr_yape' => 'yape_qr_path',
            'qr_plin' => 'plin_qr_path',
        ];

        foreach ($uploadTargets as $inputName => $settingKey) {
            if (!isset($_FILES[$inputName]) || (int) ($_FILES[$inputName]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            if ((int) $_FILES[$inputName]['error'] !== UPLOAD_ERR_OK) {
                $errors[] = 'No se pudo cargar uno de los archivos QR.';
                continue;
            }

            $tmp = (string) $_FILES[$inputName]['tmp_name'];
            $extension = strtolower((string) pathinfo((string) $_FILES[$inputName]['name'], PATHINFO_EXTENSION));
            if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp'], true)) {
                $errors[] = 'Los QR deben estar en PNG, JPG o WEBP.';
                continue;
            }

            $targetRelative = 'img/' . ($inputName === 'qr_yape' ? 'qr-yape.' : 'qr-plin.') . $extension;
            $targetAbsolute = __DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $targetRelative);

            if (!move_uploaded_file($tmp, $targetAbsolute)) {
                $errors[] = 'No se pudo guardar el archivo QR en la carpeta del proyecto.';
                continue;
            }

            $payload[$settingKey] = $targetRelative;
        }

        if ($errors === []) {
            update_app_settings($payload);
            flash_set('config_message', 'Configuracion guardada correctamente.');
            redirect('configuracion.php?saved=1');
        }

        flash_set('config_old', $payload);
    }

    if ($errors === []) {
        update_app_settings($payload);
        flash_set('config_message', 'Configuracion guardada correctamente.');
        redirect('configuracion.php?saved=1');
    }

    flash_set('config_errors', $errors);
    redirect('configuracion.php');
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Configuracion - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="roles-theme.css">
</head>
<body class="pantalla-caja">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-sliders me-2"></i><?= e($businessName) ?> - Configuracion</span>
    <div class="d-flex gap-2">
      <span class="badge bg-light text-dark align-self-center px-3"><?= e((string) $user['nombre']) ?></span>
      <a href="admin.php" class="btn btn-outline-light"><i class="fas fa-arrow-left me-2"></i>Administracion</a>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
</nav>

<div class="container py-4">
  <div class="row g-4">
    <div class="col-lg-8">
      <div class="card border-0 shadow-lg">
        <div class="card-header bg-warning text-dark">
          <h2 class="h4 mb-0"><i class="fas fa-store me-2"></i>Datos del negocio</h2>
        </div>
        <div class="card-body">
          <?php if ($message !== ''): ?>
            <div class="alert alert-success"><?= e($message) ?></div>
          <?php endif; ?>

          <?php foreach ($errors as $error): ?>
            <div class="alert alert-danger"><?= e($error) ?></div>
          <?php endforeach; ?>

          <form method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <div class="row g-3">
              <div class="col-md-6">
                <label class="form-label">Nombre del negocio</label>
                <input type="text" name="business_name" class="form-control" value="<?= e((string) ($settings['business_name'] ?? '')) ?>" required>
              </div>
              <div class="col-md-6">
                <label class="form-label">Moneda</label>
                <input type="text" name="currency_symbol" class="form-control" value="<?= e((string) ($settings['currency_symbol'] ?? 'S/')) ?>" maxlength="4">
              </div>
              <div class="col-12">
                <label class="form-label">Descripcion corta</label>
                <input type="text" name="business_tagline" class="form-control" value="<?= e((string) ($settings['business_tagline'] ?? '')) ?>">
              </div>

              <div class="col-md-6">
                <label class="form-label">Receptor Yape</label>
                <input type="text" name="yape_receiver" class="form-control" value="<?= e((string) ($settings['yape_receiver'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Numero Yape</label>
                <input type="text" name="yape_identifier" class="form-control" value="<?= e((string) ($settings['yape_identifier'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Receptor Plin</label>
                <input type="text" name="plin_receiver" class="form-control" value="<?= e((string) ($settings['plin_receiver'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Numero Plin</label>
                <input type="text" name="plin_identifier" class="form-control" value="<?= e((string) ($settings['plin_identifier'] ?? '')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">QR Yape</label>
                <input type="file" name="qr_yape" class="form-control" accept=".png,.jpg,.jpeg,.webp">
                <?php if (($settings['yape_qr_path'] ?? '') !== ''): ?>
                  <small class="text-muted d-block mt-2">Actual: <?= e((string) $settings['yape_qr_path']) ?></small>
                <?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label">QR Plin</label>
                <input type="file" name="qr_plin" class="form-control" accept=".png,.jpg,.jpeg,.webp">
                <?php if (($settings['plin_qr_path'] ?? '') !== ''): ?>
                  <small class="text-muted d-block mt-2">Actual: <?= e((string) $settings['plin_qr_path']) ?></small>
                <?php endif; ?>
              </div>
              <div class="col-md-6">
                <label class="form-label">Actualizacion automatica (segundos)</label>
                <input type="number" name="refresh_interval_seconds" class="form-control" min="5" max="60" value="<?= e((string) ($settings['refresh_interval_seconds'] ?? '12')) ?>">
              </div>
              <div class="col-md-6">
                <label class="form-label">Rango por defecto en reportes</label>
                <select name="report_default_range" class="form-select">
                  <option value="today" <?= ($settings['report_default_range'] ?? 'today') === 'today' ? 'selected' : '' ?>>Hoy</option>
                  <option value="week" <?= ($settings['report_default_range'] ?? '') === 'week' ? 'selected' : '' ?>>Semana</option>
                  <option value="month" <?= ($settings['report_default_range'] ?? '') === 'month' ? 'selected' : '' ?>>Mes</option>
                </select>
              </div>
              <div class="col-12">
                <label class="form-label">Zona horaria</label>
                <input type="text" name="timezone" class="form-control" value="<?= e((string) ($settings['timezone'] ?? 'America/Bogota')) ?>">
              </div>
            </div>

            <div class="d-flex gap-3 mt-4">
              <button type="submit" class="btn btn-success px-4"><i class="fas fa-floppy-disk me-2"></i>Guardar cambios</button>
              <a href="api/backup.php" class="btn btn-outline-dark"><i class="fas fa-download me-2"></i>Descargar respaldo SQL</a>
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="col-lg-4">
      <div class="card border-0 shadow-lg h-100">
        <div class="card-header bg-dark text-white">
          <h2 class="h5 mb-0"><i class="fas fa-user-shield me-2"></i>Accesos iniciales</h2>
        </div>
        <div class="card-body">
          <ul class="list-group list-group-flush">
            <li class="list-group-item">Manten un usuario distinto por rol operativo.</li>
            <li class="list-group-item">Antes de operar el negocio, cambia las claves iniciales del sistema.</li>
            <li class="list-group-item">Restringe el acceso de administrador solo a personal de confianza.</li>
          </ul>
          <div class="alert alert-light border mt-4 mb-0">
            Sube aqui la imagen oficial del QR de Yape y/o Plin de tu negocio. Si no existe ese archivo, la caja mostrara solo el numero destino y avisara que falta el QR oficial.
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
<script src="pwa-register.js"></script>
</body>
</html>
