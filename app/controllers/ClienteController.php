<?php
/**
 * ClienteController - Controlador para gestionar los clientes
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../models/Cliente.php';
require_once __DIR__ . '/../helpers/qr_helper.php';

class ClienteController {
    private $cliente_model;
    
    public function __construct() {
        $this->cliente_model = new Cliente();
    }
    
    /**
     * Obtener cliente por ID
     * 
     * @param int $id ID del cliente
     * @return array|false Datos del cliente o false si no existe
     */
    public function obtenerPorId($id) {
        return $this->cliente_model->obtenerPorId($id);
    }
    
    /**
     * Obtener todos los clientes
     * 
     * @param string $filtro Filtro de búsqueda (opcional)
     * @param int $cobrador_id ID del cobrador para filtrar (opcional)
     * @return array Lista de clientes
     */
    public function obtenerTodos($filtro = '', $cobrador_id = null) {
        return $this->cliente_model->obtenerTodos($filtro, $cobrador_id);
    }
    
    /**
     * Crear nuevo cliente
     * 
     * @param array $datos Datos del cliente
     * @return array Resultado de la operación
     */
    public function crear($datos) {
        try {
            // Validar datos obligatorios
            $campos_requeridos = ['nombre', 'apellido', 'telefono', 'direccion'];
            foreach ($campos_requeridos as $campo) {
                if (empty($datos[$campo])) {
                    return [
                        'exito' => false,
                        'mensaje' => "El campo {$campo} es obligatorio"
                    ];
                }
            }
            
            // Validar formato de teléfono (solo números)
            if (!preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El formato del teléfono no es válido'
                ];
            }
            
            // Verificar si ya existe un cliente con el mismo teléfono
            $cliente_existente = $this->cliente_model->obtenerPorTelefono($datos['telefono']);
            if ($cliente_existente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Ya existe un cliente con este número de teléfono'
                ];
            }
            
            // Preparar datos para guardar
            $cliente_datos = [
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'telefono' => $datos['telefono'],
                'whatsapp' => $datos['whatsapp'] ?? $datos['telefono'],
                'direccion' => $datos['direccion'],
                'documento' => $datos['documento'] ?? '',
                'email' => $datos['email'] ?? '',
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                'cobrador_id' => $datos['cobrador_id'] ?? null,
                'zona' => $datos['zona'] ?? '',
                'estado' => 'activo',
                'fecha_registro' => date('Y-m-d H:i:s')
            ];
            
            // Insertar cliente
            $cliente_id = $this->cliente_model->insertar($cliente_datos);
            
            if (!$cliente_id) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al guardar el cliente'
                ];
            }
            
            // Generar código QR único para el cliente
            $qr_content = generarQRCliente($cliente_id);
            $qr_path = guardarQR($qr_content, $cliente_id);
            
            // Actualizar cliente con ruta de QR
            $this->cliente_model->actualizarQR($cliente_id, $qr_path, $qr_content);
            
            return [
                'exito' => true,
                'mensaje' => 'Cliente registrado correctamente',
                'cliente_id' => $cliente_id,
                'qr_path' => $qr_path
            ];
        } catch (Exception $e) {
            error_log("Error al crear cliente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar la solicitud'
            ];
        }
    }
    
    /**
     * Actualizar datos de cliente
     * 
     * @param int $id ID del cliente
     * @param array $datos Datos a actualizar
     * @return array Resultado de la operación
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar que el cliente exista
            $cliente = $this->cliente_model->obtenerPorId($id);
            
            if (!$cliente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Cliente no encontrado'
                ];
            }
            
            // Validar datos obligatorios
            $campos_requeridos = ['nombre', 'apellido', 'telefono', 'direccion'];
            foreach ($campos_requeridos as $campo) {
                if (empty($datos[$campo])) {
                    return [
                        'exito' => false,
                        'mensaje' => "El campo {$campo} es obligatorio"
                    ];
                }
            }
            
            // Validar formato de teléfono (solo números)
            if (!preg_match('/^[0-9]{8,15}$/', $datos['telefono'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'El formato del teléfono no es válido'
                ];
            }
            
            // Verificar si ya existe otro cliente con el mismo teléfono
            if ($datos['telefono'] !== $cliente['telefono']) {
                $cliente_existente = $this->cliente_model->obtenerPorTelefono($datos['telefono']);
                if ($cliente_existente && $cliente_existente['id'] != $id) {
                    return [
                        'exito' => false,
                        'mensaje' => 'Ya existe otro cliente con este número de teléfono'
                    ];
                }
            }
            
            // Preparar datos para actualizar
            $cliente_datos = [
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'telefono' => $datos['telefono'],
                'whatsapp' => $datos['whatsapp'] ?? $datos['telefono'],
                'direccion' => $datos['direccion'],
                'documento' => $datos['documento'] ?? '',
                'email' => $datos['email'] ?? '',
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
                'cobrador_id' => $datos['cobrador_id'] ?? $cliente['cobrador_id'],
                'zona' => $datos['zona'] ?? $cliente['zona'],
                'fecha_actualizacion' => date('Y-m-d H:i:s')
            ];
            
            // Actualizar cliente
            $actualizado = $this->cliente_model->actualizar($id, $cliente_datos);
            
            if (!$actualizado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al actualizar el cliente'
                ];
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Cliente actualizado correctamente'
            ];
        } catch (Exception $e) {
            error_log("Error al actualizar cliente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar la solicitud'
            ];
        }
    }
    
    /**
     * Cambiar estado de cliente (activar/desactivar)
     * 
     * @param int $id ID del cliente
     * @param string $estado Nuevo estado ('activo', 'inactivo')
     * @return array Resultado de la operación
     */
    public function cambiarEstado($id, $estado) {
        try {
            // Verificar que el cliente exista
            $cliente = $this->cliente_model->obtenerPorId($id);
            
            if (!$cliente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Cliente no encontrado'
                ];
            }
            
            // Validar estado
            if (!in_array($estado, ['activo', 'inactivo'])) {
                return [
                    'exito' => false,
                    'mensaje' => 'Estado no válido'
                ];
            }
            
            // Actualizar estado
            $actualizado = $this->cliente_model->actualizarEstado($id, $estado);
            
            if (!$actualizado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al cambiar el estado del cliente'
                ];
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Estado del cliente actualizado correctamente'
            ];
        } catch (Exception $e) {
            error_log("Error al cambiar estado del cliente: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar la solicitud'
            ];
        }
    }
    
    /**
     * Obtener clientes con créditos activos
     * 
     * @param int $cobrador_id ID del cobrador (opcional)
     * @return array Lista de clientes con créditos activos
     */
    public function obtenerClientesConCreditosActivos($cobrador_id = null) {
        return $this->cliente_model->obtenerClientesConCreditosActivos($cobrador_id);
    }
    
    /**
     * Generar nuevo código QR para un cliente
     * 
     * @param int $id ID del cliente
     * @return array Resultado de la operación
     */
    public function regenerarQR($id) {
        try {
            // Verificar que el cliente exista
            $cliente = $this->cliente_model->obtenerPorId($id);
            
            if (!$cliente) {
                return [
                    'exito' => false,
                    'mensaje' => 'Cliente no encontrado'
                ];
            }
            
            // Generar nuevo QR
            $qr_content = generarQRCliente($id);
            $qr_path = guardarQR($qr_content, $id);
            
            // Actualizar cliente con nueva ruta de QR
            $actualizado = $this->cliente_model->actualizarQR($id, $qr_path, $qr_content);
            
            if (!$actualizado) {
                return [
                    'exito' => false,
                    'mensaje' => 'Error al regenerar el código QR'
                ];
            }
            
            return [
                'exito' => true,
                'mensaje' => 'Código QR regenerado correctamente',
                'qr_path' => $qr_path
            ];
        } catch (Exception $e) {
            error_log("Error al regenerar QR: " . $e->getMessage());
            return [
                'exito' => false,
                'mensaje' => 'Error al procesar la solicitud'
            ];
        }
    }
}