<?php
require_once __DIR__ . '/../../config/db.php';
require_once __DIR__ . '/../../includes/session.php';
require_once __DIR__ . '/../../vendor/autoload.php';

// Acceso: admin siempre, cliente solo si la factura le pertenece
if (!estaLogueado()) {
    header('Location: ../../auth/login.php');
    exit;
}

use Dompdf\Dompdf;
use Dompdf\Options;

$db = getDB();
$id  = (int)($_GET['id'] ?? 0);

// Si es cliente, solo puede ver sus propias facturas
$sqlExtra = esAdmin() ? '' : 'AND pe.usuario_id = ' . (int)$_SESSION['usuario_id'];

$fac = $db->prepare("
    SELECT f.*, pe.numero_pedido, pe.subtotal AS pe_subtotal, pe.descuento,
           pe.total, pe.fecha_pedido, pe.metodo_pago, pe.notas,
           CONCAT(u.nombre,' ',u.apellido) AS cliente_nombre,
           u.email, c.telefono, c.nit, c.razon_social, c.tipo_cliente,
           d.calle, d.ciudad, d.departamento
    FROM facturas f
    JOIN pedidos pe ON f.pedido_id = pe.pedido_id
    JOIN usuarios u ON pe.usuario_id = u.usuario_id
    LEFT JOIN clientes c ON u.usuario_id = c.usuario_id
    LEFT JOIN direcciones d ON pe.direccion_id = d.direccion_id
    WHERE f.factura_id=? $sqlExtra
");
$fac->execute([$id]);
$f = $fac->fetch();
if (!$f) {
    echo '<p style="font-family:Arial;padding:30px;color:red">Factura no encontrada o sin permisos.</p>';
    exit;
}

$detalles = $db->prepare("
    SELECT dp.*, p.nombre AS producto, v.color, v.capacidad, v.modelo
    FROM detalle_pedido dp
    JOIN variantes v ON dp.variante_id = v.variante_id
    JOIN productos p ON v.producto_id = p.producto_id
    WHERE dp.pedido_id = ?
");
$detalles->execute([$f['pedido_id']]);
$items = $detalles->fetchAll();

// ── Cálculo IVA Bolivia (13% incluido en el precio) ──────────────────────────
// Los precios en Bolivia incluyen IVA. Se desglosa así:
// Base imponible = Total / 1.13
// IVA 13%        = Total − Base imponible
$montoTotal    = (float)$f['monto_total'];
$descuento     = (float)$f['descuento'];
$baseImponible = round($montoTotal / 1.13, 2);
$iva13         = round($montoTotal - $baseImponible, 2);

// Construir filas de detalle
$filasDetalle = '';
$i = 1;
foreach ($items as $it) {
    $partes   = array_filter([$it['color'], $it['capacidad'], $it['modelo']]);
    $variante = htmlspecialchars(implode(' / ', $partes));
    $producto = htmlspecialchars($it['producto']);
    $precioU  = number_format($it['precio_unitario'], 2);
    $subtotal = number_format($it['subtotal'], 2);
    $cantidad = (int)$it['cantidad'];
    $filasDetalle .= "
        <tr>
            <td style='padding:6px 7px;border-bottom:1px solid #e8edf3;text-align:center'>{$i}</td>
            <td style='padding:6px 7px;border-bottom:1px solid #e8edf3'><strong>{$producto}</strong></td>
            <td style='padding:6px 7px;border-bottom:1px solid #e8edf3;color:#666;font-size:11px'>{$variante}</td>
            <td style='padding:6px 7px;border-bottom:1px solid #e8edf3;text-align:right'>Bs. {$precioU}</td>
            <td style='padding:6px 7px;border-bottom:1px solid #e8edf3;text-align:center'>{$cantidad}</td>
            <td style='padding:6px 7px;border-bottom:1px solid #e8edf3;text-align:right;font-weight:bold'>Bs. {$subtotal}</td>
        </tr>";
    $i++;
}

// Variables para el HTML
$numeroFactura = htmlspecialchars($f['numero_factura']);
$numeroPedido  = htmlspecialchars($f['numero_pedido']);
$fechaEmision  = date('d/m/Y', strtotime($f['fecha_emision']));
$fechaPedido   = date('d/m/Y', strtotime($f['fecha_pedido']));
$metodoPago    = ucwords(str_replace('_', ' ', $f['metodo_pago'] ?? ''));
$anio          = date('Y');

// Datos del receptor (cliente)
$esJuridico    = ($f['tipo_cliente'] ?? '') === 'juridico';
$receptorNombre = $esJuridico && $f['razon_social']
    ? htmlspecialchars($f['razon_social'])
    : htmlspecialchars($f['cliente_nombre']);
$receptorNIT   = $f['nit']     ? htmlspecialchars($f['nit'])     : 'S/N';
$receptorTel   = $f['telefono'] ? htmlspecialchars($f['telefono']) : '—';
$receptorEmail = htmlspecialchars($f['email']);
$receptorDir   = trim(htmlspecialchars(($f['calle'] ?? '') . ', ' . ($f['ciudad'] ?? '') . ' - ' . ($f['departamento'] ?? '')), ', -');

$fmtBase   = number_format($baseImponible, 2);
$fmtIva    = number_format($iva13, 2);
$fmtDesc   = number_format($descuento, 2);
$fmtTotal  = number_format($montoTotal, 2);
$filaDesc  = $descuento > 0
    ? "<tr><td colspan='5' style='text-align:right;padding:5px 7px;color:#c0392b'>Descuento aplicado:</td>
       <td style='text-align:right;padding:5px 7px;color:#c0392b;font-weight:bold'>- Bs. {$fmtDesc}</td></tr>"
    : '';

$html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family:Arial,sans-serif; font-size:11.5px; color:#1a1a1a; padding:28px 32px; }

  /* ── Encabezado ── */
  .hdr { border-bottom:3px solid #1a56db; padding-bottom:12px; margin-bottom:16px; }
  .logo-txt { font-size:24px; font-weight:bold; color:#1a56db; letter-spacing:2px; }
  .logo-txt span { color:#111; }
  .empresa-sub { font-size:9.5px; color:#666; margin-top:2px; }
  .factura-label { font-size:9px; color:#999; text-transform:uppercase; letter-spacing:1px; }
  .factura-num { font-size:19px; font-weight:bold; color:#1a56db; }
  .fecha-badge { background:#f0f4ff; border:1px solid #c7d7fc; border-radius:3px;
                 padding:3px 8px; font-size:10px; color:#1a56db; display:inline-block; margin-top:4px; }

  /* ── Sello Bolivia ── */
  .sello { background:#1a56db; color:#fff; text-align:center; padding:5px 0; font-size:10px;
           font-weight:bold; letter-spacing:1.5px; margin-bottom:14px; border-radius:2px; }

  /* ── Cajas emisor/receptor ── */
  .info-grid { width:100%; border-collapse:collapse; margin-bottom:14px; }
  .info-grid td { vertical-align:top; }
  .box { border:1px solid #d0daf5; border-radius:3px; padding:9px 12px; background:#f8faff; }
  .box h4 { font-size:9px; text-transform:uppercase; letter-spacing:0.8px; color:#1a56db;
            border-bottom:1px solid #d0daf5; padding-bottom:4px; margin-bottom:6px; }
  .box p { margin:1px 0; font-size:11px; }
  .box .val { font-weight:bold; }

  /* ── Tabla artículos ── */
  table.items { width:100%; border-collapse:collapse; margin-bottom:6px; }
  table.items thead tr { background:#1a56db; color:#fff; }
  table.items thead th { padding:7px; font-size:10.5px; }
  table.items tbody tr:nth-child(even) { background:#f4f7ff; }
  table.items tfoot tr.subtot td { padding:5px 7px; border-top:1px solid #ddd; }
  table.items tfoot tr.ivafila td { padding:5px 7px; color:#555; }
  table.items tfoot tr.totalfila td { padding:8px 7px; background:#1a56db; color:#fff;
                                       font-weight:bold; font-size:13px; }

  /* ── Leyenda legal ── */
  .legal { background:#fffbe6; border:1px solid #ffe082; border-radius:3px;
           padding:8px 12px; margin-top:12px; font-size:9.5px; color:#795548; }
  .legal strong { color:#e65100; }

  /* ── Pie ── */
  .footer-pdf { text-align:center; margin-top:18px; color:#bbb; font-size:9px;
                border-top:1px solid #eee; padding-top:10px; }
</style>
</head>
<body>

<!-- Encabezado empresa -->
<div class="hdr">
  <table style="width:100%"><tr>
    <td style="width:55%">
      <div class="logo-txt">APEX <span>TECH</span></div>
      <div class="empresa-sub">
        APEX TECH S.R.L. &nbsp;|&nbsp; NIT: 1023456789<br>
        Av. San Mart&iacute;n #456, Equipetrol, Santa Cruz de la Sierra - Bolivia<br>
        Tel: +591 3 333-7890 &nbsp;|&nbsp; ventas@apextech.com
      </div>
    </td>
    <td style="text-align:right">
      <div class="factura-label">Factura de Venta</div>
      <div class="factura-num">{$numeroFactura}</div>
      <div class="fecha-badge">Emisi&oacute;n: {$fechaEmision}</div>
    </td>
  </tr></table>
</div>

<!-- Sello Bolivia -->
<div class="sello">ESTADO PLURINACIONAL DE BOLIVIA &nbsp;&mdash;&nbsp; FACTURA CON DERECHO A CR&Eacute;DITO FISCAL</div>

<!-- Emisor / Receptor -->
<table class="info-grid">
<tr>
  <td style="width:48%">
    <div class="box">
      <h4>Datos del Emisor</h4>
      <p><span class="val">APEX TECH S.R.L.</span></p>
      <p>NIT: <span class="val">1023456789</span></p>
      <p>Santa Cruz de la Sierra, Bolivia</p>
      <p>Actividad: Comercializaci&oacute;n de equipos tecnol&oacute;gicos</p>
    </div>
  </td>
  <td style="width:4%"></td>
  <td style="width:48%">
    <div class="box">
      <h4>Datos del Comprador</h4>
      <p><span class="val">{$receptorNombre}</span></p>
      <p>NIT / CI: <span class="val">{$receptorNIT}</span></p>
      <p>Tel&eacute;fono: {$receptorTel}</p>
      <p>Email: {$receptorEmail}</p>
      <p>Direcci&oacute;n: {$receptorDir}</p>
    </div>
  </td>
</tr>
</table>

<!-- Detalle del pedido -->
<table style="width:100%;margin-bottom:8px;font-size:10.5px">
  <tr>
    <td>N&deg; Pedido: <strong>{$numeroPedido}</strong></td>
    <td style="text-align:center">Fecha pedido: <strong>{$fechaPedido}</strong></td>
    <td style="text-align:right">M&eacute;todo de pago: <strong>{$metodoPago}</strong></td>
  </tr>
</table>

<!-- Tabla artículos -->
<table class="items">
  <thead>
    <tr>
      <th style="text-align:center;width:4%">#</th>
      <th style="text-align:left">Descripci&oacute;n del Producto</th>
      <th style="text-align:left;width:18%">Variante</th>
      <th style="text-align:right;width:12%">Precio Unit.</th>
      <th style="text-align:center;width:7%">Cant.</th>
      <th style="text-align:right;width:12%">Subtotal</th>
    </tr>
  </thead>
  <tbody>
    {$filasDetalle}
  </tbody>
  <tfoot>
    {$filaDesc}
    <tr class="subtot">
      <td colspan="5" style="text-align:right;color:#555">Base imponible (sin IVA):</td>
      <td style="text-align:right;color:#555">Bs. {$fmtBase}</td>
    </tr>
    <tr class="ivafila">
      <td colspan="5" style="text-align:right;color:#555">IVA 13% (incluido):</td>
      <td style="text-align:right;color:#555">Bs. {$fmtIva}</td>
    </tr>
    <tr class="totalfila">
      <td colspan="5" style="text-align:right">TOTAL A PAGAR (Bs.):</td>
      <td style="text-align:right">Bs. {$fmtTotal}</td>
    </tr>
  </tfoot>
</table>

<!-- Leyenda legal Bolivia -->
<div class="legal">
  <strong>NOTA LEGAL:</strong> Este documento es una Factura de Venta emitida conforme a la
  Ley N&deg; 843 (Texto Ordenado) y el D.S. N&deg; 21530 del Estado Plurinacional de Bolivia.
  El IVA del 13% est&aacute; incluido en el precio de venta. Esta factura otorga derecho a
  cr&eacute;dito fiscal al comprador. Conserve este documento.
</div>

<div class="footer-pdf">
  APEX TECH S.R.L. &mdash; Santa Cruz de la Sierra, Bolivia &mdash; NIT 1023456789<br>
  Documento generado el <?= date('d/m/Y H:i') ?> &nbsp;&copy; {$anio} Todos los derechos reservados.
</div>

</body>
</html>
HTML;

// Generar PDF con Dompdf
$options = new Options();
$options->set('isHtml5ParserEnabled', true);
$options->set('isRemoteEnabled', false);
$options->set('defaultFont', 'Arial');

$dompdf = new Dompdf($options);
$dompdf->loadHtml($html, 'UTF-8');
$dompdf->setPaper('A4', 'portrait');
$dompdf->render();

$nombreArchivo = 'Factura-' . $f['numero_factura'] . '.pdf';
// Attachment=false → abre en el navegador | true → fuerza descarga
$dompdf->stream($nombreArchivo, ['Attachment' => false]);
