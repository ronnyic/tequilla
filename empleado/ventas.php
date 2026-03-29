<?php
session_start();
include("../config/conexion.php");

/* =========================
   VALIDAR SESIÓN EMPLEADO
========================= */
$rolSesion = $_SESSION["rol"] ?? "";
$rolSesion = strtolower(trim($rolSesion));

if ($rolSesion !== "empleado") {
    header("Location: ../login.php");
    exit();
}

/* =========================
   DETECTAR DATOS DE SESIÓN
========================= */
$usuario_id = 0;

if (isset($_SESSION["id_usuario"]) && is_numeric($_SESSION["id_usuario"])) {
    $usuario_id = (int) $_SESSION["id_usuario"];
} elseif (isset($_SESSION["usuario_id"]) && is_numeric($_SESSION["usuario_id"])) {
    $usuario_id = (int) $_SESSION["usuario_id"];
} elseif (isset($_SESSION["id"]) && is_numeric($_SESSION["id"])) {
    $usuario_id = (int) $_SESSION["id"];
}

$nombreUsuario = "Empleado";
if (!empty($_SESSION["nombre"])) {
    $nombreUsuario = $_SESSION["nombre"];
} elseif (!empty($_SESSION["usuario"])) {
    $nombreUsuario = $_SESSION["usuario"];
}

/* Si no vino el id en sesión, intentamos recuperarlo por nombre de usuario */
if ($usuario_id <= 0 && !empty($_SESSION["usuario"])) {
    $usuarioLogin = $_SESSION["usuario"];
    $stmtUsuario = $conn->prepare("SELECT id, nombre FROM usuarios WHERE usuario = ? LIMIT 1");
    if ($stmtUsuario) {
        $stmtUsuario->bind_param("s", $usuarioLogin);
        $stmtUsuario->execute();
        $resUsuario = $stmtUsuario->get_result();
        if ($resUsuario && $resUsuario->num_rows > 0) {
            $filaUsuario = $resUsuario->fetch_assoc();
            $usuario_id = (int) $filaUsuario["id"];
            if (!empty($filaUsuario["nombre"])) {
                $nombreUsuario = $filaUsuario["nombre"];
            }
        }
        $stmtUsuario->close();
    }
}

if ($usuario_id <= 0) {
    die("Error: no se pudo identificar al empleado en la sesión.");
}

$mensaje = "";
$tipoMensaje = "ok";

/* =========================
   CATEGORÍA SELECCIONADA
========================= */
$categoriaSeleccionada = 1;
if (isset($_GET["categoria"]) && is_numeric($_GET["categoria"])) {
    $categoriaSeleccionada = (int) $_GET["categoria"];
}

/* =========================
   DETECTAR COLUMNAS DE TABLA VENTAS
========================= */
$columnasVentas = [];
$resColumnasVentas = $conn->query("SHOW COLUMNS FROM ventas");
if ($resColumnasVentas) {
    while ($col = $resColumnasVentas->fetch_assoc()) {
        $columnasVentas[] = $col["Field"];
    }
}

$campoFecha = "fecha_venta";
if (in_array("fecha_venta", $columnasVentas)) {
    $campoFecha = "fecha_venta";
} elseif (in_array("fecha", $columnasVentas)) {
    $campoFecha = "fecha";
} elseif (in_array("created_at", $columnasVentas)) {
    $campoFecha = "created_at";
}

/* =========================
   REGISTRAR VENTA
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["registrar_venta"])) {
    $producto_id = isset($_POST["producto_id"]) ? (int) $_POST["producto_id"] : 0;
    $cantidad = isset($_POST["cantidad"]) ? (int) $_POST["cantidad"] : 0;

    if ($producto_id <= 0 || $cantidad < 1) {
        $mensaje = "Debes seleccionar un producto válido y una cantidad mayor a 0.";
        $tipoMensaje = "error";
    } else {
        $consultaProducto = $conn->prepare("
            SELECT id, nombre, precio, precio_conv
            FROM productos
            WHERE id = ? AND estado = 'activo'
            LIMIT 1
        ");

        if ($consultaProducto) {
            $consultaProducto->bind_param("i", $producto_id);
            $consultaProducto->execute();
            $resProducto = $consultaProducto->get_result();

            if ($resProducto && $resProducto->num_rows > 0) {
                $producto = $resProducto->fetch_assoc();
                $nombreProducto = $producto["nombre"];
                $precio_unitario = (float) $producto["precio"];
                $importe_total = $precio_unitario * $cantidad;

                if (in_array("fecha_venta", $columnasVentas)) {
                    $sql = $conn->prepare("
                        INSERT INTO ventas (
                            usuario_id,
                            producto_id,
                            producto,
                            cantidad,
                            precio_unitario,
                            importe_total,
                            importe,
                            fecha_venta
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                } elseif (in_array("fecha", $columnasVentas)) {
                    $sql = $conn->prepare("
                        INSERT INTO ventas (
                            usuario_id,
                            producto_id,
                            producto,
                            cantidad,
                            precio_unitario,
                            importe_total,
                            importe,
                            fecha
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
                    ");
                } else {
                    $sql = $conn->prepare("
                        INSERT INTO ventas (
                            usuario_id,
                            producto_id,
                            producto,
                            cantidad,
                            precio_unitario,
                            importe_total,
                            importe
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?)
                    ");
                }

                if ($sql) {
                    $sql->bind_param(
                        "iisiddd",
                        $usuario_id,
                        $producto_id,
                        $nombreProducto,
                        $cantidad,
                        $precio_unitario,
                        $importe_total,
                        $importe_total
                    );

                    if ($sql->execute()) {
                        $mensaje = "Venta registrada correctamente.";
                        $tipoMensaje = "ok";
                    } else {
                        $mensaje = "Error al registrar la venta.";
                        $tipoMensaje = "error";
                    }
                    $sql->close();
                } else {
                    $mensaje = "No se pudo preparar el registro de venta.";
                    $tipoMensaje = "error";
                }
            } else {
                $mensaje = "El producto no está disponible.";
                $tipoMensaje = "error";
            }

            $consultaProducto->close();
        } else {
            $mensaje = "Error al consultar el producto.";
            $tipoMensaje = "error";
        }
    }
}

/* =========================
   CATEGORÍAS
========================= */
$categorias = $conn->query("SELECT id, nombre FROM categorias ORDER BY id ASC");

/* Si la categoría elegida no tiene productos, igual la dejamos;
   si quieres, aquí se podría forzar otra, pero mejor no tocar. */

/* =========================
   PRODUCTOS POR CATEGORÍA
========================= */
$stmtProductos = $conn->prepare("
    SELECT p.id, p.nombre, p.precio, p.precio_conv
    FROM productos p
    WHERE p.estado = 'activo' AND p.categoria_id = ?
    ORDER BY p.nombre ASC
");
$productos = false;
if ($stmtProductos) {
    $stmtProductos->bind_param("i", $categoriaSeleccionada);
    $stmtProductos->execute();
    $productos = $stmtProductos->get_result();
}

/* =========================
   NOMBRE CATEGORÍA ACTUAL
========================= */
$nombreCategoriaActual = "Productos";
$stmtCategoria = $conn->prepare("SELECT nombre FROM categorias WHERE id = ? LIMIT 1");
if ($stmtCategoria) {
    $stmtCategoria->bind_param("i", $categoriaSeleccionada);
    $stmtCategoria->execute();
    $resCategoria = $stmtCategoria->get_result();
    if ($resCategoria && $resCategoria->num_rows > 0) {
        $nombreCategoriaActual = $resCategoria->fetch_assoc()["nombre"];
    }
    $stmtCategoria->close();
}

/* =========================
   HISTORIAL PERSONAL
========================= */
$historial = $conn->prepare("
    SELECT producto, cantidad, precio_unitario, importe_total, $campoFecha AS fecha_registro
    FROM ventas
    WHERE usuario_id = ?
    ORDER BY id DESC
    LIMIT 10
");
$resHistorial = false;
if ($historial) {
    $historial->bind_param("i", $usuario_id);
    $historial->execute();
    $resHistorial = $historial->get_result();
}

/* =========================
   TOTAL VENDIDO
========================= */
$montoVendido = 0;
$totalVentas = $conn->prepare("
    SELECT COALESCE(SUM(importe_total), 0) AS total
    FROM ventas
    WHERE usuario_id = ?
");
if ($totalVentas) {
    $totalVentas->bind_param("i", $usuario_id);
    $totalVentas->execute();
    $resTotal = $totalVentas->get_result();
    if ($resTotal && $resTotal->num_rows > 0) {
        $filaTotal = $resTotal->fetch_assoc();
        $montoVendido = (float) $filaTotal["total"];
    }
    $totalVentas->close();
}

/* =========================
   TOTAL DE VENTAS
========================= */
$cantidadVentas = 0;
$totalRegistros = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM ventas
    WHERE usuario_id = ?
");
if ($totalRegistros) {
    $totalRegistros->bind_param("i", $usuario_id);
    $totalRegistros->execute();
    $resRegistros = $totalRegistros->get_result();
    if ($resRegistros && $resRegistros->num_rows > 0) {
        $filaReg = $resRegistros->fetch_assoc();
        $cantidadVentas = (int) $filaReg["total"];
    }
    $totalRegistros->close();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mis ventas - TEQUI-LA-LA</title>
    <link rel="stylesheet" href="../css/admin.css">
    <style>
        .categoria-link {
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 46px;
            width: 100%;
            text-decoration: none;
            color: #dbe7f4;
            background: #243142;
            border: 1px solid #3a4d66;
            border-radius: 14px;
            font-weight: 600;
            transition: 0.2s ease;
            text-align: center;
            padding: 10px;
            cursor: pointer;
        }

        .categoria-link:hover {
            background: #2d4058;
        }

        .categoria-link.active {
            border: 2px solid #d9dde4;
            background: #303f52;
            color: #ffffff;
        }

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

        .ventas-layout {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 18px;
        }

        .ventas-sidebar-panel,
        .ventas-productos-panel {
            min-height: 100%;
        }

        .ventas-categorias-box {
            margin-top: 18px;
        }

        .ventas-categorias-box h3 {
            margin-bottom: 12px;
        }

        .categorias-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 10px;
        }

        .productos-lista {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 14px;
        }

        .producto-item {
            width: 100%;
            border: 1px solid #334155;
            border-radius: 16px;
            background: #1e293b;
            padding: 16px;
            color: #fff;
            cursor: pointer;
            text-align: left;
            transition: 0.2s ease;
        }

        .producto-item:hover {
            background: #273449;
            transform: translateY(-2px);
        }

        .producto-nombre {
            font-weight: 700;
            font-size: 16px;
            margin-bottom: 10px;
        }

        .producto-precios {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }

        .precio-main {
            color: #22c55e;
            font-weight: 700;
            font-size: 18px;
        }

        .precio-conv {
            color: #cbd5e1;
            font-size: 14px;
        }

        .placeholder {
            background: #1e293b;
            border: 1px dashed #475569;
            padding: 20px;
            border-radius: 14px;
            text-align: center;
            color: #cbd5e1;
        }

        .btn-full {
            width: 100%;
        }

        @media (max-width: 1000px) {
            .ventas-layout {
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
                    <p>Panel de Empleado</p>
                </div>

                <div class="user-box">
                    <h3><?php echo htmlspecialchars($nombreUsuario); ?></h3>
                    <span>Empleado</span>
                </div>

                <nav class="menu">
                    <a href="dashboard.php">Mi panel</a>
                    <a href="ventas.php" class="active">Mis ventas</a>
                </nav>
            </div>

            <div class="sidebar-footer">
                <a href="../logout.php" class="btn-logout">Cerrar sesión</a>
            </div>
        </aside>

        <main class="main-content">
            <header class="topbar">
                <div>
                    <h1>Mis ventas</h1>
                    <p>Registra ventas y revisa precios por categoría</p>
                </div>
            </header>

            <?php if (!empty($mensaje)) { ?>
                <div class="alerta <?php echo ($tipoMensaje === 'error') ? 'error' : ''; ?>">
                    <?php echo htmlspecialchars($mensaje); ?>
                </div>
            <?php } ?>

            <section class="cards">
                <div class="card">
                    <h3>Total vendido</h3>
                    <p>S/ <?php echo number_format($montoVendido, 2); ?></p>
                    <span>Acumulado personal</span>
                </div>

                <div class="card">
                    <h3>Ventas registradas</h3>
                    <p><?php echo $cantidadVentas; ?></p>
                    <span>Total de operaciones</span>
                </div>

                <div class="card">
                    <h3>Categoría actual</h3>
                    <p style="font-size: 26px;"><?php echo htmlspecialchars($nombreCategoriaActual); ?></p>
                    <span>Vista activa</span>
                </div>
            </section>

            <section class="ventas-layout">
                <div class="panel ventas-sidebar-panel">
                    <h2>Registrar venta</h2>

                    <form method="POST" class="form-admin" id="formVenta">
                        <input type="hidden" name="producto_id" id="producto_id">

                        <input type="text" id="producto_nombre" placeholder="Producto" readonly>
                        <input type="text" id="producto_precio" placeholder="Precio" readonly>
                        <input type="text" id="producto_conv" placeholder="Conversión" readonly>

                        <input type="number" name="cantidad" min="1" value="1" required>

                        <button type="submit" name="registrar_venta" class="btn purple btn-full">
                            Registrar venta
                        </button>
                    </form>

                    <div class="ventas-categorias-box">
                        <h3>Categorías</h3>
                        <div class="categorias-grid">
                            <?php if ($categorias && $categorias->num_rows > 0) { ?>
                                <?php while ($cat = $categorias->fetch_assoc()) { ?>
                                    <a
                                        href="ventas.php?categoria=<?php echo (int)$cat['id']; ?>"
                                        class="categoria-link <?php echo ($categoriaSeleccionada == $cat['id']) ? 'active' : ''; ?>"
                                    >
                                        <?php echo htmlspecialchars($cat['nombre']); ?>
                                    </a>
                                <?php } ?>
                            <?php } else { ?>
                                <div class="placeholder">No hay categorías registradas.</div>
                            <?php } ?>
                        </div>
                    </div>
                </div>

                <div class="panel ventas-productos-panel">
                    <h2><?php echo htmlspecialchars($nombreCategoriaActual); ?></h2>

                    <div class="productos-lista">
                        <?php if ($productos && $productos->num_rows > 0) { ?>
                            <?php while ($producto = $productos->fetch_assoc()) { ?>
                                <button
                                    type="button"
                                    class="producto-item"
                                    onclick="seleccionarProducto(
                                        '<?php echo (int)$producto['id']; ?>',
                                        '<?php echo htmlspecialchars(addslashes($producto['nombre'])); ?>',
                                        '<?php echo number_format($producto['precio'], 2, '.', ''); ?>',
                                        '<?php echo number_format((float)$producto['precio_conv'], 2, '.', ''); ?>'
                                    )"
                                >
                                    <div class="producto-nombre">
                                        <?php echo htmlspecialchars($producto["nombre"]); ?>
                                    </div>

                                    <div class="producto-precios">
                                        <span class="precio-main">S/ <?php echo number_format($producto["precio"], 2); ?></span>
                                        <span class="precio-conv">
                                            <?php echo ((float)$producto["precio_conv"] > 0)
                                                ? "Conv: S/ " . number_format($producto["precio_conv"], 2)
                                                : "Conv: No aplica"; ?>
                                        </span>
                                    </div>
                                </button>
                            <?php } ?>
                        <?php } else { ?>
                            <div class="placeholder">
                                No hay productos activos en esta categoría.
                            </div>
                        <?php } ?>
                    </div>
                </div>
            </section>

            <section style="margin-top:18px;">
                <div class="panel">
                    <h2>Mis últimas ventas</h2>

                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>Producto</th>
                                    <th>Cantidad</th>
                                    <th>Precio unitario</th>
                                    <th>Total</th>
                                    <th>Fecha</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($resHistorial && $resHistorial->num_rows > 0) { ?>
                                    <?php while ($fila = $resHistorial->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($fila["producto"]); ?></td>
                                            <td><?php echo (int)$fila["cantidad"]; ?></td>
                                            <td>S/ <?php echo number_format($fila["precio_unitario"], 2); ?></td>
                                            <td>S/ <?php echo number_format($fila["importe_total"], 2); ?></td>
                                            <td><?php echo htmlspecialchars($fila["fecha_registro"]); ?></td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="5">Aún no tienes ventas registradas.</td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </main>
    </div>

    <script>
        function seleccionarProducto(id, nombre, precio, conv) {
            document.getElementById("producto_id").value = id;
            document.getElementById("producto_nombre").value = nombre;
            document.getElementById("producto_precio").value = "S/ " + precio;
            document.getElementById("producto_conv").value = parseFloat(conv) > 0
                ? "Conv: S/ " + conv
                : "Conv: No aplica";
        }
    </script>
</body>
</html>