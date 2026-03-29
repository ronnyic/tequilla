<?php
session_start();
include("../config/conexion.php");

if (!isset($_SESSION["rol"]) || $_SESSION["rol"] != "admin") {
    header("Location: ../login.php");
    exit();
}

$mensaje = "";

/* REGISTRAR PRODUCTO */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["registrar_producto"])) {
    $nombre = trim($_POST["nombre"]);
    $precio = floatval($_POST["precio"]);
    $precio_conv = floatval($_POST["precio_conv"]);
    $categoria_id = intval($_POST["categoria_id"]);
    $estado = trim($_POST["estado"]);

    $sql = $conn->prepare("
        INSERT INTO productos (nombre, precio, precio_conv, categoria_id, estado)
        VALUES (?, ?, ?, ?, ?)
    ");
    $sql->bind_param("sddis", $nombre, $precio, $precio_conv, $categoria_id, $estado);

    if ($sql->execute()) {
        $mensaje = "Producto registrado correctamente.";
    } else {
        $mensaje = "Error al registrar el producto.";
    }
}

/* ACTUALIZAR PRODUCTO */
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST["actualizar_producto"])) {
    $id = intval($_POST["producto_id"]);
    $precio = floatval($_POST["nuevo_precio"]);
    $precio_conv = floatval($_POST["nuevo_precio_conv"]);
    $categoria_id = intval($_POST["nueva_categoria_id"]);
    $estado = trim($_POST["nuevo_estado"]);

    $sql = $conn->prepare("
        UPDATE productos
        SET precio = ?, precio_conv = ?, categoria_id = ?, estado = ?
        WHERE id = ?
    ");
    $sql->bind_param("ddisi", $precio, $precio_conv, $categoria_id, $estado, $id);

    if ($sql->execute()) {
        $mensaje = "Producto actualizado correctamente.";
    } else {
        $mensaje = "Error al actualizar el producto.";
    }
}

/* CATEGORÍAS */
$categorias = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");

/* PRODUCTOS */
$productos = $conn->query("
    SELECT p.id, p.nombre, p.precio, p.precio_conv, p.estado, p.categoria_id, c.nombre AS categoria_nombre
    FROM productos p
    LEFT JOIN categorias c ON p.categoria_id = c.id
    ORDER BY p.id DESC
");
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Productos - TEQUI-LA-LA</title>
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
                    <h1>Productos y precios</h1>
                    <p>Administra productos, categorías y precios</p>
                </div>
            </header>

            <?php if (!empty($mensaje)) { ?>
                <div class="alerta"><?php echo htmlspecialchars($mensaje); ?></div>
            <?php } ?>

            <section class="empleados-grid">
                <div class="panel">
                    <h2>Registrar producto</h2>

                    <form method="POST" class="form-admin">
                        <input type="text" name="nombre" placeholder="Nombre del producto" required>
                        <input type="number" step="0.01" name="precio" placeholder="Precio normal" required>
                        <input type="number" step="0.01" name="precio_conv" placeholder="Precio conv" value="0">

                        <select name="categoria_id" required>
                            <option value="">Seleccionar categoría</option>
                            <?php
                            if ($categorias && $categorias->num_rows > 0) {
                                $categorias->data_seek(0);
                                while ($cat = $categorias->fetch_assoc()) {
                            ?>
                                <option value="<?php echo $cat["id"]; ?>">
                                    <?php echo htmlspecialchars($cat["nombre"]); ?>
                                </option>
                            <?php
                                }
                            }
                            ?>
                        </select>

                        <select name="estado" required>
                            <option value="activo">Activo</option>
                            <option value="inactivo">Inactivo</option>
                        </select>

                        <button type="submit" name="registrar_producto" class="btn blue btn-full">
                            Guardar producto
                        </button>
                    </form>
                </div>

                <div class="panel">
                    <h2>Lista de productos</h2>

                    <div class="tabla-responsive">
                        <table class="tabla-admin">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Producto</th>
                                    <th>Categoría</th>
                                    <th>Precio</th>
                                    <th>Conv</th>
                                    <th>Estado</th>
                                    <th>Actualizar</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($productos && $productos->num_rows > 0) { ?>
                                    <?php while ($fila = $productos->fetch_assoc()) { ?>
                                        <tr>
                                            <td><?php echo $fila["id"]; ?></td>
                                            <td><?php echo htmlspecialchars($fila["nombre"]); ?></td>
                                            <td><?php echo htmlspecialchars($fila["categoria_nombre"] ?: "Sin categoría"); ?></td>
                                            <td>S/ <?php echo number_format($fila["precio"], 2); ?></td>
                                            <td>
                                                <?php echo $fila["precio_conv"] > 0 ? "S/ " . number_format($fila["precio_conv"], 2) : "No aplica"; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($fila["estado"]); ?></td>
                                            <td>
                                                <form method="POST" style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                                    <input type="hidden" name="producto_id" value="<?php echo $fila["id"]; ?>">

                                                    <input type="number" step="0.01" name="nuevo_precio" value="<?php echo $fila["precio"]; ?>" required style="width:100px;">
                                                    <input type="number" step="0.01" name="nuevo_precio_conv" value="<?php echo $fila["precio_conv"]; ?>" style="width:100px;">

                                                    <select name="nueva_categoria_id" required style="width:140px;">
                                                        <?php
                                                        $catsFila = $conn->query("SELECT id, nombre FROM categorias ORDER BY nombre ASC");
                                                        while ($catFila = $catsFila->fetch_assoc()) {
                                                        ?>
                                                            <option value="<?php echo $catFila["id"]; ?>" <?php echo ($fila["categoria_id"] == $catFila["id"]) ? "selected" : ""; ?>>
                                                                <?php echo htmlspecialchars($catFila["nombre"]); ?>
                                                            </option>
                                                        <?php } ?>
                                                    </select>

                                                    <select name="nuevo_estado" required style="width:110px;">
                                                        <option value="activo" <?php echo $fila["estado"] == "activo" ? "selected" : ""; ?>>Activo</option>
                                                        <option value="inactivo" <?php echo $fila["estado"] == "inactivo" ? "selected" : ""; ?>>Inactivo</option>
                                                    </select>

                                                    <button type="submit" name="actualizar_producto" class="btn green">
                                                        Guardar
                                                    </button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php } ?>
                                <?php } else { ?>
                                    <tr>
                                        <td colspan="7">No hay productos registrados.</td>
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