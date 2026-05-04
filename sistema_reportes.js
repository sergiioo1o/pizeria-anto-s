const reportConfig = window.APP_CONFIG || {};
let reportRefreshHandle = null;

function localDateISO(date = new Date()) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, "0");
  const day = String(date.getDate()).padStart(2, "0");
  return `${year}-${month}-${day}`;
}

function moneyReport(value) {
  return `${reportConfig.currencySymbol || "S/"} ${Number(value || 0).toFixed(2)}`;
}

function escapeHtml(value) {
  return String(value ?? "")
    .replaceAll("&", "&amp;")
    .replaceAll("<", "&lt;")
    .replaceAll(">", "&gt;")
    .replaceAll('"', "&quot;")
    .replaceAll("'", "&#039;");
}

function metodoLabel(metodo) {
  const labels = {
    efectivo: "Efectivo",
    tarjeta: "Tarjeta",
    yape: "Yape",
    plin: "Plin"
  };
  return labels[metodo] || metodo || "Sin metodo";
}

function obtenerFechasPorRango(rango) {
  const hoy = new Date();
  const yyyy = hoy.getFullYear();
  const mm = String(hoy.getMonth() + 1).padStart(2, "0");
  const hoyTexto = localDateISO(hoy);

  if (rango === "week") {
    const copia = new Date(hoy);
    const day = copia.getDay() || 7;
    copia.setDate(copia.getDate() - day + 1);
    return { desde: localDateISO(copia), hasta: hoyTexto };
  }

  if (rango === "month") {
    return { desde: `${yyyy}-${mm}-01`, hasta: hoyTexto };
  }

  return { desde: hoyTexto, hasta: hoyTexto };
}

function inicializarFiltrosReporte() {
  const rango = document.getElementById("filtroRango");
  if (!rango) return;

  rango.value = reportConfig.reportDefaultRange || "today";
  aplicarRangoReporte();

  const interval = Math.max(Number(reportConfig.refreshIntervalSeconds || 12), 5) * 1000;
  if (reportRefreshHandle) {
    clearInterval(reportRefreshHandle);
  }
  reportRefreshHandle = window.setInterval(() => generarReporte(), interval);
}

function aplicarRangoReporte() {
  const rango = document.getElementById("filtroRango")?.value || "today";
  const fechaDesde = document.getElementById("reporteFechaDesde");
  const fechaHasta = document.getElementById("reporteFechaHasta");
  if (!fechaDesde || !fechaHasta) return;

  if (rango !== "custom") {
    const fechas = obtenerFechasPorRango(rango);
    fechaDesde.value = fechas.desde;
    fechaHasta.value = fechas.hasta;
  } else if (!fechaDesde.value || !fechaHasta.value) {
    const fechas = obtenerFechasPorRango("today");
    fechaDesde.value = fechaDesde.value || fechas.desde;
    fechaHasta.value = fechaHasta.value || fechas.hasta;
  }
}

function marcarRangoPersonalizado() {
  const rango = document.getElementById("filtroRango");
  if (rango) {
    rango.value = "custom";
  }
}

function obtenerFiltrosReporte() {
  return {
    rango: document.getElementById("filtroRango")?.value || "today",
    fecha_desde: document.getElementById("reporteFechaDesde")?.value || "",
    fecha_hasta: document.getElementById("reporteFechaHasta")?.value || "",
    metodo: document.getElementById("reporteMetodo")?.value || ""
  };
}

function queryStringReporte() {
  const params = new URLSearchParams();
  Object.entries(obtenerFiltrosReporte()).forEach(([key, value]) => {
    if (String(value).trim() !== "") {
      params.set(key, value);
    }
  });
  params.set("ts", Date.now());
  return params.toString();
}

function renderDetallesVenta(detalles) {
  if (!Array.isArray(detalles) || detalles.length === 0) {
    return `<span class="text-muted">Sin detalle</span>`;
  }

  return `
    <div class="sale-detail">
      ${detalles.map((detalle) => `
        <span>
          ${Number(detalle.cantidad || 0)}x ${escapeHtml(detalle.producto)}
          <small>${escapeHtml(detalle.tamano)} · Mesa ${escapeHtml(detalle.mesa)}</small>
        </span>
      `).join("")}
    </div>
  `;
}

function renderTablaVentas(ventas, totalGeneral) {
  const tbody = document.querySelector("#tablaVentas tbody");
  if (!tbody) return;

  if (!ventas.length) {
    tbody.innerHTML = `
      <tr>
        <td colspan="7" class="report-empty">
          <i class="fas fa-calendar-xmark"></i>
          <strong>No hay ventas en este calendario</strong>
          <span>Cambia las fechas o el metodo de pago para consultar otro periodo.</span>
        </td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = ventas.map((venta) => {
    const fecha = new Date(String(venta.fecha).replace(" ", "T"));
    const fechaTexto = Number.isNaN(fecha.getTime())
      ? String(venta.fecha || "")
      : fecha.toLocaleDateString("es-CO", { day: "2-digit", month: "2-digit", year: "numeric" });
    const horaTexto = Number.isNaN(fecha.getTime())
      ? ""
      : fecha.toLocaleTimeString("es-CO", { hour: "2-digit", minute: "2-digit" });
    const comprobante = `${escapeHtml(venta.tipo_comprobante)} ${escapeHtml(venta.comprobante)}`;
    const documento = venta.documento ? `<small>${escapeHtml(venta.documento)}</small>` : "";

    return `
      <tr>
        <td class="col-date">
          <strong>${escapeHtml(fechaTexto)}</strong>
          ${horaTexto ? `<small>${escapeHtml(horaTexto)}</small>` : ""}
        </td>
        <td class="col-receipt"><strong>${comprobante}</strong></td>
        <td class="col-table">${escapeHtml(venta.mesas || "-")}</td>
        <td class="col-customer">
          ${escapeHtml(venta.cliente)}
          ${documento}
        </td>
        <td class="col-method"><span class="method-chip">${escapeHtml(metodoLabel(venta.metodo))}</span></td>
        <td>${renderDetallesVenta(venta.detalles)}</td>
        <td class="col-total text-end"><strong>${moneyReport(venta.total)}</strong></td>
      </tr>
    `;
  }).join("");

  tbody.insertAdjacentHTML("beforeend", `
    <tr class="report-total-row">
      <td colspan="6">Total del periodo</td>
      <td class="text-end">${moneyReport(totalGeneral)}</td>
    </tr>
  `);
}

function renderTablaProductos(items) {
  const tbody = document.querySelector("#tablaProductos tbody");
  if (!tbody) return;

  if (!items.length) {
    tbody.innerHTML = `
      <tr>
        <td colspan="3" class="text-center text-muted py-4">Sin productos vendidos.</td>
      </tr>
    `;
    return;
  }

  tbody.innerHTML = items.map((item) => `
    <tr>
      <td>${escapeHtml(item.producto)}</td>
      <td class="text-center"><span class="qty-pill">${Number(item.cantidad || 0)}</span></td>
      <td class="text-end">${moneyReport(item.total)}</td>
    </tr>
  `).join("");
}

function renderMetodos(metodos) {
  const host = document.getElementById("resumenReporteMetodo");
  if (!host) return;

  if (!metodos.length) {
    host.innerHTML = `<div class="report-empty report-empty--small">Sin pagos en este periodo.</div>`;
    return;
  }

  host.innerHTML = metodos.map((metodo) => `
    <div class="method-row">
      <div>
        <strong>${escapeHtml(metodoLabel(metodo.metodo))}</strong>
        <span>${Number(metodo.cantidad || 0)} venta(s)</span>
      </div>
      <b>${moneyReport(metodo.total)}</b>
    </div>
  `).join("");
}

async function generarReporte() {
  const tablaVentas = document.querySelector("#tablaVentas tbody");
  if (!tablaVentas) {
    return { totalItems: 0, totalGeneral: 0, metodos: [] };
  }

  tablaVentas.innerHTML = `<tr><td colspan="7" class="text-center py-4 text-muted">Cargando ventas...</td></tr>`;

  try {
    const response = await fetch(`api/reportes.php?${queryStringReporte()}`, { cache: "no-store" });
    const data = await response.json();

    if (!response.ok || data.ok === false) {
      throw new Error(data.message || "No se pudieron cargar las ventas.");
    }

    const ventas = data.ventas || [];
    const items = data.items || [];
    const metodos = data.metodos || [];
    const totalGeneral = Number(data.totalGeneral || 0);
    const totalItems = Number(data.totalItems || 0);
    const totalVentas = Number(data.totalVentas || ventas.length || 0);
    const promedio = totalVentas > 0 ? totalGeneral / totalVentas : 0;

    renderTablaVentas(ventas, totalGeneral);
    renderTablaProductos(items);
    renderMetodos(metodos);

    document.getElementById("resumenReporteTotal").textContent = moneyReport(totalGeneral);
    document.getElementById("resumenReporteVentas").textContent = String(totalVentas);
    document.getElementById("resumenReporteItems").textContent = String(totalItems);
    document.getElementById("resumenReportePromedio").textContent = moneyReport(promedio);

    const periodo = document.getElementById("resumenReportePeriodo");
    if (periodo) {
      periodo.textContent = `Del ${data.fecha_desde} al ${data.fecha_hasta}`;
    }

    const btnReporte = document.getElementById("btnReporte");
    if (btnReporte) {
      btnReporte.innerHTML = `<i class="fas fa-file-excel me-2"></i>Exportar ${totalVentas} venta(s)`;
    }

    const fechaActual = document.getElementById("fechaActual");
    if (fechaActual) {
      fechaActual.textContent = `Actualizado: ${new Date().toLocaleString("es-CO")}`;
    }

    return { totalItems, totalGeneral, metodos };
  } catch (error) {
    tablaVentas.innerHTML = `
      <tr>
        <td colspan="7" class="text-center text-danger py-4">${escapeHtml(error.message)}</td>
      </tr>
    `;
    return { totalItems: 0, totalGeneral: 0, metodos: [] };
  }
}

function exportarExcel() {
  window.location.href = `api/reportes_excel.php?${queryStringReporte()}`;
}
