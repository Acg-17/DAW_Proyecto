<?php
/**
 * Inicio del cuerpo y barra de navegación - HabitaQ
 * Detecta sesión activa o usuario recordado para adaptar las opciones de navegación.
 */
require_once(__DIR__ . '/funciones.php');
iniciarSesionSegura();

if (!isset($_SESSION['usuario'])) {
    restaurarUsuarioRecordado();
}

$estaAutenticado = isset($_SESSION['usuario']) && !empty($_SESSION['usuario']);
$urlInicio = $estaAutenticado ? 'indexRegistrado.php' : 'index.php';
$nombreSesion = $_SESSION['nombre'] ?? ($_SESSION['usuario'] ?? '');
?>
<body>
    <!-- Enlace accesible de salto al contenido principal -->
    <a href="#contenido-principal" class="saltar-a">Saltar al contenido principal</a>

    <header>
        <a href="<?= $urlInicio; ?>">
            <img src="../img/favicon.png" alt="HabitaQ" width="100">
            <h1>HabitaQ</h1>
        </a>
        <nav>
            <ul>
                <?php if ($estaAutenticado): ?>
                    <li><a href="indexRegistrado.php"><i class="fa-solid fa-house" role="img" aria-label="Inicio"></i> Inicio</a></li>
                    <li><a href="formBusqueda.php"><i class="fa-solid fa-magnifying-glass" role="img" aria-label="Búsqueda Avanzada"></i> Búsqueda Avanzada</a></li>
                    <li><a href="crearAnuncio.php"><i class="fa-solid fa-circle-plus" role="img" aria-label="Publicar anuncio"></i> Publicar anuncio</a></li>
                    <li><a href="menuUsuario.php"><i class="fa-solid fa-user" role="img" aria-label="Mi perfil"></i> Mi perfil (<?= e($nombreSesion); ?>)</a></li>
                    <li><a href="logout.php"><i class="fa-solid fa-right-from-bracket" role="img" aria-label="Salir"></i> Salir</a></li>
                <?php else: ?>
                    <li><a href="index.php"><i class="fa-solid fa-house" role="img" aria-label="Inicio"></i> Inicio</a></li>
                    <li><a href="formBusqueda.php"><i class="fa-solid fa-magnifying-glass" role="img" aria-label="Búsqueda Avanzada"></i> Búsqueda Avanzada</a></li>
                    <li><a href="registro.php"><i class="fa-solid fa-user-plus" role="img" aria-label="Registro"></i> Registrarse</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
