<?php
/**
 * Cierre de sesión y limpieza de persistencia - HabitaQ (Práctica 8)
 * Finaliza la sesión activa y elimina las cookies asociadas (recordarme y últimos anuncios).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 1. Limpiar todas las variables de la sesión
$_SESSION = [];

// 2. Invalidar la cookie de sesión de PHP
if (isset($_COOKIE[session_name()])) {
    setcookie(session_name(), '', time() - 42000, '/');
}

// 3. Destruir la sesión en el servidor
session_destroy();

// 4. Borrar las cookies de "Recordarme en este equipo" y última visita (Requisito Práctica 8)
setcookie('habitaq_recordar', '', time() - 42000, '/');
setcookie('habitaq_expira', '', time() - 42000, '/');
setcookie('habitaq_ultima_visita', '', time() - 42000, '/');

// 5. Borrar la cookie de últimos anuncios visitados (compatibilidad con Persona 2)
setcookie('habitaq_ultimos_anuncios', '', time() - 42000, '/');

// 6. Redirigir a la página principal pública
header('Location: index.php');
exit;
