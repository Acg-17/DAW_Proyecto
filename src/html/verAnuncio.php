<?php
/**
 * Página "Ver anuncio" (Área privada) - HabitaQ
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 1;
if ($id <= 0) {
    $id = 1;
}

$anuncio = obtenerDetalleAnuncioBD($id);

if ($anuncio !== null) {
    $usuarioBD = buscarUsuarioPorLogin($usuarioActual);
    if ($usuarioBD && !empty($usuarioBD['id']) && (int)($anuncio['UsuarioId'] ?? 0) !== (int)$usuarioBD['id']) {
        header('Location: misAnuncios.php');
        exit;
    }
} elseif (obtenerConexionBD() !== null) {
    header('Location: misAnuncios.php');
    exit;
}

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

$title = 'Ver Anuncio - ' . $anuncio['Titulo'];
$esVistaPrivada = true;

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <header>
            <div>
                <h2><i class="fa-solid fa-house-chimney" role="img" aria-label="Anuncio"></i> Ficha del Inmueble (Panel Privado)</h2>
                <p>Identificador de anuncio: <strong>#<?= $id; ?></strong></p>
            </div>
            <div>
                <a href="anadirFoto.php?id=<?= $id; ?>" class="conBorde"><i class="fa-solid fa-camera" role="img" aria-label="Añadir foto"></i> Añadir foto a este anuncio</a>
            </div>
        </header>

        <?php require(__DIR__ . '/../php/ficha_anuncio.php'); ?>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
