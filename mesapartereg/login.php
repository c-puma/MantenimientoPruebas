<?php
session_start();

if (isset($_SESSION["usuario_id"])) {
    header("Location: panel.php");
    exit;
}

require_once "conexion.php";

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $usuario = trim($_POST["usuario"] ?? "");
    $password = trim($_POST["password"] ?? "");

    if ($usuario === "" || $password === "") {
        $error = "Completa tu usuario/DNI y contraseña.";
    } else {

        $sql = "SELECT id, dni, nombres, usuario, password, rol, estado 
                FROM usuarios 
                WHERE usuario = ? OR dni = ?
                LIMIT 1";

        $stmt = $conexion->prepare($sql);

        if (!$stmt) {
            $error = "Error interno al preparar la consulta.";
        } else {
            $stmt->bind_param("ss", $usuario, $usuario);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($resultado && $resultado->num_rows === 1) {

                $user = $resultado->fetch_assoc();

                if ($user["estado"] !== "ACTIVO") {
                    $error = "Tu usuario está inactivo. Comunícate con el administrador.";
                } else {

                    $passwordOk = password_verify($password, $user["password"]) || md5($password) === $user["password"];

                    if ($passwordOk) {

                        session_regenerate_id(true);

                        $_SESSION["usuario_id"] = $user["id"];
                        $_SESSION["dni"] = $user["dni"];
                        $_SESSION["nombres"] = $user["nombres"];
                        $_SESSION["usuario"] = $user["usuario"];
                        $_SESSION["rol"] = $user["rol"];

                        header("Location: panel.php");
                        exit;

                    } else {
                        $error = "Contraseña incorrecta.";
                    }
                }

            } else {
                $error = "Usuario o DNI no encontrado.";
            }

            $stmt->close();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Login | Registro de Accidentes</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS -->
    <link rel="stylesheet" href="login.css">

    <!-- ICONOS -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
</head>
<body>

<div class="bg-decoration deco-1"></div>
<div class="bg-decoration deco-2"></div>
<div class="bg-decoration deco-3"></div>

<main class="login-container">

    <section class="login-card">

        <div class="brand-section">
            <div class="brand-icon">
                <i class="fa-solid fa-file-medical"></i>
            </div>

            <h1>Mesa de Partes</h1>
            <p>Registro de Accidentes de Trabajo</p>
        </div>

        <?php if ($error !== ""): ?>
            <div class="alert-error">
                <i class="fa-solid fa-triangle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form method="POST" id="formLogin" autocomplete="off">

            <div class="form-group">
                <label for="usuario">
                    <i class="fa-solid fa-user"></i>
                    Usuario o DNI
                </label>

                <div class="input-box">
                    <input 
                        type="text" 
                        name="usuario" 
                        id="usuario"
                        placeholder="Ingresa tu usuario o DNI"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="password">
                    <i class="fa-solid fa-lock"></i>
                    Contraseña
                </label>

                <div class="input-box password-box">
                    <input 
                        type="password" 
                        name="password" 
                        id="password"
                        placeholder="Ingresa tu contraseña"
                        required
                    >

                    <button type="button" class="btn-eye" id="btnEye">
                        <i class="fa-solid fa-eye"></i>
                    </button>
                </div>
            </div>

            <button type="submit" class="btn-login" id="btnLogin">
                <span>Ingresar al sistema</span>
                <i class="fa-solid fa-arrow-right-to-bracket"></i>
            </button>

        </form>

        <div class="login-info">
            <div>
                <i class="fa-solid fa-shield-halved"></i>
                Sistema interno
            </div>
            <strong>Accidentes de Trabajo</strong>
        </div>

    </section>

</main>

<script src="login.js"></script>
</body>
</html>