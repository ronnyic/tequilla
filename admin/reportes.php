<?php
session_start();
include("../config/conexion.php");

$rolSesion = strtolower(trim($_SESSION["rol"] ?? ""));
if ($rolSesion !== "admin") {
    header("Location: ../login.php");
    exit();
}

$nombreAdmin = $_SESSION["nombre"] ?? $_SESSION["usuario"] ?? "Administrador";

$totalVentas = 0;
$resTotalVentas = $conn->query("SELECT COALESCE(SUM(importe_total),0) AS total FROM ventas");
if ($resTotalVentas && $resTotalVentas->num_rows > 0) {
    $totalVentas = (float)$resTotalVentas->fetch_assoc()["total"];
}

$totalOperaciones = 0;
$resOperaciones = $conn->query("SELECT COUNT(*) AS total FROM ventas");
if ($resOperaciones && $resOperaciones->num_rows > 0) {
    $totalOperaciones = (int)$resOperaciones->fetch_assoc()["total"];
}

$totalEmpleados = 0;
$resEmpleados = $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE rol='empleado' AND estado='activo'");
if ($resEmpleados && $resEmpleados->num_rows > 0) {
    $totalEmpleados = (int)$resEmpleados->fetch_assoc()["total"];
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes - TEQUI-LA-LA</title>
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
                    <h1>Reportes</h1>
                    <p>Resumen general del sistema</p>
                </div>
            </header>

            <section class="cards">
                <div class="card">
                    <h3>Total vendido</h3>
                    <p>S/ <?php echo number_format($totalVentas, 2); ?></p>
                    <span>Acumulado del sistema</span>
                </div>

                <div class="card">
                    <h3>Total de operaciones</h3>
                    <p><?php echo $totalOperaciones; ?></p>
                    <span>Ventas registradas</span>
                </div>

                <div class="card">
                    <h3>Empleados activos</h3>
                    <p><?php echo $totalEmpleados; ?></p>
                    <span>Usuarios habilitados</span>
                </div>
            </section>
        </main>
    </div>
</body>
</html>