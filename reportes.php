<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['caja']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$defaultRange = $settings['report_default_range'] ?? 'today';
$appConfig = app_frontend_config([
    'reportDefaultRange' => $defaultRange,
]);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
$reportesJsVersion = file_exists(__DIR__ . '/sistema_reportes.js') ? filemtime(__DIR__ . '/sistema_reportes.js') : time();
$reportesCssVersion = file_exists(__DIR__ . '/reportes.css') ? filemtime(__DIR__ . '/reportes.css') : time();
$isAdmin = has_role(['admin']);
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Reportes - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="reportes.css?v=<?php echo $reportesCssVersion; ?>">
<link rel="stylesheet" href="roles-theme.css">
</head>
<body class="pantalla-reportes">

<nav class="navbar navbar-dark bg-dark">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-chart-bar me-2"></i><?= e($businessName) ?> - Reportes</span>
    <div>
      <span class="badge bg-light text-dark me-2"><?= e((string) $user['nombre']) ?></span>
      <?php if ($isAdmin): ?>
        <a href="admin.php" class="btn btn-outline-light me-2"><i class="fas fa-user-shield me-2"></i>Administracion</a>
      <?php endif; ?>
      <a href="caja.php" class="btn btn-outline-light me-2"><i class="fas fa-cash-register me-2"></i>Caja</a>
      <a href="logout.php" class="btn btn-outline-light"><i class="fas fa-right-from-bracket me-2"></i>Salir</a>
    </div>
  </div>
</nav>

<div class="container report-shell mt-4">
  <section class="report-header">
    <div>
      <span class="report-header__eyebrow">Reporte unico</span>
      <h1>Ventas</h1>
      <p>Consulta ventas por calendario, metodo de pago, comprobante y detalle de productos.</p>
    </div>
    <button id="btnReporte" onclick="exportarExcel()" class="btn btn-success">
      <i class="fas fa-file-excel me-2"></i>Exportar Excel
    </button>
  </section>

  <section class="report-filters">
    <div>
      <label class="form-label">Periodo rapido</label>
      <select id="filtroRango" class="form-select" onchange="aplicarRangoReporte(); generarReporte();">
        <option value="today">Hoy</option>
        <option value="week">Esta semana</option>
        <option value="month">Este mes</option>
        <option value="custom">Calendario</option>
      </select>
    </div>
    <div>
      <label class="form-label">Desde</label>
      <input type="date" id="reporteFechaDesde" class="form-control" onchange="marcarRangoPersonalizado(); generarReporte();">
    </div>
    <div>
      <label class="form-label">Hasta</label>
      <input type="date" id="reporteFechaHasta" class="form-control" onchange="marcarRangoPersonalizado(); generarReporte();">
    </div>
    <div>
      <label class="form-label">Metodo</label>
      <select id="reporteMetodo" class="form-select" onchange="generarReporte();">
        <option value="">Todos</option>
        <option value="efectivo">Efectivo</option>
        <option value="tarjeta">Tarjeta</option>
        <option value="yape">Yape</option>
        <option value="plin">Plin</option>
      </select>
    </div>
    <button class="btn btn-primary report-filters__action" onclick="generarReporte()">
      <i class="fas fa-rotate me-2"></i>Actualizar
    </button>
  </section>

  <section class="report-kpis">
    <article>
      <span>Total vendido</span>
      <strong id="resumenReporteTotal">S/ 0.00</strong>
    </article>
    <article>
      <span>Ventas cobradas</span>
      <strong id="resumenReporteVentas">0</strong>
    </article>
    <article>
      <span>Items vendidos</span>
      <strong id="resumenReporteItems">0</strong>
    </article>
    <article>
      <span>Ticket promedio</span>
      <strong id="resumenReportePromedio">S/ 0.00</strong>
    </article>
  </section>

  <section class="report-grid">
    <article class="report-panel">
      <div class="report-panel__header">
        <div>
          <h2>Ventas ordenadas</h2>
          <p id="resumenReportePeriodo">Sin periodo seleccionado</p>
        </div>
        <span id="fechaActual" class="report-panel__stamp"></span>
      </div>
      <div class="table-responsive">
        <table id="tablaVentas" class="table report-table">
          <thead>
            <tr>
              <th class="col-date">Pago</th>
              <th class="col-receipt">Comprobante</th>
              <th class="col-table">Mesa</th>
              <th class="col-customer">Cliente</th>
              <th class="col-method">Metodo</th>
              <th>Detalle</th>
              <th class="col-total text-end">Total</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>
      </div>
    </article>

    <aside class="report-side">
      <article class="report-panel">
        <div class="report-panel__header">
          <h2>Metodos de pago</h2>
        </div>
        <div id="resumenReporteMetodo" class="report-methods"></div>
      </article>

      <article class="report-panel">
        <div class="report-panel__header">
          <h2>Productos vendidos</h2>
        </div>
        <div class="table-responsive">
          <table id="tablaProductos" class="table report-table report-table--compact">
            <thead>
              <tr>
                <th>Producto</th>
                <th class="text-center">Cant.</th>
                <th class="text-end">Total</th>
              </tr>
            </thead>
            <tbody></tbody>
          </table>
        </div>
      </article>
    </aside>
  </section>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>window.APP_CONFIG = <?= json_encode($appConfig, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?>;</script>
<script src="sistema.js?v=<?php echo $sistemaJsVersion; ?>"></script>
<script src="sistema_reportes.js?v=<?php echo $reportesJsVersion; ?>"></script>
<script src="pwa-register.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
  inicializarFiltrosReporte();
  document.getElementById('fechaActual').textContent = new Date().toLocaleString('es-CO');
  generarReporte();
});
</script>
</body>
</html>
