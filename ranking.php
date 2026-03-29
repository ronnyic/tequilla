<?php
session_start();
include("config/conexion.php");

if (!isset($_SESSION["rol"])) {
    header("Location: login.php");
    exit();
}

$sqlRanking = "
    SELECT 
        u.id,
        u.nombre,
        u.usuario,
        COALESCE(SUM(v.importe_total), 0) AS total_vendido,
        COUNT(v.id) AS cantidad_ventas
    FROM usuarios u
    LEFT JOIN ventas v ON u.id = v.usuario_id
    WHERE u.estado = 'activo' AND u.rol = 'empleado'
    GROUP BY u.id, u.nombre, u.usuario
    ORDER BY total_vendido DESC, cantidad_ventas DESC, u.nombre ASC
";

$ranking = $conn->query($sqlRanking);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ranking de Ventas - TEQUI-LA-LA</title>
    <link rel="stylesheet" href="css/admin.css">
    <style>
        .ranking-page {
            max-width: 1100px;
            margin: 0 auto;
            padding: 28px;
        }

        .ranking-header {
            margin-bottom: 24px;
        }

        .ranking-header h1 {
            font-size: 38px;
            margin-bottom: 8px;
            color: #ffffff;
        }

        .ranking-header p {
            color: #9db0c9;
            font-size: 16px;
        }

        .ranking-topbar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .ranking-list {
            display: flex;
            flex-direction: column;
            gap: 14px;
        }

        .ranking-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 18px;
            padding: 18px 20px;
            border-radius: 18px;
            background: #202c3b;
            border: 1px solid #31475f;
        }

        .ranking-left {
            display: flex;
            align-items: center;
            gap: 16px;
            min-width: 0;
        }

        .ranking-badge {
            min-width: 58px;
            height: 58px;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #102540;
            color: #ffffff;
            font-weight: 800;
            font-size: 20px;
        }

        .ranking-top1 .ranking-badge {
            background: linear-gradient(135deg, #d4a017, #f4c542);
            color: #08182d;
        }

        .ranking-top2 .ranking-badge {
            background: linear-gradient(135deg, #9aa4b2, #d6dde8);
            color: #08182d;
        }

        .ranking-top3 .ranking-badge {
            background: linear-gradient(135deg, #a86a3d, #d49a6a);
            color: #08182d;
        }

        .ranking-info {
            min-width: 0;
        }

        .ranking-name {
            font-size: 24px;
            font-weight: 800;
            color: #ffffff;
            margin-bottom: 4px;
        }

        .ranking-meta {
            font-size: 14px;
            color: #9db0c9;
        }

        .ranking-right {
            text-align: right;
            min-width: 190px;
        }

        .ranking-total {
            font-size: 30px;
            font-weight: 900;
            color: #1ed760;
            margin-bottom: 4px;
        }

        .ranking-sub {
            font-size: 14px;
            font-weight: 700;
            color: #ffbe2f;
        }

        .empty-ranking {
            color: #9db0c9;
            padding: 20px 0;
        }

        @media (max-width: 760px) {
            .ranking-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .ranking-right {
                text-align: left;
                min-width: auto;
            }

            .ranking-total {
                font-size: 24px;
            }

            .ranking-name {
                font-size: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="ranking-page">
        <div class="ranking-topbar">
            <?php if ($_SESSION["rol"] === "admin") { ?>
                <a href="admin/dashboard.php" class="btn blue" style="text-decoration:none;">Volver al panel admin</a>
            <?php } else { ?>
                <a href="empleado/dashboard.php" class="btn blue" style="text-decoration:none;">Volver a mi panel</a>
            <?php } ?>
        </div>

        <div class="ranking-header">
            <h1>Ranking de ventas</h1>
            <p>Todos los empleados activos ordenados por lo que más venden.</p>
        </div>

        <div class="panel">
            <div class="ranking-list">
                <?php
                $posicion = 1;

                if ($ranking && $ranking->num_rows > 0) {
                    while ($fila = $ranking->fetch_assoc()) {
                        $claseTop = "";
                        $icono = "#" . $posicion;

                        if ($posicion == 1) {
                            $claseTop = "ranking-top1";
                            $icono = "🥇";
                        } elseif ($posicion == 2) {
                            $claseTop = "ranking-top2";
                            $icono = "🥈";
                        } elseif ($posicion == 3) {
                            $claseTop = "ranking-top3";
                            $icono = "🥉";
                        }
                ?>
                    <div class="ranking-item <?php echo $claseTop; ?>">
                        <div class="ranking-left">
                            <div class="ranking-badge"><?php echo $icono; ?></div>

                            <div class="ranking-info">
                                <div class="ranking-name">
                                    <?php echo htmlspecialchars($fila["nombre"]); ?>
                                </div>
                                <div class="ranking-meta">
                                    Usuario: <?php echo htmlspecialchars($fila["usuario"]); ?> ·
                                    Ventas registradas: <?php echo $fila["cantidad_ventas"]; ?>
                                </div>
                            </div>
                        </div>

                        <div class="ranking-right">
                            <div class="ranking-total">
                                S/ <?php echo number_format($fila["total_vendido"], 2); ?>
                            </div>
                            <div class="ranking-sub">
                                Puesto <?php echo $posicion; ?>
                            </div>
                        </div>
                    </div>
                <?php
                        $posicion++;
                    }
                } else {
                ?>
                    <div class="empty-ranking">No hay empleados para mostrar en el ranking.</div>
                <?php } ?>
            </div>
        </div>
    </div>
</body>
</html>