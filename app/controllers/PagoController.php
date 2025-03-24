<?php
/**
 * PagoController - Controlador para gestionar los pagos de créditos
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../models/Pago.php';
require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../models/Credito.php';
require_once __DIR__ . '/../helpers/qr_helper.php';

class PagoController {
    private $pago_model;
    private $cliente_model;
    private $credito_model;
    
    public function __construct() {
        $this->pago_model = new Pago();
        $this->cliente_model = new Cliente();
        $this->credito_model = new Credito();
    }
    
    /**
     * Obtener pagos pendientes para un cobrador
     * 
     * @param int $cobrador_id ID del cobrador
     * @param string $fecha Fecha para obtener pagos (YYYY-MM-DD, default: hoy)
     * @return array Lista de pagos pendientes
     */
    public function obtenerPagosPendientesCobrador($cobrador_id, $fecha = null) {
        if ($fecha === null) {
            $fecha = date('Y-m-d');
        }
        
        return $this->pago_model->obtenerPagosPendientesPorCobrador($cobrador_id, $fecha);
    }
    
    /**
     * Procesar pago de una cuota
     * 
     * @param int $pago_id ID del pago
     * @param int $cobrador_id ID del cobrador que registra el pago
     * @param float $monto Monto pagado
     * @param string $metodo_pago Método de pago utilizado
     * @param array $ubicacion Datos de ubicación (opcional)
     * @return array Resultado del procesamiento
     */
    public function procesarPago($pago_id, $cobrador_id, $monto, $metodo_pago, $ubicacion = null) {
        try {
            // Obtener información del pago
            $pago = $this->pago_model->obtenerPorId($pago_id);
            
            if (!$pago) {
                return [
                    'exito' => false,
                    'mensaje' => 'Pago no encontrado'
                ];
            }
            
            // Verificar que el pago esté pendiente
            if ($pago['estado'] !== 'pendiente') {
                return [
                    'exito' => false,
                    'mensaje' => 'Este pago ya ha sido procesado'
                ];
            }
            
            // Obtener información del crédito
            $credito = $this->credito_model->obtenerPorId($pago['credito_id']);
            
            if (!$credito) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error: No se encontró el crédito asociado'
                ];
            }
            
            // Preparar datos para actualizar el pago
            $datos_pago = [
                'estado' => 'pagado',
                'monto_pagado' => $monto,
                'fecha_pago' => date('Y-m-d H:i:s'),
                'cobrador_id' => $cobrador_id,
                'metodo_pago' => $metodo_pago
            ];
            
            // Agregar ubicación si está disponible
            if ($ubicacion && isset($ubicacion['latitud']) && isset($ubicacion['longitud'])) {
                $datos_pago['latitud'] = $ubicacion['latitud'];
                $datos_pago['longitud'] = $ubicacion['longitud'];
            }
            
            // Actualizar registro de pago
            $pago_actualizado = $this->pago_model->actualizar($pago_id, $datos_pago);
            
            if (!$pago_actualizado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al registrar el pago'
                ];
            }
            
            // Actualizar saldo del crédito
            $saldo_actual = $credito['saldo'];
            $nuevo_saldo = $saldo_actual - $monto;
            
            $this->credito_model->actualizarSaldo($credito['id'], $nuevo_saldo);
            
            // Verificar si es el último pago del crédito
            $pagos_pendientes = $this->pago_model->contarPagosPendientes($credito['id']);
            
            if ($pagos_pendientes === 0) {
                // Actualizar estado del crédito a completado
                $this->credito_model->actualizarEstado($credito['id'], 'completado');
            }
            
            // Generar comprobante
            $comprobante_path = $this->generarComprobante($pago_id);
            
            // Obtener información del cliente para enviar notificación
            $cliente = $this->cliente_model->obtenerPorId($credito['cliente_id']);
            
            return [
                'exito' => true,
                'mensaje' => 'Pago registrado correctamente',
                'pago_id' => $pago_id,
                'comprobante_path' => $comprobante_path,
                'saldo_restante' => $nuevo_saldo,
                'pagos_pendientes' => $pagos_pendientes
            ];
        } catch (Exception $e) {
            error_log("Error al procesar pago: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar el pago: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Procesar pago mediante escaneo de QR
     * 
     * @param string $qr_content Contenido del QR escaneado
     * @param int $cobrador_id ID del cobrador que realiza el cobro
     * @param float $monto Monto del pago (opcional, si es diferente al de la cuota)
     * @param string $metodo_pago Método de pago (efectivo, transferencia, etc.)
     * @param array $ubicacion Datos de ubicación (latitud, longitud)
     * @return array Resultado del procesamiento
     */
    public function procesarPagoQR($qr_content, $cobrador_id, $monto = null, $metodo_pago = 'efectivo', $ubicacion = null) {
        try {
            // Verificar y descifrar contenido del QR
            $datos_qr = verificarQR($qr_content);
            
            if (!$datos_qr) {
                return [
                    'exito' => false,
                    'mensaje' => 'Código QR inválido o corrupto'
                ];
            }
            
            // Obtener datos del cliente
            $cliente_id = $datos_qr['id'];
            $cliente = $this->cliente_model->obtenerPorId($cliente_id);
            
            if (!$cliente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Cliente no encontrado'
                ];
            }
            
            // Verificar si el cliente está activo
            if ($cliente['estado'] !== 'activo') {
                return [
                    'exito' => false,
                    'mensaje' => 'Este cliente está ' . $cliente['estado'] . '. No se pueden procesar pagos.'
                ];
            }
            
            // Obtener el pago pendiente más antiguo del cliente
            $pago_pendiente = $this->pago_model->obtenerPagoPendienteMasAntiguo($cliente_id);
            
            if (!$pago_pendiente) {
                return [
                    'exito' => false,
                    'mensaje' => 'No hay pagos pendientes para este cliente'
                ];
            }
            
            // Procesar el pago utilizando el método general
            return $this->procesarPago(
                $pago_pendiente['id'],
                $cobrador_id,
                $monto ?? $pago_pendiente['monto'],
                $metodo_pago,
                $ubicacion
            );
        } catch (Exception $e) {
            error_log("Error al procesar pago QR: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar el pago: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Generar comprobante de pago
     * 
     * @param int $pago_id ID del pago
     * @return string Ruta del comprobante generado
     */
    private function generarComprobante($pago_id) {
        // Obtener datos del pago
        $pago = $this->pago_model->obtenerPorId($pago_id);
        
        if (!$pago) {
            return '';
        }
        
        // Obtener datos del crédito
        $credito = $this->credito_model->obtenerPorId($pago['credito_id']);
        
        // Obtener datos del cliente
        $cliente = $this->cliente_model->obtenerPorId($credito['cliente_id']);
        
        // Nombre del archivo y directorio
        $directorio = '../uploads/comprobantes/';
        $nombre_archivo = 'comprobante_' . $pago_id . '_' . date('YmdHis') . '.pdf';
        $ruta_completa = $directorio . $nombre_archivo;
        
        // Verificar que exista el directorio
        if (!is_dir($directorio)) {
            mkdir($directorio, 0755, true);
        }
        
        // Aquí iría la generación del PDF usando alguna librería como FPDF, TCPDF, etc.
        // Por ahora solo simulamos la generación
        $contenido = "COMPROBANTE DE PAGO\n\n";
        $contenido .= "Fecha: " . date('d/m/Y H:i', strtotime($pago['fecha_pago'])) . "\n";
        $contenido .= "Cliente: " . $cliente['nombre'] . ' ' . $cliente['apellido'] . "\n";
        $contenido .= "Monto: $" . number_format($pago['monto_pagado'], 2) . "\n";
        $contenido .= "Método de pago: " . $pago['metodo_pago'] . "\n";
        
        // Guardar el contenido en un archivo de texto (simulando un PDF)
        file_put_contents($ruta_completa, $contenido);
        
        // Actualizar la ruta del comprobante en el registro del pago
        $this->pago_model->actualizarComprobante($pago_id, $nombre_archivo);
        
        return $ruta_completa;
    }
    
    /**
     * Enviar comprobante por WhatsApp
     * 
     * @param int $pago_id ID del pago
     * @return boolean Éxito al enviar comprobante
     */
    public function enviarComprobanteWhatsApp($pago_id) {
        // Obtener datos del pago
        $pago = $this->pago_model->obtenerPorId($pago_id);
        
        if (!$pago || empty($pago['comprobante'])) {
            return false;
        }
        
        // Obtener datos del crédito
        $credito = $this->credito_model->obtenerPorId($pago['credito_id']);
        
        // Obtener datos del cliente
        $cliente = $this->cliente_model->obtenerPorId($credito['cliente_id']);
        
        if (empty($cliente['whatsapp'])) {
            return false;
        }
        
        // Ruta completa del comprobante
        $ruta_comprobante = '../uploads/comprobantes/' . $pago['comprobante'];
        
        if (!file_exists($ruta_comprobante)) {
            return false;
        }
        
        // Mensaje para el cliente
        $mensaje = "¡Gracias por tu pago, {$cliente['nombre']}!\n\n";
        $mensaje .= "Fecha: " . date('d/m/Y H:i', strtotime($pago['fecha_pago'])) . "\n";
        $mensaje .= "Monto: $" . number_format($pago['monto_pagado'], 2) . "\n";
        $mensaje .= "Método de pago: " . $pago['metodo_pago'] . "\n\n";
        
        // Verificar si quedan más pagos pendientes
        $pagos_pendientes = $this->pago_model->contarPagosPendientes($credito['id']);
        
        if ($pagos_pendientes > 0) {
            $proximo_pago = $this->pago_model->obtenerPagoPendienteMasAntiguo($cliente['id']);
            if ($proximo_pago) {
                $fecha_proximo = date('d/m/Y', strtotime($proximo_pago['fecha_programada']));
                $mensaje .= "Tu próximo pago está programado para el {$fecha_proximo}.\n";
            }
        } else {
            $mensaje .= "¡Felicidades! Has completado todos los pagos de tu crédito.\n";
        }
        
        // Aquí iría la integración con la API de WhatsApp
        // Por ahora simulamos el envío
        error_log("Enviando comprobante por WhatsApp a {$cliente['whatsapp']}: {$mensaje}");
        
        // Actualizar el estado de envío en el pago
        $this->pago_model->actualizarEnvioComprobante($pago_id, true);
        
        return true;
    }
    
    /**
     * Marcar pago como no encontrado (cliente no estaba)
     * 
     * @param int $pago_id ID del pago
     * @param int $cobrador_id ID del cobrador
     * @param string $nota Nota explicativa
     * @return array Resultado de la operación
     */
    public function marcarClienteNoEncontrado($pago_id, $cobrador_id, $nota = '') {
        try {
            // Verificar que el pago exista
            $pago = $this->pago_model->obtenerPorId($pago_id);
            
            if (!$pago) {
                return [
                    'exito' => false,
                    'mensaje' => 'Pago no encontrado'
                ];
            }
            
            // Actualizar el registro de la visita
            $datos_visita = [
                'estado_visita' => 'no_encontrado',
                'cobrador_id' => $cobrador_id,
                'fecha_visita' => date('Y-m-d H:i:s'),
                'nota' => $nota
            ];
            
            $visita_actualizada = $this->pago_model->actualizarVisita($pago_id, $datos_visita);
            
            if (!$visita_actualizada) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al registrar la visita'
                ];
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Visita registrada como cliente no encontrado'
            ];
        } catch (Exception $e) {
            error_log("Error al marcar cliente no encontrado: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar la solicitud: ' . $e->getMessage()
            ];
        }
    }
    
    /**
     * Obtener estadísticas de pagos para dashboard o reportes
     * 
     * @param string $fecha_inicio Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @param int $cobrador_id ID del cobrador (opcional)
     * @return array Estadísticas de pagos
     */
    public function obtenerEstadisticas($fecha_inicio, $fecha_fin, $cobrador_id = null) {
        try {
            // Validar fechas
            if (!$fecha_inicio || !$fecha_fin) {
                $fecha_fin = date('Y-m-d');
                $fecha_inicio = date('Y-m-d', strtotime('-7 days'));
            }
            
            // Calcular días en el período
            $dias_periodo = (strtotime($fecha_fin) - strtotime($fecha_inicio)) / (60 * 60 * 24) + 1;
            
            // Obtener pagos en el período
            $pagos = $this->pago_model->obtenerPagosPorPeriodo($fecha_inicio, $fecha_fin, $cobrador_id);
            
            // Estadísticas generales
            $total_pagos = count($pagos);
            $monto_total = 0;
            $pagos_atrasados = 0;
            
            // Agrupación por día
            $pagos_diarios = [];
            $montos_diarios = [];
            
            // Inicializar arrays para cada día del período
            $fecha_actual = $fecha_inicio;
            while (strtotime($fecha_actual) <= strtotime($fecha_fin)) {
                $pagos_diarios[$fecha_actual] = 0;
                $montos_diarios[$fecha_actual] = 0;
                $fecha_actual = date('Y-m-d', strtotime($fecha_actual . ' +1 day'));
            }
            
            // Agrupación por método de pago
            $metodos_pago = [
                'efectivo' => 0,
                'transferencia' => 0,
                'otro' => 0
            ];
            
            // Procesar cada pago
            foreach ($pagos as $pago) {
                $monto_total += $pago['monto_pagado'];
                
                // Agrupar por día
                $fecha_pago = date('Y-m-d', strtotime($pago['fecha_pago']));
                
                if (isset($pagos_diarios[$fecha_pago])) {
                    $pagos_diarios[$fecha_pago]++;
                }
                
                if (isset($montos_diarios[$fecha_pago])) {
                    $montos_diarios[$fecha_pago] += $pago['monto_pagado'];
                }
                
                // Agrupar por método de pago
                $metodo = strtolower($pago['metodo_pago']);
                if ($metodo == 'efectivo') {
                    $metodos_pago['efectivo']++;
                } elseif ($metodo == 'transferencia') {
                    $metodos_pago['transferencia']++;
                } else {
                    $metodos_pago['otro']++;
                }
                
                // Contar pagos atrasados
                if ($pago['dias_atraso'] > 0) {
                    $pagos_atrasados++;
                }
            }
            
            // Calcular promedio diario
            $promedio_diario = $dias_periodo > 0 ? $monto_total / $dias_periodo : 0;
            
            return [
                'total_pagos' => $total_pagos,
                'monto_total' => $monto_total,
                'promedio_diario' => $promedio_diario,
                'pagos_atrasados' => $pagos_atrasados,
                'pagos_diarios' => $pagos_diarios,
                'montos_diarios' => $montos_diarios,
                'metodos_pago' => $metodos_pago,
                'dias_periodo' => $dias_periodo
            ];
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener últimos pagos realizados por un cobrador
     * 
     * @param int $cobrador_id ID del cobrador
     * @param int $limite Límite de pagos a obtener
     * @return array Lista de últimos pagos
     */
    public function obtenerUltimosPagos($cobrador_id, $limite = 10) {
        try {
            return $this->pago_model->obtenerUltimosPagos($cobrador_id, $limite);
        } catch (Exception $e) {
            error_log("Error al obtener últimos pagos: " . $e->getMessage());
            return [];
        }
    }
}