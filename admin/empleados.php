<?php
session_start();
include("../config/conexion.php");

/* =========================
   VALIDAR SESIÓN ADMIN
========================= */
$rolSesion = strtolower(trim($_SESSION["rol"] ?? ""));
if ($rolSesion !== "admin") {
    header("Location: ../login.php");
    exit();
}

$nombreAdmin = $_SESSION["nombre"] ?? $_SESSION["usuario"] ?? "Administrador";
$mensaje = "";
$tipoMensaje = "ok";

/* =========================
   CREAR EMPLEADO / USUARIO
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["crear_usuario"])) {
    $nombre = trim($_POST["nombre"] ?? "");
    $usuario = trim($_POST["usuario"] ?? "");
    $clave = trim($_POST["clave"] ?? "");
    $rol = trim($_POST["rol"] ?? "empleado");
    $estado = trim($_POST["estado"] ?? "activo");

    $rol = strtolower($rol);
    $estado = strtolower($estado);

    if ($nombre === "" || $usuario === "" || $clave === "") {
        $mensaje = "Completa todos los campos obligatorios.";
        $tipoMensaje = "error";
    } else {
        $verificar = $conn->prepare("SELECT id FROM usuarios WHERE usuario = ? LIMIT 1");
        if ($verificar) {
            $verificar->bind_param("s", $usuario);
            $verificar->execute();
            $resVerificar = $verificar->get_result();

            if ($resVerificar && $resVerificar->num_rows > 0) {
                $mensaje = "Ese usuario ya existe.";
                $tipoMensaje = "error";
            } else {
                $claveHash = password_hash($clave, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("
                    INSERT INTO usuarios (nombre, usuario, clave, rol, estado)
                    VALUES (?, ?, ?, ?, ?)
                ");

                if ($stmt) {
                    $stmt->bind_param("sssss", $nombre, $usuario, $claveHash, $rol, $estado);

                    if ($stmt->execute()) {
                        $mensaje = "Usuario creado correctamente.";
                        $tipoMensaje = "ok";
                    } else {
                        $mensaje = "Error al crear el usuario.";
                        $tipoMensaje = "error";
                    }

                    $stmt->close();
                } else {
                    $mensaje = "No se pudo preparar el registro.";
                    $tipoMensaje = "error";
                }
            }

            $verificar->close();
        } else {
            $mensaje = "No se pudo validar el usuario.";
            $tipoMensaje = "error";
        }
    }
}

/* =========================
   CAMBIAR ESTADO
========================= */
if (isset($_GET["toggle"]) && is_numeric($_GET["toggle"])) {
    $idToggle = (int) $_GET["toggle"];

    $stmtEstado = $conn->prepare("SELECT estado FROM usuarios WHERE id = ? LIMIT 1");
    if ($stmtEstado) {
        $stmtEstado->bind_param("i", $idToggle);
        $stmtEstado->execute();
        $resEstado = $stmtEstado->get_result();

        if ($resEstado && $resEstado->num_rows > 0) {
            $filaEstado = $resEstado->fetch_assoc();
            $nuevoEstado = ($filaEstado["estado"] === "activo") ? "inactivo" : "activo";

            $updateEstado = $conn->prepare("UPDATE usuarios SET estado = ? WHERE id = ?");
            if ($updateEstado) {
                $updateEstado->bind_param("si", $nuevoEstado, $idToggle);
                $updateEstado->execute();
                $updateEstado->close();
            }
        }

        $stmtEstado->close();
    }

    header("Location: empleados.php");
    exit();
}

/* =========================
   LISTAR USUARIOS
========================= */
$usuarios = $conn->query("
    SELECT id, nombre, usuario, rol, estado, fecha_creacion
    FROM usuarios
    ORDER BY id DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empleados - TEQUI-LA-LA</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .alerta {
            color: #fff;
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 18px;
            border-left: 4px solid #8b5cf6;
            background: #1e293b;
        }

        .alerta.error {
            border-left-color: #ef4444;
            background: #2a1b1b;
        }

        .grid-empleados {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 18px;
        }

        .badge-rol,
        .badge-estado {
            display: inline-block;
            padding: 6px 10px;
            border-radius: 999px;
            font-size: 12px;
            font-weight: 700;
        }

        .badge-admin {
            background: rgba(139, 92, 246, .18);
            color: #c4b5fd;
        }

        .badge-empleado {
            background: rgba(34, 197, 94, .18);
            color: #86efac;
        }

        .badge-activo {
            background: rgba(34, 197, 94, .18);
            color: #86efac;
        }

        .badge-inactivo {
            background: rgba(239, 68, 68, .18);
            color: #fca5a5;
        }

        .btn-small {
            display: inline-block;
            padding: 8px 12px;
            border-radius: 10px;
            text-decoration: none;
            color: #fff;
            font-size: 13px;
            font-weight: 700;
        }

        .btn-toggle {
            background: #475569;
        }

        .btn-toggle:hover {
            background: #334155;
        }

        @media (max-width: 980px) {
            .grid-empleados {
                grid-template-columns: 1fr;
            }
        }
    </style>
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
                    <h3><?php echo htmlspecialchars($nombreAdmin); ?></h3>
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
                    <h1>Gestión de empleados</h1>
                    <p>Crea usuarios nuevos y administra su acceso al sistema</p>
                </div>
            </header>

            <?php if (!empty($mensaje)) { ?>
                <div class="alerta <?php echo ($tipoMensaje === 'error') ? 'error' : ''; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php } ?>

            <section class="grid-empleados">
                <div class="panel">
                    <h2>Crear usuario</h2>

                    <form method="POST" class="form-admin">
                        <input type="text" name="nombre" placeholder="Nombre completo" required>
                        <input type="text" name="usuario" placeholder="Usuario" required>
                        <input type="password" name="clave" placeholder="Contraseña" required>

                        <select name="rol" required>
                            <option value="empleado">Empleado</option>
                            <option value="admin">Administrador</option>
                        </select>

                        <select name="estado" required>
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>

                        <button type="submit" name="crear_usuario" class="btn purple btn-full">
                            Guardar usuario
                        </button>
                    </form>
                </div>

                <div class="panel">
                    <h2>Usuarios registrados</h2>

                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Nombre</th>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                    <th>Fecha</th>
                                    <th>Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($usuarios && $usuarios->num_rows > 0) { ?>
                                    <?php while ($u = $usuarios->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo (int)$u["id"]; ?></td>
                                            <td><?php echo htmlspecialchars($u["nombre"]); ?></td>
                                            <td><?php echo htmlspecialchars($u["usuario"]); ?></td>
                                            <td>
                                                <span class="badge-rol <?php echo ($u["rol"] === "admin") ? 'badge-admin' : 'badge-empleado'; ?>">
                                                    <?php echo htmlspecialchars($u["rol"]); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge-estado <?php echo ($u["estado"] === "activo") ? 'badge-activo' : 'badge-inactivo'; ?>">
                                                    <?php echo htmlspecialchars($u["estado"]); ?>
                                                </span>
                                            </td>
                                            <td><?php echo htmlspecialchars($u["fecha_creacion"]); ?></td>
                                            <td>
                                                <a class="btn-small btn-toggle" href="empleados.php?toggle=<?php echo (int)$u["id"]; ?>">
                                                    Cambiar estado
                                                </a>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="7">No hay usuarios registrados.</td>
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