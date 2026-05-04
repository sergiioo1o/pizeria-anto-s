<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['caja']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$refreshSeconds = (int) ($settings['refresh_interval_seconds'] ?? 12);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
$isAdmin = has_role(['admin']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Caja - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-caja" onload="mostrarCaja()">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-cash-register me-2"></i><?= e($businessName) ?> - Caja</span>
    <div class="d-flex gap-2">
      <span class="badge bg-light text-dark align-self-center px-3"><?= e((string) $user['nombre']) ?></span>
      <?php if ($isAdmin): ?>
        <a href="admin.php" class="btn btn-outline-light"><i class="fas fa-user-shield me-2"></i>Administracion</a>
      <?php endif; ?>
      <a href="index.php" class="btn btn-outline-light"><i class="fas fa-home me-2"></i>Accesos</a>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="row g-4 mb-4">
    <div class="col-md-6">
      <a href="reportes.php" class="text-decoration-none">
        <div class="card shadow-sm h-100 border-0">
          <div class="card-body text-center">
            <i class="fas fa-chart-column fa-2x text-primary mb-3"></i>
            <h3 class="h5">Reporte de ventas</h3>
            <p class="text-muted mb-0">Consulta ventas, comprobantes, productos, metodos de pago y exporta Excel.</p>
          </div>
        </div>
      </a>
    </div>
    <div class="col-md-6">
      <div class="card shadow-sm h-100 border-0">
        <div class="card-body text-center">
          <i class="fas fa-money-check-dollar fa-2x text-warning mb-3"></i>
          <h3 class="h5">Cobros Pendientes</h3>
          <p class="text-muted mb-0">Mesas entregadas listas para procesar en caja.</p>
        </div>
      </div>
    </div>
  </div>

  <div class="row">
    <div class="col-12 text-center mb-4">
      <h2 class="display-6"><i class="fas fa-wallet text-warning me-2"></i>Mesas Pendientes de Cobro</h2>
      <p class="lead">Caja se enfoca en cobrar, registrar ventas y revisar reportes del dia.</p>
    </div>
  </div>

  <div id="listaCaja" class="row g-4"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode(app_frontend_config(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="pwa-register.js"></script>

</body>
</html>
