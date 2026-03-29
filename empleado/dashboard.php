<?php
session_start();
include("../config/conexion.php");

$rolSesion = strtolower(trim($_SESSION["rol"] ?? ""));
if ($rolSesion !== "empleado") {
    header("Location: ../login.php");
    exit();
}

$usuario_id = $_SESSION["id_usuario"] ?? $_SESSION["usuario_id"] ?? $_SESSION["id"] ?? 0;
$nombreUsuario = $_SESSION["nombre"] ?? $_SESSION["usuario"] ?? "Empleado";

if ((int)$usuario_id <= 0) {
    header("Location: ../login.php");
    exit();
}

/* PRODUCTOS ACTIVOS */
$productos = $conn->query("
    SELECT nombre, precio, precio_conv
    FROM productos
    WHERE estado = 'activo'
    ORDER BY nombre ASC
");

/* RANKING GENERAL SIN IMPORTES */
$ranking = $conn->query("
    SELECT 
        u.id,
        u.nombre,
        u.usuario,
        COUNT(v.id) AS total_ventas
    FROM usuarios u
    LEFT JOIN ventas v ON u.id = v.usuario_id
    WHERE u.rol = 'empleado' AND u.estado = 'activo'
    GROUP BY u.id, u.nombre, u.usuario
    ORDER BY total_ventas DESC, u.nombre ASC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Empleado - TEQUI-LA-LA</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .panel-acciones {
            display: grid;
            grid-template-columns: repeat(2, minmax(220px, 1fr));
            gap: 18px;
            margin-bottom: 18px;
        }

        .mini-card {
            background: #0b2344;
            border: 1px solid rgba(255,255,255,0.06);
            border-radius: 16px;
            padding: 18px;
        }

        .mini-card h3 {
            margin: 0 0 10px;
            color: #fff;
        }

        .mini-card p {
            margin: 0;
            color: #b7c6da;
        }

        .mini-card a {
            display: inline-block;
            margin-top: 12px;
            color: #8b5cf6;
            font-weight: bold;
            text-decoration: none;
        }

        .contenido-doble {
            display: grid;
            grid-template-columns: 1.35fr 0.9fr;
            gap: 18px;
            align-items: start;
        }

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
            transition: 0.2s ease;
        }

        .ranking-item:hover {
            background: #273449;
        }

        .ranking-item.mi-usuario {
            border: 2px solid #8b5cf6;
            background: #2a2340;
        }

        .ranking-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .ranking-pos {
            width: 34px;
            height: 34px;
            border-radius: 50%;
            background: #0f172a;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            flex-shrink: 0;
        }

        .ranking-nombre {
            color: #fff;
            font-weight: 700;
            font-size: 15px;
        }

        .ranking-sub {
            color: #94a3b8;
            font-size: 13px;
            margin-top: 4px;
        }

        .ranking-right {
            text-align: right;
            color: #cbd5e1;
            font-size: 14px;
            font-weight: 700;
        }

        .tabla-precios .tabla-responsive {
            max-height: 720px;
            overflow-y: auto;
        }

        @media (max-width: 1100px) {
            .contenido-doble {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 900px) {
            .panel-acciones {
                grid-template-columns: 1fr;
            }

            .ranking-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 12px;
            }

            .ranking-right {
                text-align: left;
            }
        }
    </style>
</head>
<body>
    <div class="layout">
        <aside class="sidebar">
            <div>
                <div class="logo-box">
                    <img src="../assets/logo.png" alt="Logo" class="logo">
                    <h2>TEQUI-LA-LA</h2>
                    <p>Panel de Empleado</p>
                </div>

                <div class="user-box">
                    <h3><?php echo htmlspecialchars($nombreUsuario); ?></h3>
                    <span>Empleado</span>
                </div>

                <nav class="menu">
                    <a href="dashboard.php" class="active">Mi panel</a>
                    <a href="ventas.php">Mis ventas</a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <h1>Mi panel</h1>
                    <p>Consulta los precios de la tienda y revisa el ranking general del equipo</p>
                </div>
            </header>

            <section class="panel-acciones">
                <div class="mini-card">
                    <h3>Registrar ventas</h3>
                    <p>Ingresa tus ventas desde el módulo correspondiente.</p>
                    <a href="ventas.php">Ir al módulo</a>
                </div>

                <div class="mini-card">
                    <h3>Motivación del equipo</h3>
                    <p>Revisa quién lleva más ventas registradas y compite por el primer lugar.</p>
                </div>
            </section>

            <section class="contenido-doble">
                <div class="panel tabla-precios">
                    <h2>Lista de precios</h2>

                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Precio</th>
                                    <th>Precio conversión</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($productos && $productos->num_rows > 0) { ?>
                                    <?php while ($p = $productos->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($p["nombre"]); ?></td>
                                            <td>S/ <?php echo number_format($p["precio"], 2); ?></td>
                                            <td>
                                                <?php echo ((float)$p["precio_conv"] > 0)
                                                    ? "S/ " . number_format($p["precio_conv"], 2)
                                                    : "No aplica"; ?>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="3">No hay productos activos registrados.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="panel">
                    <h2>Ranking general</h2>

                    <div class="ranking-lista">
                        <?php if ($ranking && $ranking->num_rows > 0) { ?>
                            <?php $posicion = 1; ?>
                            <?php while ($fila = $ranking->fetch_assoc()) { ?>
                                <div class="ranking-item <?php echo ((int)$fila["id"] === (int)$usuario_id) ? 'mi-usuario' : ''; ?>">
                                    <div class="ranking-left">
                                        <div class="ranking-pos"><?php echo $posicion; ?></div>
                                        <div>
                                            <div class="ranking-nombre">
                                                <?php echo htmlspecialchars($fila["nombre"]); ?>
                                                <?php if ((int)$fila["id"] === (int)$usuario_id) { ?>
                                                    <span style="color:#c4b5fd;">(Tú)</span>
                                                <?php } ?>
                                            </div>
                                            <div class="ranking-sub">@<?php echo htmlspecialchars($fila["usuario"]); ?></div>
                                        </div>
                                    </div>

                                    <div class="ranking-right">
                                        <?php echo (int)$fila["total_ventas"]; ?> ventas
                                    </div>
                                </div>
                                <?php $posicion++; ?>
                            <?php } ?>
                        <?php } else { ?>
                            <p style="color:#cbd5e1;">Aún no hay ventas registradas para mostrar el ranking.</p>
                        <?php } ?>
                    </div>
                </div>
            </section>
        </main>
    </div>
</body>
</html>