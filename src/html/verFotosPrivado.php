<?php
/**
 * Página "Ver fotos" (Área privada) - HabitaQ
 * Muestra todas las fotografías de un anuncio perteneciente al área privada.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($id <= 0) {
    $id = 1;
}

$anuncio = obtenerFotosAnuncioBD($id);

if (obtenerConexionBD() !== null) {
    $detalleCheck = obtenerDetalleAnuncioBD($id);
    $usuarioBD = buscarUsuarioPorLogin($usuarioActual);
    if (!$detalleCheck || !$usuarioBD || empty($usuarioBD['id']) || (int)($detalleCheck['UsuarioId'] ?? 0) !== (int)$usuarioBD['id']) {
        header('Location: misAnuncios.php');
        exit;
    }
}

if (!$anuncio) {
    $datos = obtenerDatosAnuncio($id);
    $anuncio = [
        'IdAnuncio'    => $id,
        'Titulo'       => $datos['titulo'],
        'FPrincipal'   => $datos['fotoPrincipal'],
        'Alternativo'  => $datos['titulo'],
        'Precio'       => $datos['precio_num'] ?? 285000,
        'Ciudad'       => $datos['ciudad'],
        'NomPais'      => $datos['pais'],
        'NomTVivienda' => $datos['tipoVivienda'],
        'NomTAnuncio'  => $datos['tipoAnuncio'],
        'Fotos'        => [
            ['IdFoto' => 1, 'Titulo' => 'Fotografía principal', 'Foto' => $datos['fotoPrincipal'], 'Alternativo' => $datos['titulo']]
        ]
    ];
}

$totalFotos = count($anuncio['Fotos'] ?? []);
$title = 'Mis Fotos: ' . $anuncio['Titulo'];
$urlVolver = 'verAnuncio.php?id=' . $id;
$textoVolver = 'Volver a ver anuncio';
$esVistaPrivada = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <?php require(__DIR__ . '/../php/galeria_fotos.php'); ?>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
