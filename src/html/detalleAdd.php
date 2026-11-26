<?php
/**
 * Página Detalle de Anuncio - HabitaQ
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($id <= 0) {
    $id = 1;
}

$anuncio = obtenerDetalleAnuncioBD($id);

// Si la base de datos no está disponible o el anuncio no existe, usar el repositorio mockeado
if (!$anuncio) {
    $anuncios = require(__DIR__ . '/../php/datos_anuncios.php');
    $clave = ($id % 2 === 0) ? 'par' : 'impar';
    $anuncioMock = $anuncios[$clave];
    $anuncio = [
        'IdAnuncio' => $id,
        'Titulo' => $anuncioMock['titulo'],
        'TipoAnuncio' => $anuncioMock['tipoAnuncio'],
        'TipoVivienda' => $anuncioMock['tipoVivienda'],
        'Precio' => $anuncioMock['precio_num'] ?? 285000,
        'Ciudad' => $anuncioMock['ciudad'],
        'NomPais' => $anuncioMock['pais'],
        'Descripcion' => $anuncioMock['descripcion'],
        'Superficie' => 180,
        'NHabitaciones' => $anuncioMock['habitaciones'],
        'NBanyos' => $anuncioMock['banos'],
        'Planta' => 2,
        'Anyo' => $anuncioMock['anyo'],
        'FPrincipal' => $anuncioMock['fotoPrincipal'],
        'Alternativo' => $anuncioMock['titulo'],
        'FRegistro' => '2026-09-15 10:00:00',
        'UsuarioId' => ($id % 2 === 0) ? 1 : 2,
        'NomUsuario' => $anuncioMock['usuario_login'],
        'Fotos' => array_map(function($f, $i) {
            return ['IdFoto' => $i+1, 'Foto' => $f, 'Titulo' => 'Foto ' . ($i+1), 'Alternativo' => 'Fotografía del inmueble'];
        }, $anuncioMock['miniaturas'], array_keys($anuncioMock['miniaturas']))
    ];
}

registrarAnuncioVisitado($id);

$title = 'Detalle: ' . $anuncio['Titulo'];
$esRegistrado = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <article>
            <header>
                <p>Tipo de anuncio: <strong><?= e($anuncio['TipoAnuncio']); ?></strong></p>
                <p>Tipo de vivienda: <strong><?= e($anuncio['TipoVivienda']); ?></strong></p>
                <p>Identificador: <strong>#<?= $id; ?></strong></p>
            </header>

            <img src="<?= e($anuncio['FPrincipal']); ?>" alt="<?= e($anuncio['Alternativo'] ?: $anuncio['Titulo']); ?>" width="400">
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
                <p><strong>Galería de fotografías:</strong></p>
                <p>
                    <?php foreach ($anuncio['Fotos'] as $idx => $foto): ?>
                        <a href="verFotos.php?id=<?= $id; ?>" title="<?= e($foto['Titulo'] ?: 'Ver fotos'); ?>">
                            <img src="<?= e($foto['Foto']); ?>" alt="<?= e($foto['Alternativo'] ?: 'Foto miniatura'); ?>" width="76" height="56" style="display: inline-block; margin-right: 0.5rem; object-fit: cover; border-radius: 4px;">
                        </a>
                    <?php endforeach; ?>
                </p>
                <p>
                    <a href="verFotos.php?id=<?= $id; ?>" class="conBorde">
                        <i class="fa-solid fa-images" role="img" aria-label="Fotos"></i> Ver galería completa (<?= count($anuncio['Fotos']); ?> fotos)
                    </a>
                </p>
            <?php endif; ?>

            <p>
                Propietario / Anunciante:
                <a href="perfilUsuario.php?id=<?= (int)$anuncio['UsuarioId']; ?>" style="font-weight: bold; text-decoration: underline;">
                    <?= e($anuncio['NomUsuario']); ?>
                </a>
            </p>

            <div class="acciones-detalle" style="margin-top: 2rem; display: flex; gap: 1rem; flex-wrap: wrap; align-items: center;">
                <a href="mensaje.php?id=<?= $id; ?>" class="conBorde">
                    <i class="fa-solid fa-envelope" role="img" aria-label="Mensaje"></i> Contactar con el anunciante
                </a>
                <a href="resultadoBusqueda.php" class="conBorde">
                    <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver a los resultados
                </a>
            </div>
        </article>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
