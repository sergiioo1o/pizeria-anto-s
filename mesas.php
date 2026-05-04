<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['mesero']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$refreshSeconds = (int) ($settings['refresh_interval_seconds'] ?? 12);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="theme-color" content="#18354d">
  <link rel="manifest" href="manifest.webmanifest">
  <title>Mesas - <?= e($businessName) ?></title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
  <link rel="stylesheet" href="mesas.css">
  <link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-mesero" onload="estadoMesas()">

<nav class="navbar navbar-dark bg-danger">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-utensils me-2"></i><?= e($businessName) ?> - Mesas</span>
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
      <h2 class="display-5"><i class="fas fa-chair text-danger"></i> Selecciona tu Mesa</h2>
      <p class="lead">Elige la mesa para comenzar a ordenar</p>
    </div>
  </div>

  <div class="row g-4 justify-content-center">
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(1)" style="cursor: pointer;">
        <img src="img/mes1.jpg" class="card-img-top" alt="Mesa 1">
        <div class="card-body text-center"><h5 class="card-title">Mesa 1</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(2)" style="cursor: pointer;">
        <img src="img/mes2.jpg" class="card-img-top" alt="Mesa 2">
        <div class="card-body text-center"><h5 class="card-title">Mesa 2</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(3)" style="cursor: pointer;">
        <img src="img/mes3.jpg" class="card-img-top" alt="Mesa 3">
        <div class="card-body text-center"><h5 class="card-title">Mesa 3</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(4)" style="cursor: pointer;">
        <img src="img/mes4.jpg" class="card-img-top" alt="Mesa 4">
        <div class="card-body text-center"><h5 class="card-title">Mesa 4</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(5)" style="cursor: pointer;">
        <img src="img/mes5.jpg" class="card-img-top" alt="Mesa 5">
        <div class="card-body text-center"><h5 class="card-title">Mesa 5</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(6)" style="cursor: pointer;">
        <img src="img/mes6.jpg" class="card-img-top" alt="Mesa 6">
        <div class="card-body text-center"><h5 class="card-title">Mesa 6</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(7)" style="cursor: pointer;">
        <img src="img/mes7.jpg" class="card-img-top" alt="Mesa 7">
        <div class="card-body text-center"><h5 class="card-title">Mesa 7</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(8)" style="cursor: pointer;">
        <img src="img/mes8.jpg" class="card-img-top" alt="Mesa 8">
        <div class="card-body text-center"><h5 class="card-title">Mesa 8</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(9)" style="cursor: pointer;">
        <img src="img/mes9.jpg" class="card-img-top" alt="Mesa 9">
        <div class="card-body text-center"><h5 class="card-title">Mesa 9</h5></div>
      </div>
    </div>
    <div class="col-md-3 col-sm-6">
      <div class="mesa card shadow-sm border-0" onclick="irMesa(10)" style="cursor: pointer;">
        <img src="img/mes10.jpg" class="card-img-top" alt="Mesa 10">
        <div class="card-body text-center"><h5 class="card-title">Mesa 10</h5></div>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode(app_frontend_config(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="pwa-register.js"></script>

</body>
</html>
