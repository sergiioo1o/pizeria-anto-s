<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['cocina']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$refreshSeconds = (int) ($settings['refresh_interval_seconds'] ?? 12);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
$cocinaCssVersion = file_exists(__DIR__ . '/cocina.css') ? filemtime(__DIR__ . '/cocina.css') : time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#18354d">
  <link rel="manifest" href="manifest.webmanifest">
  <title>Cocina - <?= e($businessName) ?></title>
  <link rel="icon" type="image/svg+xml" href="img/cocina-icon.svg">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="cocina.css?v=<?php echo $cocinaCssVersion; ?>">
  <link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-cocina" onload="mostrarCocina()">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-utensils me-2"></i><?= e($businessName) ?> - Cocina</span>
    <div class="d-flex gap-2">
      <span class="badge bg-light text-dark align-self-center px-3"><?= e((string) $user['nombre']) ?></span>
      <a href="index.php" class="btn btn-outline-light"><i class="fas fa-home me-2"></i>Accesos</a>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="row">
    <div class="col-12 text-center mb-4">
      <div class="mb-3">
        <img src="img/cocina-icon.svg" alt="Icono cocina" width="72" height="72" class="rounded-4 shadow-sm">
      </div>
      <h2 class="display-5"><i class="fas fa-fire text-danger"></i> Cocina</h2>
      <p class="lead">Pedidos en proceso de preparacion</p>
    </div>
  </div>

  <div class="row g-3 mb-4" id="resumenCocina">
    <div class="col-md-4">
      <div class="cocina-kpi">
        <span class="cocina-kpi__label">Mesas activas</span>
        <strong class="cocina-kpi__value" id="kpiMesasCocina">0</strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="cocina-kpi">
        <span class="cocina-kpi__label">Items pendientes</span>
        <strong class="cocina-kpi__value" id="kpiItemsCocina">0</strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="cocina-kpi">
        <span class="cocina-kpi__label">Mas antigua</span>
        <strong class="cocina-kpi__value" id="kpiTiempoCocina">-</strong>
      </div>
    </div>
  </div>

  <div id="listaPedidos" class="row g-4 cocina-board"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode(app_frontend_config(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="pwa-register.js"></script>

</body>
</html>
