<?php
/**
 * Página principal pública - HabitaQ
 * Incorpora autenticación persistente mediante cookies (90 días) y sesiones PHP (Práctica 8).
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

$title = 'Inicio';
$esRegistrado = false;

// Manejo de posibles mensajes de error devueltos por el control de acceso
$mensajeError = isset($_GET['error']) ? trim($_GET['error']) : '';
$usuarioPrevio = isset($_GET['user']) ? trim($_GET['user']) : '';

// Comprobar si el usuario está siendo recordado mediante cookie de 90 días o ya tiene sesión
$usuarioRecordado = null;
$nombreMostrar = '';
$ultimaVisita = '';

if (isset($_SESSION['usuario'])) {
    $usuarioRecordado = $_SESSION['usuario'];
    $nombreMostrar = $_SESSION['nombre'] ?? $usuarioRecordado;
    $ultimaVisita = $_COOKIE['habitaq_ultima_visita'] ?? date('d/m/Y \a \l\a\s H:i');
} elseif (isset($_COOKIE['habitaq_recordar'])) {
    $loginCookie = trim($_COOKIE['habitaq_recordar']);
    $userDatos = buscarUsuarioPorLogin($loginCookie);
    if ($userDatos !== null) {
        $usuarioRecordado = $userDatos['usuario'];
        $nombreMostrar = $userDatos['nombre'];
        $ultimaVisita = $_COOKIE['habitaq_ultima_visita'] ?? date('d/m/Y \a \l\a\s H:i');
    }
}

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <header>
            <a href="registro.php" class="conBorde"><i class="fa-solid fa-user-plus" role="img" aria-label="Registro"></i> Registrarse</a>
            <form method="get" action="resultadoBusqueda.php">
                <input type="search" name="search" id="search" placeholder="Buscar por ciudad, zona..." aria-label="Buscar viviendas">
                <input type="submit" value="Buscar &rarr;" id="searchSubmit">
            </form>
        </header>

        <aside>
            <?php if ($usuarioRecordado !== null): ?>
                <!-- Estado recordado: Cumple con la Figura 2 del PDF de la Práctica 8 -->
                <h3><i class="fa-solid fa-user-check" role="img" aria-label="Usuario"></i> Sesión Recordada</h3>
                <div style="background-color: var(--color-superficie); padding: 1.25rem; border-radius: var(--radio-borde-sm); border: 1px solid var(--color-borde);">
                    <p style="font-size: 1.05rem; margin-bottom: 0.4rem;">Hola <strong><?= e($nombreMostrar); ?></strong>,</p>
                    <p style="color: var(--color-texto-suave); font-size: 0.9rem; margin-bottom: 1.25rem;">
                        su última visita fue el <strong><?= e($ultimaVisita); ?></strong>
                    </p>
                    <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                        <a href="menuUsuario.php" class="btn-secundario" style="flex: 1; text-align: center; margin-top: 0; background-color: var(--color-primario); color: var(--color-texto-inverso, #fff);">Acceder</a>
                        <a href="logout.php" class="btn-secundario" style="flex: 1; text-align: center; margin-top: 0;">Salir</a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Formulario de acceso con opción "Recordarme en este equipo" (Cookies 90 días) -->
                <h3><i class="fa-solid fa-user-lock" role="img" aria-label="Acceso"></i> Acceso Usuarios</h3>

                <?php if ($mensajeError !== ''): ?>
                    <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 0.75rem 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1rem; font-size: 0.9rem;">
                        <i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Aviso"></i> <?= e($mensajeError); ?>
                    </div>
                <?php endif; ?>

                <form id="formLogin" method="post" action="controlAcceso.php" novalidate>
                    <label for="username">Nombre de usuario</label>
                    <input type="text" name="username" id="username" value="<?= e($usuarioPrevio); ?>">

                    <label for="password">Contraseña</label>
                    <input type="password" name="password" id="password">

                    <div style="margin: 0.75rem 0 0.5rem 0;">
                        <label for="recordar" style="font-weight: 500; cursor: pointer; display: flex; align-items: center; gap: 0.5rem;">
                            <input type="checkbox" name="recordar" id="recordar" value="1">
                            Recordarme en este equipo
                        </label>
                    </div>

                    <input type="submit" value="Entrar" id="loginSubmit">
                </form>
            <?php endif; ?>
        </aside>

        <section>
            <h2>Últimos anuncios</h2>
            <p>Descubre las novedades más destacadas publicadas recientemente en HabitaQ.</p>

            <a href="detalleAdd.php?id=1">
                <article class="anuncio">
                    <img src="../img/casa1.png" alt="Casa moderna con jardín" width="200">
                    <h3>Casa moderna con jardín</h3>
                    <p>Valencia, España &bull; 15/09/2026</p>
                    <p><strong>285.000 €</strong></p>
                </article>
            </a>

            <a href="detalleAdd.php?id=2">
                <article class="anuncio">
                    <img src="../img/casa2.png" alt="Chalet junto al mar" width="200">
                    <h3>Chalet junto al mar</h3>
                    <p>Alicante, España &bull; 18/09/2026</p>
                    <p><strong>420.000 €</strong></p>
                </article>
            </a>

            <a href="detalleAdd.php?id=3">
                <article class="anuncio">
                    <img src="../img/casa3.png" alt="Casa rural de montaña" width="200">
                    <h3>Casa rural de montaña</h3>
                    <p>Granada, España &bull; 20/09/2026</p>
                    <p><strong>195.000 €</strong></p>
                </article>
            </a>

            <a href="detalleAdd.php?id=4">
                <article class="anuncio">
                    <img src="../img/casa4.png" alt="Ático céntrico con terraza" width="200">
                    <h3>Ático céntrico con terraza</h3>
                    <p>Madrid, España &bull; 22/09/2026</p>
                    <p><strong>310.000 €</strong></p>
                </article>
            </a>

            <a href="detalleAdd.php?id=5">
                <article class="anuncio">
                    <img src="../img/casa5.png" alt="Dúplex de diseño" width="200">
                    <h3>Dúplex de diseño</h3>
                    <p>Barcelona, España &bull; 25/09/2026</p>
                    <p><strong>380.000 €</strong></p>
                </article>
            </a>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
