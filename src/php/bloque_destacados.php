<?php
/**
 * Bloque compartido de página principal: "Anuncio escogido" y "Consejo de compra/venta"
 * Práctica 11: PHP 5 (sistema de ficheros y JSON)
 */
require_once(__DIR__ . '/ficheros.php');

$anuncioEscogido = obtenerAnuncioEscogidoAleatorio();
$consejoDelDia   = obtenerConsejoAleatorio();
?>

<div class="bloque-destacados-p11" role="region" aria-label="Selección de expertos y consejos">
    <div class="destacados-grid">
        <div class="destacado-card destacado-anuncio">
            <div class="destacado-cabecera">
                <span class="destacado-etiqueta"><i class="fa-solid fa-star" role="img" aria-label="Destacado"></i> Anuncio escogido</span>
            </div>
            <?php if ($anuncioEscogido !== null): ?>
                <div class="destacado-cuerpo">
                    <a href="detalleAdd.php?id=<?= (int)$anuncioEscogido['IdAnuncio']; ?>" class="destacado-thumb-link">
                        <img src="<?= e($anuncioEscogido['FPrincipal']); ?>" alt="<?= e($anuncioEscogido['Alternativo']); ?>" class="destacado-thumb">
                    </a>
                    <div class="destacado-info">
                        <h3 class="destacado-titulo">
                            <a href="detalleAdd.php?id=<?= (int)$anuncioEscogido['IdAnuncio']; ?>"><?= e($anuncioEscogido['Titulo']); ?></a>
                        </h3>
                        <p class="destacado-meta">
                            <strong class="destacado-precio"><?= number_format((float)$anuncioEscogido['Precio'], 2, ',', '.'); ?> €</strong>
                            &bull; <?= e($anuncioEscogido['Ciudad']); ?>, <?= e($anuncioEscogido['NomPais']); ?>
                        </p>
                        <p class="destacado-opinion">
                            <strong><?= e($anuncioEscogido['Experto']); ?>:</strong> &ldquo;<?= e($anuncioEscogido['Comentario']); ?>&rdquo;
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <p class="destacado-vacio">No existen anuncios escogidos por nuestros expertos disponibles en este momento.</p>
            <?php endif; ?>
        </div>

        <div class="destacado-card destacado-consejo">
            <div class="destacado-cabecera">
                <span class="destacado-etiqueta"><i class="fa-solid fa-lightbulb" role="img" aria-label="Consejo"></i> Consejo de compra/venta</span>
                <?php if ($consejoDelDia !== null): ?>
                    <div class="destacado-badges">
                        <span class="destacado-badge"><?= e($consejoDelDia['categoria']); ?></span>
                        <span class="destacado-badge destacado-badge-imp">Importancia: <?= e($consejoDelDia['importancia']); ?></span>
                    </div>
                <?php endif; ?>
            </div>
            <?php if ($consejoDelDia !== null): ?>
                <p class="destacado-texto"><?= e($consejoDelDia['descripcion']); ?></p>
            <?php else: ?>
                <p class="destacado-vacio">No hay consejos de compra/venta disponibles en este momento.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
