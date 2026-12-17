<?php
/**
 * Bloque compartido de página principal: "Anuncio escogido" y "Consejo de compra/venta"
 * Práctica 11: PHP 5 (sistema de ficheros y JSON)
 */
require_once(__DIR__ . '/ficheros.php');

$anuncioEscogido = obtenerAnuncioEscogidoAleatorio();
$consejoDelDia   = obtenerConsejoAleatorio();
?>

<div class="bloque-destacados-p11" role="region" aria-label="Selección de expertos y consejos" style="margin-bottom: 2rem;">
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem;">
        <article style="background: var(--color-fondo); border: 1px solid var(--color-borde); border-left: 4px solid var(--color-primario); border-radius: var(--radio-borde, 8px); padding: 1.25rem;">
            <h2 style="margin-top: 0;"><i class="fa-solid fa-star" role="img" aria-label="Anuncio escogido"></i> Anuncio escogido</h2>
            <?php if ($anuncioEscogido !== null): ?>
                <div style="display: flex; gap: 1rem; align-items: flex-start; flex-wrap: wrap; margin-top: 0.75rem;">
                    <a href="detalleAdd.php?id=<?= (int)$anuncioEscogido['IdAnuncio']; ?>">
                        <img src="<?= e($anuncioEscogido['FPrincipal']); ?>" alt="<?= e($anuncioEscogido['Alternativo']); ?>" style="width: 150px; height: 110px; object-fit: cover; border-radius: 6px;">
                    </a>
                    <div style="flex: 1; min-width: 170px;">
                        <h3 style="margin-top: 0;">
                            <a href="detalleAdd.php?id=<?= (int)$anuncioEscogido['IdAnuncio']; ?>"><?= e($anuncioEscogido['Titulo']); ?></a>
                        </h3>
                        <p style="margin: 0.25rem 0;">
                            <strong><?= number_format((float)$anuncioEscogido['Precio'], 2, ',', '.'); ?> €</strong> &bull;
                            <?= e($anuncioEscogido['Ciudad']); ?>, <?= e($anuncioEscogido['NomPais']); ?>
                        </p>
                        <p style="margin: 0.5rem 0 0 0; font-style: italic;">
                            <strong><?= e($anuncioEscogido['Experto']); ?></strong> opina: &ldquo;<?= e($anuncioEscogido['Comentario']); ?>&rdquo;
                        </p>
                    </div>
                </div>
            <?php else: ?>
                <p>No existen anuncios escogidos por nuestros expertos disponibles en este momento.</p>
            <?php endif; ?>
        </article>

        <article style="background: var(--color-fondo); border: 1px solid var(--color-borde); border-left: 4px solid var(--color-primario); border-radius: var(--radio-borde, 8px); padding: 1.25rem;">
            <h2 style="margin-top: 0;"><i class="fa-solid fa-lightbulb" role="img" aria-label="Consejo"></i> Consejo de compra/venta</h2>
            <?php if ($consejoDelDia !== null): ?>
                <p style="margin-top: 0.75rem;">
                    <strong>Categoría:</strong> <?= e($consejoDelDia['categoria']); ?> &bull;
                    <strong>Importancia:</strong> <?= e($consejoDelDia['importancia']); ?>
                </p>
                <p style="margin-top: 0.5rem;"><?= e($consejoDelDia['descripcion']); ?></p>
            <?php else: ?>
                <p>No hay consejos de compra/venta disponibles en este momento.</p>
            <?php endif; ?>
        </article>
    </div>
</div>
