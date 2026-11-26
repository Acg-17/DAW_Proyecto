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
$ultimaVisitaRecordada = $_SESSION['ultima_visita_recordada'] ?? '';
$paginaActual = basename($_SERVER['PHP_SELF'] ?? '');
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
    <?php if ($estaAutenticado && $ultimaVisitaRecordada !== '' && $paginaActual !== 'index.php'): ?>
        <!-- Aviso de última visita cuando la sesión se restauró mediante cookie persistente -->
        <p class="aviso-ultima-visita" role="status" style="max-width: var(--ancho-maximo, 1200px); margin: 0.75rem auto 0; padding: 0.65rem 1rem; background-color: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde-sm, 6px); font-size: 0.9rem;">
            <i class="fa-solid fa-clock-rotate-left" role="img" aria-label="Última visita"></i>
            Hola <strong><?= e($nombreSesion); ?></strong>, tu última visita fue el <strong><?= e($ultimaVisitaRecordada); ?></strong>.
        </p>
    <?php endif; ?>
