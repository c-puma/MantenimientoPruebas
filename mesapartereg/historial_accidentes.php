<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";
date_default_timezone_set("America/Lima");

$nombresSesion = $_SESSION["nombres"] ?? "Usuario";
$rol = $_SESSION["rol"] ?? "usuario";
$dniSesion = $_SESSION["dni"] ?? "";

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function tablaExiste($conexion, $tabla) {
    $tabla = $conexion->real_escape_string($tabla);
    $sql = "SHOW TABLES LIKE '$tabla'";
    $res = $conexion->query($sql);
    return $res && $res->num_rows > 0;
}

function bindParams($stmt, $types, &$params) {
    if ($types === "" || empty($params)) {
        return;
    }

    $refs = [];
    $refs[] = $types;

    foreach ($params as $key => $value) {
        $refs[] = &$params[$key];
    }

    call_user_func_array([$stmt, "bind_param"], $refs);
}

function fechaBonita($fecha) {
    if (!$fecha || $fecha === "0000-00-00") {
        return "-";
    }

    return date("d/m/Y", strtotime($fecha));
}

function horaBonita($hora) {
    if (!$hora) {
        return "-";
    }

    return substr($hora, 0, 5);
}

function estadoClase($estado) {
    switch ($estado) {
        case "RECIBIDO":
            return "estado-recibido";
        case "OBSERVADO":
            return "estado-observado";
        case "CERRADO":
            return "estado-cerrado";
        default:
            return "estado-default";
    }
}

$tablaOk = tablaExiste($conexion, "registros_accidentes");

$q = trim($_GET["q"] ?? "");
$estado = trim($_GET["estado"] ?? "");
$desde = trim($_GET["desde"] ?? "");
$hasta = trim($_GET["hasta"] ?? "");

$estadosPermitidos = ["", "RECIBIDO", "OBSERVADO", "CERRADO"];
if (!in_array($estado, $estadosPermitidos, true)) {
    $estado = "";
}

$porPagina = 10;
$pagina = isset($_GET["pagina"]) ? (int)$_GET["pagina"] : 1;
if ($pagina < 1) {
    $pagina = 1;
}
$offset = ($pagina - 1) * $porPagina;

$where = [];
$params = [];
$types = "";

if ($q !== "") {
    $where[] = "(
        ra.codigo_unico LIKE ? OR
        ra.dni LIKE ? OR
        ra.nombres_apellidos LIKE ? OR
        ra.empresa LIKE ? OR
        ra.ruc LIKE ? OR
        ra.lugar_accidente LIKE ? OR
        ra.descripcion_accidente LIKE ?
    )";

    $like = "%" . $q . "%";

    for ($i = 0; $i < 7; $i++) {
        $params[] = $like;
        $types .= "s";
    }
}

if ($estado !== "") {
    $where[] = "ra.estado = ?";
    $params[] = $estado;
    $types .= "s";
}

if ($desde !== "") {
    $where[] = "ra.fecha_recepcion >= ?";
    $params[] = $desde;
    $types .= "s";
}

if ($hasta !== "") {
    $where[] = "ra.fecha_recepcion <= ?";
    $params[] = $hasta;
    $types .= "s";
}

$whereSql = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

$totalGeneral = 0;
$totalRecibidos = 0;
$totalObservados = 0;
$totalCerrados = 0;
$totalFiltrado = 0;
$totalPaginas = 1;
$registros = [];

if ($tablaOk) {

    $qGeneral = $conexion->query("SELECT COUNT(*) AS total FROM registros_accidentes");
    if ($qGeneral) {
        $totalGeneral = (int)$qGeneral->fetch_assoc()["total"];
    }

    $qEstados = $conexion->query("
        SELECT estado, COUNT(*) AS total
        FROM registros_accidentes
        GROUP BY estado
    ");

    if ($qEstados) {
        while ($row = $qEstados->fetch_assoc()) {
            if ($row["estado"] === "RECIBIDO") {
                $totalRecibidos = (int)$row["total"];
            }

            if ($row["estado"] === "OBSERVADO") {
                $totalObservados = (int)$row["total"];
            }

            if ($row["estado"] === "CERRADO") {
                $totalCerrados = (int)$row["total"];
            }
        }
    }

    $sqlCount = "
        SELECT COUNT(*) AS total
        FROM registros_accidentes ra
        $whereSql
    ";

    $stmtCount = $conexion->prepare($sqlCount);

    if ($stmtCount) {
        $paramsCount = $params;
        bindParams($stmtCount, $types, $paramsCount);
        $stmtCount->execute();
        $resCount = $stmtCount->get_result();

        if ($resCount) {
            $totalFiltrado = (int)$resCount->fetch_assoc()["total"];
        }

        $stmtCount->close();
    }

    $totalPaginas = max(1, (int)ceil($totalFiltrado / $porPagina));

    if ($pagina > $totalPaginas) {
        $pagina = $totalPaginas;
        $offset = ($pagina - 1) * $porPagina;
    }

    $sql = "
        SELECT 
            ra.id,
            ra.codigo_unico,
            ra.fecha_recepcion,
            ra.dni,
            ra.nombres_apellidos,
            ra.empresa,
            ra.ruc,
            ra.fecha_accidente,
            ra.hora_accidente,
            ra.lugar_accidente,
            ra.descripcion_accidente,
            ra.estado,
            ra.archivo_formulario,
            ra.fecha_registro,
            u.nombres AS creado_por_nombre
        FROM registros_accidentes ra
        LEFT JOIN usuarios u ON u.id = ra.creado_por
        $whereSql
        ORDER BY CAST(ra.codigo_unico AS UNSIGNED) DESC, ra.id DESC
        LIMIT ? OFFSET ?
    ";

    $stmt = $conexion->prepare($sql);

    if ($stmt) {
        $paramsData = $params;
        $typesData = $types . "ii";

        $paramsData[] = $porPagina;
        $paramsData[] = $offset;

        bindParams($stmt, $typesData, $paramsData);
        $stmt->execute();
        $res = $stmt->get_result();

        if ($res) {
            while ($row = $res->fetch_assoc()) {
                $registros[] = $row;
            }
        }

        $stmt->close();
    }
}

$queryBase = $_GET;
unset($queryBase["pagina"]);

function urlPagina($num, $queryBase) {
    $queryBase["pagina"] = $num;
    return "historial_accidentes.php?" . http_build_query($queryBase);
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Historial | Accidentes de Trabajo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS -->
    <link rel="stylesheet" href="historial_accidentes.css">

    <!-- ICONOS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

<div class="layout">

    <aside class="sidebar">

        <div class="brand">
            <div class="brand-icon">
                <i class="fa-solid fa-file-medical"></i>
            </div>
            <div>
                <h2>Mesa de Partes</h2>
                <p>Accidentes de Trabajo</p>
            </div>
        </div>

        <nav class="menu">
            <a href="panel.php">
                <i class="fa-solid fa-chart-pie"></i>
                Panel
            </a>

            <a href="registro_accidente.php">
                <i class="fa-solid fa-plus"></i>
                Nuevo registro
            </a>

            <a href="historial_accidentes.php" class="active">
                <i class="fa-solid fa-table-list"></i>
                Historial
            </a>

            <a href="logout.php" class="logout">
                <i class="fa-solid fa-right-from-bracket"></i>
                Salir
            </a>
        </nav>

        <div class="user-box">
            <div class="avatar">
                <?= e(strtoupper(substr($nombresSesion, 0, 1))) ?>
            </div>
            <div>
                <strong><?= e($nombresSesion) ?></strong>
                <span><?= e($rol) ?> · <?= e($dniSesion) ?></span>
            </div>
        </div>

    </aside>

    <main class="content">

        <header class="topbar">
            <div>
                <a href="panel.php" class="back-link">
                    <i class="fa-solid fa-arrow-left"></i>
                    Volver al panel
                </a>
                <h1>Historial de registros</h1>
                <p>Busca, filtra y revisa los accidentes de trabajo registrados.</p>
            </div>

            <a href="registro_accidente.php" class="btn-primary">
                <i class="fa-solid fa-plus"></i>
                Nuevo registro
            </a>
        </header>

        <?php if (!$tablaOk): ?>
            <div class="alert warning">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong>Falta crear la tabla registros_accidentes.</strong>
                    <p>Primero crea la tabla para que el historial pueda mostrar información.</p>
                </div>
            </div>
        <?php endif; ?>

        <section class="cards-grid">

            <div class="stat-card card-total">
                <div class="stat-icon">
                    <i class="fa-solid fa-folder-open"></i>
                </div>
                <div>
                    <span>Total registros</span>
                    <h3><?= $totalGeneral ?></h3>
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

            <div class="stat-card card-observado">
                <div class="stat-icon">
                    <i class="fa-solid fa-eye"></i>
                </div>
                <div>
                    <span>Observados</span>
                    <h3><?= $totalObservados ?></h3>
                </div>
            </div>

            <div class="stat-card card-cerrado">
                <div class="stat-icon">
                    <i class="fa-solid fa-circle-check"></i>
                </div>
                <div>
                    <span>Cerrados</span>
                    <h3><?= $totalCerrados ?></h3>
                </div>
            </div>

        </section>

        <section class="filter-card">

            <form method="GET" id="formFiltros">

                <div class="filter-grid">

                    <div class="form-group search-group">
                        <label>Buscar</label>
                        <div class="input-icon">
                            <i class="fa-solid fa-magnifying-glass"></i>
                            <input 
                                type="text" 
                                name="q" 
                                id="q"
                                value="<?= e($q) ?>"
                                placeholder="Código, DNI, trabajador, empresa o RUC..."
                            >
                        </div>
                    </div>

                    <div class="form-group">
                        <label>Estado</label>
                        <select name="estado" id="estado">
                            <option value="">Todos</option>
                            <option value="RECIBIDO" <?= $estado === "RECIBIDO" ? "selected" : "" ?>>Recibido</option>
                            <option value="OBSERVADO" <?= $estado === "OBSERVADO" ? "selected" : "" ?>>Observado</option>
                            <option value="CERRADO" <?= $estado === "CERRADO" ? "selected" : "" ?>>Cerrado</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Desde recepción</label>
                        <input type="date" name="desde" id="desde" value="<?= e($desde) ?>">
                    </div>

                    <div class="form-group">
                        <label>Hasta recepción</label>
                        <input type="date" name="hasta" id="hasta" value="<?= e($hasta) ?>">
                    </div>

                </div>

                <div class="filter-actions">
                    <a href="historial_accidentes.php" class="btn-secondary">
                        <i class="fa-solid fa-rotate-left"></i>
                        Limpiar
                    </a>

                    <button type="submit" class="btn-primary">
                        <i class="fa-solid fa-filter"></i>
                        Filtrar
                    </button>
                </div>

            </form>

        </section>

        <section class="table-card">

            <div class="table-head">
                <div>
                    <h2>Registros encontrados</h2>
                    <p>
                        Mostrando 
                        <strong><?= count($registros) ?></strong> 
                        de 
                        <strong><?= $totalFiltrado ?></strong> 
                        resultado(s)
                    </p>
                </div>

                <div class="mini-info">
                    Página <?= $pagina ?> de <?= $totalPaginas ?>
                </div>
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
                            <th>RUC</th>
                            <th>Accidente</th>
                            <th>Estado</th>
                            <th>Archivo</th>
                            <th>Acción</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (count($registros) > 0): ?>
                            <?php foreach ($registros as $reg): ?>
                                <tr>
                                    <td>
                                        <strong class="code-badge">
                                            <?= e($reg["codigo_unico"]) ?>
                                        </strong>
                                    </td>

                                    <td><?= e(fechaBonita($reg["fecha_recepcion"])) ?></td>
                                    <td><?= e($reg["dni"]) ?></td>
                                    <td class="td-name"><?= e($reg["nombres_apellidos"]) ?></td>
                                    <td><?= e($reg["empresa"]) ?></td>
                                    <td><?= e($reg["ruc"]) ?></td>
                                    <td><?= e(fechaBonita($reg["fecha_accidente"])) ?></td>

                                    <td>
                                        <span class="estado <?= estadoClase($reg["estado"]) ?>">
                                            <?= e($reg["estado"]) ?>
                                        </span>
                                    </td>

                                    <td>
                                        <?php if (!empty($reg["archivo_formulario"])): ?>
                                            <a href="<?= e($reg["archivo_formulario"]) ?>" target="_blank" class="btn-file">
                                                <i class="fa-solid fa-file-lines"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="no-file">-</span>
                                        <?php endif; ?>
                                    </td>

                                    <td>
                                        <button 
                                            type="button" 
                                            class="btn-detail"
                                            data-codigo="<?= e($reg["codigo_unico"]) ?>"
                                            data-recepcion="<?= e(fechaBonita($reg["fecha_recepcion"])) ?>"
                                            data-dni="<?= e($reg["dni"]) ?>"
                                            data-nombres="<?= e($reg["nombres_apellidos"]) ?>"
                                            data-empresa="<?= e($reg["empresa"]) ?>"
                                            data-ruc="<?= e($reg["ruc"]) ?>"
                                            data-fecha-accidente="<?= e(fechaBonita($reg["fecha_accidente"])) ?>"
                                            data-hora-accidente="<?= e(horaBonita($reg["hora_accidente"])) ?>"
                                            data-lugar="<?= e($reg["lugar_accidente"] ?: "-") ?>"
                                            data-descripcion="<?= e($reg["descripcion_accidente"] ?: "-") ?>"
                                            data-estado="<?= e($reg["estado"]) ?>"
                                            data-archivo="<?= e($reg["archivo_formulario"] ?: "") ?>"
                                            data-creado="<?= e($reg["creado_por_nombre"] ?: "No registrado") ?>"
                                            data-fecha-registro="<?= e($reg["fecha_registro"]) ?>"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                            Ver
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="10" class="empty-table">
                                    <i class="fa-solid fa-folder-open"></i>
                                    <span>No se encontraron registros.</span>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPaginas > 1): ?>
                <div class="pagination">

                    <?php if ($pagina > 1): ?>
                        <a href="<?= e(urlPagina($pagina - 1, $queryBase)) ?>" class="page-btn">
                            <i class="fa-solid fa-chevron-left"></i>
                        </a>
                    <?php endif; ?>

                    <?php
                    $inicio = max(1, $pagina - 2);
                    $fin = min($totalPaginas, $pagina + 2);
                    ?>

                    <?php for ($i = $inicio; $i <= $fin; $i++): ?>
                        <a href="<?= e(urlPagina($i, $queryBase)) ?>" class="page-btn <?= $i === $pagina ? "active" : "" ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>

                    <?php if ($pagina < $totalPaginas): ?>
                        <a href="<?= e(urlPagina($pagina + 1, $queryBase)) ?>" class="page-btn">
                            <i class="fa-solid fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

        </section>

    </main>

</div>

<!-- MODAL DETALLE -->
<div class="modal-overlay" id="modalDetalle">
    <div class="modal-card">

        <div class="modal-head">
            <div>
                <span>Detalle del registro</span>
                <h2 id="modalCodigo">0000</h2>
            </div>

            <button type="button" class="modal-close" id="btnCerrarModal">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        <div class="modal-body">

            <div class="detail-grid">
                <div class="detail-item">
                    <span>Fecha recepción</span>
                    <strong id="modalRecepcion">-</strong>
                </div>

                <div class="detail-item">
                    <span>Estado</span>
                    <strong id="modalEstado">-</strong>
                </div>

                <div class="detail-item">
                    <span>DNI</span>
                    <strong id="modalDni">-</strong>
                </div>

                <div class="detail-item">
                    <span>Trabajador</span>
                    <strong id="modalNombres">-</strong>
                </div>

                <div class="detail-item">
                    <span>Empresa</span>
                    <strong id="modalEmpresa">-</strong>
                </div>

                <div class="detail-item">
                    <span>RUC</span>
                    <strong id="modalRuc">-</strong>
                </div>

                <div class="detail-item">
                    <span>Fecha accidente</span>
                    <strong id="modalFechaAccidente">-</strong>
                </div>

                <div class="detail-item">
                    <span>Hora accidente</span>
                    <strong id="modalHoraAccidente">-</strong>
                </div>

                <div class="detail-item full">
                    <span>Lugar / área</span>
                    <strong id="modalLugar">-</strong>
                </div>

                <div class="detail-item full">
                    <span>Descripción</span>
                    <p id="modalDescripcion">-</p>
                </div>

                <div class="detail-item">
                    <span>Registrado por</span>
                    <strong id="modalCreado">-</strong>
                </div>

                <div class="detail-item">
                    <span>Fecha registro</span>
                    <strong id="modalFechaRegistro">-</strong>
                </div>
            </div>

        </div>

        <div class="modal-actions">
            <a href="#" target="_blank" class="btn-modal-file" id="modalArchivo">
                <i class="fa-solid fa-file-lines"></i>
                Ver archivo
            </a>

            <button type="button" class="btn-modal-close" id="btnCerrarModal2">
                Cerrar
            </button>
        </div>

    </div>
</div>

<script src="historial_accidentes.js"></script>
</body>
</html>