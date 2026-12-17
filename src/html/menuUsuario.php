<?php
/**
 * Página de Menú de Usuario Registrado - HabitaQ
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/ficheros.php');

// Buscar datos del usuario autenticado en BD o respaldo estático
$datosUsuario = buscarUsuarioPorLogin($usuarioActual);
if ($datosUsuario === null) {
    $datosUsuario = [
        'usuario'    => $usuarioActual,
        'nombre'     => $usuarioActual,
        'email'      => '',
        'sexo'       => 'Hombre',
        'nacimiento' => '',
        'ciudad'     => '',
        'pais'       => 'España',
        'foto'       => RUTA_ICONO_USUARIO_DEFECTO
    ];
}

$fotoPerfilUrl = obtenerUrlFotoPerfil($datosUsuario['foto'] ?? null);
$title = 'Mi Perfil - ' . $datosUsuario['nombre'];
$esRegistrado = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section id="userSection">
            <h2><i class="fa-solid fa-id-card" role="img" aria-label="Perfil"></i> <?= obtenerSaludoHorario($datosUsuario['nombre']); ?></h2>
            <p style="color: var(--color-texto-suave); margin-bottom: 1rem;">Información detallada de tu cuenta y opciones de gestión personal.</p>

            <article>
                <img src="<?= e($fotoPerfilUrl); ?>" alt="Foto de perfil de <?= e($datosUsuario['nombre']); ?>" class="avatar-usuario" style="width: 120px; height: 120px; max-width: 120px; max-height: 120px; aspect-ratio: 1 / 1; object-fit: cover; border-radius: 50%; border: 3px solid var(--color-primario); display: block; margin-bottom: 1rem;">
                <p>Usuario: <strong><?= e($datosUsuario['usuario']); ?></strong></p>
                <p>Correo electrónico: <strong><?= e($datosUsuario['email']); ?></strong></p>
                <p>Sexo: <strong><?= e($datosUsuario['sexo']); ?></strong></p>
                <p>Fecha de nacimiento: <strong><?= e($datosUsuario['nacimiento']); ?></strong></p>
                <p>Ubicación: <strong><?= e(($datosUsuario['ciudad'] ?? '') !== '' ? $datosUsuario['ciudad'] : 'No indicada'); ?>, <?= e(($datosUsuario['pais'] ?? '') !== '' ? $datosUsuario['pais'] : 'No indicado'); ?></strong></p>
            </article>
        </section>

        <section id="panelAcciones">
            <h2><i class="fa-solid fa-compass" role="img" aria-label="Opciones"></i> Panel de Gestión</h2>
            <p>
                <a href="misDatos.php" class="conBorde"><i class="fa-solid fa-user-gear" role="img" aria-label="Mis datos"></i> Mis datos</a>
                <a href="configurar.php" class="conBorde"><i class="fa-solid fa-palette" role="img" aria-label="Configurar"></i> Configurar estilo</a>
                <a href="crearAnuncio.php" class="conBorde"><i class="fa-solid fa-circle-plus" role="img" aria-label="Crear"></i> Publicar nuevo anuncio</a>
                <a href="misAnuncios.php" class="conBorde"><i class="fa-solid fa-list-check" role="img" aria-label="Mis Anuncios"></i> Mis anuncios</a>
                <a href="anadirFoto.php" class="conBorde"><i class="fa-solid fa-camera" role="img" aria-label="Fotos"></i> Añadir foto a anuncio</a>
                <a href="misMensajes.php" class="conBorde"><i class="fa-solid fa-envelope" role="img" aria-label="Mensajes"></i> Centro de mensajes</a>
                <a href="solicitarFolleto.php" class="conBorde"><i class="fa-solid fa-book-open" role="img" aria-label="Folleto"></i> Solicitar folleto impreso</a>
                <a href="darmeDeBaja.php" class="conBorde"><i class="fa-solid fa-user-xmark" role="img" aria-label="Baja"></i> Darse de baja</a>
            </p>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
