<?php


session_start();
require_once 'conexion.php';

// Si ya tiene sesión activa, redirigir al dashboard
if (isset($_SESSION['usuario_id'])) {
    header('Location: bienvenida.php');
    exit;
}

 $error = '';
 $exito = '';

// Procesar el formulario cuando se envía
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre_completo = trim($_POST['nombre_completo'] ?? '');
    $usuario         = trim($_POST['usuario'] ?? '');
    $contrasena      = $_POST['contrasena'] ?? '';
    $confirmar       = $_POST['confirmar_contrasena'] ?? '';

    // Validaciones
    if ($nombre_completo === '' || $usuario === '' || $contrasena === '' || $confirmar === '') {
        $error = 'Todos los campos son obligatorios.';
    } elseif (strlen($nombre_completo) < 10) {
        $error = 'El nombre completo debe tener al menos 10 caracteres.';
    } elseif (strlen($usuario) < 3) {
        $error = 'El nombre de usuario debe tener al menos 3 caracteres.';
    } elseif (strlen($contrasena) < 6) {
        $error = 'La contraseña debe tener al menos 6 caracteres.';
    } elseif ($contrasena !== $confirmar) {
        $error = 'Las contraseñas no coinciden.';
    } else {
        try {
            // Verificar si el usuario ya existe
            $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE usuario = :usuario');
            $stmt->execute([':usuario' => $usuario]);

            if ($stmt->fetch()) {
                $error = 'Ese nombre de usuario ya está registrado.';
            } else {
                // Cifrar la contraseña con password_hash (bcrypt por defecto)
                $contrasena_cifrada = password_hash($contrasena, PASSWORD_DEFAULT, ['cost' => 12]);

                // Insertar nuevo usuario con sentencia preparada
                $stmt = $pdo->prepare(
                    'INSERT INTO usuarios (nombre_completo, usuario, contrasena) VALUES (:nombre, :usuario, :contrasena)'
                );
                $stmt->execute([
                    ':nombre'     => $nombre_completo,
                    ':usuario'    => $usuario,
                    ':contrasena' => $contrasena_cifrada,
                ]);

                $exito = 'Cuenta creada exitosamente. Ahora puedes iniciar sesión.';
            }
        } catch (PDOException $e) {
            // No mostrar detalles del error en producción
            $error = 'Error al registrar. Intente nuevamente.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrarse — Control de Asistencia</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <main class="main-container">
        <div class="card">
            <!-- Encabezado -->
            <div class="card-header">
                <div class="logo-icon">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
                        <circle cx="9" cy="7" r="4"/>
                        <line x1="19" y1="8" x2="19" y2="14"/>
                        <line x1="22" y1="11" x2="16" y2="11"/>
                    </svg>
                </div>
                <h1>Crear cuenta</h1>
                <p>Regístrate como estudiante para marcar tu asistencia</p>
            </div>

            <!-- Mensaje de error -->
            <?php if ($error !== ''): ?>
                <div class="alert alert-error">
                    <span class="alert-icon">&#9888;</span>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <!-- Mensaje de éxito -->
            <?php if ($exito !== ''): ?>
                <div class="alert alert-success">
                    <span class="alert-icon">&#10003;</span>
                    <span><?= htmlspecialchars($exito) ?></span>
                </div>
            <?php endif; ?>

            <!-- Formulario de registro -->
            <form method="POST" action="registro.php" autocomplete="off">
                <div class="form-group">
                    <label for="nombre_completo">Nombre completo</label>
                    <input
                        type="text"
                        id="nombre_completo"
                        name="nombre_completo"
                        placeholder="Ej: María José López Reyes"
                        value="<?= htmlspecialchars($_POST['nombre_completo'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="usuario">Nombre de usuario</label>
                    <input
                        type="text"
                        id="usuario"
                        name="usuario"
                        placeholder="Ej: mlopez2025"
                        value="<?= htmlspecialchars($_POST['usuario'] ?? '') ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="contrasena">Contraseña</label>
                    <input
                        type="password"
                        id="contrasena"
                        name="contrasena"
                        placeholder="Mínimo 6 caracteres"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="confirmar_contrasena">Confirmar contraseña</label>
                    <input
                        type="password"
                        id="confirmar_contrasena"
                        name="confirmar_contrasena"
                        placeholder="Repite tu contraseña"
                        required
                    >
                </div>

                <button type="submit" class="btn btn-primary">Registrarme</button>
            </form>

            <div class="form-footer">
                ¿Ya tienes cuenta? <a href="login.php" class="link">Iniciar sesión</a>
            </div>
        </div>
    </main>
</body>
</html>