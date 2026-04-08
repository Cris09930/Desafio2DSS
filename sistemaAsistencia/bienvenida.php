<?php

session_start();
require_once 'conexion.php';

// --- BLOQUEO DE ACCESO NO AUTENTICADO ---
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

 $usuario_id      = $_SESSION['usuario_id'];
 $nombre_completo = $_SESSION['nombre_completo'];
 $usuario         = $_SESSION['usuario'];

// --- Obtener mensaje de sesión (desde procesar_asistencia.php) ---
 $mensaje = $_SESSION['mensaje'] ?? '';
 $tipo_mensaje = $_SESSION['tipo_mensaje'] ?? '';
unset($_SESSION['mensaje'], $_SESSION['tipo_mensaje']);

// --- Consultar estadísticas del estudiante ---
try {
    // Total de asistencias registradas
    $stmt = $pdo->prepare('SELECT COUNT(*) AS total FROM asistencias WHERE usuario_id = :uid');
    $stmt->execute([':uid' => $usuario_id]);
    $total_asistencias = (int) $stmt->fetch()['total'];

    // Verificar si ya marcó asistencia hoy
    $stmt = $pdo->prepare(
        'SELECT id, hora_asistencia FROM asistencias WHERE usuario_id = :uid AND fecha_asistencia = CURDATE()'
    );
    $stmt->execute([':uid' => $usuario_id]);
    $asistencia_hoy = $stmt->fetch();

    // Última asistencia registrada
    $stmt = $pdo->prepare(
        'SELECT fecha_asistencia, hora_asistencia FROM asistencias WHERE usuario_id = :uid ORDER BY fecha_asistencia DESC, hora_asistencia DESC LIMIT 1'
    );
    $stmt->execute([':uid' => $usuario_id]);
    $ultima_asistencia = $stmt->fetch();

    // Historial completo (últimas 15)
    $stmt = $pdo->prepare(
        'SELECT fecha_asistencia, hora_asistencia FROM asistencias WHERE usuario_id = :uid ORDER BY fecha_asistencia DESC, hora_asistencia DESC LIMIT 15'
    );
    $stmt->execute([':uid' => $usuario_id]);
    $historial = $stmt->fetchAll();

    // Fecha de registro del usuario
    $stmt = $pdo->prepare('SELECT fecha_registro FROM usuarios WHERE id = :uid');
    $stmt->execute([':uid' => $usuario_id]);
    $fecha_registro = $stmt->fetch()['fecha_registro'];

} catch (PDOException $e) {
    die("Error al consultar datos.");
}

// Iniciales del nombre para el avatar
 $iniciales = strtoupper(
    mb_substr(preg_replace('/\s+/', ' ', trim($nombre_completo)), 0, 1) .
    mb_substr(strrchr(trim($nombre_completo), ' '), 1, 1)
);

// Estado del botón de asistencia
 $ya_marco_hoy = !empty($asistencia_hoy);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel — Control de Asistencia</title>
    <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
    <main class="main-container dashboard">
        <div class="card card-wide">

            <!-- Encabezado del dashboard -->
            <div class="dashboard-header">
                <div class="user-info">
                    <div class="user-avatar"><?= $iniciales ?></div>
                    <div class="user-details">
                        <h2><?= htmlspecialchars($nombre_completo) ?></h2>
                        <span>@<?= htmlspecialchars($usuario) ?> &middot; Estudiante</span>
                    </div>
                </div>
                <div class="header-actions">
                    <a href="cerrar_sesion.php" class="btn btn-danger">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
                            <polyline points="16 17 21 12 16 7"/>
                            <line x1="21" y1="12" x2="9" y2="12"/>
                        </svg>
                        Cerrar sesión
                    </a>
                </div>
            </div>

            <!-- Mensaje de sesión -->
            <?php if ($mensaje !== ''): ?>
                <div class="alert alert-<?= $tipo_mensaje === 'error' ? 'error' : 'success' ?>">
                    <span class="alert-icon"><?= $tipo_mensaje === 'error' ? '&#9888;' : '&#10003;' ?></span>
                    <span><?= htmlspecialchars($mensaje) ?></span>
                </div>
            <?php endif; ?>

            <!-- Reloj en vivo -->
            <div class="live-clock">
                <span class="live-dot"></span>
                <span id="reloj">Cargando...</span>
            </div>

            <!-- Estadísticas -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-value"><?= $total_asistencias ?></div>
                    <div class="stat-label">Total asistencias</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $ya_marco_hoy ? 'Sí' : 'No' ?></div>
                    <div class="stat-label">Asistencia hoy</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= $ultima_asistencia ? date('d/m', strtotime($ultima_asistencia['fecha_asistencia'])) : '—' ?></div>
                    <div class="stat-label">Última marca</div>
                </div>
                <div class="stat-card">
                    <div class="stat-value"><?= date('d/m/Y', strtotime($fecha_registro)) ?></div>
                    <div class="stat-label">Fecha de registro</div>
                </div>
            </div>

            <!-- Sección de marcar asistencia -->
            <div class="attendance-section">
                <?php if ($ya_marco_hoy): ?>
                    <h3>Asistencia registrada</h3>
                    <p>Ya marcaste tu asistencia el día de hoy a las <strong><?= date('h:i A', strtotime($asistencia_hoy['hora_asistencia'])) ?></strong>.</p>
                    <button class="btn btn-outline" disabled>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        Marca registrada
                    </button>
                <?php else: ?>
                    <h3>Marcar asistencia</h3>
                    <p>Registra tu presencia para el día de hoy. Solo puedes marcar una vez por día.</p>
                    <form method="POST" action="procesar_asistencia.php">
                        <button type="submit" class="btn btn-primary btn-attendance">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
                                <polyline points="22 4 12 14.01 9 11.01"/>
                            </svg>
                            Marcar mi asistencia
                        </button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Historial de asistencias -->
            <div class="section-title">
                <span class="dot"></span>
                Historial de asistencias
            </div>

            <?php if (empty($historial)): ?>
                <div class="empty-state">
                    <div class="empty-icon">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" style="opacity:0.3">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                            <line x1="16" y1="2" x2="16" y2="6"/>
                            <line x1="8" y1="2" x2="8" y2="6"/>
                            <line x1="3" y1="10" x2="21" y2="10"/>
                        </svg>
                    </div>
                    <p>Aún no has registrado ninguna asistencia.</p>
                </div>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Fecha</th>
                                <th>Hora de registro</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($historial as $i => $reg): ?>
                                <?php
                                    $es_hoy = $reg['fecha_asistencia'] === date('Y-m-d');
                                ?>
                                <tr>
                                    <td><?= $i + 1 ?></td>
                                    <td>
                                        <?= date('d/m/Y', strtotime($reg['fecha_asistencia'])) ?>
                                        <?php if ($es_hoy): ?>
                                            <span class="badge badge-success" style="margin-left:8px;">Hoy</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('h:i:s A', strtotime($reg['hora_asistencia'])) ?></td>
                                    <td>
                                        <span class="badge badge-success">
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            Presente
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>

        </div>
    </main>

    <!-- Reloj en tiempo real -->
    <script>
        function actualizarReloj() {
            const ahora = new Date();
            const opciones = {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
                hour: '2-digit',
                minute: '2-digit',
                second: '2-digit',
                hour12: true
            };
            const texto = ahora.toLocaleDateString('es-ES', opciones);
            document.getElementById('reloj').textContent = texto.charAt(0).toUpperCase() + texto.slice(1);
        }
        actualizarReloj();
        setInterval(actualizarReloj, 1000);
    </script>
</body>
</html>