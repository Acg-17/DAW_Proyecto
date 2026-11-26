<?php
/**
 * Formulario de Búsqueda Avanzada - HabitaQ
 */
require_once(__DIR__ . '/../php/funciones.php');
iniciarSesionSegura();

$title = 'Búsqueda Avanzada';

$paisesBD = obtenerPaisesBD();
$tiposAnunciosBD = obtenerTiposAnunciosBD();
$tiposViviendasBD = obtenerTiposViviendasBD();

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <section>
            <h2><i class="fa-solid fa-sliders" role="img" aria-label="Filtros"></i> Búsqueda Avanzada de Inmuebles</h2>
            <p>Filtra según tus preferencias para encontrar el inmueble que mejor se adapte a tus necesidades.</p>

            <form method="get" action="resultadoBusqueda.php" novalidate>

                <label for="tipoAnuncio">Tipo de anuncio</label>
                <select name="tipoAnuncio" id="tipoAnuncio">
                    <option value="">Todos los anuncios</option>
                    <?php foreach ($tiposAnunciosBD as $ta): ?>
                        <option value="<?= (int)$ta['IdTAnuncio']; ?>"><?= htmlspecialchars($ta['NomTAnuncio']); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="tipoVivienda">Tipo de vivienda</label>
                <select name="tipoVivienda" id="tipoVivienda">
                    <option value="">Cualquier tipo</option>
                    <?php foreach ($tiposViviendasBD as $tv): ?>
                        <option value="<?= (int)$tv['IdTVivienda']; ?>"><?= htmlspecialchars($tv['NomTVivienda']); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="ciudad">Ciudad</label>
                <input type="text" name="ciudad" id="ciudad" placeholder="Introduce tu ciudad (ej. Valencia, Alicante...)">

                <label for="pais">País</label>
                <select name="pais" id="pais">
                    <option value="">Cualquier país</option>
                    <?php foreach ($paisesBD as $p): ?>
                        <option value="<?= (int)$p['IdPais']; ?>"><?= htmlspecialchars($p['NomPais']); ?></option>
                    <?php endforeach; ?>
                </select>

                <label for="minPrice">Precio mínimo (€)</label>
                <input type="number" name="minPrice" id="minPrice" placeholder="50.000" min="0" step="5000">

                <label for="maxPrice">Precio máximo (€)</label>
                <input type="number" name="maxPrice" id="maxPrice" placeholder="500.000" min="0" step="5000">

                <label for="fechaDesde">Fecha de publicación desde</label>
                <input type="date" name="fechaDesde" id="fechaDesde">

                <label for="fechaHasta">Fecha de publicación hasta</label>
                <input type="date" name="fechaHasta" id="fechaHasta">

                <input type="submit" value="Buscar Inmuebles &rarr;">
            </form>
        </section>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
