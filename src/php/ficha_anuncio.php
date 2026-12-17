<?php
/**
 * Parcial compartido para mostrar la ficha completa de un anuncio.
 * Variables esperadas:
 * - $id (int)
 * - $anuncio (array)
 * - $esVistaPrivada (bool)
 */
$urlGaleria = !empty($esVistaPrivada) ? 'verFotosPrivado.php?id=' . (int)$id : 'verFotos.php?id=' . (int)$id;
?>
<article>
    <header>
        <p>Tipo de anuncio: <strong><?= e($anuncio['TipoAnuncio']); ?></strong></p>
        <p>Tipo de vivienda: <strong><?= e($anuncio['TipoVivienda']); ?></strong></p>
        <p>Identificador: <strong>#<?= (int)$id; ?></strong></p>
    </header>

    <img src="<?= e(!empty($anuncio['FPrincipal']) ? $anuncio['FPrincipal'] : '../img/casa1.png'); ?>" alt="<?= e($anuncio['Alternativo'] ?: $anuncio['Titulo']); ?>" width="400">
    <h2><?= e($anuncio['Titulo']); ?></h2>
    <h3>Precio: <?= number_format((float)$anuncio['Precio'], 2, ',', '.'); ?> €</h3>

    <p><strong>Descripción:</strong> <?= e($anuncio['Descripcion']); ?></p>
    <p><?= date('d/m/Y', strtotime($anuncio['FRegistro'])); ?> &bull; <?= e($anuncio['Ciudad']); ?>, <?= e($anuncio['NomPais']); ?></p>

    <p><strong>Características del inmueble:</strong></p>
    <ul>
        <li>Superficie: <strong><?= e($anuncio['Superficie']); ?> m²</strong></li>
        <li>Número de habitaciones: <strong><?= e($anuncio['NHabitaciones']); ?></strong></li>
        <li>Número de baños: <strong><?= e($anuncio['NBanyos']); ?></strong></li>
        <li>Planta: <strong><?= e($anuncio['Planta']); ?>ª</strong></li>
        <li>Año de construcción: <strong><?= e($anuncio['Anyo']); ?></strong></li>
    </ul>

    <?php if (!empty($anuncio['Fotos'])): ?>
        <div style="margin: 1.25rem 0;">
            <div style="display: flex; flex-wrap: wrap; gap: 0.5rem; margin-bottom: 0.75rem;">
                <?php foreach ($anuncio['Fotos'] as $foto): ?>
                    <a href="<?= e($urlGaleria); ?>" title="<?= e($foto['Titulo'] ?: 'Ver fotos'); ?>">
                        <img src="<?= e($foto['Foto']); ?>" alt="<?= e($foto['Alternativo'] ?: 'Foto miniatura'); ?>" width="76" height="56" style="display: block; object-fit: cover; border-radius: 4px;">
                    </a>
                <?php endforeach; ?>
            </div>
            <a href="<?= e($urlGaleria); ?>" class="conBorde">
                <i class="fa-solid fa-images" role="img" aria-label="Fotos"></i> Ver galería completa (<?= count($anuncio['Fotos']); ?> fotos)
            </a>
        </div>
    <?php endif; ?>

    <p>
        Propietario / Anunciante:
        <a href="perfilUsuario.php?id=<?= (int)$anuncio['UsuarioId']; ?>" style="font-weight: bold; text-decoration: underline;">
            <?= e($anuncio['NomUsuario']); ?>
        </a>
    </p>

    <?php if (!empty($esVistaPrivada)): ?>
        <div class="acciones-gestion-anuncio" style="margin-top: 1.75rem; padding-top: 1.25rem; border-top: 1px solid var(--color-borde);">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 0.75rem; margin-bottom: 1rem;">
                <a href="modificarAnuncio.php?id=<?= (int)$id; ?>" class="conBorde" style="text-align: center; justify-content: center;">
                    <i class="fa-solid fa-pen-to-square" role="img" aria-label="Modificar"></i> Modificar anuncio
                </a>
                <a href="anadirFoto.php?id=<?= (int)$id; ?>" class="conBorde" style="text-align: center; justify-content: center;">
                    <i class="fa-solid fa-camera" role="img" aria-label="Añadir foto"></i> Añadir foto
                </a>
                <a href="mensajesAnuncio.php?id=<?= (int)$id; ?>" class="conBorde" style="text-align: center; justify-content: center;">
                    <i class="fa-solid fa-envelope-open-text" role="img" aria-label="Mensajes"></i> Ver mensajes
                </a>
                <a href="eliminarAnuncio.php?id=<?= (int)$id; ?>" class="conBorde" style="text-align: center; justify-content: center;">
                    <i class="fa-solid fa-trash" role="img" aria-label="Eliminar"></i> Eliminar anuncio
                </a>
            </div>
            <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;">
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-arrow-left" role="img" aria-label="Mis Anuncios"></i> Volver a mis anuncios
                </a>
                <a href="menuUsuario.php" class="conBorde">
                    <i class="fa-solid fa-user" role="img" aria-label="Perfil"></i> Panel de usuario
                </a>
            </div>
        </div>
    <?php else: ?>
        <div class="acciones-detalle" style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
            <?php
                $usuarioLogueado = $_SESSION['usuario'] ?? '';
                $esPropioAnuncio = ($usuarioLogueado !== '' && strcasecmp($usuarioLogueado, (string)($anuncio['NomUsuario'] ?? '')) === 0);
            ?>
            <?php if (!$esPropioAnuncio): ?>
                <a href="mensaje.php?id=<?= (int)$id; ?>" class="conBorde">
                    <i class="fa-solid fa-envelope" role="img" aria-label="Mensaje"></i> Contactar con el anunciante
                </a>
            <?php else: ?>
                <a href="verAnuncio.php?id=<?= (int)$id; ?>" class="conBorde">
                    <i class="fa-solid fa-gear" role="img" aria-label="Gestionar"></i> Gestionar mi anuncio
                </a>
            <?php endif; ?>
            <a href="resultadoBusqueda.php" class="conBorde">
                <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a los resultados
            </a>
        </div>
    <?php endif; ?>
</article>
