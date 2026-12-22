<?php
require_once '../config.php';
require_admin(false, '../index.php');

date_default_timezone_set('America/Mexico_City');
$conexion = obtener_conexion();
$conexion->query("SET time_zone = '-06:00'");

$hoy = $conexion->query("SELECT IFNULL(SUM(total), 0) as total, COUNT(id) as conteo FROM pedidos WHERE DATE(fecha) = CURDATE()")->fetch_assoc();
$mes = $conexion->query("SELECT IFNULL(SUM(total), 0) as total, COUNT(id) as conteo FROM pedidos WHERE MONTH(fecha) = MONTH(CURDATE()) AND YEAR(fecha) = YEAR(CURDATE())")->fetch_assoc();
$anio = $conexion->query("SELECT IFNULL(SUM(total), 0) as total, COUNT(id) as conteo FROM pedidos WHERE YEAR(fecha) = YEAR(CURDATE())")->fetch_assoc();

$transacciones_res = $conexion->query("SELECT p.id, u.nombre_completo as cliente, p.total, DATE_FORMAT(p.fecha, '%Y-%m-%d %H:%i') as fecha, p.transaccion_paypal_id FROM pedidos p JOIN usuarios u ON p.usuario_id = u.id ORDER BY p.fecha DESC LIMIT 50");

// Obtener datos para la gráfica (Últimos 7 días)
$grafica_res = $conexion->query("
    SELECT DATE_FORMAT(fecha, '%d %b') as dia, SUM(total) as ganado 
    FROM pedidos 
    WHERE fecha >= DATE_SUB(CURDATE(), INTERVAL 6 DAY) 
    GROUP BY DATE(fecha) 
    ORDER BY DATE(fecha) ASC
");

$dias_grafica = [];
$ganancias_grafica = [];
if ($grafica_res->num_rows > 0) {
    while($row = $grafica_res->fetch_assoc()) {
        $dias_grafica[] = $row['dia'];
        $ganancias_grafica[] = $row['ganado'];
    }
}

// Obtener estados de los pedidos para la dona
$estados_res = $conexion->query("
    SELECT estado_pedido, COUNT(id) as total_pedidos 
    FROM pedidos 
    GROUP BY estado_pedido
");

$labels_donut = [];
$data_donut = [];
if ($estados_res && $estados_res->num_rows > 0) {
    while($row = $estados_res->fetch_assoc()) {
        // Formatear si es vacío
        $lbl = trim($row['estado_pedido']) == '' ? 'Sin Estado' : $row['estado_pedido'];
        $labels_donut[] = $lbl;
        $data_donut[] = $row['total_pedidos'];
    }
}

$transacciones = [];
if ($transacciones_res->num_rows > 0) {
    while($row = $transacciones_res->fetch_assoc()) {
        $transacciones[] = $row;
    }
}
$conexion->close();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>StyleCraft | Finanzas y Ventas</title>
    <link rel="icon" type="image/x-icon" href="../favicon.ico?v=1">
    <link rel="icon" type="image/png" sizes="32x32" href="../static/img/icon-32.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --dorado: #d4af37;
            --negro: #121212;
            --oscuro-card: #1e1e1e;
            --dorado-hover: #f1c40f;
        }

        body {
            background-color: var(--negro);
            color: #e6edf3;
            font-family: 'Segoe UI', system-ui, sans-serif;
            background-image: radial-gradient(circle at top right, rgba(212,175,55,0.05), transparent 400px);
        }

        .header-title {
            color: var(--dorado);
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .admin-header {
            background: linear-gradient(90deg, rgba(212,175,55,0.1) 0%, rgba(18,18,18,0) 100%);
            border-left: 4px solid var(--dorado);
            padding: 20px 25px;
            border-radius: 12px;
            margin-bottom: 40px;
        }

        .kpi-card {
            background: linear-gradient(145deg, #1e1e1e, #141414);
            border: 1px solid #333;
            border-radius: 18px;
            padding: 30px;
            transition: all 0.4s ease;
            box-shadow: 0 15px 35px rgba(0,0,0,0.4);
            position: relative;
            overflow: hidden;
        }

        .kpi-card::before {
            content: '';
            position: absolute;
            top: 0; left: 0; width: 100%; height: 4px;
            background: linear-gradient(90deg, var(--dorado), #ffdf00);
            opacity: 0;
            transition: 0.3s;
        }

        .kpi-card:hover {
            transform: translateY(-8px);
            border-color: var(--dorado);
            box-shadow: 0 20px 40px rgba(212,175,55,0.08);
        }

        .kpi-card:hover::before {
            opacity: 1;
        }
        
        .valor-kpi {
            color: #fff;
            text-shadow: 0px 2px 10px rgba(212,175,55,0.2);
        }

        .table-custom {
            background-color: transparent !important;
            border-radius: 15px;
            overflow: hidden;
            border-collapse: separate;
            border-spacing: 0;
        }
        
        .table-custom th {
            background-color: #1a1a1a !important;
            color: var(--dorado) !important;
            font-weight: 800;
            text-transform: uppercase;
            letter-spacing: 1px;
            border-bottom: 2px solid var(--dorado);
            padding: 18px 15px;
            border-top: none;
        }

        .table-custom td {
            background-color: #161616 !important;
            color: #ddd !important;
            border-bottom: 1px solid #2a2a2a;
            padding: 15px;
            vertical-align: middle;
        }

        .table-custom tr:last-child td {
            border-bottom: none;
        }

        .table-custom tr:hover td {
            background-color: #1f1f1f !important;
        }

        .btn-gold {
            background-color: var(--dorado);
            color: #000;
            font-weight: 900;
            border: none;
            transition: 0.3s;
        }

        .btn-gold:hover {
            background-color: var(--dorado-hover);
            transform: scale(1.03);
            color: #000;
        }
    </style>
</head>

<body>
    <div class="container-fluid py-3 py-md-4 px-3 px-md-5">
        <div class="admin-header d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div>
                <h2 class="fw-bold header-title mb-1"><i class="fas fa-chart-pie me-2"></i> Finanzas Corporativas</h2>
                <p class="text-white-50 mb-0">Tablero Analítico de StyleCraft</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="produccion.php" class="btn btn-sm btn-outline-warning fw-bold px-3"><i
                        class="fas fa-industry me-1"></i> Producción</a>
                <a href="exportar_corte.php" class="btn btn-sm btn-gold fw-bold px-3 shadow"><i
                        class="fas fa-file-excel me-1"></i> Exportar .xls</a>
                <a href="../logout.php" class="btn btn-sm btn-outline-danger fw-bold shadow px-3"><i class="fas fa-power-off me-1"></i> Salir</a>
            </div>
        </div>

        <div class="row g-4 mb-5">
            <div class="col-md-4">
                <div class="kpi-card text-center shadow-lg">
                    <h6 class="text-white-50 text-uppercase fw-bold mb-3"><i class="fas fa-calendar-day me-2"></i>Ingresos de Hoy</h6>
                    <h2 class="display-5 fw-bold valor-kpi mb-0">$<?= number_format($hoy['total'], 2) ?></h2>
                    <p class="text-warning mt-2 mb-0"><i class="fas fa-shopping-bag me-1"></i> <?= $hoy['conteo'] ?> pedidos procesados</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="kpi-card text-center shadow-lg">
                    <h6 class="text-white-50 text-uppercase fw-bold mb-3"><i class="fas fa-calendar-alt me-2"></i>Mes Actual</h6>
                    <h2 class="display-5 fw-bold text-warning mb-0">$<?= number_format($mes['total'], 2) ?></h2>
                    <p class="text-success mt-2 mb-0"><i class="fas fa-box-open me-1"></i> <?= $mes['conteo'] ?> prendas vendidas</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="kpi-card text-center shadow-lg">
                    <h6 class="text-white-50 text-uppercase fw-bold mb-3"><i class="fas fa-calendar-check me-2"></i>Flujo Anual</h6>
                    <h2 class="display-5 fw-bold text-white mb-0">$<?= number_format($anio['total'], 2) ?></h2>
                    <p class="text-white-50 mt-2 mb-0"><i class="fas fa-chart-line me-1"></i> Crecimiento en verde</p>
                </div>
            </div>
        </div>

        <div class="row mb-5">
            <div class="col-lg-8 mb-4 mb-lg-0">
                <div class="kpi-card p-4 h-100 d-flex flex-column">
                    <div class="text-center mb-3">
                        <h5 class="fw-bold text-white d-inline-block" style="border-bottom: 2px solid var(--dorado); padding-bottom: 5px; letter-spacing: 1px;">Ingresos y Tendencias</h5>
                    </div>
                    <div style="flex-grow: 1; min-height: 250px;">
                        <canvas id="mixedChart"></canvas>
                    </div>
                    <div class="d-flex justify-content-around mt-4 pt-4 border-top border-dark">
                        <div class="text-center">
                            <h3 class="fw-bold mb-0" style="color: var(--dorado);">$<?= number_format($hoy['total'], 2) ?></h3>
                            <small class="text-white-50 text-uppercase fw-bold">Ingreso Hoy</small>
                        </div>
                        <div class="text-center">
                            <h3 class="text-white fw-bold mb-0">$<?= number_format($mes['total'], 2) ?></h3>
                            <small class="text-white-50 text-uppercase fw-bold">Ingreso Mes</small>
                        </div>
                        <div class="text-center">
                            <h3 class="text-white fw-bold mb-0">$<?= number_format($anio['total'], 2) ?></h3>
                            <small class="text-white-50 text-uppercase fw-bold">Ingreso Anual</small>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="kpi-card p-4 h-100 d-flex flex-column align-items-center">
                    <h5 class="fw-bold text-white mb-4 text-center">Estado de Órdenes</h5>
                    <div style="width: 100%; max-width: 250px; flex-grow: 1; display: flex; align-items: center; justify-content: center;">
                        <canvas id="donutChart"></canvas>
                    </div>
                </div>
            </div>
        </div>

        <div class="kpi-card p-0">
            <div class="p-4 border-bottom border-dark">
                <h4 class="fw-bold text-white mb-0"><i class="fas fa-list-ul me-2 text-warning"></i> Cierre de Transacciones</h4>
            </div>
            <div class="table-responsive">
                <table class="table table-custom table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Folio</th>
                            <th>Fecha de Registro</th>
                            <th>Usuario / Cliente</th>
                            <th>ID Mercado Pago</th>
                            <th class="text-end pe-4">Monto Neto</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (count($transacciones) > 0): ?>
                            <?php foreach ($transacciones as $t): ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-warning text-dark px-3 py-2 fw-bold">#<?= (int)$t['id'] ?></span></td>
                                <td class="text-white-50 small fw-bold"><?= e($t['fecha']) ?></td>
                                <td class="text-white fw-bold"><i class="fas fa-user-circle text-white-50 me-2"></i><?= htmlspecialchars($t['cliente']) ?></td>
                                <td><code class="text-success px-2 py-1 bg-dark rounded border border-success"><?= e($t['transaccion_paypal_id']) ?></code></td>
                                <td class="text-end pe-4 text-white fw-bold fs-5">$<?= number_format($t['total'], 2) ?></td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-white-50">
                                <i class="fas fa-receipt fa-3x mb-3 opacity-25"></i>
                                <p class="mb-0">Aún no hay ingresos registrados en el sistema.</p>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Chart.js para el Gráfico -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Colores Corporativos StyleCraft
            const colorDorado = '#d4af37';
            const colorDoradoOscuro = '#856404';
            const colorFondoCard = '#1e1e1e';

            /* ---- MIXED CHART (Línea sobre Barras) ---- */
            const mixedCanvas = document.getElementById('mixedChart');
            if (mixedCanvas) {
                const ctxMixed = mixedCanvas.getContext('2d');
                new Chart(ctxMixed, {
                    data: {
                        labels: <?= json_encode($dias_grafica) ?>,
                        datasets: [
                            {
                                type: 'line',
                                label: 'Tendencia ($)',
                                data: <?= json_encode($ganancias_grafica) ?>,
                                borderColor: '#ffdf00',  // Línea amarilla brillante
                                borderWidth: 2,
                                fill: false,
                                tension: 0.1, // Líneas ligeramente curveadas
                                pointBackgroundColor: '#111',
                                pointBorderColor: '#ffdf00',
                                pointHoverBackgroundColor: '#fff',
                                pointBorderWidth: 2,
                                pointRadius: 4,
                                pointHoverRadius: 6,
                                order: 0 // Dibujar por encima
                            },
                            {
                                type: 'bar',
                                label: 'Ganancia del Día',
                                data: <?= json_encode($ganancias_grafica) ?>,
                                backgroundColor: colorDoradoOscuro, // Oro oscuro
                                hoverBackgroundColor: colorDorado,
                                barPercentage: 0.4, // Barras estéticas
                                categoryPercentage: 0.5,
                                order: 1
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        plugins: {
                            legend: { display: false },
                            tooltip: { backgroundColor: '#111', titleColor: '#d4af37', bodyColor: '#fff', padding: 10 }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                grid: { color: 'rgba(255,255,255,0.05)', drawBorder: false },
                                ticks: { color: '#888', font: { size: 12 }, callback: function(value) { return '$' + value; } }
                            },
                            x: {
                                grid: { display: false, drawBorder: false },
                                ticks: { color: '#bbb' }
                            }
                        }
                    }
                });
            }

            /* ---- DOUGHNUT CHART ---- */
            const donutCanvas = document.getElementById('donutChart');
            if (donutCanvas) {
                const ctxDonut = donutCanvas.getContext('2d');
                new Chart(ctxDonut, {
                    type: 'doughnut',
                    data: {
                        labels: <?= json_encode(empty($labels_donut) ? ['Vacio'] : $labels_donut) ?>,
                        datasets: [{
                            data: <?= json_encode(empty($data_donut) ? [1] : $data_donut) ?>,
                            backgroundColor: [
                                '#d4af37', // Dorado principal
                                '#1a5e20', // Verde oscuro
                                '#4a4a4a', // Gris oscuro
                                '#f1c40f', // Amarillo
                                '#856404'  // Oro Oscuro
                            ],
                            hoverOffset: 4,
                            borderWidth: 3,
                            borderColor: colorFondoCard // Generar gaps / espacio entre pedazos de la dona
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false,
                        cutout: '70%', // Hacerla muy delgada como anillo
                        plugins: {
                            legend: { 
                                position: 'bottom', 
                                labels: { color: '#bbb', padding: 20, font: { size: 12 } }
                            },
                            tooltip: { backgroundColor: '#111', titleColor: '#d4af37', bodyColor: '#fff' }
                        }
                    }
                });
            }
        });
    </script>
</body>
</html>
