<?php
/**
 * Página "Mis anuncios" - HabitaQ
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$misAnuncios = obtenerAnunciosUsuarioBD($usuarioActual);
$totalAnuncios = count($misAnuncios);
$title = 'Mis Anuncios Publicados';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <header>
            <div>
                <h2><i class="fa-solid fa-list-check" role="img" aria-label="Anuncios"></i> Mis anuncios publicados</h2>
                <p>Gestiona las propiedades que tienes activas en el portal.</p>
            </div>
            <a href="crearAnuncio.php" class="conBorde"><i class="fa-solid fa-plus" role="img" aria-label="Crear"></i> Publicar nuevo anuncio</a>
        </header>

        <section>
            <h3>Inmuebles registrados a tu nombre</h3>
            <p>Se muestran los anuncios asociados a tu cuenta (<strong><?= e($usuarioActual); ?></strong>). Total de anuncios publicados: <strong><?= $totalAnuncios; ?></strong>.</p>

            <?php if ($totalAnuncios > 0): ?>
                <table style="width: 100%; margin-top: 1rem;">
                    <caption>Listado de propiedades publicadas</caption>
                    <thead>
                        <tr>
                            <th scope="col">Foto</th>
                            <th scope="col">Título</th>
                            <th scope="col">Ubicación</th>
                            <th scope="col">Precio</th>
                            <th scope="col">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($misAnuncios as $ad):
                            $idAd = (int)$ad['IdAnuncio'];
                        ?>
                            <tr>
                                <td style="width: 110px;">
                                    <img src="<?= e($ad['FPrincipal'] ?: '../img/casa1.png'); ?>" alt="<?= e($ad['Alternativo'] ?: $ad['Titulo']); ?>" width="90" style="border-radius: 4px; object-fit: cover; height: 60px;">
                                </td>
                                <td>
                                    <strong><?= e($ad['Titulo']); ?></strong><br>
                                    <small><?= e($ad['NomTAnuncio']); ?> &bull; <?= e($ad['NomTVivienda']); ?></small>
                                </td>
                                <td><?= e($ad['Ciudad']); ?>, <?= e($ad['NomPais']); ?></td>
                                <td><strong><?= number_format((float)$ad['Precio'], 2, ',', '.'); ?> €</strong></td>
                                <td>
                                    <a href="verAnuncio.php?id=<?= $idAd; ?>" class="conBorde" style="display: inline-block; margin-bottom: 0.35rem;"><i class="fa-solid fa-eye" role="img" aria-label="Ver"></i> Ver detalle</a>
                                    <a href="modificarAnuncio.php?id=<?= $idAd; ?>" class="conBorde" style="display: inline-block; margin-bottom: 0.35rem;"><i class="fa-solid fa-pen-to-square" role="img" aria-label="Modificar"></i> Modificar</a>
                                    <a href="anadirFoto.php?id=<?= $idAd; ?>" class="conBorde" style="display: inline-block; margin-bottom: 0.35rem;"><i class="fa-solid fa-camera" role="img" aria-label="Foto"></i> Añadir foto</a>
                                    <a href="mensajesAnuncio.php?id=<?= $idAd; ?>" class="conBorde" style="display: inline-block; margin-bottom: 0.35rem;"><i class="fa-solid fa-envelope" role="img" aria-label="Mensajes"></i> Mensajes</a>
                                    <a href="eliminarAnuncio.php?id=<?= $idAd; ?>" class="conBorde" style="display: inline-block;"><i class="fa-solid fa-trash" role="img" aria-label="Eliminar"></i> Eliminar</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p style="padding: 1.5rem; background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde);">
                    Todavía no has publicado ningún anuncio en HabitaQ.
                </p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                <a href="menuUsuario.php" class="conBorde"><i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Panel de usuario</a>
                <a href="crearAnuncio.php" class="conBorde"><i class="fa-solid fa-plus" role="img" aria-label="Crear"></i> Publicar nuevo anuncio</a>
            </div>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
