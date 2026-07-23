<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";

$nombres = $_SESSION["nombres"] ?? "Usuario";
$rol     = $_SESSION["rol"] ?? "usuario";
$dni     = $_SESSION["dni"] ?? "";

date_default_timezone_set("America/Lima");

/* Verificar si existe tabla */
function tablaExiste($conexion, $tabla) {
    $tabla = $conexion->real_escape_string($tabla);
    $sql = "SHOW TABLES LIKE '$tabla'";
    $res = $conexion->query($sql);
    return $res && $res->num_rows > 0;
}

$tablaOk = tablaExiste($conexion, "registros_accidentes");

/* Valores por defecto */
$totalRegistros = 0;
$registrosHoy   = 0;
$registrosMes   = 0;
$totalRecibidos = 0;
$totalObservados = 0;
$totalCerrados = 0;
$ultimosRegistros = [];
$graficoMeses = [];
$graficoTotales = [];

if ($tablaOk) {

    $qTotal = $conexion->query("SELECT COUNT(*) AS total FROM registros_accidentes");
    $totalRegistros = $qTotal ? (int)$qTotal->fetch_assoc()["total"] : 0;

    $qHoy = $conexion->query("
        SELECT COUNT(*) AS total 
        FROM registros_accidentes 
        WHERE DATE(fecha_registro) = CURDATE()
    ");
    $registrosHoy = $qHoy ? (int)$qHoy->fetch_assoc()["total"] : 0;

    $qMes = $conexion->query("
        SELECT COUNT(*) AS total 
        FROM registros_accidentes 
        WHERE YEAR(fecha_registro) = YEAR(CURDATE())
        AND MONTH(fecha_registro) = MONTH(CURDATE())
    ");
    $registrosMes = $qMes ? (int)$qMes->fetch_assoc()["total"] : 0;

    $qRecibidos = $conexion->query("SELECT COUNT(*) AS total FROM registros_accidentes WHERE estado = 'RECIBIDO'");
    $totalRecibidos = $qRecibidos ? (int)$qRecibidos->fetch_assoc()["total"] : 0;

    $qObservados = $conexion->query("SELECT COUNT(*) AS total FROM registros_accidentes WHERE estado = 'OBSERVADO'");
    $totalObservados = $qObservados ? (int)$qObservados->fetch_assoc()["total"] : 0;

    $qCerrados = $conexion->query("SELECT COUNT(*) AS total FROM registros_accidentes WHERE estado = 'CERRADO'");
    $totalCerrados = $qCerrados ? (int)$qCerrados->fetch_assoc()["total"] : 0;

    $qUltimos = $conexion->query("
        SELECT 
            id,
            codigo_unico,
            fecha_recepcion,
            dni,
            nombres_apellidos,
            empresa,
            ruc,
            fecha_accidente,
            estado
        FROM registros_accidentes
        ORDER BY id DESC
        LIMIT 8
    ");

    if ($qUltimos) {
        while ($row = $qUltimos->fetch_assoc()) {
            $ultimosRegistros[] = $row;
        }
    }

    $qGrafico = $conexion->query("
        SELECT 
            DATE_FORMAT(fecha_registro, '%m/%Y') AS mes,
            COUNT(*) AS total
        FROM registros_accidentes
        WHERE fecha_registro >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
        GROUP BY YEAR(fecha_registro), MONTH(fecha_registro)
        ORDER BY YEAR(fecha_registro), MONTH(fecha_registro)
    ");

    if ($qGrafico) {
        while ($row = $qGrafico->fetch_assoc()) {
            $graficoMeses[] = $row["mes"];
            $graficoTotales[] = (int)$row["total"];
        }
    }
}

function estadoClase($estado) {
    return match ($estado) {
        "RECIBIDO" => "estado-recibido",
        "OBSERVADO" => "estado-observado",
        "CERRADO" => "estado-cerrado",
        default => "estado-default"
    };
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Panel | Registro de Accidentes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS -->
    <link rel="stylesheet" href="panel.css">

    <!-- ICONOS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <!-- CHART JS -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>

<div class="app-layout">

    <!-- SIDEBAR -->
    <aside class="sidebar" id="sidebar">

        <div class="sidebar-brand">
            <div class="brand-icon">
                <i class="fa-solid fa-file-medical"></i>
            </div>
            <div>
                <h2>Mesa de Partes</h2>
                <p>Accidentes de Trabajo</p>
            </div>
        </div>

        <nav class="sidebar-menu">
            <a href="panel.php" class="menu-link active">
                <i class="fa-solid fa-chart-pie"></i>
                <span>Panel</span>
            </a>

            <a href="registro_accidente.php" class="menu-link">
                <i class="fa-solid fa-plus"></i>
                <span>Nuevo registro</span>
            </a>

            <a href="historial_accidentes.php" class="menu-link">
                <i class="fa-solid fa-table-list"></i>
                <span>Historial</span>
            </a>

            <a href="#" class="menu-link disabled">
                <i class="fa-solid fa-file-pdf"></i>
                <span>Reportes</span>
            </a>
        </nav>

        <div class="sidebar-user">
            <div class="avatar">
                <?= strtoupper(substr($nombres, 0, 1)) ?>
            </div>
            <div>
                <strong><?= htmlspecialchars($nombres) ?></strong>
                <span><?= htmlspecialchars($rol) ?> · <?= htmlspecialchars($dni) ?></span>
            </div>
        </div>

    </aside>

    <!-- CONTENIDO -->
    <main class="main-content">

        <!-- TOPBAR -->
        <header class="topbar">
            <button class="btn-menu" id="btnMenu">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="topbar-title">
                <h1>Panel principal</h1>
                <p>Resumen general de registros de accidentes de trabajo</p>
            </div>

            <div class="topbar-actions">
                <a href="registro_accidente.php" class="btn-primary">
                    <i class="fa-solid fa-plus"></i>
                    Nuevo registro
                </a>

                <a href="logout.php" class="btn-logout">
                    <i class="fa-solid fa-right-from-bracket"></i>
                    Salir
                </a>
            </div>
        </header>

        <?php if (!$tablaOk): ?>
            <div class="warning-box">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong>Falta crear la tabla de registros.</strong>
                    <p>El panel ya está listo, pero todavía no existe la tabla <b>registros_accidentes</b>.</p>
                </div>
            </div>
        <?php endif; ?>

        <!-- CARDS -->
        <section class="cards-grid">

            <div class="stat-card card-total">
                <div class="stat-icon">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                    <span>Total registros</span>
                    <h3><?= $totalRegistros ?></h3>
                </div>
            </div>

            <div class="stat-card card-hoy">
                <div class="stat-icon">
                    <i class="fa-solid fa-calendar-day"></i>
                </div>
                <div>
                    <span>Registrados hoy</span>
                    <h3><?= $registrosHoy ?></h3>
                </div>
            </div>

            <div class="stat-card card-mes">
                <div class="stat-icon">
                    <i class="fa-solid fa-calendar-check"></i>
                </div>
                <div>
                    <span>Este mes</span>
                    <h3><?= $registrosMes ?></h3>
                </div>
            </div>

            <div class="stat-card card-recibido">
                <div class="stat-icon">
                    <i class="fa-solid fa-inbox"></i>
                </div>
                <div>
                    <span>Recibidos</span>
                    <h3><?= $totalRecibidos ?></h3>
                </div>
            </div>

        </section>

        <!-- SEGUNDA FILA -->
        <section class="content-grid">

            <!-- GRAFICO -->
            <div class="panel-card chart-card">
                <div class="panel-head">
                    <div>
                        <h2>Registros recientes</h2>
                        <p>Movimiento de los últimos meses</p>
                    </div>
                    <i class="fa-solid fa-chart-line"></i>
                </div>

                <div class="chart-wrapper">
                    <canvas id="chartRegistros"></canvas>
                </div>
            </div>

            <!-- ESTADOS -->
            <div class="panel-card states-card">
                <div class="panel-head">
                    <div>
                        <h2>Estados</h2>
                        <p>Control rápido de registros</p>
                    </div>
                    <i class="fa-solid fa-list-check"></i>
                </div>

                <div class="states-list">
                    <div class="state-item">
                        <span class="dot dot-recibido"></span>
                        <div>
                            <strong>Recibidos</strong>
                            <p><?= $totalRecibidos ?> registros</p>
                        </div>
                    </div>

                    <div class="state-item">
                        <span class="dot dot-observado"></span>
                        <div>
                            <strong>Observados</strong>
                            <p><?= $totalObservados ?> registros</p>
                        </div>
                    </div>

                    <div class="state-item">
                        <span class="dot dot-cerrado"></span>
                        <div>
                            <strong>Cerrados</strong>
                            <p><?= $totalCerrados ?> registros</p>
                        </div>
                    </div>
                </div>
            </div>

        </section>

        <!-- TABLA -->
        <section class="panel-card table-card">

            <div class="panel-head table-head">
                <div>
                    <h2>Últimos registros</h2>
                    <p>Accidentes registrados recientemente</p>
                </div>

                <a href="historial_accidentes.php" class="btn-light">
                    Ver historial
                    <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>Código</th>
                            <th>Recepción</th>
                            <th>DNI</th>
                            <th>Trabajador</th>
                            <th>Empresa</th>
                            <th>Fecha Accidente</th>
                            <th>Estado</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($ultimosRegistros) > 0): ?>
                            <?php foreach ($ultimosRegistros as $reg): ?>
                                <tr>
                                    <td>
                                        <strong class="code-badge">
                                            <?= htmlspecialchars($reg["codigo_unico"]) ?>
                                        </strong>
                                    </td>
                                    <td><?= htmlspecialchars($reg["fecha_recepcion"]) ?></td>
                                    <td><?= htmlspecialchars($reg["dni"]) ?></td>
                                    <td><?= htmlspecialchars($reg["nombres_apellidos"]) ?></td>
                                    <td><?= htmlspecialchars($reg["empresa"]) ?></td>
                                    <td><?= htmlspecialchars($reg["fecha_accidente"]) ?></td>
                                    <td>
                                        <span class="estado <?= estadoClase($reg["estado"]) ?>">
                                            <?= htmlspecialchars($reg["estado"]) ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="empty-table">
                                    <i class="fa-solid fa-folder-open"></i>
                                    <span>No hay registros todavía.</span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </section>

    </main>

</div>

<script>
    window.panelData = {
        meses: <?= json_encode($graficoMeses) ?>,
        totales: <?= json_encode($graficoTotales) ?>
    };
</script>
<script src="panel.js"></script>
</body>
</html>