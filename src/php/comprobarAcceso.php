<?php
/**
 * Control de acceso y protección de rutas privadas - HabitaQ
 * Verifica la existencia de sesión activa o credenciales recordadas en cookie (90 días).
 * Si el usuario no está autenticado, redirige inmediatamente al formulario de acceso.
 */

require_once(__DIR__ . '/funciones.php');
iniciarSesionSegura();

// 1. Si no existe sesión activa, comprobar si el usuario está siendo recordado por cookie de 90 días
if (!isset($_SESSION['usuario']) && isset($_COOKIE['habitaq_recordar'])) {
    $loginRecordado = trim($_COOKIE['habitaq_recordar']);
    $usuarioEncontrado = buscarUsuarioPorLogin($loginRecordado);

    if ($usuarioEncontrado !== null) {
        // Restaurar sesión de forma transparente
        $_SESSION['usuario'] = $usuarioEncontrado['usuario'];
        $_SESSION['nombre']  = $usuarioEncontrado['nombre'];
        $_SESSION['estilo']  = $usuarioEncontrado['estilo'] ?? 'variables.css';

        // Actualizar la fecha y hora de la última visita para futuros accesos
        // NOTA: Se respeta el tiempo de expiración original de 90 días (sin sliding expiration)
        $expiraTimestamp = isset($_COOKIE['habitaq_expira']) ? (int)$_COOKIE['habitaq_expira'] : (time() + 90 * 24 * 60 * 60);
        setcookie('habitaq_ultima_visita', date('d/m/Y \a \l\a\s H:i'), $expiraTimestamp, '/', '', false, true);
    }
}

// 2. Control de acceso estricto: Si tras la comprobación no hay usuario autenticado, redirigir
if (!isset($_SESSION['usuario']) || empty($_SESSION['usuario'])) {
    $mensajeError = urlencode('Acceso restringido. Debes identificarte para consultar esta página.');
    header('Location: index.php?error=' . $mensajeError);
    exit;
}

// Variables disponibles para las páginas protegidas
$usuarioActual = $_SESSION['usuario'];
$nombreUsuario = $_SESSION['nombre'] ?? $usuarioActual;
$estiloUsuario = $_SESSION['estilo'] ?? 'variables.css';
