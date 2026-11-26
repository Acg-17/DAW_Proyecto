<?php
/**
 * Página Ver Fotos - HabitaQ (Pública Restringida / Privada)
 * Muestra la información básica del anuncio y todas las fotografías asociadas.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($id <= 0) {
    $id = 1;
}

$anuncio = obtenerFotosAnuncioBD($id);

// Fallback en caso de que la BD no esté activa o el anuncio no exista
if (!$anuncio) {
    $anuncio = [
        'IdAnuncio' => $id,
        'Titulo' => 'Anuncio #' . $id,
        'FPrincipal' => '../img/casa1.png',
        'Alternativo' => 'Fotografía principal del inmueble',
        'Precio' => 285000,
        'Ciudad' => 'Alicante',
        'NomPais' => 'España',
        'NomTVivienda' => 'Vivienda',
        'NomTAnuncio' => 'Venta',
        'Fotos' => [
            ['IdFoto' => 1, 'Titulo' => 'Fachada exterior', 'Foto' => '../img/casa1.png', 'Alternativo' => 'Fachada exterior del inmueble con iluminación natural'],
            ['IdFoto' => 2, 'Titulo' => 'Salón principal', 'Foto' => '../img/casa2.png', 'Alternativo' => 'Salón principal amplio y diáfano'],
            ['IdFoto' => 3, 'Titulo' => 'Cocina equipada', 'Foto' => '../img/casa3.png', 'Alternativo' => 'Cocina moderna con encimera e iluminación led'],
            ['IdFoto' => 4, 'Titulo' => 'Dormitorio principal', 'Foto' => '../img/casa4.png', 'Alternativo' => 'Dormitorio espacioso con armarios empotrados'],
            ['IdFoto' => 5, 'Titulo' => 'Terraza y vistas', 'Foto' => '../img/casa5.png', 'Alternativo' => 'Terraza exterior con vistas despejadas']
        ]
    ];
}

$totalFotos = count($anuncio['Fotos'] ?? []);
$title = 'Fotografías: ' . $anuncio['Titulo'];
$esRegistrado = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <article>
            <header>
                <div>
                    <h2><i class="fa-solid fa-images" role="img" aria-label="Fotos"></i> Galería fotográfica</h2>
                    <p>Inmueble: <strong><?= e($anuncio['Titulo']); ?></strong> (#<?= $id; ?>)</p>
                </div>
                <div>
                    <a href="detalleAdd.php?id=<?= $id; ?>" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver al detalle del anuncio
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
                    Total de fotografías registradas: <strong><?= $totalFotos; ?></strong> foto(s)
                </p>
            </section>

            <section>
                <h3>Listado completo de imágenes</h3>

                <?php if ($totalFotos > 0): ?>
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 1.5rem; margin-top: 1rem;">
                        <?php foreach ($anuncio['Fotos'] as $idx => $foto):
                            $rutaFoto = htmlspecialchars($foto['Foto'] ?? '../img/casa1.png');
                            $tituloFoto = htmlspecialchars($foto['Titulo'] ?? ('Fotografía #' . ($idx + 1)));
                            $altFoto = htmlspecialchars($foto['Alternativo'] ?? $tituloFoto);
                        ?>
                            <div style="background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde); padding: 1rem; text-align: center; box-shadow: var(--sombra-tarjeta);">
                                <img src="<?= $rutaFoto; ?>" alt="<?= $altFoto; ?>" style="width: 100%; height: 210px; object-fit: cover; border-radius: var(--radio-borde-sm);" loading="lazy">
                                <h4 style="margin: 0.75rem 0 0.25rem 0; font-size: 1.05rem;"><?= $tituloFoto; ?></h4>
                                <p style="font-size: 0.85rem; color: var(--color-texto-suave); margin: 0;"><?= $altFoto; ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="padding: 1.5rem; background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde);">
                        Este anuncio no contiene fotografías adicionales registradas.
                    </p>
                <?php endif; ?>

                <div style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="detalleAdd.php?id=<?= $id; ?>" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a la ficha de anuncio
                    </a>
                    <a href="resultadoBusqueda.php" class="conBorde">
                        <i class="fa-solid fa-magnifying-glass" role="img" aria-label="Buscar"></i> Explorar otros inmuebles
                    </a>
                </div>
            </section>
        </article>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
