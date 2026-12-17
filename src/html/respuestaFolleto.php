<?php
/**
 * Respuesta a "Solicitar Folleto" - HabitaQ (Área privada - Práctica 10)
 * Valida todos los datos en servidor, calcula el coste real según el número de fotos
 * del anuncio en BD (con FOTOS_POR_PAGINA_FOLLETO configurable) e inserta en Solicitudes.
 */
require_once(__DIR__ . '/../php/comprobarAcceso.php');
require_once(__DIR__ . '/../php/funciones.php');
require_once(__DIR__ . '/../php/validar_usuario.php');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: solicitarFolleto.php');
    exit;
}

$nombre          = isset($_POST['nombre']) ? trim((string)$_POST['nombre']) : '';
$email           = isset($_POST['email']) ? trim((string)$_POST['email']) : '';
$calle           = isset($_POST['calle']) ? trim((string)$_POST['calle']) : '';
$numero          = isset($_POST['numero']) ? trim((string)$_POST['numero']) : '';
$portal          = isset($_POST['portal']) ? trim((string)$_POST['portal']) : '';
$piso            = isset($_POST['piso']) ? trim((string)$_POST['piso']) : '';
$letra           = isset($_POST['letra']) ? trim((string)$_POST['letra']) : '';
$cp              = isset($_POST['cp']) ? trim((string)$_POST['cp']) : '';
$localidad       = isset($_POST['localidad']) ? trim((string)$_POST['localidad']) : '';
$provincia       = isset($_POST['provincia']) ? trim((string)$_POST['provincia']) : '';
$pais            = isset($_POST['pais']) ? trim((string)$_POST['pais']) : 'España';
$tel             = isset($_POST['tel']) ? trim((string)$_POST['tel']) : '';
$textoAdicional  = isset($_POST['textoAdicional']) ? trim((string)$_POST['textoAdicional']) : '';
$col             = isset($_POST['col']) ? trim((string)$_POST['col']) : '#000000';
$copiasRaw       = $_POST['copias'] ?? '';
$resRaw          = $_POST['res'] ?? '';
$colorModo       = isset($_POST['color_modo']) ? trim((string)$_POST['color_modo']) : 'color';
$anuncioIdRaw    = $_POST['anuncioId'] ?? '';
$fechaRecepcion  = isset($_POST['fechaRecepcion']) ? trim((string)$_POST['fechaRecepcion']) : '';
$impresionPrecio = isset($_POST['impresion_precio']) ? trim((string)$_POST['impresion_precio']) : 'si';

$errores = [];

// Validaciones en servidor
if ($nombre === '' || mb_strlen($nombre, 'UTF-8') > 200) {
    $errores[] = 'El nombre completo es obligatorio y no puede superar los 200 caracteres.';
}

$errEmail = validarEmailEstandar($email);
if ($errEmail !== null) {
    $errores[] = $errEmail;
}

if ($calle === '' || $numero === '' || $cp === '' || $localidad === '' || $provincia === '') {
    $errores[] = 'Debes completar los campos obligatorios de la dirección (calle, número, código postal, localidad y provincia).';
}

if ($tel !== '' && mb_strlen($tel, 'UTF-8') > 20) {
    $errores[] = 'El teléfono no puede superar los 20 caracteres.';
}

if (mb_strlen($textoAdicional, 'UTF-8') > 4000) {
    $errores[] = 'El texto adicional no puede superar los 4000 caracteres.';
}

if (!preg_match('/^#[0-9a-fA-F]{6}$/', $col)) {
    $errores[] = 'El color de portada debe ser un código hexadecimal válido (por ejemplo #000000).';
}

$copias = filter_var($copiasRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 99]]);
if ($copias === false) {
    $errores[] = 'El número de copias debe ser un número entero entre 1 y 99.';
    $copias = 1;
}

$res = filter_var($resRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 150, 'max_range' => 900]]);
if ($res === false) {
    $errores[] = 'La resolución de impresión debe ser un entero entre 150 y 900 DPI.';
    $res = 300;
}

if (!in_array($colorModo, ['color', 'bn'], true)) {
    $errores[] = 'El modo de impresión seleccionado no es válido.';
}

if (!in_array($impresionPrecio, ['si', 'no'], true)) {
    $errores[] = 'La opción de impresión del precio no es válida.';
}

if ($fechaRecepcion !== '' && !validarFechaYmd($fechaRecepcion)) {
    $errores[] = 'La fecha deseada de recepción debe ser una fecha válida en formato AAAA-MM-DD.';
}

$anuncioId = filter_var($anuncioIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$anuncioBD = null;
$usuarioBD = buscarUsuarioPorLogin($usuarioActual);
if ($anuncioId === false) {
    $errores[] = 'Debes seleccionar un anuncio válido para generar el folleto.';
    $anuncioId = 0;
} else {
    $anuncioBD = obtenerDetalleAnuncioBD((int)$anuncioId);
    if (!$anuncioBD) {
        $errores[] = 'El anuncio seleccionado no existe en la base de datos.';
    } elseif ($usuarioBD && !empty($usuarioBD['id']) && (int)($anuncioBD['UsuarioId'] ?? 0) !== (int)$usuarioBD['id']) {
        $errores[] = 'Solo puedes solicitar folletos impresos de tus propios anuncios.';
    }
}

$esColor = ($colorModo === 'color');
$numFotosReales = ($anuncioId > 0) ? contarFotosAnuncioBD((int)$anuncioId) : 0;
$calculo = calcularTarifaFolletoPorFotos($numFotosReales, $esColor, (int)$res, (int)$copias);

// Construir dirección completa
$partesDir = [
    $calle . ' nº ' . $numero,
    $portal !== '' ? 'Portal ' . $portal : '',
    $piso !== '' ? $piso . 'º' : '',
    $letra !== '' ? $letra : '',
    $cp . ' ' . $localidad,
    $provincia,
    $pais
];
$direccionCompleta = implode(', ', array_filter($partesDir, static function ($v) {
    return trim($v) !== '';
}));

$nuevaSolicitudId = null;
if (empty($errores)) {
    $resIns = insertarSolicitudFolletoBD([
        'anuncio_id' => (int)$anuncioId,
        'texto'      => $textoAdicional,
        'nombre'     => $nombre,
        'email'      => $email,
        'direccion'  => $direccionCompleta,
        'telefono'   => $tel,
        'color'      => $col,
        'copias'     => (int)$copias,
        'resolucion' => (int)$res,
        'fecha'      => $fechaRecepcion,
        'icolor'     => $esColor ? 1 : 0,
        'iprecio'    => ($impresionPrecio === 'si') ? 1 : 0,
        'coste'      => (float)$calculo['costeTotal'],
    ]);
    if (!$resIns['ok']) {
        $errores[] = $resIns['error'];
    } else {
        $nuevaSolicitudId = (int)$resIns['id'];
    }
}

$title = empty($errores) ? 'Confirmación de Solicitud de Folleto' : 'Error en la Solicitud de Folleto';

require_once(__DIR__ . '/../php/cabecera.php');
require_once(__DIR__ . '/../php/inicio.php');
?>

    <main id="contenido-principal">
        <?php if (!empty($errores)): ?>
            <section>
                <h2><i class="fa-solid fa-triangle-exclamation" role="img" aria-label="Error"></i> No se pudo registrar la solicitud de folleto</h2>
                <div class="mensaje-error" role="alert" style="background-color: #fee2e2; color: #991b1b; padding: 1rem; border-radius: 6px; border: 1px solid #f87171; margin-bottom: 1.5rem;">
                    <ul>
                        <?php foreach ($errores as $err): ?>
                            <li><?= e($err); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <p>
                    <a href="solicitarFolleto.php" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Volver al formulario de solicitud
                    </a>
                </p>
            </section>
        <?php else: ?>
            <section>
                <h2><i class="fa-solid fa-circle-check" role="img" aria-label="Confirmado"></i> Solicitud de Folleto Registrada</h2>
                <p><strong>Tu solicitud (#<?= $nuevaSolicitudId; ?>) ha sido validada e insertada correctamente en la base de datos.</strong></p>

                <fieldset>
                    <legend>Datos de la entrega y destinatario</legend>
                    <p>Destinatario: <strong><?= e($nombre); ?></strong></p>
                    <p>Correo de confirmación: <strong><?= e($email); ?></strong> &bull; Teléfono: <strong><?= e($tel ?: 'No indicado'); ?></strong></p>
                    <p>Dirección de envío: <strong><?= e($direccionCompleta); ?></strong></p>
                    <?php if ($fechaRecepcion !== ''): ?>
                        <p>Fecha deseada de recepción: <strong><?= e($fechaRecepcion); ?></strong></p>
                    <?php endif; ?>
                </fieldset>

                <fieldset>
                    <legend>Detalles técnicos del folleto publicitario</legend>
                    <p>Anuncio seleccionado: <strong>Anuncio #<?= (int)$anuncioId; ?><?= $anuncioBD ? ' - ' . e($anuncioBD['Titulo']) : ''; ?></strong></p>
                    <p>Fotografías reales del anuncio en BD: <strong><?= (int)$calculo['fotos']; ?> fotografía(s)</strong></p>
                    <p>Número de páginas calculadas (<?= (int)$calculo['fotosPorPagina']; ?> fotos/pág.): <strong><?= (int)$calculo['paginas']; ?> página(s)</strong></p>
                    <p>Modo de impresión: <strong><?= $esColor ? 'A todo color' : 'Blanco y negro'; ?></strong></p>
                    <p>Impresión del precio: <strong><?= ($impresionPrecio === 'si') ? 'Sí, incluir precio' : 'No, ocultar precio'; ?></strong></p>
                    <p>Resolución seleccionada: <strong><?= (int)$res; ?> DPI</strong> (<em><?= ($res > 300) ? 'Alta resolución' : 'Resolución estándar'; ?></em>)</p>
                    <p>Color de portada seleccionado: <span style="display: inline-block; width: 24px; height: 16px; background-color: <?= e($col); ?>; vertical-align: middle; border: 1px solid #000; border-radius: 2px;"></span> <code><?= e($col); ?></code></p>
                    <p>Número de copias solicitadas: <strong><?= (int)$copias; ?></strong></p>
                    <?php if ($textoAdicional !== ''): ?>
                        <p>Texto adicional: <strong><?= nl2br(e($textoAdicional)); ?></strong></p>
                    <?php endif; ?>
                </fieldset>

                <fieldset>
                    <legend><i class="fa-solid fa-receipt" role="img" aria-label="Factura"></i> Presupuesto final desglosado</legend>
                    <table>
                        <caption>Desglose del coste unitario y total</caption>
                        <thead>
                            <tr>
                                <th scope="col">Concepto de tarifa</th>
                                <th scope="col">Base de cálculo</th>
                                <th scope="col">Subtotal</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td>Coste fijo de procesamiento y envío base</td>
                                <td>Tarifa fija inicial</td>
                                <td><?= number_format($calculo['precioBase'], 2, ',', '.'); ?> €</td>
                            </tr>
                            <tr>
                                <td>Coste de impresión de páginas</td>
                                <td><?= (int)$calculo['paginas']; ?> página(s)</td>
                                <td><?= number_format($calculo['costePaginas'], 2, ',', '.'); ?> €</td>
                            </tr>
                            <tr>
                                <td>Suplemento por fotos (Color: <?= $esColor ? '+0,50€' : '0€'; ?> &bull; Alta Res: <?= ($res > 300) ? '+0,20€' : '0€'; ?>)</td>
                                <td><?= (int)$calculo['fotos']; ?> foto(s) &times; <?= number_format(($esColor ? 0.5 : 0) + (($res > 300) ? 0.2 : 0), 2, ',', '.'); ?> €</td>
                                <td><?= number_format($calculo['costeFotos'], 2, ',', '.'); ?> €</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr>
                                <th colspan="2" scope="row">Precio unitario por folleto:</th>
                                <td><strong><?= number_format($calculo['costeUnitario'], 2, ',', '.'); ?> €</strong></td>
                            </tr>
                            <tr>
                                <th colspan="2" scope="row">COSTE FINAL TOTAL (<?= (int)$copias; ?> <?= ($copias > 1) ? 'copias' : 'copia'; ?>):</th>
                                <td style="font-size: 1.2rem; color: var(--color-texto);"><strong><?= number_format($calculo['costeTotal'], 2, ',', '.'); ?> €</strong></td>
                            </tr>
                        </tfoot>
                    </table>
                </fieldset>

                <div style="margin-top: 1.5rem; display: flex; gap: 1rem; flex-wrap: wrap;">
                    <a href="solicitarFolleto.php" class="conBorde">
                        <i class="fa-solid fa-arrow-left" role="img" aria-label="Volver"></i> Solicitar otro folleto
                    </a>
                    <a href="indexRegistrado.php" class="conBorde">
                        <i class="fa-solid fa-house" role="img" aria-label="Inicio"></i> Volver a la página principal
                    </a>
                </div>
            </section>
        <?php endif; ?>
    </main>

<?php
require_once(__DIR__ . '/../php/pie.php');
?>
