<?php
/**
 * Página de Control de Acceso - HabitaQ
 * Procesa el inicio de sesión mediante sesiones PHP y gestiona la cookie de persistencia (90 días).
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

$usuariosPermitidos = require(__DIR__ . '/../php/datos_usuarios.php');

// Recoger datos enviados por el formulario
$username = isset($_POST['username']) ? trim($_POST['username']) : '';
$password = isset($_POST['password']) ? trim($_POST['password']) : '';
$recordar = isset($_POST['recordar']);

// 1. Validación de campos obligatorios
if ($username === '' || $password === '') {
    guardarFlashdata('error_acceso', 'Debes introducir el nombre de usuario y la contraseña.');
    guardarFlashdata('usuario_acceso', $username);
    header('Location: index.php');
    exit;
}

// 2. Comprobación contra los usuarios registrados
$usuarioEncontrado = null;
foreach ($usuariosPermitidos as $u) {
    if (strcasecmp($u['usuario'], $username) === 0 && $u['password'] === $password) {
        $usuarioEncontrado = $u;
        break;
    }
}

// 3. Resultado de la autenticación
if ($usuarioEncontrado !== null) {
    // Inicializar sesión de usuario
    session_regenerate_id(true);
    $_SESSION['usuario'] = $usuarioEncontrado['usuario'];
    $_SESSION['nombre']  = $usuarioEncontrado['nombre'];
    $_SESSION['estilo']  = $usuarioEncontrado['estilo'] ?? 'variables.css';

    // 4. Gestión de la opción "Recordarme en este equipo" (Cookies estrictas de 90 días sin sliding expiration)
    if ($recordar) {
        $duracionSegundos = 90 * 24 * 60 * 60; // 90 días exactos
        $expira = time() + $duracionSegundos;

        // Guardar nombre de usuario y marca de expiración
        setcookie('habitaq_recordar', $usuarioEncontrado['usuario'], $expira, '/', '', false, true);
        setcookie('habitaq_expira', (string)$expira, $expira, '/', '', false, true);

        // Registrar la fecha y hora del acceso para la "última visita"
        setcookie('habitaq_ultima_visita', date('d/m/Y \a \l\a\s H:i'), $expira, '/', '', false, true);
    }

    // Redirección a la zona privada
    header('Location: menuUsuario.php');
    exit;
} else {
    guardarFlashdata('error_acceso', 'Nombre de usuario o contraseña incorrectos.');
    guardarFlashdata('usuario_acceso', $username);
    header('Location: index.php');
    exit;
}
