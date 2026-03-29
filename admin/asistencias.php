<?php
session_start();
include("../config/conexion.php");

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] != "admin") {
    header("Location: ../login.php");
    exit();
}

$mensaje = "";
$fechaHoy = date("Y-m-d");
$horaActual = date("H:i:s");

/* REGISTRAR ENTRADA */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["registrar_entrada"])) {
    $usuario_id = intval($_POST["usuario_id"]);

    $verificar = $conn->prepare("SELECT id FROM asistencias WHERE usuario_id = ? AND fecha = ? AND estado = 'abierta'");
    $verificar->bind_param("is", $usuario_id, $fechaHoy);
    $verificar->execute();
    $resultado = $verificar->get_result();

    if ($resultado->num_rows > 0) {
        $mensaje = "Ese usuario ya tiene una entrada abierta hoy.";
    } else {
        $sql = $conn->prepare("INSERT INTO asistencias (usuario_id, fecha, hora_entrada, estado) VALUES (?, ?, ?, 'abierta')");
        $sql->bind_param("iss", $usuario_id, $fechaHoy, $horaActual);

        if ($sql->execute()) {
            $mensaje = "Entrada registrada correctamente.";
        } else {
            $mensaje = "Error al registrar la entrada.";
        }
    }
}

/* REGISTRAR SALIDA */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["registrar_salida"])) {
    $usuario_id = intval($_POST["usuario_id"]);

    $buscar = $conn->prepare("SELECT id FROM asistencias WHERE usuario_id = ? AND fecha = ? AND estado = 'abierta' ORDER BY id DESC LIMIT 1");
    $buscar->bind_param("is", $usuario_id, $fechaHoy);
    $buscar->execute();
    $resultadoBuscar = $buscar->get_result();

    if ($resultadoBuscar->num_rows > 0) {
        $fila = $resultadoBuscar->fetch_assoc();
        $asistencia_id = $fila["id"];

        $update = $conn->prepare("UPDATE asistencias SET hora_salida = ?, estado = 'cerrada' WHERE id = ?");
        $update->bind_param("si", $horaActual, $asistencia_id);

        if ($update->execute()) {
            $mensaje = "Salida registrada correctamente.";
        } else {
            $mensaje = "Error al registrar la salida.";
        }
    } else {
        $mensaje = "Ese usuario no tiene entrada abierta hoy.";
    }
}

/* LISTAR EMPLEADOS */
$usuarios = $conn->query("SELECT id, nombre, rol FROM usuarios WHERE estado = 'activo' ORDER BY nombre ASC");

/* HISTORIAL */
$historial = $conn->query("
    SELECT a.id, u.nombre, u.rol, a.fecha, a.hora_entrada, a.hora_salida, a.estado
    FROM asistencias a
    INNER JOIN usuarios u ON a.usuario_id = u.id
    ORDER BY a.id DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Asistencias - TEQUI-LA-LA</title>
    <link rel="stylesheet" href="../css/admin.css">
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div>
                <div class="logo-box">
                    <img src="../assets/logo.png" alt="Logo TEQUI-LA-LA" class="logo">
                    <h2>TEQUI-LA-LA</h2>
                    <p>Panel Administrativo</p>
                </div>

                <div class="user-box">
                    <h3><?php echo htmlspecialchars($_SESSION["nombre"]); ?></h3>
                    <span>Administrador</span>
                </div>
            <nav class="menu">
            <a href="dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">Dashboard</a>
            <a href="empleados.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'empleados.php' ? 'active' : ''; ?>">Empleados</a>
            <a href="productos.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'productos.php' ? 'active' : ''; ?>">Productos</a>
            <a href="asistencias.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'asistencias.php' ? 'active' : ''; ?>">Asistencias</a>
            <a href="ventas.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'ventas.php' ? 'active' : ''; ?>">Ventas</a>
            <a href="reportes.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'reportes.php' ? 'active' : ''; ?>">Reportes</a>
            </nav>
            </div>

            <div class="sidebar-footer">
                <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <h1>Asistencias</h1>
                    <p>Registro de entradas y salidas del personal</p>
                </div>
            </header>

            <?php if (!empty($mensaje)) { ?>
                <div class="alerta"><?php echo htmlspecialchars($mensaje); ?></div>
            <?php } ?>

            <section class="empleados-grid">
                <div class="panel">
                    <h2>Registrar movimiento</h2>

                    <form method="POST" class="form-admin">
                        <select name="usuario_id" required>
                            <option value="">Seleccionar usuario</option>
                            <?php while ($u = $usuarios->fetch_assoc()) { ?>
                                <option value="<?php echo $u["id"]; ?>">
                                    <?php echo htmlspecialchars($u["nombre"] . " (" . $u["rol"] . ")"); ?>
                                </option>
                            <?php } ?>
                        </select>

                        <button type="submit" name="registrar_entrada" class="btn green btn-full">
                            Registrar entrada
                        </button>

                        <button type="submit" name="registrar_salida" class="btn red btn-full">
                            Registrar salida
                        </button>
                    </form>
                </div>

                <div class="panel">
                    <h2>Historial de asistencias</h2>

                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Rol</th>
                                    <th>Fecha</th>
                                    <th>Entrada</th>
                                    <th>Salida</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($fila = $historial->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo $fila["id"]; ?></td>
                                        <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
                                        <td><?php echo htmlspecialchars($fila["rol"]); ?></td>
                                        <td><?php echo $fila["fecha"]; ?></td>
                                        <td><?php echo $fila["hora_entrada"] ?: "-"; ?></td>
                                        <td><?php echo $fila["hora_salida"] ?: "-"; ?></td>
                                        <td><?php echo htmlspecialchars($fila["estado"]); ?></td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>