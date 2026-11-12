<?php
/**
 * Finaliza la sesión activa y elimina las cookies asociadas (recordarme y últimos anuncios).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!empty($_COOKIE['habitaq_recordar'])) {
    require_once(__DIR__ . '/../php/funciones.php');
    revocarTokenRecordar($_COOKIE['habitaq_recordar']);
}

// 1. Limpiar todas las variables de la sesión
$_SESSION = [];

// 2. Invalidar la cookie de sesión de PHP
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/');
}

// 3. Destruir la sesión en el servidor
session_destroy();

setcookie('habitaq_recordar', '', [
    'expires' => time() - 3600,
    'path' => '/',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax'
]);

setcookie('habitaq_ultimos_anuncios', '', time() - 42000, '/');

// 6. Redirigir a la página principal pública
header('Location: index.php');
exit;
