<?php
/**
 * Página Ver Fotos - HabitaQ (Pública Restringida)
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
$urlVolver = 'detalleAdd.php?id=' . $id;
$textoVolver = 'Volver al detalle del anuncio';
$esVistaPrivada = false;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <?php require(__DIR__ . '/../php/galeria_fotos.php'); ?>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
