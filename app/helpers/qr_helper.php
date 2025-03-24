<?php
/**
 * Helper para generar códigos QR usando chillerlan/php-qrcode
 * Sistema de Gestión de Créditos y Cobros
 */

// Incluir el autoloader de Composer
require_once __DIR__ . '/../../vendor/autoload.php';

// Importar clases de chillerlan/php-qrcode
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;

/**
 * Genera el contenido encriptado para el QR de un cliente
 * 
 * @param int $cliente_id ID del cliente
 * @param string $tipo Tipo de información (cliente, pago, etc.)
 * @return string Contenido encriptado para el QR
 */
function generarQRCliente($cliente_id, $tipo = 'cliente') {
    // Datos a incluir en el QR
    $datos = [
        'id' => $cliente_id,
        'tipo' => $tipo,
        'fecha' => date('Y-m-d H:i:s')
    ];
    
    // Convertir a JSON
    $json = json_encode($datos);
    
    // Encriptar los datos (usando una encriptación simple para el ejemplo)
    $encriptado = base64_encode($json);
    
    return $encriptado;
}

/**
 * Alias de generarQRCliente para compatibilidad
 * 
 * @param int $cliente_id ID del cliente
 * @param string $tipo Tipo de información (cliente, pago, etc.)
 * @return string Contenido encriptado para el QR
 */
function cifrarQR($cliente_id, $tipo = 'cliente') {
    return generarQRCliente($cliente_id, $tipo);
}

/**
 * Guarda el código QR en un archivo
 * 
 * @param string $contenido Contenido encriptado del QR
 * @param int $id ID del cliente o entidad
 * @param string $prefijo Prefijo para el nombre del archivo
 * @return string Ruta al archivo QR generado
 */
function guardarQR($contenido, $id, $prefijo = 'cliente') {
    try {
        // Crear directorio si no existe
        $directorio = __DIR__ . '/../../uploads/qr/';
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }
        
        // Nombre del archivo
        $nombre_archivo = $prefijo . '_' . $id . '.png';
        $ruta_absoluta = $directorio . $nombre_archivo;
        $ruta_relativa = 'uploads/qr/' . $nombre_archivo;
        
        // Configurar opciones del QR
        $options = new QROptions([
            'version'    => 5,
            'outputType' => QRCode::OUTPUT_IMAGE_PNG,
            'eccLevel'   => QRCode::ECC_M,
            'scale'      => 5,
            'imageBase64' => false,
        ]);
        
        // Generar y guardar el código QR
        $qrcode = new QRCode($options);
        $qrcode->render($contenido, $ruta_absoluta);
        
        return $ruta_relativa;
    } catch (\Exception $e) {
        // Si hay un error, registrarlo y crear un QR falso
        error_log("Error al generar QR: " . $e->getMessage());
        
        // Crear un QR de respaldo
        crearQRRespaldo($contenido, $ruta_absoluta);
        
        return $ruta_relativa;
    }
}

/**
 * Alias de guardarQR para compatibilidad
 * 
 * @param string $contenido Contenido encriptado del QR
 * @param int $id ID del cliente o entidad
 * @param string $prefijo Prefijo para el nombre del archivo
 * @return string Ruta al archivo QR generado
 */
function generarImagenQR($contenido, $id, $prefijo = 'cliente') {
    return guardarQR($contenido, $id, $prefijo);
}

/**
 * Crea una imagen de respaldo cuando no se puede generar un QR real
 * 
 * @param string $contenido Contenido que debería ir en el QR
 * @param string $ruta Ruta donde guardar la imagen
 */
function crearQRRespaldo($contenido, $ruta) {
    // Crear una imagen simple con texto
    $im = @imagecreatetruecolor(200, 200);
    if (!$im) {
        return; // Si no se puede crear la imagen, no hacemos nada
    }
    
    $white = imagecolorallocate($im, 255, 255, 255);
    $black = imagecolorallocate($im, 0, 0, 0);
    imagefill($im, 0, 0, $white);
    
    // Dibujar un borde
    imagerectangle($im, 0, 0, 199, 199, $black);
    
    // Agregar texto
    $text = "QR Data: " . substr($contenido, 0, 20) . "...";
    imagestring($im, 3, 10, 80, $text, $black);
    imagestring($im, 2, 10, 100, "QR backup image", $black);
    
    // Guardar la imagen
    imagepng($im, $ruta);
    imagedestroy($im);
}

/**
 * Verificar y descifrar el contenido de un QR
 * 
 * @param string $contenido Contenido encriptado del QR
 * @return array|false Datos descifrados o false si es inválido
 */
function verificarQR($contenido) {
    try {
        // Desencriptar el contenido
        $json = base64_decode($contenido);
        
        // Verificar que el JSON sea válido
        $datos = json_decode($json, true);
        
        if (!$datos || !isset($datos['id']) || !isset($datos['tipo'])) {
            return false;
        }
        
        return $datos;
    } catch (\Exception $e) {
        error_log("Error al verificar QR: " . $e->getMessage());
        return false;
    }
}