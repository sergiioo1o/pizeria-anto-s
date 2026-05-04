<?php
declare(strict_types=1);

require_once __DIR__ . '/app_core.php';

$user = require_login(['mesero']);
$settings = app_settings();
$businessName = $settings['business_name'] ?? "Pizzeria Anto'S";
$refreshSeconds = (int) ($settings['refresh_interval_seconds'] ?? 12);
$sistemaJsVersion = file_exists(__DIR__ . '/sistema.js') ? filemtime(__DIR__ . '/sistema.js') : time();
$menuCssVersion = file_exists(__DIR__ . '/menu.css') ? filemtime(__DIR__ . '/menu.css') : time();
?>
<!DOCTYPE html>
<html lang="es">
<head>
<title>Menu - <?= e($businessName) ?></title>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="theme-color" content="#18354d">
<link rel="manifest" href="manifest.webmanifest">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<link rel="stylesheet" href="menu.css?v=<?php echo $menuCssVersion; ?>">
<link rel="stylesheet" href="roles-theme.css">
</head>

<body class="pantalla-menu">

<nav class="navbar navbar-dark bg-danger">
  <div class="container-fluid">
    <span class="navbar-brand mb-0 h1"><i class="fas fa-pizza-slice me-2"></i><?= e($businessName) ?> - Menu</span>
    <div>
      <span class="badge bg-light text-dark me-2"><?= e((string) $user['nombre']) ?></span>
      <a href="mesas.php" class="btn btn-outline-light me-2"><i class="fas fa-arrow-left"></i> Mesas</a>
      <button id="editarPedidoBtn" class="btn btn-outline-light me-2" type="button" onclick="openEditarPedidoModal()">
        <i class="fas fa-pen-to-square me-1"></i> Editar pedido
        <span class="badge bg-warning text-dark ms-1" id="pedidoBorradorConteoNav">0</span>
      </button>
      <button class="btn btn-warning" onclick="enviarCocina()"><i class="fas fa-paper-plane"></i> Enviar a Cocina</button>
      <a href="logout.php" class="btn btn-outline-light ms-2"><i class="fas fa-right-from-bracket"></i> Salir</a>
    </div>
  </div>
</nav>

<div class="container menu-shell mt-4">
  <section class="menu-header-simple">
    <div>
      <div class="menu-header-simple__eyebrow">Mesa <?= e((string) ($_GET['mesa'] ?? '-')) ?></div>
      <h1>Tomar pedido</h1>
      <p>Agrega productos y revisa el carrito antes de enviar a cocina.</p>
    </div>
  </section>

  <div id="recomendaciones" class="mb-4" style="display:none;"></div>

  <div class="menu-layout">
    <main class="menu-main">
      <section class="menu-block">
        <div class="menu-block__title">
          <h2>Pizzas</h2>
        </div>
        <div class="row g-4 menu-grid">
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz1.jpeg" class="card-img-top" alt="Pepperoni" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Pepperoni</h5>
          <p class="card-text text-muted small">Queso mozzarella y pepperoni.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/20 | Mediana S/30 | Familiar S/45</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamPepperoni">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Pepperoni',document.getElementById('tamPepperoni').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz2.jpeg" class="card-img-top" alt="Hawaiana" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Hawaiana</h5>
          <p class="card-text text-muted small">Jamon, pina y queso.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/21 | Mediana S/31 | Familiar S/46</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamHawaiana">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Hawaiana',document.getElementById('tamHawaiana').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz3.jpeg" class="card-img-top" alt="4 Quesos" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">4 Quesos</h5>
          <p class="card-text text-muted small">Mozzarella, cheddar, parmesano y gouda.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/23 | Mediana S/33 | Familiar S/48</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tam4quesos">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('4 Quesos',document.getElementById('tam4quesos').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz4.jpeg" class="card-img-top" alt="Vegetariana" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Vegetariana</h5>
          <p class="card-text text-muted small">Pimientos, champinones y aceitunas.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/20 | Mediana S/30 | Familiar S/44</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamVegetariana">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Vegetariana',document.getElementById('tamVegetariana').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz5.jpg" class="card-img-top" alt="Suprema" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Suprema</h5>
          <p class="card-text text-muted small">Jamon, pepperoni, champinones y aceitunas.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/24 | Mediana S/34 | Familiar S/49</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamSuprema">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Suprema',document.getElementById('tamSuprema').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz6.jpg" class="card-img-top" alt="Barbacoa" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Barbacoa</h5>
          <p class="card-text text-muted small">Pollo, salsa BBQ y cebolla caramelizada.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/23 | Mediana S/33 | Familiar S/47</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamBarbacoa">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Barbacoa',document.getElementById('tamBarbacoa').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz7.jpg" class="card-img-top" alt="Mexicana" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Mexicana</h5>
          <p class="card-text text-muted small">Carne molida, jalapenos y maiz.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/22 | Mediana S/32 | Familiar S/46</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamMexicana">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Mexicana',document.getElementById('tamMexicana').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz8.jpg" class="card-img-top" alt="Pollo y Champinones" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Pollo y Champiñones</h5>
          <p class="card-text text-muted small">Pollo, champinones y queso mozzarella.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/22 | Mediana S/32 | Familiar S/46</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamPolloChampinones">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Pollo y Champiñones',document.getElementById('tamPolloChampinones').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz9.jpg" class="card-img-top" alt="Napolitana" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Napolitana</h5>
          <p class="card-text text-muted small">Tomate, ajo, mozzarella y albahaca.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/19 | Mediana S/29 | Familiar S/43</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamNapolitana">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Napolitana',document.getElementById('tamNapolitana').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz10.jpg" class="card-img-top" alt="Carbonara" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Carbonara</h5>
          <p class="card-text text-muted small">Crema, bacon y queso parmesano.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/24 | Mediana S/34 | Familiar S/50</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamCarbonara">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Carbonara',document.getElementById('tamCarbonara').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz11.jpg" class="card-img-top" alt="Margherita" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Margherita</h5>
          <p class="card-text text-muted small">Mozzarella, tomate y albahaca fresca.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/18 | Mediana S/28 | Familiar S/42</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamMargherita">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Margherita',document.getElementById('tamMargherita').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/piz12.jpg" class="card-img-top" alt="Hawaiana Especial" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Hawaiana Especial</h5>
          <p class="card-text text-muted small">Jamon, pina, tocino y mozzarella extra.</p>
          <div class="mt-auto text-center">
            <p class="text-muted small mb-2">Personal S/25 | Mediana S/35 | Familiar S/52</p>
            <select class="form-select form-select-sm mb-2 d-inline-block w-auto" id="tamHawaianaEspecial">
              <option value="personal">Personal</option>
              <option value="mediana" selected>Mediana</option>
              <option value="familiar">Familiar</option>
            </select>
            <button class="btn btn-danger btn-sm d-inline-block ms-2" onclick="pedir('Hawaiana Especial',document.getElementById('tamHawaianaEspecial').value)"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
        </div>
      </section>

      <section class="menu-block">
        <div class="row mb-4">
    <div class="col-12">
      <h3 class="mb-4"><i class="fas fa-wine-glass text-info me-2"></i>Bebidas</h3>
    </div>
  </div>

  <div class="row g-4">
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga1.jpg" class="card-img-top" alt="Coca Cola" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Coca Cola</h5>
          <p class="card-text text-muted small">Refresco de cola 330ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 5</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Coca Cola')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga2.jpg" class="card-img-top" alt="Pepsi" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Pepsi</h5>
          <p class="card-text text-muted small">Refresco de cola 330ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 5</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Pepsi')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga3.jpg" class="card-img-top" alt="Fanta Naranja" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Fanta Naranja</h5>
          <p class="card-text text-muted small">Refresco de naranja 330ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 5</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Fanta Naranja')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga4.jpg" class="card-img-top" alt="Agua Mineral" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Agua Mineral</h5>
          <p class="card-text text-muted small">Botella de agua 500ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 3</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Agua Mineral')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga5.jpg" class="card-img-top" alt="Jugo de Naranja" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Jugo de Naranja</h5>
          <p class="card-text text-muted small">Jugo natural 250ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 6</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Jugo de Naranja')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga6.jpg" class="card-img-top" alt="Jugo de Piña" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Jugo de Piña</h5>
          <p class="card-text text-muted small">Jugo natural 250ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 6</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Jugo de Piña')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga7.jpg" class="card-img-top" alt="Sprite" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Sprite</h5>
          <p class="card-text text-muted small">Refresco limon-lima 330ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 5</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Sprite')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
    <div class="col-lg-4 col-md-6">
      <div class="card h-100 shadow-sm">
        <img src="img/ga8.jpg" class="card-img-top" alt="Inca Kola" style="height: 200px; object-fit: cover;">
        <div class="card-body d-flex flex-column">
          <h5 class="card-title">Inca Kola</h5>
          <p class="card-text text-muted small">Refresco peruano 330ml.</p>
          <div class="mt-auto text-center">
            <p class="text-danger fw-bold mb-2">S/ 5</p>
            <button class="btn btn-info btn-sm" onclick="pedirBebida('Inca Kola')"><i class="fas fa-plus me-1"></i>Agregar</button>
          </div>
        </div>
      </div>
    </div>
  </div>

      </section>
    </main>

  </div>
</div>

<div class="modal fade" id="editarPedidoModal" tabindex="-1" aria-labelledby="editarPedidoModalLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-xl modal-dialog-scrollable">
    <div class="modal-content pedido-modal">
      <div class="modal-header pedido-modal__header">
        <div class="pedido-modal__heading">
          <img id="cartPreviewImage" class="pedido-modal__preview" src="img/pizza2.jpg" alt="Vista previa del pedido">
          <div class="pedido-modal__heading-text">
            <span>Mesa <?= e((string) ($_GET['mesa'] ?? '-')) ?></span>
            <h5 class="modal-title pedido-modal__title" id="editarPedidoModalLabel">Editar pedido</h5>
          </div>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
      </div>
      <div class="modal-body pedido-modal__body">
        <div class="pedido-modal__summary">
          <div class="pedido-modal__metric">
            <span>Productos en borrador</span>
            <strong><span id="pedidoBorradorConteo">0</span></strong>
          </div>
          <div class="pedido-modal__metric pedido-modal__metric--total">
            <span>Total</span>
            <strong id="pedidoBorradorTotal">S/ 0.00</strong>
          </div>
        </div>

        <div class="pedido-modal__list">
          <div id="pedidoBorradorLista"></div>
        </div>

        <div class="pedido-modal__footer">
          <div class="order-card__actions">
            <button class="btn btn-outline-danger" type="button" onclick="deshacerUltimoPedido()">
              <i class="fas fa-rotate-left me-1"></i>Deshacer
            </button>
            <button class="btn btn-outline-danger" type="button" onclick="vaciarPedidoBorrador()">
              <i class="fas fa-trash me-1"></i>Vaciar
            </button>
            <button class="btn btn-warning" type="button" onclick="enviarCocina()">
              <i class="fas fa-paper-plane me-1"></i>Enviar a Cocina
            </button>
          </div>
        </div>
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
