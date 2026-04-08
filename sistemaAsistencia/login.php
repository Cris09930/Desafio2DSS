<?php

session_start();
require_once 'conexion.php';

// Si ya tiene sesión activa, redirigir al dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: bienvenida.php');
    exit;
}

 $error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario    = trim($_POST['usuario'] ?? '');
    $contrasena = $_POST['contrasena'] ?? '';

    if ($usuario === '' || $contrasena === '') {
        $error = 'Por favor completa todos los campos.';
    } else {
        try {
            // Buscar usuario por nombre de usuario con sentencia preparada
            $stmt = $pdo->prepare('SELECT id, nombre_completo, usuario, contrasena FROM usuarios WHERE usuario = :usuario');
            $stmt->execute([':usuario' => $usuario]);
            $fila = $stmt->fetch();

            if ($fila && password_verify($contrasena, $fila['contrasena'])) {
                // Credenciales correctas: iniciar sesión
                $_SESSION['usuario_id']      = $fila['id'];
                $_SESSION['nombre_completo'] = $fila['nombre_completo'];
                $_SESSION['usuario']         = $fila['usuario'];

                // Redirigir al panel de bienvenida
                header('Location: bienvenida.php');
                exit;
            } else {
                // Credenciales incorrectas
                $error = 'Usuario o contraseña incorrectos.';
            }
        } catch (PDOException $e) {
            $error = 'Error al iniciar sesión. Intente más tarde.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar sesión — Control de Asistencia</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <main class="main-container">
        <div class="card">
            <!-- Encabezado -->
            <div class="card-header">
                <div class="logo-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                    </svg>
                </div>
                <h1>Iniciar sesión</h1>
                <p>Accede a tu panel de control de asistencia</p>
            </div>

            <!-- Mensaje de error -->
            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">&#9888;</span>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Formulario de login -->
            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="usuario">Nombre de usuario</label>
                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        placeholder="Tu nombre de usuario"
                        required
                        autofocus
                    >
                </div>

                <div class="form-group">
                    <label for="contrasena">Contraseña</label>
                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        placeholder="Tu contraseña"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">Ingresar</button>
            </form>

            <div class="form-footer">
                ¿No tienes cuenta? <a href="registro.php" class="link">Regístrate aquí</a>
            </div>
        </div>
    </main>
</body>
</html>