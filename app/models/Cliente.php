<?php
/**
 * Cliente Model
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../helpers/qr_helper.php';

class Cliente {
    private $db;
    
    public function __construct() {
        // Obtener instancia de la base de datos
        $this->db = Database::getInstance();
    }
    
    /**
     * Crear un nuevo cliente
     * 
     * @param array $data Datos del cliente
     * @return int|boolean ID del cliente creado o false en caso de error
     */
    public function crear($data) {
        try {
            $this->db->beginTransaction();
            
            // Generar código QR único para el cliente
            $codigo_qr = $this->generarCodigoQR();
            
            // Preparar consulta SQL
            $sql = "INSERT INTO clientes (
                    codigo_qr, nombre, apellido, telefono, whatsapp, 
                    direccion, zona, referencias_direccion, identificacion, 
                    fecha_nacimiento, cobrador_id
                ) VALUES (
                    ?, ?, ?, ?, ?, 
                    ?, ?, ?, ?, 
                    ?, ?
                )";
            
            // Ejecutar consulta
            $this->db->query($sql, [
                $codigo_qr,
                $data['nombre'],
                $data['apellido'],
                $data['telefono'],
                $data['whatsapp'] ?? $data['telefono'], // Si no hay WhatsApp, usar teléfono
                $data['direccion'],
                $data['zona'],
                $data['referencias_direccion'] ?? null,
                $data['identificacion'],
                $data['fecha_nacimiento'] ?? null,
                $data['cobrador_id'] ?? null
            ]);
            
            // Obtener ID del cliente insertado
            $cliente_id = $this->db->lastInsertId();
            
            // Generar imagen de QR y guardarla
            $this->generarImagenQR($cliente_id, $codigo_qr);
            
            $this->db->commit();
            
            return $cliente_id;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error al crear cliente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar datos de un cliente
     * 
     * @param int $id ID del cliente
     * @param array $data Datos a actualizar
     * @return boolean
     */
    public function actualizar($id, $data) {
        try {
            // Construir conjunto de campos a actualizar
            $campos = [];
            $valores = [];
            
            // Verificar qué campos se actualizan
            $campos_permitidos = [
                'nombre', 'apellido', 'telefono', 'whatsapp', 
                'direccion', 'zona', 'referencias_direccion', 
                'identificacion', 'fecha_nacimiento', 'estado', 'cobrador_id'
            ];
            
            foreach ($campos_permitidos as $campo) {
                if (isset($data[$campo])) {
                    $campos[] = "{$campo} = ?";
                    $valores[] = $data[$campo];
                }
            }
            
            // Si no hay campos a actualizar, retornar
            if (empty($campos)) {
                return true;
            }
            
            // Agregar ID al final de los valores
            $valores[] = $id;
            
            // Crear consulta SQL
            $sql = "UPDATE clientes SET " . implode(", ", $campos) . " WHERE id = ?";
            
            // Ejecutar consulta
            $this->db->query($sql, $valores);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al actualizar cliente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener cliente por ID
     * 
     * @param int $id ID del cliente
     * @return array|null Datos del cliente o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT c.*, u.nombre as cobrador_nombre, u.apellido as cobrador_apellido 
                    FROM clientes c 
                    LEFT JOIN usuarios u ON c.cobrador_id = u.id 
                    WHERE c.id = ?";
            
            $resultado = $this->db->query($sql, [$id]);
            
            return $resultado->fetch() ?: null;
        } catch (Exception $e) {
            error_log("Error al obtener cliente: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Buscar cliente por código QR
     * 
     * @param string $codigo_qr Código QR
     * @return array|null Datos del cliente o null si no existe
     */
    public function obtenerPorQR($codigo_qr) {
        try {
            $sql = "SELECT c.*, u.nombre as cobrador_nombre, u.apellido as cobrador_apellido 
                    FROM clientes c 
                    LEFT JOIN usuarios u ON c.cobrador_id = u.id 
                    WHERE c.codigo_qr = ?";
            
            $resultado = $this->db->query($sql, [$codigo_qr]);
            
            return $resultado->fetch() ?: null;
        } catch (Exception $e) {
            error_log("Error al obtener cliente por QR: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtener todos los clientes
     * 
     * @param array $filtros Filtros opcionales (estado, zona, cobrador_id, etc.)
     * @param int $pagina Número de página (para paginación)
     * @param int $por_pagina Cantidad de registros por página
     * @return array Lista de clientes
     */
    public function obtenerTodos($filtros = [], $pagina = 1, $por_pagina = 10) {
        try {
            // Construir consulta base
            $sql = "SELECT c.*, u.nombre as cobrador_nombre, u.apellido as cobrador_apellido 
                    FROM clientes c 
                    LEFT JOIN usuarios u ON c.cobrador_id = u.id";
            
            // Condiciones
            $condiciones = [];
            $parametros = [];
            
            // Procesar filtros
            if (!empty($filtros['estado'])) {
                $condiciones[] = "c.estado = ?";
                $parametros[] = $filtros['estado'];
            }
            
            if (!empty($filtros['zona'])) {
                $condiciones[] = "c.zona = ?";
                $parametros[] = $filtros['zona'];
            }
            
            if (!empty($filtros['cobrador_id'])) {
                $condiciones[] = "c.cobrador_id = ?";
                $parametros[] = $filtros['cobrador_id'];
            }
            
            if (!empty($filtros['busqueda'])) {
                $condiciones[] = "(c.nombre LIKE ? OR c.apellido LIKE ? OR c.identificacion LIKE ? OR c.telefono LIKE ?)";
                $termino = "%" . $filtros['busqueda'] . "%";
                $parametros[] = $termino;
                $parametros[] = $termino;
                $parametros[] = $termino;
                $parametros[] = $termino;
            }
            
            // Agregar condiciones a la consulta
            if (!empty($condiciones)) {
                $sql .= " WHERE " . implode(" AND ", $condiciones);
            }
            
            // Ordenar
            $sql .= " ORDER BY c.apellido ASC, c.nombre ASC";
            
            // Paginación
            $offset = ($pagina - 1) * $por_pagina;
            $sql .= " LIMIT " . $por_pagina . " OFFSET " . $offset;
            
            // Ejecutar consulta
            $resultado = $this->db->query($sql, $parametros);
            
            return $resultado->fetchAll();
        } catch (Exception $e) {
            error_log("Error al obtener clientes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Contar total de clientes (para paginación)
     * 
     * @param array $filtros Filtros opcionales
     * @return int Número total de clientes
     */
    public function contarTotal($filtros = []) {
        try {
            // Construir consulta base
            $sql = "SELECT COUNT(*) as total FROM clientes c";
            
            // Condiciones
            $condiciones = [];
            $parametros = [];
            
            // Procesar filtros (igual que en obtenerTodos)
            if (!empty($filtros['estado'])) {
                $condiciones[] = "c.estado = ?";
                $parametros[] = $filtros['estado'];
            }
            
            if (!empty($filtros['zona'])) {
                $condiciones[] = "c.zona = ?";
                $parametros[] = $filtros['zona'];
            }
            
            if (!empty($filtros['cobrador_id'])) {
                $condiciones[] = "c.cobrador_id = ?";
                $parametros[] = $filtros['cobrador_id'];
            }
            
            if (!empty($filtros['busqueda'])) {
                $condiciones[] = "(c.nombre LIKE ? OR c.apellido LIKE ? OR c.identificacion LIKE ? OR c.telefono LIKE ?)";
                $termino = "%" . $filtros['busqueda'] . "%";
                $parametros[] = $termino;
                $parametros[] = $termino;
                $parametros[] = $termino;
                $parametros[] = $termino;
            }
            
            // Agregar condiciones a la consulta
            if (!empty($condiciones)) {
                $sql .= " WHERE " . implode(" AND ", $condiciones);
            }
            
            // Ejecutar consulta
            $resultado = $this->db->query($sql, $parametros);
            $datos = $resultado->fetch();
            
            return isset($datos['total']) ? (int)$datos['total'] : 0;
        } catch (Exception $e) {
            error_log("Error al contar clientes: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Cambiar estado de un cliente
     * 
     * @param int $id ID del cliente
     * @param string $estado Nuevo estado (activo, inactivo, bloqueado)
     * @return boolean
     */
    public function cambiarEstado($id, $estado) {
        try {
            $sql = "UPDATE clientes SET estado = ? WHERE id = ?";
            $this->db->query($sql, [$estado, $id]);
            return true;
        } catch (Exception $e) {
            error_log("Error al cambiar estado del cliente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Generar código QR único para cliente
     * 
     * @return string Código QR único
     */
    private function generarCodigoQR() {
        // Generar un código único basado en timestamp y random
        $codigo = 'QR' . time() . rand(1000, 9999);
        
        // Verificar que no exista ya en la base de datos
        $sql = "SELECT COUNT(*) as total FROM clientes WHERE codigo_qr = ?";
        $resultado = $this->db->query($sql, [$codigo]);
        $datos = $resultado->fetch();
        
        // Si ya existe, generar otro recursivamente
        if ($datos['total'] > 0) {
            return $this->generarCodigoQR();
        }
        
        return $codigo;
    }
    
    /**
     * Generar imagen de código QR y guardarla
     * 
     * @param int $cliente_id ID del cliente
     * @param string $codigo_qr Código QR
     * @return void
     */
    private function generarImagenQR($cliente_id, $codigo_qr) {
        // Usar la función del helper para generar y guardar la imagen
        // El contenido del QR incluye información cifrada del cliente
        $contenido = json_encode([
            'id' => $cliente_id,
            'code' => $codigo_qr,
            'timestamp' => time()
        ]);
        
        // Cifrar el contenido (implementado en qr_helper.php)
        $contenido_seguro = cifrarQR($contenido);
        
        // Generar y guardar imagen
        generarImagenQR($cliente_id, $contenido_seguro);
    }
    
    /**
     * Obtener la URL de la imagen del código QR de un cliente
     * 
     * @param int $cliente_id ID del cliente
     * @return string URL de la imagen del QR
     */
    public function obtenerURLQR($cliente_id) {
        $ruta_qr = "../uploads/qr/cliente_" . $cliente_id . ".png";
        
        // Verificar si el archivo existe
        if (file_exists($ruta_qr)) {
            return $ruta_qr;
        }
        
        // Si no existe, intentar regenerarlo
        $cliente = $this->obtenerPorId($cliente_id);
        if ($cliente) {
            $this->generarImagenQR($cliente_id, $cliente['codigo_qr']);
            return $ruta_qr;
        }
        
        return null;
    }
    
    /**
     * Obtener clientes con pagos pendientes para hoy
     * 
     * @param int $cobrador_id ID del cobrador (opcional)
     * @return array Lista de clientes con pagos pendientes
     */
    public function obtenerClientesConPagosPendientesHoy($cobrador_id = null) {
        try {
            $fecha_hoy = date('Y-m-d');
            
            $sql = "SELECT c.*, p.id as pago_id, p.monto, p.numero_cuota, 
                    cr.id as credito_id, cr.monto_total, cr.numero_cuotas,
                    DATEDIFF(?, p.fecha_programada) as dias_atraso
                    FROM clientes c
                    INNER JOIN pagos p ON c.id = p.cliente_id
                    INNER JOIN creditos cr ON p.credito_id = cr.id
                    WHERE p.estado = 'pendiente'
                    AND p.fecha_programada <= ?
                    AND c.estado = 'activo'";
            
            $parametros = [$fecha_hoy, $fecha_hoy];
            
            // Filtrar por cobrador si se especifica
            if ($cobrador_id) {
                $sql .= " AND c.cobrador_id = ?";
                $parametros[] = $cobrador_id;
            }
            
            $sql .= " ORDER BY p.fecha_programada ASC, c.apellido ASC, c.nombre ASC";
            
            $resultado = $this->db->query($sql, $parametros);
            
            return $resultado->fetchAll();
        } catch (Exception $e) {
            error_log("Error al obtener clientes con pagos pendientes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener resumen de estados de clientes
     * 
     * @param int $cobrador_id ID del cobrador (opcional)
     * @return array Estadísticas de clientes (total, activos, inactivos, bloqueados)
     */
    public function obtenerEstadisticas($cobrador_id = null) {
        try {
            $stats = [
                'total' => 0,
                'activos' => 0,
                'inactivos' => 0,
                'bloqueados' => 0,
                'con_pagos_hoy' => 0,
                'con_pagos_atrasados' => 0
            ];
            
            // Construir condición para cobrador
            $condicion_cobrador = "";
            $parametros = [];
            
            if ($cobrador_id) {
                $condicion_cobrador = " WHERE cobrador_id = ?";
                $parametros[] = $cobrador_id;
            }
            
            // Total clientes y por estado
            $sql = "SELECT estado, COUNT(*) as total FROM clientes" . $condicion_cobrador . " GROUP BY estado";
            $resultado = $this->db->query($sql, $parametros);
            
            foreach ($resultado->fetchAll() as $row) {
                $stats['total'] += $row['total'];
                
                if ($row['estado'] == 'activo') {
                    $stats['activos'] = $row['total'];
                } elseif ($row['estado'] == 'inactivo') {
                    $stats['inactivos'] = $row['total'];
                } elseif ($row['estado'] == 'bloqueado') {
                    $stats['bloqueados'] = $row['total'];
                }
            }
            
            // Contar clientes con pagos hoy
            $fecha_hoy = date('Y-m-d');
            $sql_pagos_hoy = "
                SELECT COUNT(DISTINCT c.id) as total
                FROM clientes c
                INNER JOIN pagos p ON c.id = p.cliente_id
                WHERE p.fecha_programada = ?
                AND p.estado = 'pendiente'
                AND c.estado = 'activo'";
            
            $params_hoy = [$fecha_hoy];
            
            if ($cobrador_id) {
                $sql_pagos_hoy .= " AND c.cobrador_id = ?";
                $params_hoy[] = $cobrador_id;
            }
            
            $resultado_hoy = $this->db->query($sql_pagos_hoy, $params_hoy);
            $stats['con_pagos_hoy'] = $resultado_hoy->fetch()['total'] ?? 0;
            
            // Contar clientes con pagos atrasados
            $sql_atrasados = "
                SELECT COUNT(DISTINCT c.id) as total
                FROM clientes c
                INNER JOIN pagos p ON c.id = p.cliente_id
                WHERE p.fecha_programada < ?
                AND p.estado = 'pendiente'
                AND c.estado = 'activo'";
            
            $params_atrasados = [$fecha_hoy];
            
            if ($cobrador_id) {
                $sql_atrasados .= " AND c.cobrador_id = ?";
                $params_atrasados[] = $cobrador_id;
            }
            
            $resultado_atrasados = $this->db->query($sql_atrasados, $params_atrasados);
            $stats['con_pagos_atrasados'] = $resultado_atrasados->fetch()['total'] ?? 0;
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas de clientes: " . $e->getMessage());
            return $stats;
        }
    }
}