<?php
/**
 * Página de Resultados de Búsqueda - HabitaQ
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

$title = 'Resultados de Búsqueda';

// Recoger los filtros enviados por el formulario (GET)
$searchRapida = isset($_GET['search']) ? trim($_GET['search']) : '';
$tipoAnuncio  = isset($_GET['tipoAnuncio']) ? trim($_GET['tipoAnuncio']) : '';
$tipoVivienda = isset($_GET['tipoVivienda']) ? trim($_GET['tipoVivienda']) : '';
$ciudad       = isset($_GET['ciudad']) ? trim($_GET['ciudad']) : '';
$pais         = isset($_GET['pais']) ? trim($_GET['pais']) : '';
$precioMin    = isset($_GET['minPrice']) ? trim($_GET['minPrice']) : '';
$precioMax    = isset($_GET['maxPrice']) ? trim($_GET['maxPrice']) : '';
$fechaDesde   = isset($_GET['fechaDesde']) ? trim($_GET['fechaDesde']) : '';
$fechaHasta   = isset($_GET['fechaHasta']) ? trim($_GET['fechaHasta']) : '';

$avisosBusqueda = [];
if ($precioMin !== '' && $precioMax !== '' && is_numeric($precioMin) && is_numeric($precioMax) && (float)$precioMin > (float)$precioMax) {
    $avisosBusqueda[] = 'El precio mínimo indicado es superior al precio máximo; revisa el rango de precios.';
}
if ($fechaDesde !== '' && $fechaHasta !== '' && validarFechaYmd($fechaDesde) && validarFechaYmd($fechaHasta) && $fechaDesde > $fechaHasta) {
    $avisosBusqueda[] = 'La fecha inicial es posterior a la fecha final; revisa el rango de fechas.';
}

// Ejecución de la búsqueda correspondiente contra la Base de Datos
if ($searchRapida !== '') {
    $resultados = buscarAnunciosRapidaBD($searchRapida);
} elseif ($tipoAnuncio !== '' || $tipoVivienda !== '' || $ciudad !== '' || $pais !== '' || $precioMin !== '' || $precioMax !== '' || $fechaDesde !== '' || $fechaHasta !== '') {
    $filtros = [
        'tipoAnuncio' => $tipoAnuncio,
        'tipoVivienda' => $tipoVivienda,
        'ciudad' => $ciudad,
        'pais' => $pais,
        'precioMin' => $precioMin,
        'precioMax' => $precioMax,
        'fechaDesde' => $fechaDesde,
        'fechaHasta' => $fechaHasta
    ];
    $resultados = buscarAnunciosAvanzadaBD($filtros);
} else {
    $resultados = obtenerUltimosAnunciosBD(10);
}

$totalResultados = count($resultados);

// Mapear IDs a nombres legibles para el resumen de criterios
$nombreTipoAnuncio = $tipoAnuncio;
if ($tipoAnuncio !== '') {
    foreach (obtenerTiposAnunciosBD() as $ta) {
        if ((string)$ta['IdTAnuncio'] === $tipoAnuncio) {
            $nombreTipoAnuncio = $ta['NomTAnuncio'];
            break;
        }
    }
}
$nombreTipoVivienda = $tipoVivienda;
if ($tipoVivienda !== '') {
    foreach (obtenerTiposViviendasBD() as $tv) {
        if ((string)$tv['IdTVivienda'] === $tipoVivienda) {
            $nombreTipoVivienda = $tv['NomTVivienda'];
            break;
        }
    }
}
$nombrePais = $pais;
if ($pais !== '') {
    foreach (obtenerPaisesBD() as $p) {
        if ((string)$p['IdPais'] === $pais) {
            $nombrePais = $p['NomPais'];
            break;
        }
    }
}

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section style="background-color: var(--color-superficie); border-left: 4px solid var(--color-primario);">
            <h2><i class="fa-solid fa-filter" role="img" aria-label="Filtros"></i> Criterios de búsqueda aplicados</h2>
            <?php if (!empty($avisosBusqueda)): ?>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 0.85rem 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1rem;">
                    <ul>
                        <?php foreach ($avisosBusqueda as $av): ?>
                            <li><?= e($av); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>
            <p>Se muestran los resultados correspondientes a los siguientes criterios seleccionados:</p>

            <ul style="line-height: 1.8;">
                <?php if ($searchRapida !== ''): ?>
                    <li>Término de búsqueda rápida: <strong><?= e($searchRapida); ?></strong></li>
                <?php endif; ?>
                <?php if ($tipoAnuncio !== ''): ?>
                    <li>Tipo de anuncio: <strong><?= e($nombreTipoAnuncio); ?></strong></li>
                <?php endif; ?>
                <?php if ($tipoVivienda !== ''): ?>
                    <li>Tipo de vivienda: <strong><?= e($nombreTipoVivienda); ?></strong></li>
                <?php endif; ?>
                <?php if ($ciudad !== ''): ?>
                    <li>Ciudad: <strong><?= e($ciudad); ?></strong></li>
                <?php endif; ?>
                <?php if ($pais !== ''): ?>
                    <li>País: <strong><?= e($nombrePais); ?></strong></li>
                <?php endif; ?>
                <?php if ($precioMin !== '' || $precioMax !== ''): ?>
                    <li>Rango de precio: <strong><?= e($precioMin ?: '0'); ?> €</strong> hasta <strong><?= e($precioMax ? $precioMax . ' €' : 'Sin límite'); ?></strong></li>
                <?php endif; ?>
                <?php if ($fechaDesde !== '' || $fechaHasta !== ''): ?>
                    <li>Rango de fechas: <strong><?= e($fechaDesde ?: 'Inicio'); ?></strong> hasta <strong><?= e($fechaHasta ?: 'Hoy'); ?></strong></li>
                <?php endif; ?>
                <?php if ($searchRapida === '' && $tipoAnuncio === '' && $tipoVivienda === '' && $ciudad === '' && $pais === '' && $precioMin === '' && $precioMax === '' && $fechaDesde === '' && $fechaHasta === ''): ?>
                    <li>Listado general de inmuebles disponibles ordenados por fecha reciente.</li>
                <?php endif; ?>
            </ul>
        </section>

        <section>
            <h2>Inmuebles encontrados</h2>
            <p>Se han encontrado <strong><?= $totalResultados; ?></strong> inmueble(s) disponible(s) según los criterios consultados:</p>

            <?php if (!empty($resultados)): ?>
                <?php foreach ($resultados as $anuncio):
                    $idAd = (int)$anuncio['IdAnuncio'];
                    $tituloAd = htmlspecialchars($anuncio['Titulo'] ?? 'Anuncio');
                    $fotoAd = htmlspecialchars($anuncio['FPrincipal'] ?? '../img/casa1.png');
                    $altAd = htmlspecialchars($anuncio['Alternativo'] ?? $tituloAd);
                    $ciudadAd = htmlspecialchars($anuncio['Ciudad'] ?? '');
                    $paisAd = htmlspecialchars($anuncio['NomPais'] ?? 'España');
                    $precioNum = (float)($anuncio['Precio'] ?? 0);
                    $precioTexto = number_format($precioNum, 2, ',', '.') . ' €';
                    $fechaAd = !empty($anuncio['FRegistro']) ? date('d/m/Y', strtotime($anuncio['FRegistro'])) : '';
                ?>
                <a href="detalleAdd.php?id=<?= $idAd; ?>">
                    <article class="anuncio">
                        <img src="<?= $fotoAd; ?>" alt="<?= $altAd; ?>" width="200">
                        <h3><?= $tituloAd; ?></h3>
                        <p><?= $ciudadAd; ?>, <?= $paisAd; ?><?= $fechaAd !== '' ? ' &bull; ' . $fechaAd : ''; ?></p>
                        <p><strong><?= $precioTexto; ?></strong></p>
                    </article>
                </a>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="padding: 1.5rem; background: var(--color-superficie); border: 1px solid var(--color-borde); border-radius: var(--radio-borde);">
                    No se han encontrado inmuebles que coincidan con los criterios especificados.
                </p>
            <?php endif; ?>

            <div style="margin-top: 1.5rem;">
                <p>
                    <a href="formBusqueda.php" class="conBorde">
                        <i class="fa-solid fa-sliders" role="img" aria-label="Modificar"></i> Modificar criterios de búsqueda
                    </a>
                </p>
            </div>
        </section>
    </main>
<?php
require_once(__DIR__ . '/../php/pie.php');
?>
