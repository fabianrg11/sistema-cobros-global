<?php
/**
 * WhatsAppAPI - Clase para integrar con la API de WhatsApp Business
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../config/whatsapp.php';

class WhatsAppAPI {
    private $api_key;
    private $phone_number_id;
    private $business_account_id;
    private $api_version;
    private $access_token;
    
    /**
     * Constructor - inicializa la configuración de WhatsApp API
     */
    public function __construct() {
        $this->api_key = WHATSAPP_API_KEY;
        $this->phone_number_id = WHATSAPP_PHONE_NUMBER_ID;
        $this->business_account_id = WHATSAPP_BUSINESS_ACCOUNT_ID;
        $this->api_version = WHATSAPP_API_VERSION;
        $this->access_token = WHATSAPP_ACCESS_TOKEN;
    }
    
    /**
     * Enviar mensaje de texto por WhatsApp
     * 
     * @param string $destinatario Número de teléfono del destinatario (con código de país)
     * @param string $mensaje Texto del mensaje
     * @return boolean Éxito al enviar mensaje
     */
    public function enviarMensaje($destinatario, $mensaje) {
        try {
            // Validar número de teléfono (asegurar formato correcto)
            $destinatario = $this->formatearNumeroTelefono($destinatario);
            
            // URL de la API de WhatsApp
            $url = "https://graph.facebook.com/v{$this->api_version}/{$this->phone_number_id}/messages";
            
            // Preparar datos para la solicitud
            $datos = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $destinatario,
                'type' => 'text',
                'text' => [
                    'preview_url' => false,
                    'body' => $mensaje
                ]
            ];
            
            // Enviar solicitud a la API
            $respuesta = $this->enviarSolicitudAPI($url, $datos);
            
            // Verificar respuesta
            if (isset($respuesta['error'])) {
                error_log("Error al enviar mensaje WhatsApp: " . json_encode($respuesta['error']));
                return false;
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error al enviar mensaje WhatsApp: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar archivo (imagen, PDF, etc.) por WhatsApp
     * 
     * @param string $destinatario Número de teléfono del destinatario
     * @param string $mensaje Texto del mensaje
     * @param string $ruta_archivo Ruta del archivo a enviar
     * @return boolean Éxito al enviar mensaje
     */
    public function enviarMensajeArchivo($destinatario, $mensaje, $ruta_archivo) {
        try {
            // Validar número de teléfono
            $destinatario = $this->formatearNumeroTelefono($destinatario);
            
            // Verificar que el archivo exista
            if (!file_exists($ruta_archivo)) {
                error_log("Archivo no encontrado: " . $ruta_archivo);
                return false;
            }
            
            // Determinar tipo de archivo
            $tipo_mime = $this->obtenerTipoMime($ruta_archivo);
            $tipo_documento = $this->determinarTipoDocumento($tipo_mime);
            
            if (!$tipo_documento) {
                error_log("Tipo de archivo no soportado: " . $tipo_mime);
                return false;
            }
            
            // URL de la API de WhatsApp
            $url = "https://graph.facebook.com/v{$this->api_version}/{$this->phone_number_id}/messages";
            
            // Primero, subir el archivo a los servidores de Facebook
            $id_multimedia = $this->subirArchivo($ruta_archivo, $tipo_mime);
            
            if (!$id_multimedia) {
                return false;
            }
            
            // Preparar datos para la solicitud
            $datos = [
                'messaging_product' => 'whatsapp',
                'recipient_type' => 'individual',
                'to' => $destinatario,
                'type' => $tipo_documento,
                $tipo_documento => [
                    'id' => $id_multimedia,
                    'caption' => $mensaje
                ]
            ];
            
            // Enviar solicitud a la API
            $respuesta = $this->enviarSolicitudAPI($url, $datos);
            
            // Verificar respuesta
            if (isset($respuesta['error'])) {
                error_log("Error al enviar archivo WhatsApp: " . json_encode($respuesta['error']));
                return false;
            }
            
            return true;
        } catch (Exception $e) {
            error_log("Error al enviar archivo WhatsApp: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Subir archivo a los servidores de Facebook
     * 
     * @param string $ruta_archivo Ruta del archivo
     * @param string $tipo_mime Tipo MIME del archivo
     * @return string|false ID del archivo subido o false en caso de error
     */
    private function subirArchivo($ruta_archivo, $tipo_mime) {
        try {
            $url = "https://graph.facebook.com/v{$this->api_version}/{$this->phone_number_id}/media";
            
            // Preparar datos del archivo
            $archivo = curl_file_create($ruta_archivo, $tipo_mime);
            
            $datos = [
                'messaging_product' => 'whatsapp',
                'file' => $archivo
            ];
            
            // Inicializar cURL
            $ch = curl_init();
            
            // Configurar opciones de cURL
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $datos);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $this->access_token
            ]);
            
            // Ejecutar solicitud
            $respuesta = curl_exec($ch);
            
            // Verificar errores
            if (curl_errno($ch)) {
                error_log("Error cURL al subir archivo: " . curl_error($ch));
                curl_close($ch);
                return false;
            }
            
            curl_close($ch);
            
            // Decodificar respuesta
            $respuesta_json = json_decode($respuesta, true);
            
            // Verificar respuesta
            if (isset($respuesta_json['id'])) {
                return $respuesta_json['id'];
            }
            
            error_log("Error al subir archivo a WhatsApp: " . json_encode($respuesta_json));
            return false;
        } catch (Exception $e) {
            error_log("Error al subir archivo a WhatsApp: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Enviar solicitud a la API de WhatsApp
     * 
     * @param string $url URL de la API
     * @param array $datos Datos a enviar
     * @return array Respuesta de la API
     */
    private function enviarSolicitudAPI($url, $datos) {
        // Inicializar cURL
        $ch = curl_init();
        
        // Configurar opciones de cURL
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($datos));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $this->access_token,
            'Content-Type: application/json'
        ]);
        
        // Ejecutar solicitud
        $respuesta = curl_exec($ch);
        
        // Verificar errores
        if (curl_errno($ch)) {
            error_log("Error cURL: " . curl_error($ch));
            curl_close($ch);
            return ['error' => curl_error($ch)];
        }
        
        curl_close($ch);
        
        // Decodificar respuesta
        return json_decode($respuesta, true);
    }
    
    /**
     * Formatear número de teléfono para WhatsApp
     * 
     * @param string $numero Número de teléfono
     * @return string Número formateado
     */
    private function formatearNumeroTelefono($numero) {
        // Eliminar caracteres no numéricos
        $numero = preg_replace('/[^0-9]/', '', $numero);
        
        // Asegurar que tenga código de país (si no lo tiene, agregar el predeterminado)
        if (strlen($numero) <= 10) {
            // Agregar código de país predeterminado (ejemplo: 502 para Guatemala)
            $codigo_pais_default = '502'; // Cambiar según el país
            $numero = $codigo_pais_default . $numero;
        }
        
        return $numero;
    }
    
    /**
     * Obtener tipo MIME de un archivo
     * 
     * @param string $ruta_archivo Ruta del archivo
     * @return string Tipo MIME
     */
    private function obtenerTipoMime($ruta_archivo) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $tipo_mime = finfo_file($finfo, $ruta_archivo);
        finfo_close($finfo);
        
        return $tipo_mime;
    }
    
    /**
     * Determinar tipo de documento para la API de WhatsApp
     * 
     * @param string $tipo_mime Tipo MIME del archivo
     * @return string|false Tipo de documento para la API o false si no es soportado
     */
    private function determinarTipoDocumento($tipo_mime) {
        $tipos = [
            'image/jpeg' => 'image',
            'image/png' => 'image',
            'application/pdf' => 'document',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => 'document', // docx
            'application/msword' => 'document', // doc
            'audio/mpeg' => 'audio',
            'audio/mp4' => 'audio',
            'audio/ogg' => 'audio',
            'video/mp4' => 'video',
            'video/3gpp' => 'video'
        ];
        
        return isset($tipos[$tipo_mime]) ? $tipos[$tipo_mime] : false;
    }
    
    /**
     * Verificar estado de conexión con la API
     * 
     * @return boolean Estado de la conexión
     */
    public function verificarConexion() {
        try {
            // URL para verificar estado
            $url = "https://graph.facebook.com/v{$this->api_version}/{$this->business_account_id}";
            
            // Inicializar cURL
            $ch = curl_init();
            
            // Configurar opciones de cURL
            curl_setopt($ch, CURLOPT_URL, $url);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $this->access_token
            ]);
            
            // Ejecutar solicitud
            $respuesta = curl_exec($ch);
            
            // Verificar errores
            if (curl_errno($ch)) {
                error_log("Error al verificar conexión WhatsApp: " . curl_error($ch));
                curl_close($ch);
                return false;
            }
            
            $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            
            // Verificar código HTTP
            return ($http_code == 200);
        } catch (Exception $e) {
            error_log("Error al verificar conexión WhatsApp: " . $e->getMessage());
            return false;
        }
    }
}