<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['caja', 'admin']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$currencySymbol = $settings['currency_symbol'] ?? 'S/';
$ventaId = (int) ($_GET['id'] ?? 0);

if ($ventaId <= 0) {
    http_response_code(404);
    exit('Comprobante no encontrado.');
}

$pdo = app_db();
$ventaStmt = $pdo->prepare(
    'SELECT id, total, metodo, referencia_pago, verificado_por, tipo_comprobante,
            serie_comprobante, numero_comprobante, cliente_nombre, cliente_doc_tipo,
            cliente_doc_numero, fecha
     FROM ventas
     WHERE id = :id
     LIMIT 1'
);
$ventaStmt->execute([':id' => $ventaId]);
$venta = $ventaStmt->fetch();

if (!$venta) {
    http_response_code(404);
    exit('Comprobante no encontrado.');
}

$detalleStmt = $pdo->prepare(
    'SELECT mesa, producto, tamano, precio
     FROM venta_detalles
     WHERE venta_id = :venta_id
     ORDER BY id ASC'
);
$detalleStmt->execute([':venta_id' => $ventaId]);
$items = $detalleStmt->fetchAll();

$codigoComprobante = (string) $venta['serie_comprobante'] . '-' . str_pad((string) $venta['numero_comprobante'], 8, '0', STR_PAD_LEFT);
$tipoTitulo = strtolower((string) $venta['tipo_comprobante']) === 'factura' ? 'Factura' : 'Boleta';
?>
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($tipoTitulo) ?> <?= e($codigoComprobante) ?></title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #eef3f8; color: #203444; }
.receipt-shell { max-width: 880px; margin: 0 auto; padding: 32px 16px 48px; }
.receipt-card { background: #fff; border-radius: 22px; box-shadow: 0 24px 60px rgba(15,23,42,.12); overflow: hidden; }
.receipt-header { background: linear-gradient(135deg, #16354d, #2b5c7e); color: #fff; padding: 28px; }
.receipt-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
.receipt-meta { background: rgba(255,255,255,.1); border: 1px solid rgba(255,255,255,.12); border-radius: 16px; padding: 14px 16px; }
.receipt-body { padding: 26px; }
.receipt-section { margin-bottom: 24px; }
.receipt-label { font-size: .8rem; text-transform: uppercase; letter-spacing: .08em; color: rgba(32,52,68,.58); display: block; margin-bottom: 6px; }
.receipt-value { font-weight: 700; color: #16354d; }
.receipt-table th, .receipt-table td { padding: 12px 14px; }
.receipt-table thead th { background: #f4f7fb; color: #486276; font-size: .8rem; text-transform: uppercase; letter-spacing: .06em; }
.receipt-total { border-radius: 18px; background: #f4f8fb; padding: 18px 20px; display: flex; justify-content: space-between; align-items: center; gap: 16px; }
@media print {
  body { background: #fff; }
  .no-print { display: none !important; }
  .receipt-shell { padding: 0; max-width: none; }
  .receipt-card { box-shadow: none; border-radius: 0; }
}
@media (max-width: 767px) {
  .receipt-grid { grid-template-columns: 1fr; }
  .receipt-total { flex-direction: column; align-items: flex-start; }
}
</style>
</head>
<body>
<div class="receipt-shell">
  <div class="d-flex justify-content-between align-items-center gap-3 mb-3 no-print">
    <a href="ventas.php" class="btn btn-outline-secondary">Volver a ventas</a>
    <button onclick="window.print()" class="btn btn-dark">Imprimir</button>
  </div>

  <article class="receipt-card">
    <header class="receipt-header">
      <div class="d-flex justify-content-between align-items-start gap-4 flex-wrap">
        <div>
          <div class="text-uppercase small opacity-75">Comprobante interno</div>
          <h1 class="h2 mb-1"><?= e($businessName) ?></h1>
          <div class="opacity-75">Operacion diaria de caja</div>
        </div>
        <div class="receipt-meta">
          <div class="small opacity-75"><?= e($tipoTitulo) ?></div>
          <div class="fs-4 fw-bold"><?= e($codigoComprobante) ?></div>
        </div>
      </div>
    </header>

    <div class="receipt-body">
      <section class="receipt-section receipt-grid">
        <div>
          <span class="receipt-label">Cliente</span>
          <div class="receipt-value"><?= e((string) ($venta['cliente_nombre'] ?: 'Cliente general')) ?></div>
        </div>
        <div>
          <span class="receipt-label">Fecha y hora de pago</span>
          <div class="receipt-value"><?= e((string) $venta['fecha']) ?></div>
        </div>
        <div>
          <span class="receipt-label">Documento</span>
          <div class="receipt-value">
            <?= e((string) (($venta['cliente_doc_tipo'] ?? '') !== '' ? ($venta['cliente_doc_tipo'] . ' ' . $venta['cliente_doc_numero']) : 'No registrado')) ?>
          </div>
        </div>
        <div>
          <span class="receipt-label">Metodo de pago</span>
          <div class="receipt-value text-uppercase"><?= e((string) $venta['metodo']) ?></div>
        </div>
      </section>

      <section class="receipt-section">
        <div class="table-responsive">
          <table class="table receipt-table align-middle mb-0">
            <thead>
              <tr>
                <th>Mesa</th>
                <th>Producto</th>
                <th>Tamano</th>
                <th class="text-end">Importe</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($items as $item): ?>
                <tr>
                  <td><?= (int) $item['mesa'] ?></td>
                  <td><?= e((string) $item['producto']) ?></td>
                  <td><?= e((string) $item['tamano']) ?></td>
                  <td class="text-end"><?= e($currencySymbol) ?> <?= number_format((float) $item['precio'], 2) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </section>

      <section class="receipt-section receipt-grid">
        <div>
          <span class="receipt-label">Referencia digital</span>
          <div class="receipt-value">
            <?= e((string) (($venta['referencia_pago'] ?? '') !== '' ? $venta['referencia_pago'] : 'No aplica')) ?>
          </div>
        </div>
        <div>
          <span class="receipt-label">Registrado por</span>
          <div class="receipt-value"><?= e((string) (($venta['verificado_por'] ?? '') !== '' ? $venta['verificado_por'] : ($user['username'] ?? '-'))) ?></div>
        </div>
      </section>

      <section class="receipt-total">
        <div>
          <span class="receipt-label">Total cobrado</span>
          <div class="fs-3 fw-bold text-success"><?= e($currencySymbol) ?> <?= number_format((float) $venta['total'], 2) ?></div>
        </div>
        <div class="text-muted">Documento interno listo para impresion y control diario.</div>
      </section>
    </div>
  </article>
</div>
</body>
</html>
