<?php
/**
 * Control de acceso y protección de rutas privadas - HabitaQ
 * Verifica la existencia de sesión activa o credenciales recordadas en cookie (90 días).
 * Si el usuario no está autenticado, redirige inmediatamente al formulario de acceso.
 */

require_once(__DIR__ . '/funciones.php');
iniciarSesionSegura();

if (!isset($_SESSION['usuario'])) {
    restaurarUsuarioRecordado();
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
