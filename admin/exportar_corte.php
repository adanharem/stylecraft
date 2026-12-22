<?php
require_once '../config.php';
require_admin(false, '../index.php');

date_default_timezone_set('America/Mexico_City');
$conexion = obtener_conexion();
$conexion->query("SET time_zone = '-06:00'");
$result = $conexion->query("
    SELECT p.id as Folio, u.nombre_completo as Cliente, p.total as Monto_MXN, 
           DATE_FORMAT(p.fecha, '%Y-%m-%d %H:%i:%s') as Fecha_Venta, p.estado_pedido as Estado, p.transaccion_paypal_id as ID_Transaccion 
    FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.fecha DESC
");

$datos = [];
$total_ventas = 0;
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $datos[] = $row;
        $total_ventas += floatval($row['Monto_MXN']);
    }
}
$conexion->close();

header("Content-Type: application/vnd.ms-excel; charset=utf-8");
header("Content-Disposition: attachment; filename=Corte_Caja_Premium_StyleCraft.xls");
header("Pragma: no-cache");
header("Expires: 0");

echo '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
echo '<head><meta charset="utf-8">';
echo '<style>
        .titulo { background-color: #111111; color: #d4af37; font-size: 26px; font-weight: bold; text-align: center; height: 60px; vertical-align: middle; border: 2px solid #000000; }
        .subtitulo { font-size: 14px; text-align: center; font-style: italic; color: #333333; background-color: #f8f9fa; border-bottom: 2px solid #000000; }
        .head { background-color: #d4af37; color: #000000; font-weight: bold; text-align: center; border: 1px solid #111111; padding: 12px; font-size: 16px; text-transform: uppercase; }
        .celda-num   { border: 1px solid #cccccc; text-align: center; vertical-align: middle; padding: 4px; font-size: 14px; color: #111; }
        .celda-texto { border: 1px solid #cccccc; text-align: left; vertical-align: middle; padding: 4px; font-size: 14px; color: #111; mso-number-format:"\@"; } /* Previene E+11 */
        .celda-dinero{ border: 1px solid #cccccc; text-align: right; vertical-align: middle; padding: 4px; font-weight: bold; color: #1a5e20; mso-number-format:"\"$\"\#\,\#\#0\.00"; }
        .total-label { background-color: #111111; color: #d4af37; font-weight: bold; text-align: right; font-size: 18px; padding: 10px; border: 2px solid #111; }
        .total-num   { background-color: #d4af37; color: #000000; font-weight: bold; text-align: right; font-size: 20px; padding: 10px; border: 2px solid #111; mso-number-format:"\"$\"\#\,\#\#0\.00"; }
      </style>';
echo '</head>';
echo '<body>';
echo '<table style="border-collapse: collapse; width: 100%; font-family: Arial, sans-serif;">';

// ENCABEZADO DE DISEÑO
echo '<tr>';
echo '<td colspan="6" class="titulo">REPORTE FINANCIERO - STYLECRAFT</td>';
echo '</tr>';
echo '<tr>';
echo '<td colspan="6" class="subtitulo">Corte de Caja Oficial | Generado el: ' . date('Y-m-d H:i:s') . '</td>';
echo '</tr>';
echo '<tr><td colspan="6"></td></tr>';

// TITULOS DE COLUMNAS
echo '<tr>
        <th class="head" style="width: 100px;">Folio</th>
        <th class="head" style="width: 250px;">Cliente / Comprador</th>
        <th class="head" style="width: 150px;">Fecha Venta</th>
        <th class="head" style="width: 180px;">Estado de Pedido</th>
        <th class="head" style="width: 250px;">ID Mercado Pago</th>
        <th class="head" style="width: 150px;">Monto MXN</th>
      </tr>';

// PREVENIR FORMULA INJECTION EN EXCEL
function safe_excel_cell($val) {
    $s = trim((string)$val);
    if ($s !== '' && preg_match('/^[=+\-@\t\r]/', $s)) {
        $s = "'" . $s;
    }
    return htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
}

// FILAS
foreach($datos as $fila) {
    echo "<tr>";
    echo "<td class='celda-num'>#" . safe_excel_cell($fila['Folio']) . "</td>";
    echo "<td class='celda-texto'>" . safe_excel_cell($fila['Cliente']) . "</td>";
    echo "<td class='celda-num'>" . safe_excel_cell($fila['Fecha_Venta']) . "</td>";
    echo "<td class='celda-num'>" . safe_excel_cell($fila['Estado']) . "</td>";
    echo "<td class='celda-texto'>" . safe_excel_cell($fila['ID_Transaccion']) . "</td>"; // Al ser texto, omite el fix de E+11 molesto
    echo "<td class='celda-dinero'>$" . number_format($fila['Monto_MXN'], 2) . "</td>";
    echo "</tr>";
}

// TOTAL FINAL
echo '<tr><td colspan="6"></td></tr>';
echo '<tr>';
echo '<td colspan="4"></td>';
echo '<td class="total-label">INGRESOS TOTALES NETOS:</td>';
echo '<td class="total-num">$' . number_format($total_ventas, 2) . '</td>';
echo '</tr>';

echo '</table>';
echo '</body>';
echo '</html>';
?>
