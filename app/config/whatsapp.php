<?php
/**
 * Configuración para la integración con WhatsApp Business API
 * Sistema de Gestión de Créditos y Cobros
 * 
 * Nota: En producción, estas credenciales deberían estar en un archivo .env
 */

// Credenciales de la API de WhatsApp Business
define('WHATSAPP_API_KEY', 'tu_api_key'); // Reemplazar en producción
define('WHATSAPP_PHONE_NUMBER_ID', 'tu_phone_number_id'); // ID del número de teléfono en WhatsApp Business
define('WHATSAPP_BUSINESS_ACCOUNT_ID', 'tu_business_account_id'); // ID de la cuenta de negocio
define('WHATSAPP_API_VERSION', '18.0'); // Versión de la API de Facebook Graph
define('WHATSAPP_ACCESS_TOKEN', 'tu_access_token'); // Token de acceso

// Configuración de plantillas para mensajes
define('WHATSAPP_TEMPLATE_COMPROBANTE', 'comprobante_pago');
define('WHATSAPP_TEMPLATE_RECORDATORIO', 'recordatorio_pago');
define('WHATSAPP_TEMPLATE_BIENVENIDA', 'bienvenida_cliente');

// PARA DESARROLLO
// -------------------------------------------
// Esta función simula el envío de WhatsApp en entorno de desarrollo
// Se debe eliminar en producción y usar la integración real
if (!function_exists('simular_envio_whatsapp')) {
    function simular_envio_whatsapp($destinatario, $mensaje, $archivo = null) {
        // Guardar en un log para verificar funcionamiento
        $log_dir = __DIR__ . '/../../logs';
        if (!file_exists($log_dir)) {
            mkdir($log_dir, 0755, true);
        }
        
        $log_file = $log_dir . '/whatsapp_simulado.log';
        $timestamp = date('Y-m-d H:i:s');
        
        $contenido = "[{$timestamp}] A: {$destinatario}\n";
        $contenido .= "Mensaje: {$mensaje}\n";
        
        if ($archivo) {
            $contenido .= "Archivo adjunto: {$archivo}\n";
        }
        
        $contenido .= "------------------------------------\n";
        
        file_put_contents($log_file, $contenido, FILE_APPEND);
        
        return true;
    }
}

// Función para decidir si usar la API real o la simulación
// Esta verificación debe eliminarse en producción
function usar_whatsapp_real() {
    // En entorno de desarrollo, siempre simulamos
    $entorno = getenv('APP_ENV') ?: 'development';
    
    return ($entorno === 'production');
}
