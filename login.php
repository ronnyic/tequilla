<?php
session_start();
include("config/conexion.php");

$mensaje = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $usuario = trim($_POST["usuario"] ?? "");
    $clave = trim($_POST["clave"] ?? "");

    if ($usuario === "" || $clave === "") {
        $mensaje = "Completa todos los campos.";
    } else {
        $stmt = $conn->prepare("
            SELECT id, nombre, usuario, clave, rol, estado
            FROM usuarios
            WHERE usuario = ?
            LIMIT 1
        ");

        if ($stmt) {
            $stmt->bind_param("s", $usuario);
            $stmt->execute();
            $resultado = $stmt->get_result();

            if ($resultado && $resultado->num_rows > 0) {
                $fila = $resultado->fetch_assoc();

                $claveBD = (string)$fila["clave"];
                $rol = strtolower(trim((string)$fila["rol"]));
                $estado = strtolower(trim((string)$fila["estado"]));

                $claveCorrecta = false;

                // 1. Texto normal
                if ($clave === $claveBD) {
                    $claveCorrecta = true;
                }
                // 2. password_hash
                elseif (password_verify($clave, $claveBD)) {
                    $claveCorrecta = true;
                }
                // 3. md5
                elseif (md5($clave) === $claveBD) {
                    $claveCorrecta = true;
                }

                if (!$claveCorrecta) {
                    $mensaje = "Contraseña incorrecta.";
                } elseif ($estado !== "activo") {
                    $mensaje = "Tu usuario está inactivo.";
                } else {
                    $_SESSION["id_usuario"] = $fila["id"];
                    $_SESSION["usuario_id"] = $fila["id"];
                    $_SESSION["id"] = $fila["id"];
                    $_SESSION["nombre"] = $fila["nombre"];
                    $_SESSION["usuario"] = $fila["usuario"];
                    $_SESSION["rol"] = $rol;
                    $_SESSION["estado"] = $fila["estado"];

                    if ($rol === "admin") {
                        header("Location: admin/dashboard.php");
                        exit();
                    } elseif ($rol === "empleado") {
                        header("Location: empleado/dashboard.php");
                        exit();
                    } else {
                        $mensaje = "Rol no válido.";
                    }
                }
            } else {
                $mensaje = "Usuario no encontrado.";
            }

            $stmt->close();
        } else {
            $mensaje = "Error al preparar la consulta.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - TEQUI-LA-LA</title>
    <style>
        *{box-sizing:border-box;font-family:Arial,sans-serif}
        body{
            margin:0;min-height:100vh;display:flex;align-items:center;justify-content:center;
            background:linear-gradient(135deg,#0f172a,#1e293b);padding:20px;
        }
        .login-box{
            width:100%;max-width:420px;background:#111c2e;border-radius:18px;padding:32px;
            box-shadow:0 10px 35px rgba(0,0,0,.35);color:#fff;
        }
        .login-box h1{margin:0 0 10px;text-align:center;color:#facc15;font-size:34px}
        .login-box p{margin:0 0 24px;text-align:center;color:#cbd5e1}
        .form-group{margin-bottom:16px}
        .form-group label{display:block;margin-bottom:8px;font-size:14px;color:#e2e8f0}
        .form-group input{
            width:100%;padding:13px 14px;border-radius:10px;border:1px solid #334155;
            background:#1e293b;color:#fff;outline:none;
        }
        .btn-login{
            width:100%;padding:14px;border:none;border-radius:10px;background:#7c3aed;
            color:#fff;font-weight:bold;font-size:15px;cursor:pointer;
        }
        .alerta{
            margin-bottom:18px;padding:12px 14px;border-radius:10px;background:#3b0d0d;
            color:#fecaca;border-left:4px solid #ef4444;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h1>TEQUI-LA-LA</h1>
        <p>Ingresa al sistema</p>

        <?php if (!empty($mensaje)) { ?>
            <div class="alerta"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php } ?>

        <form method="POST">
            <div class="form-group">
                <label>Usuario</label>
                <input type="text" name="usuario" required>
            </div>

            <div class="form-group">
                <label>Contraseña</label>
                <input type="password" name="clave" required>
            </div>

            <button type="submit" class="btn-login">Iniciar sesión</button>
        </form>
    </div>
</body>
</html>