<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['caja']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$appConfig = app_frontend_config([
    'digitalPayments' => [
        'yape' => [
            'nombre' => 'Yape',
            'receptor' => $settings['yape_receiver'] ?? $businessName,
            'identificador' => $settings['yape_identifier'] ?? '',
            'qrReal' => (isset($settings['yape_qr_path']) && $settings['yape_qr_path'] !== '') ? $settings['yape_qr_path'] : '',
        ],
        'plin' => [
            'nombre' => 'Plin',
            'receptor' => $settings['plin_receiver'] ?? $businessName,
            'identificador' => $settings['plin_identifier'] ?? '',
            'qrReal' => (isset($settings['plin_qr_path']) && $settings['plin_qr_path'] !== '') ? $settings['plin_qr_path'] : '',
        ],
    ],
]);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
$pagoCssVersion = file_exists(__DIR__ . '/pago.css') ? filemtime(__DIR__ . '/pago.css') : time();
$isAdmin = has_role(['admin']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Pago - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="pago.css?v=<?php echo $pagoCssVersion; ?>">
<link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-pago" onload="mostrarPago()">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-credit-card me-2"></i><?= e($businessName) ?> - Pago</span>
    <div>
      <span class="badge bg-light text-dark me-2"><?= e((string) $user['nombre']) ?></span>
      <?php if ($isAdmin): ?>
        <a href="admin.php" class="btn btn-outline-light me-2"><i class="fas fa-user-shield me-2"></i>Administracion</a>
      <?php endif; ?>
      <a href="reportes.php" class="btn btn-outline-light me-2"><i class="fas fa-chart-bar me-2"></i>Reportes</a>
      <a href="caja.php" class="btn btn-outline-light me-2"><i class="fas fa-arrow-left me-2"></i>Caja</a>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
</nav>

<div class="container mt-4">
  <div class="row justify-content-center">
    <div class="col-md-8">
      <div class="card shadow-lg">
        <div class="card-header bg-warning text-dark text-center">
          <h3 class="card-title mb-0"><i class="fas fa-cash-register me-2"></i>Procesar Pago</h3>
        </div>
        <div class="card-body">
          <div class="text-center mb-4">
            <h4 id="total" class="text-success fw-bold"></h4>
          </div>

          <div class="mb-4">
            <label for="metodo" class="form-label"><i class="fas fa-wallet me-2"></i>Metodo de Pago</label>
            <select id="metodo" class="form-select" onchange="mostrarMetodo()">
              <option value="efectivo">Efectivo</option>
              <option value="tarjeta">Tarjeta</option>
              <option value="yape">Yape</option>
              <option value="plin">Plin</option>
            </select>
          </div>

          <div class="comprobante-panel mb-4">
            <div class="row g-3">
              <div class="col-md-4">
                <label for="tipoComprobante" class="form-label"><i class="fas fa-file-invoice me-2"></i>Comprobante</label>
                <select id="tipoComprobante" class="form-select" onchange="mostrarFormularioComprobante()">
                  <option value="boleta">Boleta</option>
                  <option value="factura">Factura</option>
                </select>
              </div>
              <div class="col-md-4">
                <label for="clienteDocTipo" class="form-label">Documento</label>
                <select id="clienteDocTipo" class="form-select" onchange="mostrarFormularioComprobante()">
                  <option value="">Sin documento</option>
                  <option value="DNI">DNI</option>
                  <option value="RUC">RUC</option>
                </select>
              </div>
              <div class="col-md-4">
                <label for="clienteDocNumero" class="form-label">Numero</label>
                <input type="text" id="clienteDocNumero" class="form-control" placeholder="Ingresa documento" autocomplete="off">
              </div>
              <div class="col-12">
                <label for="clienteNombre" class="form-label">Cliente o razon social</label>
                <input type="text" id="clienteNombre" class="form-control" placeholder="Cliente general">
                <div id="ayudaComprobante" class="form-text">La boleta puede salir sin documento. La factura requiere RUC y razon social.</div>
              </div>
            </div>
          </div>

          <div id="datosPago" class="mb-4"></div>

          <div class="text-center">
            <button onclick="pagar()" class="btn btn-success btn-lg">
              <i class="fas fa-check-circle me-2"></i>Confirmar Pago
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<div id="modalTarjeta" class="modal fade" tabindex="-1">
  <div class="modal-dialog">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-credit-card me-2"></i>Datos de Tarjeta</h5>
        <button type="button" class="btn-close" onclick="cerrarModal()"></button>
      </div>
      <div class="modal-body">
        <div class="tarjeta-visual mb-4 mx-auto" style="max-width:340px;">
          <div class="tarjeta-frente p-4 rounded shadow-lg text-white position-relative" style="min-height: 180px;">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <span class="fw-bold" id="displayBrand"><i class="fas fa-credit-card"></i> VISA</span>
              <span class="small">Pizzeria Anto'S</span>
            </div>
            <div class="fs-5 mb-3" id="displayNumero">•••• •••• •••• ••••</div>
            <div class="d-flex justify-content-between align-items-center">
              <div>
                <div class="small">TITULAR</div>
                <div class="fw-bold" id="displayTitular">TU NOMBRE</div>
              </div>
              <div>
                <div class="small">VENCE</div>
                <div class="fw-bold" id="displayFecha">MM/YY</div>
              </div>
            </div>
          </div>
        </div>
        <div class="card-brand-selector">
          <button class="card-brand-btn active" onclick="seleccionarMarca('visa')" id="btnVisa">
            <i class="fab fa-cc-visa me-1"></i>Visa
          </button>
          <button class="card-brand-btn" onclick="seleccionarMarca('mastercard')" id="btnMastercard">
            <i class="fab fa-cc-mastercard me-1"></i>Mastercard
          </button>
        </div>
        <div class="mb-3">
          <label class="form-label"><i class="fas fa-credit-card"></i> Numero de Tarjeta</label>
          <input type="text" id="numeroTarjeta" class="form-control" maxlength="19" placeholder="1234 5678 9012 3456" oninput="formatearTarjeta(this); actualizarVisualTarjeta(); detectarMarcaTarjeta();">
          <div class="invalid-feedback" id="errorNumero"></div>
        </div>
        <div class="mb-3">
          <label class="form-label"><i class="fas fa-user"></i> Titular</label>
          <input type="text" id="titularTarjeta" class="form-control" placeholder="Nombre completo" oninput="actualizarVisualTarjeta();">
          <div class="invalid-feedback" id="errorTitular"></div>
        </div>
        <div class="row">
          <div class="col-md-6 mb-3">
            <label class="form-label"><i class="fas fa-calendar"></i> Fecha de Expiracion</label>
            <input type="text" id="fechaExp" class="form-control" placeholder="MM/YY" maxlength="5" oninput="formatearFecha(this); actualizarVisualTarjeta();">
            <div class="invalid-feedback" id="errorFecha"></div>
          </div>
          <div class="col-md-6 mb-3">
            <label class="form-label"><i class="fas fa-lock"></i> CVV</label>
            <input type="text" id="cvvTarjeta" class="form-control" placeholder="123" maxlength="4" oninput="soloNumeros(this);">
            <div class="invalid-feedback" id="errorCvv"></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" onclick="cerrarModal()">Cancelar</button>
        <button type="button" class="btn btn-primary" onclick="procesarTarjeta()">Pagar</button>
      </div>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode($appConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="pwa-register.js"></script>

</body>
</html>
