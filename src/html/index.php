<?php
/**
 * Página principal pública - HabitaQ
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

$title = 'Inicio';
$esRegistrado = false;

// Manejo de posibles mensajes de error devueltos por el control de acceso
$mensajeError = consumirFlashdata('error_acceso', '');
$usuarioPrevio = consumirFlashdata('usuario_acceso', '');

// Recuperar la autenticación persistente antes de generar la cabecera y seleccionar el tema
if (!isset($_SESSION['usuario'])) {
    restaurarUsuarioRecordado();
}

$usuarioRecordado = $_SESSION['usuario'] ?? null;
$nombreMostrar = $_SESSION['nombre'] ?? '';
$ultimaVisita = $_SESSION['ultima_visita_recordada'] ?? '';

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
            <?php require(__DIR__ . '/../php/bloque_destacados.php'); ?>

            <h2>Últimos anuncios</h2>
            <p>Descubre las novedades más destacadas publicadas recientemente en HabitaQ.</p>

            <?php
            $ultimosAnuncios = obtenerUltimosAnunciosBD(5);
            if (!empty($ultimosAnuncios)):
                foreach ($ultimosAnuncios as $ad):
                    $idAd = (int)$ad['IdAnuncio'];
                    $tituloAd = htmlspecialchars($ad['Titulo'] ?? 'Anuncio');
                    $fotoAd = htmlspecialchars($ad['FPrincipal'] ?? '../img/casa1.png');
                    $altAd = htmlspecialchars($ad['Alternativo'] ?? $tituloAd);
                    $ciudadAd = htmlspecialchars($ad['Ciudad'] ?? '');
                    $paisAd = htmlspecialchars($ad['NomPais'] ?? 'España');
                    $precioNum = (float)($ad['Precio'] ?? 0);
                    $precioTexto = number_format($precioNum, 2, ',', '.') . ' €';
                    $fechaAd = !empty($ad['FRegistro']) ? date('d/m/Y', strtotime($ad['FRegistro'])) : '';
            ?>
            <a href="detalleAdd.php?id=<?= $idAd; ?>">
                <article class="anuncio">
                    <img src="<?= $fotoAd; ?>" alt="<?= $altAd; ?>" width="200">
                    <h3><?= $tituloAd; ?></h3>
                    <p><?= $ciudadAd; ?>, <?= $paisAd; ?><?= $fechaAd !== '' ? ' &bull; ' . $fechaAd : ''; ?></p>
                    <p><strong><?= $precioTexto; ?></strong></p>
                </article>
            </a>
            <?php
                endforeach;
            else:
            ?>
            <p>No hay anuncios disponibles en este momento.</p>
            <?php endif; ?>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
