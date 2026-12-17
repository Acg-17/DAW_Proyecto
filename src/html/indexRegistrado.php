<?php
/**
 * Página principal para usuario registrado - HabitaQ
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$datosUsuario = buscarUsuarioPorLogin($usuarioActual);
$nombreMostrar = $datosUsuario['nombre'] ?? $usuarioActual;

$title = 'Inicio (Usuario Registrado)';
$esRegistrado = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <header>
            <p>Bienvenido/a, <strong><?= e($nombreMostrar); ?></strong> (<a href="logout.php">Salir</a>)</p>
            <form method="get" action="resultadoBusqueda.php">
                <input type="search" name="search" id="search" placeholder="Buscar por ciudad, zona..." aria-label="Buscar viviendas">
                <input type="submit" value="Buscar &rarr;" id="searchSubmit">
            </form>
        </header>

        <section>
            <?php require(__DIR__ . '/../php/bloque_destacados.php'); ?>

            <h2>Últimos anuncios publicados</h2>
            <p>Listado actualizado de inmuebles disponibles en HabitaQ.</p>

            <?php
            $ultimosAnuncios = obtenerUltimosAnunciosBD(5);
            if (!empty($ultimosAnuncios)):
                foreach ($ultimosAnuncios as $ad):
                    $idAd = (int)$ad['IdAnuncio'];
                    $tituloAd = e($ad['Titulo'] ?? 'Anuncio');
                    $fotoAd = e($ad['FPrincipal'] ?? '../img/casa1.png');
                    $altAd = e($ad['Alternativo'] ?? $tituloAd);
                    $ciudadAd = e($ad['Ciudad'] ?? '');
                    $paisAd = e($ad['NomPais'] ?? 'España');
                    $precioTexto = number_format((float)($ad['Precio'] ?? 0), 2, ',', '.') . ' €';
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
