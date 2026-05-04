let pedidos = [];
let ventas = [];
let autoRefreshHandle = null;
let marcaTarjetaActual = "visa";

const appConfig = window.APP_CONFIG || {};
const businessName = appConfig.businessName || "Pizzeria Anto'S";
const currencySymbol = appConfig.currencySymbol || "S/";
const refreshIntervalSeconds = Number(appConfig.refreshIntervalSeconds || 12);
const csrfToken = appConfig.csrfToken || "";
const configuracionPagosDigitales = appConfig.digitalPayments || {
  yape: {
    nombre: "Yape",
    receptor: businessName,
    identificador: "945000123",
    qrReal: "img/qr-yape.png"
  },
  plin: {
    nombre: "Plin",
    receptor: businessName,
    identificador: "945000123",
    qrReal: "img/qr-plin.png"
  }
};

const precios = {
  Pepperoni: { personal: 20, mediana: 30, familiar: 45 },
  Hawaiana: { personal: 21, mediana: 31, familiar: 46 },
  "4 Quesos": { personal: 23, mediana: 33, familiar: 48 },
  Vegetariana: { personal: 20, mediana: 30, familiar: 44 },
  Suprema: { personal: 24, mediana: 34, familiar: 49 },
  Barbacoa: { personal: 23, mediana: 33, familiar: 47 },
  Mexicana: { personal: 22, mediana: 32, familiar: 46 },
  "Pollo y ChampiÃ±ones": { personal: 22, mediana: 32, familiar: 46 },
  Napolitana: { personal: 19, mediana: 29, familiar: 43 },
  Carbonara: { personal: 24, mediana: 34, familiar: 50 },
  Margherita: { personal: 18, mediana: 28, familiar: 42 },
  "Hawaiana Especial": { personal: 25, mediana: 35, familiar: 52 }
};

const preciosBebidas = {
  "Coca Cola": 5,
  Pepsi: 5,
  "Fanta Naranja": 5,
  "Agua Mineral": 3,
  "Jugo de Naranja": 6,
  "Jugo de PiÃ±a": 6,
  Sprite: 5,
  "Inca Kola": 5
};

const imagenesProductos = {
  Pepperoni: "img/piz1.jpeg",
  Hawaiana: "img/piz2.jpeg",
  "4 Quesos": "img/piz3.jpeg",
  Vegetariana: "img/piz4.jpeg",
  Suprema: "img/piz5.jpg",
  Barbacoa: "img/piz6.jpg",
  Mexicana: "img/piz7.jpg",
  "Pollo y ChampiÃ±ones": "img/piz8.jpg",
  Napolitana: "img/piz9.jpg",
  Carbonara: "img/piz10.jpg",
  Margherita: "img/piz11.jpg",
  "Hawaiana Especial": "img/piz12.jpg",
  "Coca Cola": "img/ga1.jpg",
  Pepsi: "img/ga2.jpg",
  "Fanta Naranja": "img/ga3.jpg",
  "Agua Mineral": "img/ga4.jpg",
  "Jugo de Naranja": "img/ga5.jpg",
  "Jugo de PiÃ±a": "img/ga6.jpg",
  Sprite: "img/ga7.jpg",
  "Inca Kola": "img/ga8.jpg"
};

function ensureNoticeHost() {
  let host = document.getElementById("appNoticeHost");
  if (host) return host;

  host = document.createElement("div");
  host.id = "appNoticeHost";
  host.className = "app-notice-host";
  document.body.appendChild(host);
  return host;
}

function appNotice(message, tone = "info") {
  const text = String(message || "").trim();
  if (!text) return;

  const host = ensureNoticeHost();
  const notice = document.createElement("div");
  notice.className = `app-notice app-notice--${tone}`;

  const icon =
    tone === "success"
      ? "fa-circle-check"
      : tone === "error"
        ? "fa-circle-exclamation"
        : tone === "warning"
          ? "fa-triangle-exclamation"
          : "fa-bell";

  notice.innerHTML = `
    <div class="app-notice__icon"><i class="fas ${icon}"></i></div>
    <div class="app-notice__body">${text}</div>
    <button type="button" class="app-notice__close" aria-label="Cerrar">
      <i class="fas fa-xmark"></i>
    </button>
  `;

  const removeNotice = () => {
    notice.classList.add("is-leaving");
    window.setTimeout(() => notice.remove(), 220);
  };

  notice.querySelector(".app-notice__close")?.addEventListener("click", removeNotice);
  host.appendChild(notice);
  window.setTimeout(() => notice.classList.add("is-visible"), 10);
  window.setTimeout(removeNotice, 3600);
}

window.alert = (message) => {
  const text = String(message || "");
  const tone = /error|no se pudo|no hay|corrige|ingresa|valido|invalido/i.test(text)
    ? "warning"
    : "success";
  appNotice(text, tone);
};

function money(value) {
  return `${currencySymbol} ${Number(value || 0).toFixed(2)}`;
}

function normalizarProductoNombre(producto) {
  const alias = {
    "Pollo y Champiñones": "Pollo y ChampiÃ±ones",
    "Jugo de Piña": "Jugo de PiÃ±a"
  };
  return alias[producto] || producto;
}

function localDateISO(date = new Date()) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function currentMesa() {
  return new URLSearchParams(window.location.search).get("mesa");
}

function buildQuery(params) {
  const query = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && String(value).trim() !== "") {
      query.set(key, String(value));
    }
  });
  const built = query.toString();
  return built ? `?${built}` : "";
}

async function parseApiResponse(response) {
  const data = await response.json().catch(() => ({
    ok: false,
    message: "La respuesta del servidor no se pudo leer."
  }));

  if (!response.ok || data.ok === false) {
    throw new Error(data.message || "No se pudo completar la operacion.");
  }

  return data;
}

async function apiGet(url) {
  const response = await fetch(url, {
    cache: "no-store",
    headers: {
      "X-Requested-With": "fetch",
      "X-CSRF-Token": csrfToken
    }
  });
  return parseApiResponse(response);
}

async function apiPost(url, payload) {
  const response = await fetch(url, {
    method: "POST",
    headers: {
      "Content-Type": "application/json",
      "X-Requested-With": "fetch",
      "X-CSRF-Token": csrfToken
    },
    body: JSON.stringify(payload)
  });
  return parseApiResponse(response);
}

async function cargarPedidos() {
  const data = await apiGet("api/pedidos.php");
  pedidos = data.pedidos || [];
  return pedidos;
}

async function cargarVentas(params = {}) {
  const data = await apiGet(`api/ventas.php${buildQuery(params)}`);
  ventas = data.ventas || [];
  return data;
}

function obtenerPrecioProducto(producto, tamano) {
  const clave = normalizarProductoNombre(producto);

  if (precios[clave]) {
    return precios[clave][tamano] || 0;
  }
  return preciosBebidas[clave] || 0;
}

function obtenerImagenProducto(producto) {
  const clave = normalizarProductoNombre(producto);
  return imagenesProductos[clave] || "img/default.jpg";
}

function borradorMesaKey(mesa) {
  return `menu_borrador_mesa_${mesa}`;
}

function obtenerBorradorMesa(mesa) {
  if (!mesa) return [];

  try {
    const raw = window.sessionStorage.getItem(borradorMesaKey(mesa));
    const parsed = raw ? JSON.parse(raw) : [];
    return Array.isArray(parsed) ? parsed : [];
  } catch (error) {
    console.warn("No se pudo leer el borrador de la mesa:", error);
    return [];
  }
}

function guardarBorradorMesa(mesa, items) {
  if (!mesa) return;
  window.sessionStorage.setItem(borradorMesaKey(mesa), JSON.stringify(items));
}

function agregarAlBorradorMesa(mesa, producto, tamano) {
  const borrador = obtenerBorradorMesa(mesa);
  const existente = borrador.find((item) => item.producto === producto && item.tamano === tamano);
  if (existente) {
    existente.cantidad = Number(existente.cantidad || 1) + 1;
  } else {
    borrador.push({
      draftId: `${Date.now()}-${Math.random().toString(16).slice(2, 8)}`,
      producto,
      tamano,
      precio: obtenerPrecioProducto(producto, tamano),
      cantidad: 1
    });
  }
  guardarBorradorMesa(mesa, borrador);
}

function quitarDelBorradorMesa(mesa, draftId) {
  const borrador = obtenerBorradorMesa(mesa)
    .map((item) => {
      if (item.draftId !== draftId) return item;
      return { ...item, cantidad: Number(item.cantidad || 1) - 1 };
    })
    .filter((item) => Number(item.cantidad || 1) > 0);
  guardarBorradorMesa(mesa, borrador);
}

function vaciarBorradorMesa(mesa) {
  if (!mesa) return;
  window.sessionStorage.removeItem(borradorMesaKey(mesa));
}

async function estadoMesas() {
  const mesas = document.querySelectorAll(".mesa");
  if (!mesas.length) return;

  try {
    await cargarPedidos();

    for (let i = 1; i <= mesas.length; i += 1) {
      const mesa = mesas[i - 1];
      if (!mesa) continue;

      const estadosMesa = pedidos
        .filter((pedido) => Number(pedido.mesa) === i && pedido.estado !== "pagado")
        .map((pedido) => pedido.estado);

      let estado = "libre";
      if (estadosMesa.includes("pendiente")) {
        estado = "proceso";
      } else if (estadosMesa.includes("listo")) {
        estado = "listo";
      } else if (estadosMesa.includes("entregado")) {
        estado = "por-cobrar";
      }

      mesa.classList.remove("border-success", "border-warning", "border-danger");
      mesa.classList.add(
        estado === "libre"
          ? "border-success"
          : estado === "proceso" || estado === "por-cobrar"
            ? "border-warning"
            : "border-danger"
      );

      const oldBadge = mesa.querySelector(".status-badge");
      if (oldBadge) {
        oldBadge.remove();
      }

      const badge = document.createElement("span");
      badge.className = "status-badge badge position-absolute top-0 end-0 m-2";
      badge.textContent = estado === "libre"
        ? "Libre"
        : estado === "proceso"
          ? "En proceso"
          : estado === "listo"
            ? "Listo"
            : "Por cobrar";
      badge.classList.add(
        estado === "libre"
          ? "bg-success"
          : estado === "proceso" || estado === "por-cobrar"
            ? "bg-warning"
            : "bg-danger"
      );

      mesa.style.position = "relative";
      mesa.appendChild(badge);
    }
  } catch (error) {
    console.error(error);
    alert(error.message);
  }
}

function irMesa(num) {
  window.location.href = `menu.php?mesa=${num}`;
}

function openEditarPedidoModal() {
  const modalElement = document.getElementById("editarPedidoModal");
  if (!modalElement || !window.bootstrap?.Modal) return;

  const modal = window.bootstrap.Modal.getOrCreateInstance(modalElement);
  modal.show();
}

function enfocarCarrito() {
  const button = document.getElementById("editarPedidoBtn");
  if (!button) return;

  button.classList.remove("is-active");
  window.requestAnimationFrame(() => {
    button.classList.add("is-active");
  });
  window.setTimeout(() => {
    button.classList.remove("is-active");
  }, 1400);
}

async function pedir(producto, tamano) {
  const mesa = currentMesa();
  if (!mesa) {
    alert("Mesa no encontrada.");
    return;
  }

  try {
    agregarAlBorradorMesa(mesa, producto, tamano);
    await mostrarPedidoMesa();
    if (document.getElementById("recomendaciones")) {
      await mostrarRecomendaciones();
    }
    enfocarCarrito();
    appNotice(`${producto} agregado al borrador de la mesa ${mesa}.`, "success");
  } catch (error) {
    alert(error.message);
  }
}

async function pedirBebida(nombre) {
  await pedir(nombre, "unidad");
}

async function enviarCocina() {
  const mesa = currentMesa();
  if (!mesa) {
    alert("Mesa no encontrada.");
    return;
  }

  const borrador = obtenerBorradorMesa(mesa);

  if (borrador.length === 0) {
    alert("No hay productos en el borrador para enviar a cocina.");
    return;
  }

  try {
    for (const item of borrador) {
      const cantidad = Number(item.cantidad || 1);
      for (let i = 0; i < cantidad; i += 1) {
        await apiPost("api/pedidos.php", {
          action: "crear",
          mesa,
          producto: item.producto,
          tamano: item.tamano,
          precio: item.precio
        });
      }
    }

    vaciarBorradorMesa(mesa);
    await mostrarPedidoMesa();
    await cargarPedidos();
    if (document.getElementById("recomendaciones")) {
      await mostrarRecomendaciones();
    }
    const totalItems = borrador.reduce((carry, item) => carry + Number(item.cantidad || 1), 0);
    appNotice(`Mesa ${mesa}: ${totalItems} item(s) enviados a cocina.`, "success");
  } catch (error) {
    alert(error.message);
  }
}

async function mostrarPedidoMesa() {
  const borradorLista = document.getElementById("pedidoBorradorLista");
  const pendienteLista = document.getElementById("pedidoPendienteLista");
  const borradorConteo = document.getElementById("pedidoBorradorConteo");
  const borradorConteoNav = document.getElementById("pedidoBorradorConteoNav");
  const borradorTotal = document.getElementById("pedidoBorradorTotal");
  const cartPreviewImage = document.getElementById("cartPreviewImage");
  const mesa = currentMesa();

  if (!borradorLista || !mesa) return;

  await cargarPedidos();

  const borrador = obtenerBorradorMesa(mesa);
  const pendientesMesa = pedidos.filter(
    (pedido) => Number(pedido.mesa) === Number(mesa) && pedido.estado === "pendiente"
  );
  const total = borrador.reduce((carry, item) => carry + (Number(item.precio || 0) * Number(item.cantidad || 1)), 0);
  const cantidadBorrador = borrador.reduce((carry, item) => carry + Number(item.cantidad || 1), 0);
  const pendientesAgrupados = agruparItemsPedido(pendientesMesa);

  if (borradorConteo) {
    borradorConteo.textContent = String(cantidadBorrador);
  }
  if (borradorConteoNav) {
    borradorConteoNav.textContent = String(cantidadBorrador);
  }
  if (borradorTotal) {
    borradorTotal.textContent = money(total);
  }
  if (cartPreviewImage) {
    cartPreviewImage.src = borrador.length > 0
      ? obtenerImagenProducto(borrador[0].producto)
      : "img/pizza2.jpg";
  }

  borradorLista.innerHTML = borrador.length === 0
    ? `<div class="order-empty">Todavia no agregaste productos al borrador de esta mesa.</div>`
    : borrador.map((item) => `
        <article class="pedido-item">
          <img class="pedido-item__media" src="${obtenerImagenProducto(item.producto)}" alt="${item.producto}">
          <div class="pedido-item__body">
            <div class="pedido-item__top">
              <div>
                <div class="order-item__name">${item.producto}</div>
                <div class="order-item__meta">${item.tamano} - ${money(item.precio)} c/u</div>
              </div>
              <span class="pedido-item__badge">x${Number(item.cantidad || 1)}</span>
            </div>
            <div class="pedido-item__footer">
              <span class="order-item__price">${money(Number(item.precio || 0) * Number(item.cantidad || 1))}</span>
              <div class="pedido-item__actions">
                <button class="btn btn-sm btn-outline-secondary" type="button" title="Quitar una unidad" onclick="quitarItemBorrador('${item.draftId}')">
                  <i class="fas fa-minus"></i>
                </button>
                <button class="btn btn-sm btn-outline-secondary" type="button" title="Agregar una unidad" onclick="sumarItemBorrador('${item.draftId}')">
                  <i class="fas fa-plus"></i>
                </button>
                <button class="btn btn-sm btn-outline-danger" type="button" title="Quitar todo este producto" onclick="eliminarGrupoBorrador('${item.draftId}')">
                  <i class="fas fa-trash"></i>
                </button>
              </div>
            </div>
          </div>
        </article>
      `).join("");

  if (pendienteLista) {
    pendienteLista.innerHTML = pendientesMesa.length === 0
      ? `<div class="order-empty">Aun no enviaste productos a cocina desde esta mesa.</div>`
      : pendientesAgrupados.map((item) => `
          <article class="pedido-item">
            <img class="pedido-item__media" src="${obtenerImagenProducto(item.producto)}" alt="${item.producto}">
            <div class="pedido-item__body">
              <div class="pedido-item__top">
                <div>
                  <div class="order-item__name">${item.producto}</div>
                  <div class="order-item__meta">${item.tamano} - Pendiente en cocina</div>
                </div>
                <span class="pedido-item__badge pedido-item__badge--soft">x${item.cantidad}</span>
              </div>
              <div class="pedido-item__footer">
                <span class="order-item__price">${money(item.total)}</span>
                <div class="pedido-item__actions pedido-item__actions--single">
                  <button class="btn btn-sm btn-outline-danger" type="button" title="Cancelar una unidad pendiente" onclick="cancelarPendienteMesa(${item.id})">
                    <i class="fas fa-minus me-1"></i>Cancelar
                  </button>
                </div>
              </div>
            </div>
          </article>
        `).join("");
  }
}

async function quitarItemBorrador(draftId) {
  const mesa = currentMesa();
  if (!mesa) return;

  const item = obtenerBorradorMesa(mesa).find((draftItem) => draftItem.draftId === draftId);
  quitarDelBorradorMesa(mesa, draftId);
  await mostrarPedidoMesa();
  if (item && Number(item.cantidad || 1) > 1) {
    appNotice(`Se resto una unidad de ${item.producto}.`, "warning");
    return;
  }
  appNotice("Item retirado del borrador.", "warning");
}

function agruparItemsPedido(items) {
  const grouped = new Map();

  items.forEach((item) => {
    const key = `${item.producto}::${item.tamano}`;
    if (!grouped.has(key)) {
      grouped.set(key, {
        id: item.id,
        producto: item.producto,
        tamano: item.tamano,
        cantidad: 0,
        total: 0
      });
    }

    const current = grouped.get(key);
    current.id = item.id;
    current.cantidad += 1;
    current.total += Number(item.precio || 0);
  });

  return Array.from(grouped.values());
}

async function sumarItemBorrador(draftId) {
  const mesa = currentMesa();
  if (!mesa) return;

  const borrador = obtenerBorradorMesa(mesa).map((item) => {
    if (item.draftId !== draftId) return item;
    return { ...item, cantidad: Number(item.cantidad || 1) + 1 };
  });
  guardarBorradorMesa(mesa, borrador);
  await mostrarPedidoMesa();
  const actualizado = borrador.find((item) => item.draftId === draftId);
  if (actualizado) {
    appNotice(`Ahora tienes ${actualizado.cantidad} unidad(es) de ${actualizado.producto}.`, "success");
  }
}

async function eliminarGrupoBorrador(draftId) {
  const mesa = currentMesa();
  if (!mesa) return;

  const borrador = obtenerBorradorMesa(mesa).filter((item) => item.draftId !== draftId);
  guardarBorradorMesa(mesa, borrador);
  await mostrarPedidoMesa();
  appNotice("Producto retirado por completo del borrador.", "warning");
}

async function deshacerUltimoPedido() {
  const mesa = currentMesa();
  if (!mesa) return;

  const borrador = obtenerBorradorMesa(mesa);
  if (borrador.length === 0) {
    alert("No hay items en el borrador para deshacer.");
    return;
  }

  const ultimoIndex = borrador.length - 1;
  const ultimo = borrador[ultimoIndex];

  if (Number(ultimo.cantidad || 1) > 1) {
    borrador[ultimoIndex] = {
      ...ultimo,
      cantidad: Number(ultimo.cantidad || 1) - 1
    };
  } else {
    borrador.pop();
  }

  guardarBorradorMesa(mesa, borrador);
  await mostrarPedidoMesa();
  appNotice("Se deshizo el ultimo item agregado.", "warning");
}

async function vaciarPedidoBorrador() {
  const mesa = currentMesa();
  if (!mesa) return;

  const borrador = obtenerBorradorMesa(mesa);
  if (borrador.length === 0) {
    alert("El borrador ya esta vacio.");
    return;
  }

  vaciarBorradorMesa(mesa);
  await mostrarPedidoMesa();
  appNotice("Se vacio el borrador de la mesa.", "warning");
}

async function cancelarPendienteMesa(id) {
  try {
    await apiPost("api/pedidos.php", { action: "eliminar", id });
    await mostrarPedidoMesa();
    appNotice("Producto pendiente cancelado antes de preparacion.", "warning");
  } catch (error) {
    alert(error.message);
  }
}

function agruparPorMesa(items) {
  return items.reduce((carry, item) => {
    if (!carry[item.mesa]) {
      carry[item.mesa] = [];
    }
    carry[item.mesa].push(item);
    return carry;
  }, {});
}

function minutosTranscurridos(fechaTexto) {
  if (!fechaTexto) return 0;
  const fecha = new Date(String(fechaTexto).replace(" ", "T"));
  if (Number.isNaN(fecha.getTime())) return 0;
  return Math.max(0, Math.round((Date.now() - fecha.getTime()) / 60000));
}

function etiquetaEspera(minutos) {
  if (minutos >= 30) return "Urgente";
  if (minutos >= 15) return "En cola";
  return "Reciente";
}

async function mostrarCocina() {
  const lista = document.getElementById("listaPedidos");
  if (!lista) return;

  try {
    await cargarPedidos();
    lista.innerHTML = "";

    const pendientes = pedidos.filter((pedido) => pedido.estado === "pendiente");
    const kpiMesas = document.getElementById("kpiMesasCocina");
    const kpiItems = document.getElementById("kpiItemsCocina");
    const kpiTiempo = document.getElementById("kpiTiempoCocina");
    const esperaMaxima = pendientes.reduce(
      (max, pedido) => Math.max(max, minutosTranscurridos(pedido.created_at)),
      0
    );

    if (kpiMesas) {
      kpiMesas.textContent = String(new Set(pendientes.map((pedido) => pedido.mesa)).size);
    }
    if (kpiItems) {
      kpiItems.textContent = String(pendientes.length);
    }
    if (kpiTiempo) {
      kpiTiempo.textContent = esperaMaxima > 0 ? `${esperaMaxima} min` : "-";
    }

    if (pendientes.length === 0) {
      lista.innerHTML = `
        <div class="col-12">
          <div class="alert alert-info text-center" role="alert">
            <i class="fas fa-concierge-bell fa-3x mb-3"></i>
            <h4>No hay pedidos pendientes</h4>
            <p>Los pedidos apareceran aqui cuando se envien desde el menu.</p>
          </div>
        </div>
      `;
      return;
    }

    const mesas = agruparPorMesa(pendientes);
    Object.keys(mesas).forEach((mesa) => {
      const pedidosMesa = mesas[mesa];
      const esperaMesa = pedidosMesa.reduce(
        (max, pedido) => Math.max(max, minutosTranscurridos(pedido.created_at)),
        0
      );

      const productosMesa = pedidosMesa
        .map((pedido) => {
          const imgSrc = obtenerImagenProducto(pedido.producto);
          const esperaItem = minutosTranscurridos(pedido.created_at);
          return `
            <article class="ticket-item">
              <div class="ticket-item__media">
                <img src="${imgSrc}" alt="${pedido.producto}">
              </div>
              <div class="ticket-item__body">
                <div class="ticket-item__top">
                  <div>
                    <h4 class="ticket-item__title">${pedido.producto}</h4>
                    <p class="ticket-item__size">${pedido.tamano}</p>
                  </div>
                  <span class="ticket-item__time">${esperaItem} min</span>
                </div>
                <div class="ticket-item__actions">
                  <button class="btn btn-success btn-lg" onclick="listoProducto(${pedido.id})" title="Marcar como listo">
                    <i class="fas fa-check me-2"></i>Listo
                  </button>
                  <button class="btn btn-outline-danger btn-lg" onclick="cancelarProducto(${pedido.id})" title="Cancelar">
                    <i class="fas fa-times me-2"></i>Cancelar
                  </button>
                </div>
              </div>
            </article>
          `;
        })
        .join("");

      const col = document.createElement("div");
      col.className = "col-12";
      col.innerHTML = `
        <section class="kitchen-ticket">
          <header class="kitchen-ticket__header">
            <div class="kitchen-ticket__mesa">
              <span class="kitchen-ticket__mesa-label">Mesa</span>
              <strong class="kitchen-ticket__mesa-number">${mesa}</strong>
            </div>
            <div class="kitchen-ticket__meta">
              <span class="kitchen-ticket__chip">${pedidosMesa.length} item(s)</span>
              <span class="kitchen-ticket__chip kitchen-ticket__chip--alert">${etiquetaEspera(esperaMesa)}</span>
              <span class="kitchen-ticket__age">${esperaMesa} min en espera</span>
            </div>
          </header>
          <div class="kitchen-ticket__items">${productosMesa}</div>
        </section>
      `;
      lista.appendChild(col);
    });
  } catch (error) {
    alert(error.message);
  }
}

async function listoProducto(id) {
  try {
    await apiPost("api/pedidos.php", { action: "actualizar_estado", id, estado: "listo" });
    await mostrarCocina();
  } catch (error) {
    alert(error.message);
  }
}

async function cancelarProducto(id) {
  try {
    await apiPost("api/pedidos.php", { action: "eliminar", id });
    await mostrarCocina();
  } catch (error) {
    alert(error.message);
  }
}

async function mostrarEntregas() {
  const lista = document.getElementById("listaEntregas");
  if (!lista) return;

  try {
    await cargarPedidos();
    lista.innerHTML = "";

    const pedidosListos = pedidos.filter((pedido) => pedido.estado === "listo");
    const mesas = agruparPorMesa(pedidosListos);
    const kpiMesas = document.getElementById("kpiMesasEntregas");
    const kpiItems = document.getElementById("kpiItemsEntregas");
    const kpiEspera = document.getElementById("kpiEsperaEntregas");
    const esperaMaxima = pedidosListos.reduce(
      (max, pedido) => Math.max(max, minutosTranscurridos(pedido.updated_at || pedido.created_at)),
      0
    );

    if (kpiMesas) {
      kpiMesas.textContent = String(Object.keys(mesas).length);
    }
    if (kpiItems) {
      kpiItems.textContent = String(pedidosListos.length);
    }
    if (kpiEspera) {
      kpiEspera.textContent = esperaMaxima > 0 ? `${esperaMaxima} min` : "-";
    }

    if (Object.keys(mesas).length === 0) {
      lista.innerHTML = `
        <div class="col-12">
          <div class="alert alert-warning text-center" role="alert">
            <i class="fas fa-clock fa-3x mb-3"></i>
            <h4>No hay pedidos listos</h4>
            <p>Los pedidos apareceran aqui cuando esten preparados en cocina.</p>
          </div>
        </div>
      `;
      return;
    }

    Object.keys(mesas).forEach((mesa) => {
      let total = 0;
      const pedidosMesa = mesas[mesa];
      const esperaMesa = pedidosMesa.reduce(
        (max, pedido) => Math.max(max, minutosTranscurridos(pedido.updated_at || pedido.created_at)),
        0
      );

      const htmlPedidos = pedidosMesa
        .map((pedido) => {
          const precio = Number(pedido.precio || 0);
          total += precio;
          const imgSrc = obtenerImagenProducto(pedido.producto);
          const esperaItem = minutosTranscurridos(pedido.updated_at || pedido.created_at);
          return `
            <article class="delivery-item">
              <div class="delivery-item__media">
                <img src="${imgSrc}" alt="${pedido.producto}">
              </div>
              <div class="delivery-item__body">
                <div class="delivery-item__top">
                  <div>
                    <h4 class="delivery-item__title">${pedido.producto}</h4>
                    <p class="delivery-item__meta">${pedido.tamano}</p>
                  </div>
                  <div class="text-end">
                    <span class="delivery-item__price">${money(precio)}</span>
                    <span class="delivery-item__time">${esperaItem} min</span>
                  </div>
                </div>
              </div>
            </article>
          `;
        })
        .join("");

      const col = document.createElement("div");
      col.className = "col-xl-6 col-lg-12";
      col.innerHTML = `
        <section class="delivery-ticket">
          <header class="delivery-ticket__header">
            <div class="delivery-ticket__mesa">
              <span class="delivery-ticket__mesa-label">Mesa</span>
              <strong class="delivery-ticket__mesa-number">${mesa}</strong>
            </div>
            <div class="delivery-ticket__meta">
              <span class="delivery-ticket__chip">${pedidosMesa.length} item(s)</span>
              <span class="delivery-ticket__chip delivery-ticket__chip--accent">${etiquetaEspera(esperaMesa)}</span>
              <span class="delivery-ticket__age">${esperaMesa} min listos</span>
            </div>
          </header>
          <div class="delivery-ticket__items">${htmlPedidos}</div>
          <footer class="delivery-ticket__footer">
            <div>
              <div class="delivery-ticket__footer-label">Total de la mesa</div>
              <div class="delivery-ticket__total">${money(total)}</div>
            </div>
            <button class="btn btn-lg btn-success delivery-ticket__action" onclick="entregarMesa(${mesa})">
              <i class="fas fa-check-circle me-2"></i>Marcar entregada
            </button>
          </footer>
        </section>
      `;
      lista.appendChild(col);
    });
  } catch (error) {
    alert(error.message);
  }
}

async function entregarMesa(mesa) {
  try {
    await cargarPedidos();
    const pedidosMesa = pedidos.filter(
      (pedido) => Number(pedido.mesa) === Number(mesa) && pedido.estado === "listo"
    );

    for (const pedido of pedidosMesa) {
      await apiPost("api/pedidos.php", {
        action: "actualizar_estado",
        id: pedido.id,
        estado: "entregado"
      });
    }

    alert(`Mesa ${mesa} entregada. Caja ya puede cobrarla.`);
    await mostrarEntregas();
  } catch (error) {
    alert(error.message);
  }
}

async function obtenerDatosPagoActual() {
  const mesa = currentMesa();
  await cargarPedidos();

  const items = pedidos.filter(
    (pedido) =>
      (pedido.estado === "entregado" || pedido.estado === "listo") &&
      (!mesa || Number(pedido.mesa) === Number(mesa))
  );
  const total = items.reduce((carry, item) => carry + Number(item.precio || 0), 0);

  return { mesa, items, total };
}

async function mostrarPago() {
  const totalHTML = document.getElementById("total");
  if (!totalHTML) return;

  try {
    const { total, items } = await obtenerDatosPagoActual();
    totalHTML.textContent = items.length > 0 ? `Total: ${money(total)}` : "No hay pedidos pendientes de pago";
    mostrarFormularioComprobante();
  } catch (error) {
    alert(error.message);
  }
}

async function mostrarCaja() {
  const lista = document.getElementById("listaCaja");
  if (!lista) return;

  try {
    await cargarPedidos();
    lista.innerHTML = "";

    const mesas = agruparPorMesa(pedidos.filter((pedido) => pedido.estado === "entregado"));
    if (Object.keys(mesas).length === 0) {
      lista.innerHTML = `
        <div class="col-12">
          <div class="alert alert-info text-center">
            <i class="fas fa-wallet fa-3x mb-3"></i>
            <h4>No hay mesas pendientes de cobro</h4>
            <p class="mb-0">Las mesas entregadas apareceran aqui para que caja procese el pago.</p>
          </div>
        </div>
      `;
      return;
    }

    Object.keys(mesas).forEach((mesa) => {
      let total = 0;
      const detalle = mesas[mesa]
        .map((pedido) => {
          const precio = Number(pedido.precio || 0);
          total += precio;
          return `
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <span>${pedido.producto} (${pedido.tamano})</span>
              <span class="badge bg-primary rounded-pill">${money(precio)}</span>
            </li>
          `;
        })
        .join("");

      const col = document.createElement("div");
      col.className = "col-lg-4 col-md-6";
      col.innerHTML = `
        <div class="card shadow-sm h-100 border-0">
          <div class="card-header bg-warning text-dark">
            <h5 class="card-title mb-0"><i class="fas fa-chair me-2"></i>Mesa ${mesa}</h5>
          </div>
          <div class="card-body d-flex flex-column">
            <ul class="list-group list-group-flush mb-3">${detalle}</ul>
            <div class="mt-auto">
              <h4 class="text-success">Total: ${money(total)}</h4>
              <button class="btn btn-success w-100" onclick="cobrarMesa(${mesa})">
                <i class="fas fa-credit-card me-2"></i>Cobrar Mesa
              </button>
            </div>
          </div>
        </div>
      `;
      lista.appendChild(col);
    });
  } catch (error) {
    alert(error.message);
  }
}

function cobrarMesa(mesa) {
  window.location.href = `pago.php?mesa=${mesa}`;
}

async function mostrarMetodo() {
  const metodo = document.getElementById("metodo")?.value;
  const contenedor = document.getElementById("datosPago");
  if (!contenedor) return;

  contenedor.innerHTML = "";

  if (metodo === "yape" || metodo === "plin") {
    try {
      const { total, mesa } = await obtenerDatosPagoActual();
      contenedor.innerHTML = renderQRPago(metodo, mesa, total);
      await generarQRPagoEnPantalla(metodo, mesa, total);
    } catch (error) {
      contenedor.innerHTML = `<div class="alert alert-warning">${error.message}</div>`;
    }
  }
}

async function pagar() {
  const metodo = document.getElementById("metodo")?.value || "efectivo";
  const { items, total, mesa } = await obtenerDatosPagoActual();

  if (items.length === 0) {
    alert("No hay pedidos listos para pagar.");
    return;
  }

  const contenedor = document.getElementById("datosPago");
  if (metodo === "tarjeta") {
    if (contenedor) contenedor.innerHTML = "";
    abrirModalTarjeta();
    return;
  }

  if (metodo === "yape" || metodo === "plin") {
    if (contenedor) {
      contenedor.innerHTML = renderQRPago(metodo, mesa, total);
      await generarQRPagoEnPantalla(metodo, mesa, total);
    }
    return;
  }

  await guardarVenta(metodo, items);
}

function actualizarVisualTarjeta() {
  const numero = (document.getElementById("numeroTarjeta")?.value || "").replace(/[^\d]/g, "");
  const numeroDisplay = numero
    ? numero.replace(/(.{4})/g, "$1 ").trim()
    : "**** **** **** ****";
  document.getElementById("displayNumero").textContent = numeroDisplay;
  document.getElementById("displayTitular").textContent =
    (document.getElementById("titularTarjeta")?.value || "").trim().toUpperCase() || "TU NOMBRE";
  document.getElementById("displayFecha").textContent =
    (document.getElementById("fechaExp")?.value || "").trim() || "MM/YY";
}

function seleccionarMarca(marca) {
  marcaTarjetaActual = marca;
  document.getElementById("btnVisa")?.classList.toggle("active", marca === "visa");
  document.getElementById("btnMastercard")?.classList.toggle("active", marca === "mastercard");
  actualizarMarcaDisplay();
}

function detectarMarcaTarjeta() {
  const numero = (document.getElementById("numeroTarjeta")?.value || "").replace(/\s/g, "");
  if (numero.startsWith("4")) {
    seleccionarMarca("visa");
  } else if (numero.startsWith("5") || numero.startsWith("2")) {
    seleccionarMarca("mastercard");
  }
}

function actualizarMarcaDisplay() {
  const brandEl = document.getElementById("displayBrand");
  if (!brandEl) return;

  brandEl.innerHTML =
    marcaTarjetaActual === "visa"
      ? '<i class="fab fa-cc-visa text-white me-1"></i> VISA'
      : '<i class="fab fa-cc-mastercard text-white me-1"></i> MASTERCARD';
}

function abrirModalTarjeta() {
  const modalEl = document.getElementById("modalTarjeta");
  if (!modalEl || typeof bootstrap === "undefined" || !bootstrap.Modal) {
    alert("No se pudo abrir el modal de tarjeta.");
    return;
  }

  const modal = new bootstrap.Modal(modalEl);
  modal.show();
  document.getElementById("numeroTarjeta").value = "";
  document.getElementById("titularTarjeta").value = "";
  document.getElementById("fechaExp").value = "";
  document.getElementById("cvvTarjeta").value = "";
  limpiarErrores();
  seleccionarMarca("visa");
  actualizarVisualTarjeta();
}

function cerrarModal() {
  const modal = bootstrap.Modal.getInstance(document.getElementById("modalTarjeta"));
  if (modal) modal.hide();
}

function formatearTarjeta(input) {
  const valor = input.value.replace(/\D/g, "");
  const formateado = valor.match(/.{1,4}/g)?.join(" ") || "";
  input.value = formateado.substring(0, 19);
}

function formatearFecha(input) {
  let valor = input.value.replace(/\D/g, "");
  if (valor.length >= 2) {
    valor = `${valor.substring(0, 2)}/${valor.substring(2, 4)}`;
  }
  input.value = valor;
}

function soloNumeros(input) {
  input.value = input.value.replace(/\D/g, "");
}

function limpiarErrores() {
  ["errorNumero", "errorTitular", "errorFecha", "errorCvv"].forEach((id) => {
    const el = document.getElementById(id);
    if (el) el.textContent = "";
  });
}

function validarTarjeta() {
  let esValido = true;
  limpiarErrores();

  const numero = document.getElementById("numeroTarjeta").value.replace(/\s/g, "");
  if (!numero || numero.length !== 16 || !/^\d+$/.test(numero)) {
    document.getElementById("errorNumero").textContent = "Ingresa 16 digitos validos";
    esValido = false;
  }

  const titular = document.getElementById("titularTarjeta").value.trim();
  if (!titular || titular.length < 3) {
    document.getElementById("errorTitular").textContent = "Ingresa nombre completo del titular";
    esValido = false;
  }

  const fecha = document.getElementById("fechaExp").value;
  if (!fecha || fecha.split("/").length !== 2) {
    document.getElementById("errorFecha").textContent = "Formato: MM/YY";
    esValido = false;
  }

  const cvv = document.getElementById("cvvTarjeta").value;
  if (!cvv || cvv.length < 3 || cvv.length > 4 || !/^\d+$/.test(cvv)) {
    document.getElementById("errorCvv").textContent = "Ingresa 3 o 4 digitos";
    esValido = false;
  }

  return esValido;
}

async function procesarTarjeta() {
  if (!validarTarjeta()) {
    alert("Por favor, corrige los datos de la tarjeta.");
    return;
  }

  const { items } = await obtenerDatosPagoActual();
  cerrarModal();
  await guardarVenta("tarjeta", items);
}

async function confirmarPago(metodo) {
  const { items } = await obtenerDatosPagoActual();
  await guardarVenta(metodo, items);
}

function obtenerReferenciaPagoDigital() {
  return (document.getElementById("referenciaPagoDigital")?.value || "").trim();
}

function mostrarFormularioComprobante() {
  const tipo = document.getElementById("tipoComprobante")?.value || "boleta";
  const docTipo = document.getElementById("clienteDocTipo");
  const docNumero = document.getElementById("clienteDocNumero");
  const nombre = document.getElementById("clienteNombre");
  const ayuda = document.getElementById("ayudaComprobante");
  if (!docTipo || !docNumero || !nombre || !ayuda) return;

  if (tipo === "factura") {
    docTipo.value = "RUC";
    docTipo.disabled = true;
    docNumero.placeholder = "RUC de 11 digitos";
    nombre.placeholder = "Razon social";
    ayuda.textContent = "La factura interna exige RUC valido y razon social del cliente.";
  } else {
    docTipo.disabled = false;
    docNumero.placeholder = docTipo.value === "DNI" ? "DNI de 8 digitos" : docTipo.value === "RUC" ? "RUC de 11 digitos" : "Ingresa documento";
    nombre.placeholder = "Cliente general";
    ayuda.textContent = "La boleta puede salir sin documento. Si agregas DNI o RUC, se mostrara en el comprobante.";
  }
}

function obtenerDatosComprobante() {
  const tipoComprobante = document.getElementById("tipoComprobante")?.value || "boleta";
  const clienteDocTipo = document.getElementById("clienteDocTipo")?.value || "";
  const clienteDocNumero = (document.getElementById("clienteDocNumero")?.value || "").replace(/\D/g, "");
  const clienteNombre = (document.getElementById("clienteNombre")?.value || "").trim();

  if (tipoComprobante === "factura") {
    if (clienteNombre.length < 3) {
      throw new Error("Ingresa la razon social o nombre para la factura.");
    }
    if (!/^\d{11}$/.test(clienteDocNumero)) {
      throw new Error("Ingresa un RUC valido de 11 digitos para la factura.");
    }
    return {
      tipoComprobante,
      clienteDocTipo: "RUC",
      clienteDocNumero,
      clienteNombre
    };
  }

  if (clienteDocTipo === "DNI" && !/^\d{8}$/.test(clienteDocNumero)) {
    throw new Error("El DNI debe tener 8 digitos.");
  }
  if (clienteDocTipo === "RUC" && !/^\d{11}$/.test(clienteDocNumero)) {
    throw new Error("El RUC debe tener 11 digitos.");
  }

  return {
    tipoComprobante,
    clienteDocTipo,
    clienteDocNumero,
    clienteNombre
  };
}

async function confirmarPagoDigital(metodo) {
  const referenciaPago = obtenerReferenciaPagoDigital();
  if (referenciaPago.length < 4) {
    alert("Ingresa el codigo de operacion o referencia del pago.");
    document.getElementById("referenciaPagoDigital")?.focus();
    return;
  }

  const { items } = await obtenerDatosPagoActual();
  await guardarVenta(metodo, items, { referenciaPago });
}

async function guardarVenta(metodo, items, extra = {}) {
  try {
    const mesa = currentMesa();
    const comprobante = obtenerDatosComprobante();
    const response = await apiPost("api/ventas.php", {
      action: "crear",
      metodo,
      mesa,
      items,
      referencia_pago: extra.referenciaPago || "",
      tipo_comprobante: comprobante.tipoComprobante,
      cliente_nombre: comprobante.clienteNombre,
      cliente_doc_tipo: comprobante.clienteDocTipo,
      cliente_doc_numero: comprobante.clienteDocNumero
    });

    await cargarPedidos();
    await mostrarPago();

    const contenedor = document.getElementById("datosPago");
    const referenciaTexto = extra.referenciaPago
      ? `<p class="mb-0 mt-2 small text-muted">Referencia verificada: <strong>${extra.referenciaPago}</strong></p>`
      : "";
    const comprobanteCodigo = response.comprobante?.codigo || "";
    const comprobanteUrl = response.venta_id ? `comprobante.php?id=${response.venta_id}` : "";
    if (contenedor) {
      contenedor.innerHTML = `
        <div class="alert alert-success text-center">
          <h4 class="mb-2"><i class="fas fa-circle-check me-2"></i>Pago registrado</h4>
          <p class="mb-0">La mesa ${mesa || "-"} ya fue cobrada con ${metodo.toUpperCase()}.</p>
          ${comprobanteCodigo ? `<p class="mb-0 mt-2">Comprobante: <strong>${comprobanteCodigo}</strong></p>` : ""}
          ${referenciaTexto}
          ${comprobanteUrl ? `<div class="mt-3"><a href="${comprobanteUrl}" target="_blank" rel="noopener" class="btn btn-outline-success"><i class="fas fa-print me-2"></i>Ver comprobante</a></div>` : ""}
        </div>
      `;
    }

    alert(`Pago realizado con ${metodo.toUpperCase()}.`);
  } catch (error) {
    alert(error.message);
  }
}

function renderQRPago(metodo, mesa, total) {
  const configuracion = configuracionPagosDigitales[metodo] || {
    nombre: metodo.toUpperCase(),
    receptor: businessName,
    identificador: "-",
    qrReal: ""
  };

  return `
    <div class="qr-container text-center">
      <h3>Escanea el QR de ${configuracion.nombre}</h3>
      <div id="qrPagoContenedor" class="qr-canvas-wrap">
        <canvas id="qrPagoCanvas" width="220" height="220" aria-label="QR ${configuracion.nombre}"></canvas>
      </div>
      <p style="color:#333;margin-top:15px;">Monto a pagar: <strong>${money(total)}</strong></p>
      <p style="color:#666;font-size:0.9em;margin-bottom:6px;">${configuracion.nombre} destino: <strong>${configuracion.identificador || "Sin configurar"}</strong></p>
      <p style="color:#666;font-size:0.9em;">Receptor: <strong>${configuracion.receptor || businessName}</strong></p>
      <div id="qrPagoAyuda" class="small text-muted mt-2"></div>
      <div class="text-start mt-3">
        <label for="referenciaPagoDigital" class="form-label fw-semibold">Codigo de operacion o referencia verificada</label>
        <input type="text" id="referenciaPagoDigital" class="form-control" placeholder="Ejemplo: 12345678" autocomplete="off">
        <div class="form-text">Verifica el abono en la app del receptor y guarda aqui el codigo del movimiento.</div>
      </div>
      <button class="btn-confirmar" onclick="confirmarPagoDigital('${metodo}')">
        <i class="fas fa-check"></i> Verificar y registrar pago
      </button>
    </div>
  `;
}

function cargarImagenQR(src) {
  return new Promise((resolve, reject) => {
    const image = new Image();
    image.onload = () => resolve(src);
    image.onerror = reject;
    image.src = src;
  });
}

function mostrarMensajeSinQROficial(contenedor, ayuda, configuracion, mensaje) {
  contenedor.innerHTML = `
    <div class="alert alert-warning mb-0 text-start">
      <div class="fw-semibold mb-2">QR oficial no configurado</div>
      <div class="small">Sube la imagen oficial de ${configuracion.nombre} desde Configuracion para mostrar el QR correcto del negocio.</div>
    </div>
  `;
  if (ayuda) {
    ayuda.textContent = mensaje;
  }
}

async function generarQRPagoEnPantalla(metodo, mesa, total) {
  const configuracion = configuracionPagosDigitales[metodo] || {
    nombre: metodo.toUpperCase(),
    receptor: businessName,
    identificador: "-",
    qrReal: ""
  };
  const contenedor = document.getElementById("qrPagoContenedor");
  const canvas = document.getElementById("qrPagoCanvas");
  const ayuda = document.getElementById("qrPagoAyuda");
  if (!contenedor || !canvas) return;

  if (configuracion.qrReal) {
    try {
      await cargarImagenQR(configuracion.qrReal);
      contenedor.innerHTML = `
        <img src="${configuracion.qrReal}" width="220" height="220" alt="QR ${configuracion.nombre}" class="img-fluid">
      `;
      if (ayuda) {
        ayuda.textContent = `Mostrando el QR oficial configurado para ${configuracion.nombre}.`;
      }
      return;
    } catch (error) {
      mostrarMensajeSinQROficial(
        contenedor,
        ayuda,
        configuracion,
        `No se encontro ${configuracion.qrReal}. Sube nuevamente el QR oficial de ${configuracion.nombre}.`
      );
      return;
    }
  }

  mostrarMensajeSinQROficial(
    contenedor,
    ayuda,
    configuracion,
    `Aun no hay un QR oficial cargado para ${configuracion.nombre}. Usa el numero mostrado y sube la imagen oficial desde Configuracion.`
  );
}

function obtenerFiltrosVentas() {
  return {
    fecha_desde: document.getElementById("filtroFechaDesde")?.value || "",
    fecha_hasta: document.getElementById("filtroFechaHasta")?.value || "",
    metodo: document.getElementById("filtroMetodo")?.value || "",
    mesa: document.getElementById("filtroMesa")?.value || ""
  };
}

async function mostrarVentas() {
  const lista = document.getElementById("listaVentas");
  if (!lista) return;

  try {
    const data = await cargarVentas(obtenerFiltrosVentas());
    lista.innerHTML = "";

    document.getElementById("resumenVentasConteo")?.replaceChildren(
      document.createTextNode(`${data.summary?.count || 0} venta(s)`)
    );
    document.getElementById("resumenVentasTotal")?.replaceChildren(
      document.createTextNode(`Total facturado: ${money(data.summary?.total || 0)}`)
    );
    document.getElementById("resumenVentasUltima")?.replaceChildren(
      document.createTextNode(data.summary?.lastDate ? `Ultima venta: ${data.summary.lastDate}` : "Sin datos recientes")
    );

    if (ventas.length === 0) {
      lista.innerHTML = `
        <li class="list-group-item text-center text-muted">
          <i class="fas fa-shopping-cart fa-2x mb-2"></i>
          <p>No hay ventas registradas con ese filtro.</p>
        </li>
      `;
      return;
    }

    ventas.forEach((venta) => {
      const detalle = (venta.items || [])
        .map(
          (item) => `
            <li class="small d-flex justify-content-between">
              <span>Mesa ${item.mesa} - ${item.producto} (${item.tamano})</span>
              <span>${money(item.precio)}</span>
            </li>
          `
        )
        .join("");
      const referenciaHtml = venta.referencia_pago
        ? `<div class="small text-muted mt-2">Referencia: <strong>${venta.referencia_pago}</strong>${venta.verificado_por ? ` - Verificado por ${venta.verificado_por}` : ""}</div>`
        : "";
      const comprobanteCodigo = venta.serie_comprobante && venta.numero_comprobante
        ? `${venta.serie_comprobante}-${String(venta.numero_comprobante).padStart(8, "0")}`
        : "";
      const clienteHtml = venta.cliente_nombre
        ? `<div class="small text-muted mt-1">Cliente: <strong>${venta.cliente_nombre}</strong>${venta.cliente_doc_tipo && venta.cliente_doc_numero ? ` · ${venta.cliente_doc_tipo} ${venta.cliente_doc_numero}` : ""}</div>`
        : "";

      const li = document.createElement("li");
      li.className = "list-group-item";
      li.innerHTML = `
        <div class="d-flex justify-content-between align-items-start gap-3">
          <div>
            <div class="fw-bold">${money(venta.total)}</div>
            <div class="text-muted small">${venta.fecha}</div>
            ${comprobanteCodigo ? `<div class="small mt-1"><a href="comprobante.php?id=${venta.id}" target="_blank" rel="noopener" class="venta-link">Comprobante ${comprobanteCodigo}</a> · <span class="text-uppercase">${venta.tipo_comprobante || "boleta"}</span></div>` : ""}
            ${clienteHtml}
            ${referenciaHtml}
            <ul class="list-unstyled mt-2 mb-0">${detalle}</ul>
          </div>
          <span class="badge bg-secondary text-uppercase">${venta.metodo}</span>
        </div>
      `;
      lista.appendChild(li);
    });
  } catch (error) {
    lista.innerHTML = `<li class="list-group-item text-danger">${error.message}</li>`;
  }
}

async function mostrarRecomendaciones() {
  const container = document.getElementById("recomendaciones");
  if (!container) return;

  try {
    const mesa = currentMesa();
    const data = await apiGet(`api/recomendaciones.php${buildQuery({ mesa, limit: 4 })}`);
    const recommendations = data.recommendations || [];

    if (recommendations.length === 0) {
      container.style.display = "none";
      return;
    }

    container.innerHTML = `
      <div class="row g-3">
        <div class="col-12">
          <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h4 class="mb-0"><i class="fas fa-lightbulb text-warning me-2"></i>Recomendaciones para vender mejor</h4>
            <span class="badge bg-warning text-dark px-3 py-2">Mesa ${mesa || "-"}</span>
          </div>
          <p class="text-muted mt-2 mb-0">Sugerencias basadas en ventas reales y en el historial de esa mesa.</p>
        </div>
        ${recommendations
          .map((rec) => {
            const imgSrc = obtenerImagenProducto(rec.producto);
            return `
              <div class="col-lg-3 col-md-6">
                <div class="card h-100 shadow-sm border-warning">
                  <img src="${imgSrc}" class="card-img-top" alt="${rec.producto}" style="height: 180px; object-fit: cover;">
                  <div class="card-body d-flex flex-column">
                    <h6 class="card-title mb-1">${rec.producto}</h6>
                    <p class="text-warning mb-2"><strong>${money(precios[rec.producto]?.mediana || 0)}</strong> mediana</p>
                    <p class="small text-muted mb-3">${rec.reason}</p>
                    <div class="small mb-3">
                      <div><strong>Ventas totales:</strong> ${rec.overallSales}</div>
                      <div><strong>Ultimos dias:</strong> ${rec.recentSales}</div>
                      <div><strong>En esta mesa:</strong> ${rec.mesaSales}</div>
                    </div>
                    <div class="mt-auto text-center">
                      <button onclick="pedir('${rec.producto}','mediana')" class="btn btn-warning btn-sm">
                        <i class="fas fa-plus me-1"></i>Sugerir y agregar
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            `;
          })
          .join("")}
      </div>
    `;
    container.style.display = "block";
  } catch (error) {
    console.warn("No se pudieron cargar recomendaciones:", error);
    container.style.display = "none";
  }
}

function configurarFiltrosVentasPorDefecto() {
  const today = localDateISO();
  const fechaDesde = document.getElementById("filtroFechaDesde");
  const fechaHasta = document.getElementById("filtroFechaHasta");
  if (fechaDesde && !fechaDesde.value) fechaDesde.value = today;
  if (fechaHasta && !fechaHasta.value) fechaHasta.value = today;
}

function configurarActualizacionAutomatica() {
  if (autoRefreshHandle) {
    clearInterval(autoRefreshHandle);
  }

  const interval = Math.max(refreshIntervalSeconds, 5) * 1000;
  autoRefreshHandle = window.setInterval(() => {
    if (document.getElementById("listaPedidos")) {
      mostrarCocina();
    }
    if (document.getElementById("listaEntregas")) {
      mostrarEntregas();
    }
    if (document.getElementById("listaCaja")) {
      mostrarCaja();
    }
    if (document.getElementById("listaVentas")) {
      mostrarVentas();
    }
    if (document.querySelectorAll(".mesa").length) {
      estadoMesas();
    }
    if (document.getElementById("pedidoBorradorLista")) {
      mostrarPedidoMesa();
    }
    if (document.getElementById("total")) {
      mostrarPago();
    }
  }, interval);
}

document.addEventListener("DOMContentLoaded", async () => {
  configurarFiltrosVentasPorDefecto();
  configurarActualizacionAutomatica();

  document.querySelectorAll(".menu-grid .btn").forEach((button) => {
    const press = () => {
      button.classList.remove("is-pressed");
      window.requestAnimationFrame(() => {
        button.classList.add("is-pressed");
      });
    };

    const release = () => {
      window.setTimeout(() => {
        button.classList.remove("is-pressed");
      }, 180);
    };

    button.addEventListener("mousedown", press);
    button.addEventListener("touchstart", press, { passive: true });
    button.addEventListener("mouseup", release);
    button.addEventListener("mouseleave", release);
    button.addEventListener("touchend", release, { passive: true });
    button.addEventListener("click", release);
  });

  const mesa = currentMesa();
  if (mesa && document.getElementById("pedidoBorradorLista")) {
    await mostrarPedidoMesa();
  }
  if (mesa && document.getElementById("recomendaciones")) {
    await mostrarRecomendaciones();
  }
});
