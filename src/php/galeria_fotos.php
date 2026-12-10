<?php
/**
 * Parcial compartido para la galería de fotografías de un anuncio.
 * Variables esperadas:
 * - $id (int)
 * - $anuncio (array con datos del anuncio y 'Fotos')
 * - $totalFotos (int)
 * - $urlVolver (string)
 * - $textoVolver (string)
 * - $esVistaPrivada (bool)
 */
?>
<article>
    <header>
        <div>
            <h2><i class="fa-solid fa-images" role="img" aria-label="Fotos"></i> Galería fotográfica</h2>
            <p>Inmueble: <strong><?= e($anuncio['Titulo']); ?></strong> (#<?= (int)$id; ?>)</p>
        </div>
        <div>
            <a href="<?= e($urlVolver); ?>" class="conBorde">
                <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> <?= e($textoVolver); ?>
            </a>
        </div>
    </header>

    <section style="background-color: var(--color-superficie); border-left: 4px solid var(--color-primario); margin-bottom: 2rem;">
        <h3>Información básica del inmueble</h3>
        <p>
            <strong><?= e($anuncio['NomTVivienda'] ?? 'Vivienda'); ?></strong> en <strong><?= e($anuncio['NomTAnuncio'] ?? 'Venta'); ?></strong> &bull;
            <?= e($anuncio['Ciudad'] ?? ''); ?>, <?= e($anuncio['NomPais'] ?? 'España'); ?> &bull;
            Precio: <strong><?= number_format((float)($anuncio['Precio'] ?? 0), 2, ',', '.'); ?> €</strong>
        </p>
        <p>
            Total de fotografías registradas: <strong><?= (int)$totalFotos; ?></strong> foto(s)
        </p>
    </section>

    <section>
        <h3>Listado completo de imágenes</h3>

        <?php if ($totalFotos > 0): ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-top: 1rem;">
                <?php foreach ($anuncio['Fotos'] as $idx => $foto):
                    $rutaFoto = e($foto['Foto'] ?? '../img/casa1.png');
                    $tituloFoto = e($foto['Titulo'] ?? ('Fotografía #' . ($idx + 1)));
                    $altFoto = e($foto['Alternativo'] ?? $tituloFoto);
                ?>
                    <div style="background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde); padding: 1rem; text-align: center; box-shadow: var(--sombra-tarjeta);">
                        <img src="<?= $rutaFoto; ?>" alt="<?= $altFoto; ?>" style="width: 100%; height: 210px; object-fit: cover; border-radius: var(--radio-borde-sm);" loading="lazy">
                        <h4 style="margin: 0.75rem 0 0.25rem 0; font-size: 1.05rem;"><?= $tituloFoto; ?></h4>
                        <p style="font-size: 0.85rem; color: var(--color-texto-suave); margin: 0;"><?= $altFoto; ?></p>
                        <?php if (!empty($esVistaPrivada) && !empty($foto['IdFoto'])): ?>
                            <p style="margin-top: 0.75rem; margin-bottom: 0;">
                                <a href="eliminarFoto.php?id=<?= (int)$foto['IdFoto']; ?>" class="conBorde" style="display: inline-block; font-size: 0.85rem;">
                                    <i class="fa-solid fa-trash" role="img" aria-label="Eliminar"></i> Eliminar foto
                                </a>
                            </p>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p style="padding: 1.5rem; background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde);">
                Este anuncio no contiene fotografías adicionales registradas.
            </p>
        <?php endif; ?>

        <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
            <a href="<?= e($urlVolver); ?>" class="conBorde">
                <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> <?= e($textoVolver); ?>
            </a>
            <?php if (!empty($esVistaPrivada)): ?>
                <a href="anadirFoto.php?id=<?= (int)$id; ?>" class="conBorde">
                    <i class="fa-solid fa-camera" role="img" aria-label="Añadir foto"></i> Añadir nueva foto a este anuncio
                </a>
                <a href="misAnuncios.php" class="conBorde">
                    <i class="fa-solid fa-list-check" role="img" aria-label="Mis anuncios"></i> Volver a mis anuncios
                </a>
            <?php else: ?>
                <a href="resultadoBusqueda.php" class="conBorde">
                    <i class="fa-solid fa-magnifying-glass" role="img" aria-label="Buscar"></i> Explorar otros inmuebles
                </a>
            <?php endif; ?>
        </div>
    </section>
</article>
