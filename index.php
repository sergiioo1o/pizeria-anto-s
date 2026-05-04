<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['mesero', 'cocina', 'entregas', 'caja', 'admin']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();

$cards = [
    [
        'href' => 'mesas.php',
        'roleClass' => 'role-mesero',
        'title' => 'Mesero',
        'description' => 'Gestiona mesas y toma pedidos desde el menu.',
        'iconHtml' => '<i class="fas fa-user-tie fa-3x text-warning"></i>',
        'allowed' => has_role(['mesero']),
    ],
    [
        'href' => 'cocina.php',
        'roleClass' => 'role-cocina',
        'title' => 'Cocina',
        'description' => 'Visualiza pedidos pendientes y marca los productos listos.',
        'iconHtml' => '<img src="img/cocina-icon.svg" alt="Icono cocina" width="72" height="72" class="rounded-4 shadow-sm">',
        'allowed' => has_role(['cocina']),
    ],
    [
        'href' => 'entregas.php',
        'roleClass' => 'role-entregas',
        'title' => 'Entregas',
        'description' => 'Entrega pedidos listos y envialos a caja para el cobro.',
        'iconHtml' => '<i class="fas fa-bell-concierge fa-3x text-success"></i>',
        'allowed' => has_role(['entregas']),
    ],
    [
        'href' => 'caja.php',
        'roleClass' => 'role-caja',
        'title' => 'Caja',
        'description' => 'Cobra mesas entregadas, consulta ventas y revisa reportes operativos.',
        'iconHtml' => '<i class="fas fa-cash-register fa-3x text-info"></i>',
        'allowed' => has_role(['caja']),
    ],
    [
        'href' => 'admin.php',
        'roleClass' => 'role-caja',
        'title' => 'Administracion',
        'description' => 'Gestiona configuracion, respaldos, usuarios y el control general del sistema.',
        'iconHtml' => '<i class="fas fa-user-shield fa-3x text-info"></i>',
        'allowed' => has_role(['admin']),
    ],
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title><?= e($businessName) ?> - Sistema de Gestion</title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="index.css">
<link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-inicio text-white">

<div class="position-fixed top-0 start-0 w-100 h-100" style="z-index: -2;">
<img src="img/pizza1.jpg" class="w-100 h-100 object-fit-cover" alt="Fondo">
</div>

<div class="container min-vh-100 d-flex flex-column justify-content-center py-5">
  <div class="d-flex justify-content-end mb-3">
    <div class="d-flex align-items-center gap-2">
      <span class="badge bg-dark-subtle text-white px-3 py-2"><?= e((string) $user['nombre']) ?> · <?= e((string) $user['rol']) ?></span>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
  <div class="text-center mb-5">
    <h1 class="display-4 fw-bold mb-3"><i class="fas fa-pizza-slice text-warning"></i> <?= e($businessName) ?></h1>
    <p class="lead mb-0">Selecciona el modulo de trabajo segun el rol del equipo</p>
  </div>

  <?php if (isset($_GET['denied'])): ?>
    <div class="alert alert-warning text-center">Tu usuario no tiene acceso a ese modulo.</div>
  <?php endif; ?>

  <div class="row g-4 justify-content-center">
    <?php foreach ($cards as $card): ?>
      <div class="col-lg-3 col-md-6">
        <?php if ($card['allowed']): ?>
          <a href="<?= e($card['href']) ?>" class="text-decoration-none">
        <?php else: ?>
          <div>
        <?php endif; ?>
          <div class="role-card <?= e($card['roleClass']) ?> text-white p-4 rounded shadow-lg h-100 text-center <?= $card['allowed'] ? '' : 'opacity-50' ?>">
            <div class="mb-3"><?= $card['iconHtml'] ?></div>
            <h3 class="h4"><?= e($card['title']) ?></h3>
            <p class="mb-3 text-white-50"><?= e($card['description']) ?></p>
            <span class="badge <?= $card['allowed'] ? 'bg-success' : 'bg-secondary' ?>">
              <?= $card['allowed'] ? 'Disponible' : 'Sin acceso' ?>
            </span>
          </div>
        <?php if ($card['allowed']): ?>
          </a>
        <?php else: ?>
          </div>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode(app_frontend_config(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="pwa-register.js"></script>

</body>
</html>
