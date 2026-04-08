<?php

session_start();
require_once 'conexion.php';

// Bloquear si no hay sesión
if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

// Solo procesar si es POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: bienvenida.php');
    exit;
}

 $usuario_id = $_SESSION['usuario_id'];

try {
    // Verificar si ya marcó asistencia hoy
    $stmt = $pdo->prepare(
        'SELECT id FROM asistencias WHERE usuario_id = :uid AND fecha_asistencia = CURDATE()'
    );
    $stmt->execute([':uid' => $usuario_id]);

    if ($stmt->fetch()) {
        // Ya marcó hoy
        $_SESSION['mensaje']      = 'Ya registraste tu asistencia el día de hoy.';
        $_SESSION['tipo_mensaje'] = 'error';
    } else {
        // Insertar nueva asistencia con sentencia preparada
        $stmt = $pdo->prepare(
            'INSERT INTO asistencias (usuario_id, fecha_asistencia, hora_asistencia) VALUES (:uid, CURDATE(), CURTIME())'
        );
        $stmt->execute([':uid' => $usuario_id]);

        $_SESSION['mensaje']      = 'Asistencia marcada correctamente.';
        $_SESSION['tipo_mensaje'] = 'success';
    }
} catch (PDOException $e) {
    $_SESSION['mensaje']      = 'Error al registrar la asistencia.';
    $_SESSION['tipo_mensaje'] = 'error';
}

// Redirigir de vuelta al dashboard
header('Location: bienvenida.php');
exit;