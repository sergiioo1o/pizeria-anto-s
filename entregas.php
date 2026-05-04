<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['entregas']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$refreshSeconds = (int) ($settings['refresh_interval_seconds'] ?? 12);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
$entregasCssVersion = file_exists(__DIR__ . '/entregas.css') ? filemtime(__DIR__ . '/entregas.css') : time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Entregas - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="entregas.css?v=<?php echo $entregasCssVersion; ?>">
<link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-entregas" onload="mostrarEntregas()">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-truck me-2"></i><?= e($businessName) ?> - Entregas</span>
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
      <h2 class="display-5"><i class="fas fa-concierge-bell text-warning"></i> Pedidos Listos para Entregar</h2>
      <p class="lead">Entrega los pedidos a los clientes</p>
    </div>
  </div>

  <div class="row g-3 mb-4" id="resumenEntregas">
    <div class="col-md-4">
      <div class="entrega-kpi">
        <span class="entrega-kpi__label">Mesas por salir</span>
        <strong class="entrega-kpi__value" id="kpiMesasEntregas">0</strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="entrega-kpi">
        <span class="entrega-kpi__label">Items listos</span>
        <strong class="entrega-kpi__value" id="kpiItemsEntregas">0</strong>
      </div>
    </div>
    <div class="col-md-4">
      <div class="entrega-kpi">
        <span class="entrega-kpi__label">Mayor espera</span>
        <strong class="entrega-kpi__value" id="kpiEsperaEntregas">-</strong>
      </div>
    </div>
  </div>

  <div id="listaEntregas" class="row g-4 entregas-board"></div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode(app_frontend_config(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="pwa-register.js"></script>

</body>
</html>
