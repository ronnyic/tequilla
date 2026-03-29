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

/* =========================
   DETECTAR CAMPOS DE FECHA EN VENTAS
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
   FECHAS DE LA SEMANA
========================= */
$hoy = date("Y-m-d");
$inicioSemana = date("Y-m-d 00:00:00", strtotime("monday this week"));
$finSemana = date("Y-m-d 23:59:59", strtotime("sunday this week"));

/* =========================
   USUARIOS ACTIVOS
========================= */
$totalUsuariosActivos = 0;
$resUsuariosActivos = $conn->query("SELECT COUNT(*) AS total FROM usuarios WHERE estado = 'activo'");
if ($resUsuariosActivos && $resUsuariosActivos->num_rows > 0) {
    $totalUsuariosActivos = (int)$resUsuariosActivos->fetch_assoc()["total"];
}

/* =========================
   ASISTENCIAS DE HOY
========================= */
$totalAsistenciasHoy = 0;
$resAsistenciasHoy = $conn->query("SELECT COUNT(*) AS total FROM asistencias WHERE fecha = CURDATE()");
if ($resAsistenciasHoy && $resAsistenciasHoy->num_rows > 0) {
    $totalAsistenciasHoy = (int)$resAsistenciasHoy->fetch_assoc()["total"];
}

/* =========================
   ENTRADAS ABIERTAS
========================= */
$totalEntradasAbiertas = 0;
$resEntradasAbiertas = $conn->query("SELECT COUNT(*) AS total FROM asistencias WHERE estado = 'abierta'");
if ($resEntradasAbiertas && $resEntradasAbiertas->num_rows > 0) {
    $totalEntradasAbiertas = (int)$resEntradasAbiertas->fetch_assoc()["total"];
}

/* =========================
   TOTAL HISTÓRICO DE ASISTENCIAS
========================= */
$totalAsistenciasHistoricas = 0;
$resAsistenciasHist = $conn->query("SELECT COUNT(*) AS total FROM asistencias");
if ($resAsistenciasHist && $resAsistenciasHist->num_rows > 0) {
    $totalAsistenciasHistoricas = (int)$resAsistenciasHist->fetch_assoc()["total"];
}

/* =========================
   TOTAL VENDIDO ESTA SEMANA
========================= */
$totalSemana = 0;
$cantidadVentasSemana = 0;

$sqlSemana = "
    SELECT 
        COALESCE(SUM(importe_total), 0) AS total_semana,
        COUNT(*) AS ventas_semana
    FROM ventas
    WHERE $campoFechaVenta BETWEEN ? AND ?
";
$stmtSemana = $conn->prepare($sqlSemana);
if ($stmtSemana) {
    $stmtSemana->bind_param("ss", $inicioSemana, $finSemana);
    $stmtSemana->execute();
    $resSemana = $stmtSemana->get_result();
    if ($resSemana && $resSemana->num_rows > 0) {
        $filaSemana = $resSemana->fetch_assoc();
        $totalSemana = (float)$filaSemana["total_semana"];
        $cantidadVentasSemana = (int)$filaSemana["ventas_semana"];
    }
    $stmtSemana->close();
}

/* =========================
   TOP VENDEDOR SEMANAL
========================= */
$topVendedorSemana = "Sin ventas";
$topVendedorMonto = 0;

$sqlTopSemana = "
    SELECT 
        u.nombre,
        COALESCE(SUM(v.importe_total), 0) AS total_vendido
    FROM usuarios u
    INNER JOIN ventas v ON u.id = v.usuario_id
    WHERE u.rol = 'empleado'
      AND u.estado = 'activo'
      AND v.$campoFechaVenta BETWEEN ? AND ?
    GROUP BY u.id, u.nombre
    ORDER BY total_vendido DESC, u.nombre ASC
    LIMIT 1
";
$stmtTopSemana = $conn->prepare($sqlTopSemana);
if ($stmtTopSemana) {
    $stmtTopSemana->bind_param("ss", $inicioSemana, $finSemana);
    $stmtTopSemana->execute();
    $resTopSemana = $stmtTopSemana->get_result();
    if ($resTopSemana && $resTopSemana->num_rows > 0) {
        $filaTop = $resTopSemana->fetch_assoc();
        $topVendedorSemana = $filaTop["nombre"];
        $topVendedorMonto = (float)$filaTop["total_vendido"];
    }
    $stmtTopSemana->close();
}

/* =========================
   RANKING COMPLETO
========================= */
$ranking = $conn->query("
    SELECT 
        u.id,
        u.nombre,
        u.usuario,
        COUNT(v.id) AS total_ventas,
        COALESCE(SUM(v.importe_total), 0) AS total_vendido,
        MAX(v.$campoFechaVenta) AS ultima_venta
    FROM usuarios u
    LEFT JOIN ventas v ON u.id = v.usuario_id
    WHERE u.rol = 'empleado' AND u.estado = 'activo'
    GROUP BY u.id, u.nombre, u.usuario
    ORDER BY total_vendido DESC, total_ventas DESC, u.nombre ASC
");

/* =========================
   TOP 5 PARA TARJETA LATERAL
========================= */
$rankingTop = $conn->query("
    SELECT 
        u.nombre,
        COALESCE(SUM(v.importe_total), 0) AS total_vendido
    FROM usuarios u
    LEFT JOIN ventas v ON u.id = v.usuario_id
    WHERE u.rol = 'empleado' AND u.estado = 'activo'
    GROUP BY u.id, u.nombre
    ORDER BY total_vendido DESC, COUNT(v.id) DESC, u.nombre ASC
    LIMIT 5
");

/* =========================
   ÚLTIMOS USUARIOS
========================= */
$ultimosUsuarios = $conn->query("
    SELECT nombre, usuario, rol, estado
    FROM usuarios
    ORDER BY id DESC
    LIMIT 5
");

/* =========================
   ACTIVIDAD RECIENTE (ASISTENCIAS)
========================= */
$actividadReciente = $conn->query("
    SELECT 
        u.nombre,
        u.rol,
        a.fecha,
        a.hora_entrada,
        a.hora_salida,
        a.estado
    FROM asistencias a
    INNER JOIN usuarios u ON a.usuario_id = u.id
    ORDER BY a.id DESC
    LIMIT 8
");

/* =========================
   VENTAS POR DÍA DE LA SEMANA
========================= */
$ventasPorDia = $conn->prepare("
    SELECT 
        DATE($campoFechaVenta) AS dia,
        COALESCE(SUM(importe_total), 0) AS total_dia,
        COUNT(*) AS cantidad_dia
    FROM ventas
    WHERE $campoFechaVenta BETWEEN ? AND ?
    GROUP BY DATE($campoFechaVenta)
    ORDER BY DATE($campoFechaVenta) ASC
");
$resVentasPorDia = false;
if ($ventasPorDia) {
    $ventasPorDia->bind_param("ss", $inicioSemana, $finSemana);
    $ventasPorDia->execute();
    $resVentasPorDia = $ventasPorDia->get_result();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - TEQUI-LA-LA</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 18px;
        }

        .stats-grid-2 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 18px;
            margin-bottom: 18px;
        }

        .card-stat {
            background: #0b2344;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 16px;
            padding: 20px;
        }

        .card-stat h3 {
            margin: 0 0 10px;
            color: #dbe7f4;
            font-size: 16px;
        }

        .card-stat .valor {
            color: #fff;
            font-size: 42px;
            font-weight: 800;
            line-height: 1;
            margin-bottom: 8px;
        }

        .card-stat .sub {
            color: #8fb0d8;
            font-size: 14px;
        }

        .card-stat .valor-money {
            color: #22c55e;
            font-size: 34px;
            font-weight: 800;
            margin-bottom: 8px;
        }

        .layout-dashboard {
            display: grid;
            grid-template-columns: 1.4fr 0.9fr;
            gap: 18px;
            margin-bottom: 18px;
        }

        .panel h2 {
            margin-top: 0;
        }

        .acciones-rapidas {
            display: flex;
            gap: 12px;
            flex-wrap: wrap;
            margin-top: 14px;
        }

        .btn-quick {
            display: inline-block;
            padding: 11px 16px;
            border-radius: 10px;
            text-decoration: none;
            color: #fff;
            font-weight: 700;
            font-size: 14px;
        }

        .btn-blue { background: #3b82f6; }
        .btn-green { background: #22c55e; }
        .btn-purple { background: #8b5cf6; }

        .ranking-lista {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .ranking-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #1e293b;
            border: 1px solid #334155;
            border-radius: 14px;
            padding: 14px 16px;
        }

        .ranking-item strong {
            color: #fff;
        }

        .ranking-item span {
            color: #22c55e;
            font-weight: 800;
            font-size: 28px;
        }

        .mini-sub {
            color: #aabed8;
            font-size: 13px;
            margin-top: 4px;
        }

        .actividad-lista {
            margin: 0;
            padding-left: 18px;
            color: #dbe7f4;
        }

        .actividad-lista li {
            margin-bottom: 10px;
            line-height: 1.5;
        }

        .ranking-completo-box {
            margin-top: 18px;
        }

        .semana-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 18px;
            margin-bottom: 18px;
        }

        @media (max-width: 1200px) {
            .layout-dashboard,
            .semana-grid,
            .stats-grid,
            .stats-grid-2 {
                grid-template-columns: 1fr;
            }
        }

        .actividad-cards {
    display: flex;
    flex-direction: column;
    gap: 12px;
}

.actividad-card {
    display: flex;
    gap: 14px;
    align-items: center;
    background: #0f2747;
    border: 1px solid rgba(255,255,255,0.06);
    border-radius: 14px;
    padding: 14px 16px;
    transition: 0.2s;
}

.actividad-card:hover {
    transform: translateY(-2px);
    background: #14325a;
}

.actividad-icon {
    width: 42px;
    height: 42px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    color: #fff;
}

.actividad-info {
    flex: 1;
}

.actividad-header {
    display: flex;
    justify-content: space-between;
    color: #fff;
    font-size: 15px;
    margin-bottom: 4px;
}

.actividad-header .rol {
    font-size: 12px;
    color: #8fb0d8;
}

.actividad-detalle {
    font-size: 13px;
    color: #aabed8;
}

.actividad-estado {
    font-size: 12px;
    font-weight: 700;
    margin-top: 4px;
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
    <nav class="menu">
    <a href="dashboard.php">Dashboard</a>
    <a href="empleados.php">Empleados</a>
    <a href="productos.php">Productos</a>
    <a href="asistencias.php">Asistencias</a>
    <a href="ventas.php">Ventas</a>
    <a href="reportes.php">Reportes</a>
</nav>

<div class="sidebar-logout">
    <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
</div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <h1>Dashboard</h1>
                    <p>Bienvenido, <?php echo htmlspecialchars($nombreAdmin); ?></p>
                </div>
            </header>

            <section class="stats-grid">
                <div class="card-stat">
                    <h3>Usuarios activos</h3>
                    <div class="valor"><?php echo $totalUsuariosActivos; ?></div>
                    <div class="sub">Usuarios habilitados en el sistema</div>
                </div>

                <div class="card-stat">
                    <h3>Asistencias de hoy</h3>
                    <div class="valor"><?php echo $totalAsistenciasHoy; ?></div>
                    <div class="sub">Registros del día <?php echo $hoy; ?></div>
                </div>

                <div class="card-stat">
                    <h3>Entradas abiertas</h3>
                    <div class="valor"><?php echo $totalEntradasAbiertas; ?></div>
                    <div class="sub">Usuarios que aún no marcaron salida</div>
                </div>
            </section>

            <section class="stats-grid-2">
                <div class="card-stat">
                    <h3>Total vendido esta semana</h3>
                    <div class="valor-money">S/ <?php echo number_format($totalSemana, 2); ?></div>
                    <div class="sub">Desde lunes hasta domingo</div>
                </div>

                <div class="card-stat">
                    <h3>Ventas de la semana</h3>
                    <div class="valor"><?php echo $cantidadVentasSemana; ?></div>
                    <div class="sub">Operaciones registradas esta semana</div>
                </div>

                <div class="card-stat">
                    <h3>Top vendedor semanal</h3>
                    <div class="valor" style="font-size:28px;"><?php echo htmlspecialchars($topVendedorSemana); ?></div>
                    <div class="sub">Total acumulado: S/ <?php echo number_format($topVendedorMonto, 2); ?></div>
                </div>
            </section>

            <section class="layout-dashboard">
                <div class="panel">
                    <h2>Acciones rápidas</h2>

                    <div class="acciones-rapidas">
                        <a href="empleados.php" class="btn-quick btn-blue">Gestionar empleados</a>
                        <a href="asistencias.php" class="btn-quick btn-green">Ver asistencias</a>
                        <a href="productos.php" class="btn-quick btn-purple">Ver productos</a>
                    </div>

                    <p style="margin-top:18px;color:#9db3cf;">
                        Total histórico de asistencias registradas:
                        <strong><?php echo $totalAsistenciasHistoricas; ?></strong>
                    </p>
                </div>

                <div class="panel">
                    <h2>Ranking de ventas</h2>

                    <div class="ranking-lista">
                        <?php if ($rankingTop && $rankingTop->num_rows > 0) { ?>
                            <?php while ($r = $rankingTop->fetch_assoc()) { ?>
                                <div class="ranking-item">
                                    <div>
                                        <strong><?php echo htmlspecialchars($r["nombre"]); ?></strong>
                                    </div>
                                    <div style="text-align:right;">
                                        <span style="font-size:18px;">S/ <?php echo number_format($r["total_vendido"], 2); ?></span>
                                    </div>
                                </div>
                            <?php } ?>
                        <?php } else { ?>
                            <p style="color:#b8cbe4;">Aún no hay ventas registradas.</p>
                        <?php } ?>
                    </div>
                </div>
            </section>

            <section class="semana-grid">
                <div class="panel">
                    <h2>Ventas semanales por día</h2>
                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>Día</th>
                                    <th>N° ventas</th>
                                    <th>Total vendido</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($resVentasPorDia && $resVentasPorDia->num_rows > 0) { ?>
                                    <?php while ($dia = $resVentasPorDia->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($dia["dia"]); ?></td>
                                            <td><?php echo (int)$dia["cantidad_dia"]; ?></td>
                                            <td>S/ <?php echo number_format($dia["total_dia"], 2); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="3">No hay ventas registradas esta semana.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <h2>Actividad reciente</h2>

                  <div class="actividad-cards">
    <?php if ($actividadReciente && $actividadReciente->num_rows > 0) { ?>
        <?php while ($a = $actividadReciente->fetch_assoc()) { 
            $estado = $a["estado"];
            $color = $estado === "abierta" ? "#f59e0b" : "#22c55e";
            $icono = $estado === "abierta" ? "🟡" : "🟢";
        ?>
            <div class="actividad-card">
                <div class="actividad-icon" style="background: <?php echo $color; ?>">
                    <?php echo $icono; ?>
                </div>

                <div class="actividad-info">
                    <div class="actividad-header">
                        <strong><?php echo htmlspecialchars($a["nombre"]); ?></strong>
                        <span class="rol"><?php echo htmlspecialchars($a["rol"]); ?></span>
                    </div>

                    <div class="actividad-detalle">
                        📅 <?php echo htmlspecialchars($a["fecha"]); ?> |
                        ⏰ <?php echo htmlspecialchars($a["hora_entrada"]); ?> |
                        🚪 <?php echo !empty($a["hora_salida"]) ? htmlspecialchars($a["hora_salida"]) : "-"; ?>
                    </div>

                    <div class="actividad-estado" style="color: <?php echo $color; ?>">
                        ● <?php echo strtoupper($estado); ?>
                    </div>
                </div>
            </div>
        <?php } ?>
    <?php } else { ?>
        <p style="color:#cbd5e1;">No hay actividad reciente.</p>
    <?php } ?>
</div> 
                </div>
            </section>

            <section class="layout-dashboard">
                <div class="panel">
                    <h2>Últimos usuarios</h2>
                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Usuario</th>
                                    <th>Rol</th>
                                    <th>Estado</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($ultimosUsuarios && $ultimosUsuarios->num_rows > 0) { ?>
                                    <?php while ($u = $ultimosUsuarios->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($u["nombre"]); ?></td>
                                            <td><?php echo htmlspecialchars($u["usuario"]); ?></td>
                                            <td><?php echo htmlspecialchars($u["rol"]); ?></td>
                                            <td><?php echo htmlspecialchars($u["estado"]); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="4">No hay usuarios registrados.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel ranking-completo-box">
                    <h2>Ranking completo de empleados</h2>

                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Empleado</th>
                                    <th>Usuario</th>
                                    <th>Ventas</th>
                                    <th>Total vendido</th>
                                    <th>Última venta</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($ranking && $ranking->num_rows > 0) { ?>
                                    <?php $pos = 1; ?>
                                    <?php while ($fila = $ranking->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo $pos; ?></td>
                                            <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
                                            <td><?php echo htmlspecialchars($fila["usuario"]); ?></td>
                                            <td><?php echo (int)$fila["total_ventas"]; ?></td>
                                            <td>S/ <?php echo number_format($fila["total_vendido"], 2); ?></td>
                                            <td>
                                                <?php echo !empty($fila["ultima_venta"]) ? htmlspecialchars($fila["ultima_venta"]) : "Sin ventas"; ?>
                                            </td>
                                        </tr>
                                        <?php $pos++; ?>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="6">No hay empleados para mostrar.</td>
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