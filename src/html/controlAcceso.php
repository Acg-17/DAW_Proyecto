<?php
/**
 * Página de Control de Acceso - HabitaQ
 * Procesa el inicio de sesión mediante sesiones PHP y gestiona la cookie de persistencia (90 días).
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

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

// 2. Comprobación contra la tabla Usuarios (con respaldo estático si no hay BD)
$usuarioEncontrado = autenticarUsuario($username, $password);

// 3. Resultado de la autenticación
if ($usuarioEncontrado !== null) {
    // Inicializar sesión de usuario
    session_regenerate_id(true);
    $_SESSION['id_usuario'] = $usuarioEncontrado['id'] ?? null;
    $_SESSION['usuario']    = $usuarioEncontrado['usuario'];
    $_SESSION['nombre']     = $usuarioEncontrado['nombre'];
    $_SESSION['estilo']     = $usuarioEncontrado['estilo'] ?? 'variables.css';
    unset($_SESSION['ultima_visita_recordada']);

    if ($recordar) {
        if (!empty($_COOKIE['habitaq_recordar'])) {
            revocarTokenRecordar($_COOKIE['habitaq_recordar']);
        }

        $recordatorio = crearTokenRecordar($usuarioEncontrado['usuario']);
        setcookie(
            'habitaq_recordar',
            $recordatorio['token'],
            opcionesCookieRecordar($recordatorio['expira'])
        );
    } else {
        if (!empty($_COOKIE['habitaq_recordar'])) {
            revocarTokenRecordar($_COOKIE['habitaq_recordar']);
        }
        setcookie('habitaq_recordar', '', opcionesCookieRecordar(time() - 3600));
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
