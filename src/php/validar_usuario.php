<?php
/**
 * Módulo de validación y filtrado en servidor para datos de usuario - HabitaQ (Práctica 10)
 * Compartido entre respuestaRegistro.php y respuestaMisDatos.php.
 *
 * Combina los tres métodos exigidos en la práctica:
 * 1. Expresiones regulares PCRE (preg_match)
 * 2. Funciones de filtrado de PHP (filter_var, FILTER_VALIDATE_INT, etc.)
 * 3. Validación programada manualmente (estructura RFC simplificada de email, edad >= 18 años)
 */

/**
 * Valida una dirección de correo electrónico aplicando el patrón simplificado del estándar
 * definido en el enunciado de la Práctica 10.
 *
 * @param string $email
 * @return string|null Mensaje de error o null si es válido.
 */
function validarEmailEstandar($email)
{
    if ($email === '') {
        return 'La dirección de correo electrónico es obligatoria.';
    }

    if (strlen($email) > 254) {
        return 'La dirección de correo electrónico no puede superar los 254 caracteres.';
    }

    // Debe contener exactamente una arroba
    $partes = explode('@', $email);
    if (count($partes) !== 2) {
        return 'La dirección de correo electrónico debe tener el formato parte-local@dominio.';
    }

    $parteLocal = $partes[0];
    $dominio    = $partes[1];

    // Validación de parte-local: 1..64 caracteres
    $lenLocal = strlen($parteLocal);
    if ($lenLocal < 1 || $lenLocal > 64) {
        return 'La parte local del correo electrónico debe tener entre 1 y 64 caracteres.';
    }
    if ($parteLocal[0] === '.' || $parteLocal[$lenLocal - 1] === '.') {
        return 'La parte local del correo electrónico no puede empezar ni terminar con un punto.';
    }
    if (strpos($parteLocal, '..') !== false) {
        return 'La parte local del correo electrónico no puede contener dos o más puntos seguidos.';
    }
    if (!preg_match("/^[a-zA-Z0-9!#\$%&'*+\-\/=?^_`{|}~.]+$/", $parteLocal)) {
        return 'La parte local del correo electrónico contiene caracteres no permitidos.';
    }

    // Validación de dominio: 1..255 caracteres y secuencia de subdominios separados por punto
    $lenDom = strlen($dominio);
    if ($lenDom < 1 || $lenDom > 255) {
        return 'El dominio del correo electrónico debe tener entre 1 y 255 caracteres.';
    }
    if ($dominio[0] === '.' || $dominio[$lenDom - 1] === '.' || strpos($dominio, '..') !== false) {
        return 'El dominio del correo electrónico contiene puntos en posiciones no válidas.';
    }

    $subdominios = explode('.', $dominio);
    foreach ($subdominios as $sub) {
        $lenSub = strlen($sub);
        if ($lenSub < 1 || $lenSub > 63) {
            return 'Cada subdominio del correo electrónico debe tener entre 1 y 63 caracteres.';
        }
        if ($sub[0] === '-' || $sub[$lenSub - 1] === '-') {
            return 'Ningún subdominio del correo electrónico puede empezar ni terminar con un guion.';
        }
        if (!preg_match('/^[a-zA-Z0-9-]+$/', $sub)) {
            return 'Los subdominios del correo electrónico solo pueden contener letras inglesas, dígitos y guiones.';
        }
    }

    return null;
}

/**
 * Valida la fecha de nacimiento (formato YYYY-MM-DD, fecha real del calendario
 * y edad mínima de 18 años cumplidos el mismo día del registro/modificación).
 *
 * @param string $fecha
 * @return string|null Mensaje de error o null si es válida.
 */
function validarFechaNacimientoMayorEdad($fecha)
{
    if ($fecha === '') {
        return 'La fecha de nacimiento es obligatoria.';
    }

    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $fecha, $m)) {
        return 'La fecha de nacimiento debe tener el formato válido AAAA-MM-DD.';
    }

    $anyo = (int)$m[1];
    $mes  = (int)$m[2];
    $dia  = (int)$m[3];

    if (!checkdate($mes, $dia, $anyo)) {
        return 'La fecha de nacimiento introducida no corresponde a una fecha real del calendario.';
    }

    // Comprobación programada de mayoría de edad (18 años recién cumplidos el mismo día)
    $fechaNac = DateTimeImmutable::createFromFormat('!Y-m-d', $fecha);
    $hoy      = new DateTimeImmutable('today');

    if (!$fechaNac || $fechaNac > $hoy) {
        return 'La fecha de nacimiento no puede ser posterior a la fecha actual.';
    }

    $limiteMayorEdad = $hoy->sub(new DateInterval('P18Y'));
    if ($fechaNac > $limiteMayorEdad) {
        return 'Debes tener al menos 18 años cumplidos para registrarte en HabitaQ.';
    }

    if ($anyo < 1900) {
        return 'El año de nacimiento introducido no es válido.';
    }

    return null;
}

/**
 * Convierte el valor de sexo enviado desde el formulario a su código numérico (TINYINT) y etiqueta.
 *
 * @param string $sexoRaw
 * @return array|null ['id' => int, 'nombre' => string] o null si no es válido.
 */
function normalizarSexoUsuario($sexoRaw)
{
    $mapaPorNombre = [
        'Hombre'                => 1,
        'Mujer'                 => 2,
        'No binario'            => 3,
        'Prefiero no responder' => 4,
    ];
    $mapaPorId = array_flip($mapaPorNombre);

    if (isset($mapaPorNombre[$sexoRaw])) {
        return ['id' => $mapaPorNombre[$sexoRaw], 'nombre' => $sexoRaw];
    }

    $sexoInt = filter_var($sexoRaw, FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 4]
    ]);
    if ($sexoInt !== false) {
        return ['id' => (int)$sexoInt, 'nombre' => $mapaPorId[(int)$sexoInt]];
    }

    return null;
}

/**
 * Valida y filtra los datos de usuario para registro o modificación ("Mis datos").
 *
 * @param array  $entrada Array asociativo (habitualmente $_POST)
 * @param string $modo    'registro' o 'edicion'
 * @return array ['datos' => array, 'errores' => array]
 */
function validarDatosUsuarioServidor(array $entrada, $modo = 'registro')
{
    $esEdicion = ($modo === 'edicion');
    $errores = [];

    $usuario  = isset($entrada['usuario']) ? trim((string)$entrada['usuario']) : '';
    $password = isset($entrada['password']) ? (string)$entrada['password'] : '';
    $repPass  = isset($entrada['repPass']) ? (string)$entrada['repPass'] : '';
    $email    = isset($entrada['email']) ? trim((string)$entrada['email']) : '';
    $sexoRaw  = isset($entrada['sexo']) ? trim((string)$entrada['sexo']) : '';
    $fechaNac = isset($entrada['nacimiento']) ? trim((string)$entrada['nacimiento']) : '';
    $ciudad   = isset($entrada['ciudad']) ? trim((string)$entrada['ciudad']) : '';
    $paisRaw  = isset($entrada['pais']) ? trim((string)$entrada['pais']) : '';

    // 1. Nombre de usuario (PCRE): solo letras inglesas y números, no empieza por número, 3..15 chars
    if ($usuario === '') {
        $errores[] = 'El nombre de usuario es obligatorio.';
    } elseif (!preg_match('/^[a-zA-Z][a-zA-Z0-9]{2,14}$/', $usuario)) {
        $errores[] = 'El nombre de usuario debe tener entre 3 y 15 caracteres, solo letras inglesas y números, y no puede comenzar con un número.';
    }

    // 2. Contraseña (obligatoria en registro; opcional en edición solo si se rellena alguno de los campos)
    $validarPassword = !$esEdicion || $password !== '' || $repPass !== '';
    if ($validarPassword) {
        if ($password === '') {
            $errores[] = 'La contraseña es obligatoria.';
        } else {
            $lenPass = strlen($password);
            if ($lenPass < 6 || $lenPass > 15) {
                $errores[] = 'La contraseña debe tener entre 6 y 15 caracteres.';
            } elseif (!preg_match('/^[a-zA-Z0-9_-]+$/', $password)) {
                $errores[] = 'La contraseña solo puede contener letras del alfabeto inglés, números, guion (-) y guion bajo (_).';
            } elseif (!preg_match('/[A-Z]/', $password) || !preg_match('/[a-z]/', $password) || !preg_match('/[0-9]/', $password)) {
                $errores[] = 'La contraseña debe contener al menos una letra mayúscula, una letra minúscula y un número.';
            }
        }

        if ($password !== $repPass) {
            $errores[] = 'Las contraseñas introducidas no coinciden.';
        }
    }

    // 3. Dirección de email (validación programada + estructura estándar)
    $errEmail = validarEmailEstandar($email);
    if ($errEmail !== null) {
        $errores[] = $errEmail;
    }

    // 4. Sexo (obligatorio y valor válido)
    $sexoNorm = normalizarSexoUsuario($sexoRaw);
    if ($sexoNorm === null) {
        $errores[] = 'Debes seleccionar una opción válida de sexo.';
    }

    // 5. Fecha de nacimiento (válida y >= 18 años)
    $errFecha = validarFechaNacimientoMayorEdad($fechaNac);
    if ($errFecha !== null) {
        $errores[] = $errFecha;
    }

    // 6. Ciudad (opcional, máx. 100 caracteres según esquema BD)
    if ($ciudad !== '' && mb_strlen($ciudad, 'UTF-8') > 100) {
        $errores[] = 'La ciudad no puede superar los 100 caracteres.';
    }

    // 7. País (opcional; si se indica, debe corresponder a un país existente en Paises)
    $paisId = null;
    $paisNombre = '';
    if ($paisRaw !== '') {
        $paisesBD = obtenerPaisesBD();
        $paisInt = filter_var($paisRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        foreach ($paisesBD as $p) {
            if (($paisInt !== false && (int)$p['IdPais'] === (int)$paisInt) || strcasecmp($p['NomPais'], $paisRaw) === 0) {
                $paisId = (int)$p['IdPais'];
                $paisNombre = $p['NomPais'];
                break;
            }
        }
        if ($paisId === null) {
            $errores[] = 'El país seleccionado no es válido.';
        }
    }

    return [
        'datos' => [
            'usuario'      => $usuario,
            'password'     => $password,
            'cambiar_pass' => $validarPassword && $password !== '',
            'email'        => $email,
            'sexo_id'      => $sexoNorm ? $sexoNorm['id'] : null,
            'sexo'         => $sexoNorm ? $sexoNorm['nombre'] : $sexoRaw,
            'nacimiento'   => $fechaNac,
            'ciudad'       => $ciudad,
            'pais_id'      => $paisId,
            'pais'         => $paisNombre,
        ],
        'errores' => $errores,
    ];
}
