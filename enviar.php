<?php
/**
 * Formulario de contacto: recibe la consulta y la envía por correo.
 *
 * CONFIGURACIÓN:
 * - $DESTINO:   correo donde llegan las consultas.
 * - $REMITENTE: correo del mismo dominio del sitio. Debe existir en Hostinger (Correos)
 *               para que los mensajes no caigan en spam.
 */
$DESTINO      = 'contacto@jasperitajes.cl';
$REMITENTE    = 'no-reply@jasperitajes.cl';
$NOMBRE_SITIO = 'JAS Peritajes';

// Campos del formulario y su nombre en el correo (los que no vengan se omiten).
$CAMPOS = array(
    'nombre'    => 'Nombre',
    'empresa'   => 'Empresa',
    'cargo'     => 'Cargo',
    'correo'    => 'Correo',
    'telefono'  => 'Teléfono',
    'ubicacion' => 'Ubicación',
    'tipo'      => 'Tipo',
    'servicio'  => 'Servicio',
    'etapa'     => 'Etapa del proyecto',
);

date_default_timezone_set('America/Santiago');
header('X-Content-Type-Options: nosniff');

function responder($ok, $mensaje, $codigo = 200)
{
    $quiereJson = isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false;
    if ($quiereJson) {
        http_response_code($codigo);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(array('ok' => $ok, 'mensaje' => $mensaje), JSON_UNESCAPED_UNICODE);
    } else {
        header('Location: index.html?enviado=' . ($ok ? '1' : '0') . '#contacto', true, 303);
    }
    exit;
}

function campo($nombre, $max = 200)
{
    $v = isset($_POST[$nombre]) ? trim((string) $_POST[$nombre]) : '';
    $v = str_replace(array("\r", "\0"), '', $v);
    return function_exists('mb_substr') ? mb_substr($v, 0, $max, 'UTF-8') : substr($v, 0, $max);
}

function linea($v)
{
    return trim(preg_replace('/[\r\n]+/', ' ', $v));
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.html', true, 303);
    exit;
}

// Antispam: campo trampa oculto y tiempo mínimo de llenado (3 s).
if (campo('sitio_web') !== '') {
    responder(true, 'Gracias. Recibimos su consulta.');
}
$t = (int) campo('_t', 20);
if ($t > 0 && (time() * 1000 - $t) < 3000) {
    responder(true, 'Gracias. Recibimos su consulta.');
}

$nombre   = linea(campo('nombre', 120));
$correo   = linea(campo('correo', 160));
$telefono = linea(campo('telefono', 40));
$servicio = linea(campo('servicio', 120));
$mensaje  = campo('mensaje', 4000);
$pagina   = linea(campo('pagina', 160));

if ($nombre === '' || $correo === '' || $telefono === '') {
    responder(false, 'Faltan campos obligatorios: nombre, correo y teléfono.', 422);
}
if (!filter_var($correo, FILTER_VALIDATE_EMAIL)) {
    responder(false, 'El correo ingresado no es válido.', 422);
}

$cuerpo = "Nueva consulta recibida en el sitio de $NOMBRE_SITIO\n\n";
foreach ($CAMPOS as $k => $etiqueta) {
    if (isset($_POST[$k])) {
        $cuerpo .= $etiqueta . ': ' . linea(campo($k, 160)) . "\n";
    }
}
$cuerpo .= "\nMensaje:\n$mensaje\n\n—\nEnviado desde: $pagina\nFecha: " . date('d-m-Y H:i') . "\n";

$asunto = 'Nueva consulta desde el sitio web' . ($servicio !== '' ? ' — ' . $servicio : '');
$asuntoCod = function_exists('mb_encode_mimeheader')
    ? mb_encode_mimeheader($asunto, 'UTF-8', 'B', "\r\n")
    : '=?UTF-8?B?' . base64_encode($asunto) . '?=';
$nombreCod = '=?UTF-8?B?' . base64_encode($NOMBRE_SITIO) . '?=';

$cabeceras = array(
    'MIME-Version: 1.0',
    'Content-Type: text/plain; charset=UTF-8',
    'Content-Transfer-Encoding: 8bit',
    'From: ' . $nombreCod . ' <' . $REMITENTE . '>',
    'Reply-To: ' . $correo,
);

$enviado = @mail($DESTINO, $asuntoCod, $cuerpo, implode("\r\n", $cabeceras), '-f' . $REMITENTE);

if ($enviado) {
    responder(true, 'Gracias. Recibimos su consulta y le responderemos dentro de 48 horas.');
}
responder(false, 'No pudimos enviar su consulta. Escríbanos por WhatsApp o llámenos al +56 9 4070 4986.', 500);
