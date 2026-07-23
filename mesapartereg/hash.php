<?php

// ==========================================
// CONEXIÓN A LA BASE DE DATOS
// ==========================================

$host = "localhost";
$user = "root";
$pass = "";
$db   = "accidentes_trabajo"; // Cambia esto si tu BD tiene otro nombre

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

$conn->set_charset("utf8mb4");


// ==========================================
// FUNCIÓN PARA DETECTAR EL TIPO DE HASH
// ==========================================

function detectarTipoHash($hash)
{
    if (preg_match('/^[a-f0-9]{32}$/i', $hash)) {
        return "MD5";
    }

    if (preg_match('/^[a-f0-9]{40}$/i', $hash)) {
        return "SHA-1";
    }

    if (preg_match('/^[a-f0-9]{64}$/i', $hash)) {
        return "SHA-256";
    }

    if (
        str_starts_with($hash, '$2y$') ||
        str_starts_with($hash, '$2a$') ||
        str_starts_with($hash, '$2b$')
    ) {
        return "BCRYPT";
    }

    if (
        str_starts_with($hash, '$argon2')
    ) {
        return "ARGON2";
    }

    return "Desconocido";
}


// ==========================================
// BUSCADOR
// ==========================================

$buscar = trim($_GET['buscar'] ?? '');

$sql = "
    SELECT
        id,
        dni,
        nombres,
        usuario,
        password,
        rol,
        estado,
        fecha_registro
    FROM usuarios
";

$params = [];
$types = "";

if ($buscar !== '') {

    $sql .= "
        WHERE
            dni LIKE ?
            OR nombres LIKE ?
            OR usuario LIKE ?
    ";

    $buscarLike = "%{$buscar}%";

    $params = [
        $buscarLike,
        $buscarLike,
        $buscarLike
    ];

    $types = "sss";
}

$sql .= " ORDER BY id DESC";

$stmt = $conn->prepare($sql);

if (!empty($params)) {

    $stmt->bind_param(
        $types,
        ...$params
    );
}

$stmt->execute();

$resultado = $stmt->get_result();

?>

<!DOCTYPE html>

<html lang="es">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>
        Visualizador de Hashes
    </title>


    <style>

        * {
            box-sizing: border-box;
        }

        body {

            margin: 0;

            font-family:
                Arial,
                Helvetica,
                sans-serif;

            background:
                linear-gradient(
                    135deg,
                    #07111f,
                    #0d2138,
                    #102d46
                );

            min-height: 100vh;

            color: #ffffff;

        }


        .container {

            width: 95%;

            max-width: 1500px;

            margin: auto;

            padding:
                40px
                0;

        }


        .header {

            margin-bottom: 30px;

        }


        .header h1 {

            margin: 0;

            font-size: 32px;

        }


        .header p {

            color: #aac4d8;

            margin-top: 8px;

        }


        .buscador {

            background:
                rgba(
                    255,
                    255,
                    255,
                    0.06
                );

            border:
                1px solid
                rgba(
                    255,
                    255,
                    255,
                    0.1
                );

            border-radius: 18px;

            padding: 20px;

            margin-bottom: 25px;

        }


        .buscador form {

            display: flex;

            gap: 10px;

        }


        .buscador input {

            flex: 1;

            padding:
                14px
                18px;

            border: none;

            border-radius: 12px;

            outline: none;

            font-size: 15px;

        }


        .btn {

            border: none;

            border-radius: 12px;

            padding:
                12px
                20px;

            cursor: pointer;

            font-weight: bold;

        }


        .btn-buscar {

            background: #00b8d9;

            color: white;

        }


        .tabla-container {

            background:
                rgba(
                    255,
                    255,
                    255,
                    0.06
                );

            border:
                1px solid
                rgba(
                    255,
                    255,
                    255,
                    0.1
                );

            border-radius: 20px;

            overflow-x: auto;

            box-shadow:
                0
                20px
                50px
                rgba(
                    0,
                    0,
                    0,
                    0.25
                );

        }


        table {

            width: 100%;

            border-collapse: collapse;

        }


        thead {

            background: #092b46;

        }


        th {

            padding:
                16px
                14px;

            text-align: left;

            font-size: 13px;

            color: #a9d9ef;

        }


        td {

            padding:
                15px
                14px;

            border-bottom:
                1px solid
                rgba(
                    255,
                    255,
                    255,
                    0.07
                );

            font-size: 14px;

        }


        tr:hover {

            background:
                rgba(
                    255,
                    255,
                    255,
                    0.04
                );

        }


        .hash-box {

            display: flex;

            align-items: center;

            gap: 10px;

        }


        .hash {

            max-width: 420px;

            word-break: break-all;

            font-family: monospace;

            color: #64e1ff;

            background: #071827;

            padding:
                9px
                12px;

            border-radius: 8px;

        }


        .copiar {

            border: none;

            background: #7057ff;

            color: white;

            width: 36px;

            height: 36px;

            border-radius: 9px;

            cursor: pointer;

        }


        .tipo {

            display: inline-block;

            background: #ffb020;

            color: #251500;

            padding:
                6px
                10px;

            border-radius: 20px;

            font-weight: bold;

            font-size: 12px;

        }


        .activo {

            color: #41df8c;

            font-weight: bold;

        }


        .inactivo {

            color: #ff6464;

            font-weight: bold;

        }


        .cantidad {

            margin-bottom: 15px;

            color: #abc9db;

        }


        @media
        (
            max-width: 700px
        ) {

            .buscador form {

                flex-direction: column;

            }

        }

    </style>

</head>


<body>


<div class="container">


    <div class="header">

        <h1>
            🔐 Visualizador de Hashes
        </h1>

        <p>
            Usuarios registrados en el sistema
        </p>

    </div>


    <div class="buscador">

        <form method="GET">

            <input
                type="text"
                name="buscar"
                placeholder="Buscar por DNI, nombre o usuario..."
                value="<?=
                    htmlspecialchars(
                        $buscar
                    )
                ?>"
            >

            <button
                class="btn btn-buscar"
                type="submit"
            >

                🔍 Buscar

            </button>

        </form>

    </div>


    <div class="cantidad">

        Usuarios encontrados:

        <strong>
            <?= $resultado->num_rows ?>
        </strong>

    </div>


    <div class="tabla-container">


        <table>


            <thead>

                <tr>

                    <th>
                        ID
                    </th>

                    <th>
                        DNI
                    </th>

                    <th>
                        Nombres
                    </th>

                    <th>
                        Usuario
                    </th>

                    <th>
                        Hash almacenado
                    </th>

                    <th>
                        Tipo
                    </th>

                    <th>
                        Longitud
                    </th>

                    <th>
                        Rol
                    </th>

                    <th>
                        Estado
                    </th>

                </tr>

            </thead>


            <tbody>


            <?php

            while (
                $usuario =
                $resultado->fetch_assoc()
            ):

                $hash =
                    $usuario['password'];

                $tipo =
                    detectarTipoHash(
                        $hash
                    );

            ?>


                <tr>


                    <td>

                        <?= $usuario['id'] ?>

                    </td>


                    <td>

                        <?=
                            htmlspecialchars(
                                $usuario['dni']
                            )
                        ?>

                    </td>


                    <td>

                        <?=
                            htmlspecialchars(
                                $usuario['nombres']
                            )
                        ?>

                    </td>


                    <td>

                        <?=
                            htmlspecialchars(
                                $usuario['usuario']
                            )
                        ?>

                    </td>


                    <td>

                        <div class="hash-box">


                            <div class="hash">

                                <?=
                                    htmlspecialchars(
                                        $hash
                                    )
                                ?>

                            </div>


                            <button

                                class="copiar"

                                onclick="
                                    copiarHash(
                                        '<?= htmlspecialchars(
                                            $hash,
                                            ENT_QUOTES
                                        ) ?>'
                                    )
                                "

                                title="Copiar hash"

                            >

                                📋

                            </button>


                        </div>

                    </td>


                    <td>

                        <span class="tipo">

                            <?= $tipo ?>

                        </span>

                    </td>


                    <td>

                        <?= strlen($hash) ?>

                    </td>


                    <td>

                        <?=
                            htmlspecialchars(
                                $usuario['rol']
                            )
                        ?>

                    </td>


                    <td>

                        <span class="<?=
                            $usuario['estado']
                            === 'ACTIVO'
                            ? 'activo'
                            : 'inactivo'
                        ?>">

                            <?=
                                htmlspecialchars(
                                    $usuario['estado']
                                )
                            ?>

                        </span>

                    </td>


                </tr>


            <?php endwhile; ?>


            </tbody>


        </table>


    </div>


</div>


<script>


function copiarHash(
    hash
) {

    navigator
        .clipboard
        .writeText(
            hash
        )
        .then(
            () => {

                alert(
                    "Hash copiado al portapapeles"
                );

            }
        );

}


</script>


</body>

</html>