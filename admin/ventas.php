<?php
session_start();
include("../config/conexion.php");

$rolSesion = strtolower(trim($_SESSION["rol"] ?? ""));
if ($rolSesion !== "admin") {
    header("Location: ../login.php");
    exit();
}

$nombreAdmin = $_SESSION["nombre"] ?? $_SESSION["usuario"] ?? "Administrador";

/* =========================
   DETECTAR CAMPO DE FECHA EN VENTAS
========================= */
$columnasVentas = [];
$resColumnasVentas = $conn->query("SHOW COLUMNS FROM ventas");
if ($resColumnasVentas) {
    while ($col = $resColumnasVentas->fetch_assoc()) {
        $columnasVentas[] = $col["Field"];
    }
}

$campoFechaVenta = "fecha_venta";
if (in_array("fecha_venta", $columnasVentas)) {
    $campoFechaVenta = "fecha_venta";
} elseif (in_array("fecha", $columnasVentas)) {
    $campoFechaVenta = "fecha";
} elseif (in_array("created_at", $columnasVentas)) {
    $campoFechaVenta = "created_at";
}

/* =========================
   CONSULTAR VENTAS
========================= */
$sqlVentas = "
    SELECT 
        v.id,
        u.nombre AS empleado,
        v.producto,
        v.cantidad,
        v.precio_unitario,
        v.importe_total,
        v.$campoFechaVenta AS fecha_registro
    FROM ventas v
    INNER JOIN usuarios u ON v.usuario_id = u.id
    ORDER BY v.id DESC
";

$ventas = $conn->query($sqlVentas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ventas - TEQUI-LA-LA</title>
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
                    <h1>Ventas</h1>
                    <p>Consulta general de ventas registradas</p>
                </div>
            </header>

            <section class="panel">
                <h2>Listado de ventas</h2>

                <div class="tabla-responsive">
                    <table class="tabla-admin">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Empleado</th>
                                <th>Producto</th>
                                <th>Cantidad</th>
                                <th>Precio unitario</th>
                                <th>Total</th>
                                <th>Fecha</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($ventas && $ventas->num_rows > 0) { ?>
                                <?php while ($v = $ventas->fetch_assoc()) { ?>
                                    <tr>
                                        <td><?php echo (int)$v["id"]; ?></td>
                                        <td><?php echo htmlspecialchars($v["empleado"]); ?></td>
                                        <td><?php echo htmlspecialchars($v["producto"]); ?></td>
                                        <td><?php echo (int)$v["cantidad"]; ?></td>
                                        <td>S/ <?php echo number_format($v["precio_unitario"], 2); ?></td>
                                        <td>S/ <?php echo number_format($v["importe_total"], 2); ?></td>
                                        <td>
                                            <?php echo !empty($v["fecha_registro"]) ? htmlspecialchars($v["fecha_registro"]) : "-"; ?>
                                        </td>
                                    </tr>
                                <?php } ?>
                            <?php } else { ?>
                                <tr>
                                    <td colspan="7">No hay ventas registradas.</td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>
</body>
</html>