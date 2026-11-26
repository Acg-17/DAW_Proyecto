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

// Control de acceso estricto: si no hay usuario autenticado, guardar error en flashdata y redirigir
if (!isset($_SESSION['usuario']) || empty($_SESSION['usuario'])) {
    guardarFlashdata('error_acceso', 'Acceso restringido. Debes identificarte para consultar esta página.');
    header('Location: index.php');
    exit;
}

// Variables disponibles para las páginas protegidas
$usuarioActual = $_SESSION['usuario'];
$nombreUsuario = $_SESSION['nombre'] ?? $usuarioActual;
$estiloUsuario = $_SESSION['estilo'] ?? 'variables.css';
