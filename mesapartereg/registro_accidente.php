<?php
session_start();

if (!isset($_SESSION["usuario_id"])) {
    header("Location: login.php");
    exit;
}

require_once "conexion.php";
date_default_timezone_set("America/Lima");

$usuarioId = $_SESSION["usuario_id"] ?? null;
$nombresSesion = $_SESSION["nombres"] ?? "Usuario";
$rol = $_SESSION["rol"] ?? "usuario";

$mensajeOk = "";
$error = "";

function e($valor) {
    return htmlspecialchars((string)$valor, ENT_QUOTES, "UTF-8");
}

function tablaExiste($conexion, $tabla) {
    $tabla = $conexion->real_escape_string($tabla);
    $sql = "SHOW TABLES LIKE '$tabla'";
    $res = $conexion->query($sql);
    return $res && $res->num_rows > 0;
}

function generarCodigoAccidente($conexion) {
    $sql = "SELECT codigo_unico 
            FROM registros_accidentes 
            ORDER BY CAST(codigo_unico AS UNSIGNED) DESC 
            LIMIT 1";

    $res = $conexion->query($sql);

    if ($res && $row = $res->fetch_assoc()) {
        $nuevo = intval($row["codigo_unico"]) + 1;
    } else {
        $nuevo = 1;
    }

    return str_pad($nuevo, 4, "0", STR_PAD_LEFT);
}

$tablaOk = tablaExiste($conexion, "registros_accidentes");

$old = [
    "fecha_recepcion" => date("Y-m-d"),
    "dni" => "",
    "nombres_apellidos" => "",
    "empresa" => "",
    "ruc" => "",
    "fecha_accidente" => "",
    "hora_accidente" => "",
    "lugar_accidente" => "",
    "descripcion_accidente" => ""
];

if (isset($_GET["ok"]) && $_GET["ok"] === "1") {
    $codigo = $_GET["codigo"] ?? "";
    $mensajeOk = "Registro guardado correctamente con código " . e($codigo) . ".";
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    foreach ($old as $key => $value) {
        $old[$key] = trim($_POST[$key] ?? "");
    }

    if (!$tablaOk) {
        $error = "Primero debes crear la tabla registros_accidentes.";
    } elseif ($old["fecha_recepcion"] === "") {
        $error = "Selecciona la fecha de recepción.";
    } elseif (!preg_match("/^[0-9]{8}$/", $old["dni"])) {
        $error = "El DNI debe tener 8 dígitos.";
    } elseif ($old["nombres_apellidos"] === "") {
        $error = "Ingresa los nombres y apellidos.";
    } elseif ($old["empresa"] === "") {
        $error = "Ingresa la empresa.";
    } elseif (!preg_match("/^[0-9]{11}$/", $old["ruc"])) {
        $error = "El RUC debe tener 11 dígitos.";
    } elseif ($old["fecha_accidente"] === "") {
        $error = "Selecciona la fecha del accidente.";
    } elseif ($old["descripcion_accidente"] === "") {
        $error = "Escribe una descripción breve del accidente.";
    } else {

        $archivoBD = null;

        if (isset($_FILES["archivo_formulario"]) && $_FILES["archivo_formulario"]["error"] !== UPLOAD_ERR_NO_FILE) {

            if ($_FILES["archivo_formulario"]["error"] !== UPLOAD_ERR_OK) {
                $error = "Hubo un problema al subir el archivo.";
            } else {
                $maxSize = 8 * 1024 * 1024;
                $nombreOriginal = $_FILES["archivo_formulario"]["name"];
                $tmp = $_FILES["archivo_formulario"]["tmp_name"];
                $size = $_FILES["archivo_formulario"]["size"];

                $extension = strtolower(pathinfo($nombreOriginal, PATHINFO_EXTENSION));
                $permitidos = ["pdf", "jpg", "jpeg", "png", "webp"];

                if (!in_array($extension, $permitidos)) {
                    $error = "Solo se permite subir PDF, JPG, JPEG, PNG o WEBP.";
                } elseif ($size > $maxSize) {
                    $error = "El archivo no debe superar los 8 MB.";
                } else {
                    $carpetaUploads = __DIR__ . "/uploads/formularios/";

                    if (!is_dir($carpetaUploads)) {
                        mkdir($carpetaUploads, 0777, true);
                    }

                    $nombreArchivo = "accidente_" . date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $extension;
                    $rutaFinal = $carpetaUploads . $nombreArchivo;

                    if (move_uploaded_file($tmp, $rutaFinal)) {
                        $archivoBD = "uploads/formularios/" . $nombreArchivo;
                    } else {
                        $error = "No se pudo guardar el archivo en la carpeta uploads.";
                    }
                }
            }
        }

        if ($error === "") {
            $codigoUnico = generarCodigoAccidente($conexion);

            $estado = "RECIBIDO";

            $fechaRecepcion = $old["fecha_recepcion"];
            $dni = $old["dni"];
            $nombresApellidos = mb_strtoupper($old["nombres_apellidos"], "UTF-8");
            $empresa = mb_strtoupper($old["empresa"], "UTF-8");
            $ruc = $old["ruc"];
            $fechaAccidente = $old["fecha_accidente"];
            $horaAccidente = $old["hora_accidente"] !== "" ? $old["hora_accidente"] : null;
            $lugarAccidente = $old["lugar_accidente"] !== "" ? mb_strtoupper($old["lugar_accidente"], "UTF-8") : null;
            $descripcionAccidente = $old["descripcion_accidente"];

            $sql = "INSERT INTO registros_accidentes (
                        codigo_unico,
                        fecha_recepcion,
                        dni,
                        nombres_apellidos,
                        empresa,
                        ruc,
                        fecha_accidente,
                        hora_accidente,
                        lugar_accidente,
                        descripcion_accidente,
                        estado,
                        archivo_formulario,
                        creado_por
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $stmt = $conexion->prepare($sql);

            if (!$stmt) {
                $error = "Error al preparar el guardado: " . $conexion->error;
            } else {
                $stmt->bind_param(
                    "ssssssssssssi",
                    $codigoUnico,
                    $fechaRecepcion,
                    $dni,
                    $nombresApellidos,
                    $empresa,
                    $ruc,
                    $fechaAccidente,
                    $horaAccidente,
                    $lugarAccidente,
                    $descripcionAccidente,
                    $estado,
                    $archivoBD,
                    $usuarioId
                );

                if ($stmt->execute()) {
                    header("Location: registro_accidente.php?ok=1&codigo=" . urlencode($codigoUnico));
                    exit;
                } else {
                    $error = "No se pudo guardar el registro: " . $stmt->error;
                }

                $stmt->close();
            }
        }
    }
}

$codigoPreview = $tablaOk ? generarCodigoAccidente($conexion) : "0001";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nuevo Registro | Accidentes de Trabajo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS -->
    <link rel="stylesheet" href="registro_accidente.css">

    <!-- ICONOS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

<div class="page-bg"></div>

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

            <a href="registro_accidente.php" class="active">
                <i class="fa-solid fa-plus"></i>
                Nuevo registro
            </a>

            <a href="historial_accidentes.php">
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
                <span><?= e($rol) ?></span>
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
                <h1>Nuevo registro</h1>
                <p>Formulario simple para registrar accidentes de trabajo.</p>
            </div>

            <div class="code-card">
                <span>Código generado</span>
                <strong><?= e($codigoPreview) ?></strong>
            </div>
        </header>

        <?php if (!$tablaOk): ?>
            <div class="alert warning">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <div>
                    <strong>Falta crear la tabla registros_accidentes.</strong>
                    <p>Ejecuta el SQL de la tabla antes de guardar registros.</p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($mensajeOk !== ""): ?>
            <div class="alert success">
                <i class="fa-solid fa-circle-check"></i>
                <div>
                    <strong>Listo</strong>
                    <p><?= $mensajeOk ?></p>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($error !== ""): ?>
            <div class="alert error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <div>
                    <strong>Revisa el formulario</strong>
                    <p><?= e($error) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <section class="form-card">

            <div class="form-head">
                <div>
                    <h2>Datos principales</h2>
                    <p>Solo información importante. Nada de formulario monstruo xd.</p>
                </div>
                <i class="fa-solid fa-clipboard-list"></i>
            </div>

            <form method="POST" enctype="multipart/form-data" id="formAccidente" autocomplete="off">

                <div class="section-title">
                    <i class="fa-solid fa-hashtag"></i>
                    Control del registro
                </div>

                <div class="grid two">
                    <div class="form-group">
                        <label>Código único</label>
                        <div class="readonly-code">
                            <?= e($codigoPreview) ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="fecha_recepcion">Fecha de recepción <b>*</b></label>
                        <input type="date" name="fecha_recepcion" id="fecha_recepcion" value="<?= e($old["fecha_recepcion"]) ?>" required>
                    </div>
                </div>

                <div class="section-title">
                    <i class="fa-solid fa-user-injured"></i>
                    Trabajador
                </div>

                <div class="grid two">
                    <div class="form-group">
                        <label for="dni">DNI <b>*</b></label>
                        <input type="text" name="dni" id="dni" maxlength="8" placeholder="Ejemplo: 71659929" value="<?= e($old["dni"]) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="nombres_apellidos">Nombres y apellidos <b>*</b></label>
                        <input type="text" name="nombres_apellidos" id="nombres_apellidos" placeholder="Nombre completo del trabajador" value="<?= e($old["nombres_apellidos"]) ?>" required>
                    </div>
                </div>

                <div class="section-title">
                    <i class="fa-solid fa-building"></i>
                    Empresa
                </div>

                <div class="grid two">
                    <div class="form-group">
                        <label for="empresa">Empresa <b>*</b></label>
                        <input type="text" name="empresa" id="empresa" placeholder="Razón social de la empresa" value="<?= e($old["empresa"]) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="ruc">RUC <b>*</b></label>
                        <input type="text" name="ruc" id="ruc" maxlength="11" placeholder="Ejemplo: 20123456789" value="<?= e($old["ruc"]) ?>" required>
                    </div>
                </div>

                <div class="section-title">
                    <i class="fa-solid fa-helmet-safety"></i>
                    Accidente
                </div>

                <div class="grid three">
                    <div class="form-group">
                        <label for="fecha_accidente">Fecha del accidente <b>*</b></label>
                        <input type="date" name="fecha_accidente" id="fecha_accidente" value="<?= e($old["fecha_accidente"]) ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="hora_accidente">Hora</label>
                        <input type="time" name="hora_accidente" id="hora_accidente" value="<?= e($old["hora_accidente"]) ?>">
                    </div>

                    <div class="form-group">
                        <label for="lugar_accidente">Lugar / área</label>
                        <input type="text" name="lugar_accidente" id="lugar_accidente" placeholder="Ejemplo: Almacén, taller, planta..." value="<?= e($old["lugar_accidente"]) ?>">
                    </div>
                </div>

                <div class="form-group">
                    <label for="descripcion_accidente">Descripción breve <b>*</b></label>
                    <textarea name="descripcion_accidente" id="descripcion_accidente" rows="5" maxlength="600" placeholder="Describe brevemente cómo ocurrió el accidente..." required><?= e($old["descripcion_accidente"]) ?></textarea>
                    <div class="counter">
                        <span id="contadorDescripcion">0</span>/600 caracteres
                    </div>
                </div>

                <div class="section-title">
                    <i class="fa-solid fa-paperclip"></i>
                    Respaldo opcional
                </div>

                <div class="upload-box" id="uploadBox">
                    <input type="file" name="archivo_formulario" id="archivo_formulario" accept=".pdf,.jpg,.jpeg,.png,.webp">
                    <div class="upload-content">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                        <h3>Subir formulario escaneado</h3>
                        <p>PDF, JPG, PNG o WEBP. Máximo 8 MB.</p>
                        <span id="fileName">Ningún archivo seleccionado</span>
                    </div>
                </div>

                <div class="actions">
                    <a href="panel.php" class="btn-secondary">
                        <i class="fa-solid fa-xmark"></i>
                        Cancelar
                    </a>

                    <button type="submit" class="btn-primary" id="btnGuardar" <?= !$tablaOk ? "disabled" : "" ?>>
                        <i class="fa-solid fa-floppy-disk"></i>
                        Guardar registro
                    </button>
                </div>

            </form>

        </section>

    </main>

</div>

<script src="registro_accidente.js"></script>
</body>
</html>