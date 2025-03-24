<?php
/**
 * Modelo Pago - Gestiona los pagos de créditos
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../config/database.php';

class Pago {
    private $db;
    private $table = 'pagos';
    
    // Mapeado de columnas (ajustar según tu estructura real)
    private $columnMap = [
        'credito_monto' => 'valor_credito',    // Posibles nombres alternativos para la columna monto del crédito
        'credito_plazo' => 'plazo',            // Posibles nombres alternativos para la columna plazo
        'numero_cuotas' => 'total_cuotas'      // Posibles nombres alternativos para el número de cuotas
    ];
    
    public function __construct() {
        $this->db = Database::getInstance();
        $this->detectColumns();
    }
    
    /**
     * Detecta nombres de columnas reales en la base de datos
     */
    private function detectColumns() {
        try {
            // Obtener estructura de la tabla creditos
            $query = "DESCRIBE creditos";
            $stmt = $this->db->query($query, []);
            $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Actualizar mapeo según columnas reales
            if (in_array('monto', $columns)) {
                $this->columnMap['credito_monto'] = 'monto';
            } elseif (in_array('valor', $columns)) {
                $this->columnMap['credito_monto'] = 'valor';
            } elseif (in_array('valor_credito', $columns)) {
                $this->columnMap['credito_monto'] = 'valor_credito';
            }
            
            if (in_array('plazo', $columns)) {
                $this->columnMap['credito_plazo'] = 'plazo';
            } elseif (in_array('duracion', $columns)) {
                $this->columnMap['credito_plazo'] = 'duracion';
            }
            
            if (in_array('numero_cuotas', $columns)) {
                $this->columnMap['numero_cuotas'] = 'numero_cuotas';
            } elseif (in_array('total_cuotas', $columns)) {
                $this->columnMap['numero_cuotas'] = 'total_cuotas';
            } elseif (in_array('cuotas', $columns)) {
                $this->columnMap['numero_cuotas'] = 'cuotas';
            }
        } catch (PDOException $e) {
            error_log("Error al detectar columnas: " . $e->getMessage());
        }
    }
    
    /**
     * Crear un nuevo pago (alias para insertar)
     * 
     * @param array $datos Datos del pago
     * @return int|false ID del pago creado o false si falla
     */
    public function crear($datos) {
        // Esta función es un alias para insertar
        return $this->insertar($datos);
    }
    
    /**
     * Obtiene un pago por su ID
     * 
     * @param int $id ID del pago
     * @return array|false Datos del pago o false si no existe
     */
    public function obtenerPorId($id) {
        $query = "SELECT p.*, c.cliente_id, 
                c.{$this->columnMap['credito_monto']} as credito_monto, 
                c.{$this->columnMap['credito_plazo']} as credito_plazo, 
                DATEDIFF(NOW(), p.fecha_vencimiento) as dias_atraso 
                FROM {$this->table} p 
                INNER JOIN creditos c ON p.credito_id = c.id 
                WHERE p.id = ?";
                
        $stmt = $this->db->query($query, [$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener todos los pagos
     * 
     * @param string $filtro Filtro de búsqueda (opcional)
     * @param int $limite Límite de registros (opcional)
     * @param int $offset Desplazamiento (opcional)
     * @return array Lista de pagos
     */
    public function obtenerTodos($filtro = '', $limite = null, $offset = null) {
        $params = [];
        
        $query = "SELECT p.*, c.cliente_id, cr.nombre as cliente_nombre, cr.apellido as cliente_apellido, 
                c.{$this->columnMap['credito_monto']} as credito_monto, 
                c.{$this->columnMap['credito_plazo']} as credito_plazo, 
                DATEDIFF(NOW(), p.fecha_vencimiento) as dias_atraso 
                FROM {$this->table} p 
                INNER JOIN creditos c ON p.credito_id = c.id 
                INNER JOIN clientes cr ON c.cliente_id = cr.id";
                
        if (!empty($filtro)) {
            $filtro = "%{$filtro}%";
            $query .= " WHERE cr.nombre LIKE ? OR cr.apellido LIKE ? 
                      OR p.fecha_vencimiento LIKE ? OR p.estado LIKE ?";
            $params = [$filtro, $filtro, $filtro, $filtro];
        }
        
        $query .= " ORDER BY p.fecha_vencimiento ASC";
        
        if ($limite !== null) {
            $query .= " LIMIT ?";
            $params[] = $limite;
            
            if ($offset !== null) {
                $query .= " OFFSET ?";
                $params[] = $offset;
            }
        }
        
        $stmt = $this->db->query($query, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Crear un nuevo pago
     * 
     * @param array $datos Datos del pago
     * @return int|false ID del pago creado o false si falla
     */
    public function insertar($datos) {
        try {
            // Validación básica de datos
            if (!isset($datos['credito_id']) || !isset($datos['monto'])) {
                error_log("Error: Faltan datos obligatorios para crear un pago");
                return false;
            }
            
            // Si no hay fecha programada, usar la fecha actual
            if (!isset($datos['fecha_programada'])) {
                $datos['fecha_programada'] = date('Y-m-d');
            }
            
            // Si no hay fecha de vencimiento, usar la fecha programada + 3 días
            if (!isset($datos['fecha_vencimiento'])) {
                $fecha_vencimiento = date('Y-m-d', strtotime($datos['fecha_programada'] . ' + 3 days'));
                $datos['fecha_vencimiento'] = $fecha_vencimiento;
            }
            
            // Si no hay estado, usar pendiente por defecto
            if (!isset($datos['estado'])) {
                $datos['estado'] = 'pendiente';
            }
            
            $query = "INSERT INTO {$this->table} (credito_id, numero_cuota, monto, fecha_programada, 
                    fecha_vencimiento, estado, fecha_registro) 
                    VALUES (?, ?, ?, ?, ?, ?, NOW())";
                    
            $params = [
                $datos['credito_id'],
                $datos['numero_cuota'] ?? 1,
                $datos['monto'],
                $datos['fecha_programada'],
                $datos['fecha_vencimiento'],
                $datos['estado']
            ];
            
            $this->db->query($query, $params);
            return $this->db->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error al insertar pago: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar un pago existente
     * 
     * @param int $id ID del pago
     * @param array $datos Datos a actualizar
     * @return bool True si se actualiza, false si falla
     */
    public function actualizar($id, $datos) {
        $fields = [];
        $params = [];
        
        // Construir dinámicamente los campos a actualizar
        foreach ($datos as $campo => $valor) {
            $fields[] = "{$campo} = ?";
            $params[] = $valor;
        }
        
        // Añadir fecha de actualización
        $fields[] = "fecha_actualizacion = NOW()";
        
        $query = "UPDATE {$this->table} SET " . implode(", ", $fields) . " WHERE id = ?";
        $params[] = $id;
        
        $stmt = $this->db->query($query, $params);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Actualizar la ruta del comprobante de un pago
     * 
     * @param int $id ID del pago
     * @param string $comprobante Ruta del comprobante
     * @return bool True si se actualiza, false si falla
     */
    public function actualizarComprobante($id, $comprobante) {
        $query = "UPDATE {$this->table} SET comprobante = ?, fecha_actualizacion = NOW() WHERE id = ?";
        $stmt = $this->db->query($query, [$comprobante, $id]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Actualizar el estado de envío de comprobante por WhatsApp
     * 
     * @param int $id ID del pago
     * @param bool $enviado Estado de envío
     * @return bool True si se actualiza, false si falla
     */
    public function actualizarEnvioComprobante($id, $enviado) {
        $enviado = $enviado ? 1 : 0;
        $query = "UPDATE {$this->table} SET comprobante_enviado = ?, fecha_actualizacion = NOW() WHERE id = ?";
        $stmt = $this->db->query($query, [$enviado, $id]);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Actualizar la información de visita (para clientes no encontrados)
     * 
     * @param int $id ID del pago
     * @param array $datos Datos de la visita
     * @return bool True si se actualiza, false si falla
     */
    public function actualizarVisita($id, $datos) {
        $query = "UPDATE {$this->table} SET 
                estado_visita = ?, 
                cobrador_id = ?, 
                fecha_visita = ?, 
                nota_visita = ?, 
                fecha_actualizacion = NOW() 
                WHERE id = ?";
                
        $params = [
            $datos['estado_visita'],
            $datos['cobrador_id'],
            $datos['fecha_visita'],
            $datos['nota'],
            $id
        ];
        
        $stmt = $this->db->query($query, $params);
        return $stmt->rowCount() > 0;
    }
    
    /**
     * Obtener el pago pendiente más antiguo de un cliente
     * 
     * @param int $cliente_id ID del cliente
     * @return array|false Datos del pago o false si no hay pagos pendientes
     */
    public function obtenerPagoPendienteMasAntiguo($cliente_id) {
        $query = "SELECT p.*, c.cliente_id, 
                c.{$this->columnMap['credito_monto']} as credito_monto, 
                c.{$this->columnMap['numero_cuotas']} as numero_cuotas, 
                p.numero_cuota, 
                DATEDIFF(NOW(), p.fecha_vencimiento) as dias_atraso 
                FROM {$this->table} p 
                INNER JOIN creditos c ON p.credito_id = c.id 
                WHERE c.cliente_id = ? AND p.estado = 'pendiente' 
                ORDER BY p.fecha_vencimiento ASC 
                LIMIT 1";
                
        $stmt = $this->db->query($query, [$cliente_id]);
        return $stmt->fetch();
    }
    
    /**
     * Contar la cantidad de pagos pendientes de un crédito
     * 
     * @param int $credito_id ID del crédito
     * @return int Cantidad de pagos pendientes
     */
    public function contarPagosPendientes($credito_id) {
        $query = "SELECT COUNT(*) as total FROM {$this->table} 
                WHERE credito_id = ? AND estado = 'pendiente'";
                
        $stmt = $this->db->query($query, [$credito_id]);
        $row = $stmt->fetch();
        
        return (int)$row['total'];
    }
    
    /**
     * Obtener pagos pendientes por cobrador y fecha
     * 
     * @param int $cobrador_id ID del cobrador
     * @param string $fecha Fecha para filtrar (YYYY-MM-DD)
     * @return array Lista de pagos pendientes
     */
    public function obtenerPagosPendientesPorCobrador($cobrador_id, $fecha) {
        try {
            $query = "SELECT p.*, c.cliente_id, 
                    c.{$this->columnMap['credito_monto']} as credito_monto, 
                    c.{$this->columnMap['numero_cuotas']} as numero_cuotas, 
                    cl.nombre as cliente_nombre, cl.apellido as cliente_apellido, 
                    cl.direccion, cl.telefono, 
                    DATEDIFF(?, p.fecha_vencimiento) as dias_atraso 
                    FROM {$this->table} p 
                    INNER JOIN creditos c ON p.credito_id = c.id 
                    INNER JOIN clientes cl ON c.cliente_id = cl.id 
                    WHERE cl.cobrador_id = ? AND p.estado = 'pendiente' 
                    AND (DATE(p.fecha_vencimiento) <= ? OR p.estado_visita = 'no_encontrado') 
                    ORDER BY p.fecha_vencimiento ASC";
                    
            $stmt = $this->db->query($query, [$fecha, $cobrador_id, $fecha]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerPagosPendientesPorCobrador: " . $e->getMessage());
            
            // Intentar consulta simplificada si falla
            try {
                $query = "SELECT p.*, c.cliente_id, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido
                        FROM {$this->table} p 
                        INNER JOIN creditos c ON p.credito_id = c.id 
                        INNER JOIN clientes cl ON c.cliente_id = cl.id 
                        WHERE cl.cobrador_id = ? AND p.estado = 'pendiente'
                        ORDER BY p.fecha_vencimiento ASC";
                        
                $stmt = $this->db->query($query, [$cobrador_id]);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                error_log("Error en consulta simplificada: " . $e2->getMessage());
                return [];
            }
        }
    }
    
    /**
     * Obtener pagos por período para estadísticas
     * 
     * @param string $fecha_inicio Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @param int $cobrador_id ID del cobrador (opcional)
     * @return array Lista de pagos
     */
    public function obtenerPagosPorPeriodo($fecha_inicio, $fecha_fin, $cobrador_id = null) {
        try {
            $params = [$fecha_inicio, $fecha_fin];
            
            $query = "SELECT p.*, c.cliente_id, 
                    c.{$this->columnMap['credito_monto']} as credito_monto, 
                    c.{$this->columnMap['numero_cuotas']} as numero_cuotas, 
                    cl.nombre as cliente_nombre, cl.apellido as cliente_apellido 
                    FROM {$this->table} p 
                    INNER JOIN creditos c ON p.credito_id = c.id 
                    INNER JOIN clientes cl ON c.cliente_id = cl.id 
                    WHERE p.estado = 'pagado' 
                    AND DATE(p.fecha_pago) BETWEEN ? AND ?";
                    
            if ($cobrador_id !== null) {
                $query .= " AND p.cobrador_id = ?";
                $params[] = $cobrador_id;
            }
            
            $query .= " ORDER BY p.fecha_pago ASC";
            
            $stmt = $this->db->query($query, $params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerPagosPorPeriodo: " . $e->getMessage());
            
            // Intentar con consulta simplificada
            try {
                $params = [$fecha_inicio, $fecha_fin];
                
                $query = "SELECT p.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido
                        FROM {$this->table} p 
                        INNER JOIN creditos c ON p.credito_id = c.id 
                        INNER JOIN clientes cl ON c.cliente_id = cl.id 
                        WHERE p.estado = 'pagado' 
                        AND DATE(p.fecha_pago) BETWEEN ? AND ?";
                        
                if ($cobrador_id !== null) {
                    $query .= " AND p.cobrador_id = ?";
                    $params[] = $cobrador_id;
                }
                
                $stmt = $this->db->query($query, $params);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                error_log("Error en consulta simplificada: " . $e2->getMessage());
                return [];
            }
        }
    }
    
    /**
     * Obtener últimos pagos realizados por un cobrador
     * 
     * @param int $cobrador_id ID del cobrador
     * @param int $limite Cantidad de pagos a obtener
     * @return array Lista de pagos
     */
    public function obtenerUltimosPagos($cobrador_id, $limite = 10) {
        try {
            $query = "SELECT p.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido,
                    c.{$this->columnMap['numero_cuotas']} as numero_cuotas, p.numero_cuota
                    FROM {$this->table} p 
                    INNER JOIN creditos c ON p.credito_id = c.id 
                    INNER JOIN clientes cl ON c.cliente_id = cl.id 
                    WHERE p.estado = 'pagado' AND p.cobrador_id = ? 
                    ORDER BY p.fecha_pago DESC 
                    LIMIT ?";
                    
            $stmt = $this->db->query($query, [$cobrador_id, $limite]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerUltimosPagos: " . $e->getMessage());
            
            // Intentar consulta simplificada
            try {
                $query = "SELECT p.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido
                        FROM {$this->table} p 
                        INNER JOIN creditos c ON p.credito_id = c.id 
                        INNER JOIN clientes cl ON c.cliente_id = cl.id 
                        WHERE p.estado = 'pagado' AND p.cobrador_id = ? 
                        ORDER BY p.fecha_pago DESC 
                        LIMIT ?";
                        
                $stmt = $this->db->query($query, [$cobrador_id, $limite]);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                error_log("Error en consulta simplificada: " . $e2->getMessage());
                return [];
            }
        }
    }

/**
     * Obtener estadísticas de pagos para un período determinado
     * 
     * @param string $fecha_inicio Fecha de inicio (YYYY-MM-DD)
     * @param string $fecha_fin Fecha de fin (YYYY-MM-DD)
     * @param int $cobrador_id ID del cobrador (opcional)
     * @return array Estadísticas de pagos
     */
    public function obtenerEstadisticas($fecha_inicio, $fecha_fin, $cobrador_id = null) {
        try {
            // Inicializar estadísticas
            $stats = [
                'total_pagos' => 0,
                'monto_recaudado' => 0,
                'monto_recaudado_hoy' => 0,
                'pagos_por_dia' => [],
                'pagos_por_zona' => []
            ];
            
            // Obtener fecha actual
            $fecha_hoy = date('Y-m-d');
            
            // Obtener total recaudado en el período
            $query_total = "SELECT COUNT(*) as total_pagos, COALESCE(SUM(monto_pagado), 0) as monto_recaudado 
                            FROM {$this->table} 
                            WHERE estado = 'pagado' 
                            AND DATE(fecha_pago) BETWEEN ? AND ?";
            
            $params_total = [$fecha_inicio, $fecha_fin];
            
            if ($cobrador_id !== null) {
                $query_total .= " AND cobrador_id = ?";
                $params_total[] = $cobrador_id;
            }
            
            $stmt_total = $this->db->query($query_total, $params_total);
            $result_total = $stmt_total->fetch();
            
            if ($result_total) {
                $stats['total_pagos'] = (int)$result_total['total_pagos'];
                $stats['monto_recaudado'] = (float)$result_total['monto_recaudado'];
            }
            
            // Obtener recaudación del día de hoy
            $query_hoy = "SELECT COALESCE(SUM(monto_pagado), 0) as monto_recaudado_hoy 
                          FROM {$this->table} 
                          WHERE estado = 'pagado' 
                          AND DATE(fecha_pago) = ?";
            
            $params_hoy = [$fecha_hoy];
            
            if ($cobrador_id !== null) {
                $query_hoy .= " AND cobrador_id = ?";
                $params_hoy[] = $cobrador_id;
            }
            
            $stmt_hoy = $this->db->query($query_hoy, $params_hoy);
            $result_hoy = $stmt_hoy->fetch();
            
            if ($result_hoy) {
                $stats['monto_recaudado_hoy'] = (float)$result_hoy['monto_recaudado_hoy'];
            }
            
            // Obtener pagos por día
            $query_dias = "SELECT DATE(fecha_pago) as fecha, COUNT(*) as cantidad, 
                          COALESCE(SUM(monto_pagado), 0) as monto 
                          FROM {$this->table} 
                          WHERE estado = 'pagado' 
                          AND DATE(fecha_pago) BETWEEN ? AND ?";
            
            $params_dias = [$fecha_inicio, $fecha_fin];
            
            if ($cobrador_id !== null) {
                $query_dias .= " AND cobrador_id = ?";
                $params_dias[] = $cobrador_id;
            }
            
            $query_dias .= " GROUP BY DATE(fecha_pago) ORDER BY DATE(fecha_pago)";
            
            $stmt_dias = $this->db->query($query_dias, $params_dias);
            $stats['pagos_por_dia'] = $stmt_dias->fetchAll();
            
            // Obtener pagos por zona geográfica
            $query_zonas = "SELECT c.zona, COUNT(*) as cantidad, COALESCE(SUM(p.monto_pagado), 0) as monto 
                           FROM {$this->table} p 
                           INNER JOIN creditos cr ON p.credito_id = cr.id 
                           INNER JOIN clientes c ON cr.cliente_id = c.id 
                           WHERE p.estado = 'pagado' 
                           AND DATE(p.fecha_pago) BETWEEN ? AND ?";
            
            $params_zonas = [$fecha_inicio, $fecha_fin];
            
            if ($cobrador_id !== null) {
                $query_zonas .= " AND p.cobrador_id = ?";
                $params_zonas[] = $cobrador_id;
            }
            
            $query_zonas .= " GROUP BY c.zona ORDER BY monto DESC";
            
            $stmt_zonas = $this->db->query($query_zonas, $params_zonas);
            $stats['pagos_por_zona'] = $stmt_zonas->fetchAll();
            
            return $stats;
        } catch (PDOException $e) {
            error_log("Error al obtener estadísticas de pagos: " . $e->getMessage());
            
            // Devolver estructura básica en caso de error
            return [
                'total_pagos' => 0,
                'monto_recaudado' => 0,
                'monto_recaudado_hoy' => 0,
                'pagos_por_dia' => [],
                'pagos_por_zona' => []
            ];
        }
    }

    /**
     * Obtener los últimos pagos registrados sin filtrar por cobrador
     * 
     * @param int $limite Cantidad de pagos a obtener
     * @return array Lista de últimos pagos
     */
    public function obtenerUltimos($limite = 5) {
        try {
            $query = "SELECT p.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido,
                    c.{$this->columnMap['numero_cuotas']} as numero_cuotas, p.numero_cuota,
                    u.nombre as cobrador_nombre, u.apellido as cobrador_apellido
                    FROM {$this->table} p 
                    INNER JOIN creditos c ON p.credito_id = c.id 
                    INNER JOIN clientes cl ON c.cliente_id = cl.id 
                    LEFT JOIN usuarios u ON p.cobrador_id = u.id
                    WHERE p.estado = 'pagado' 
                    ORDER BY p.fecha_pago DESC 
                    LIMIT ?";
                    
            $stmt = $this->db->query($query, [$limite]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error en obtenerUltimos: " . $e->getMessage());
            
            // Intentar consulta simplificada en caso de error
            try {
                $query = "SELECT p.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido
                        FROM {$this->table} p 
                        INNER JOIN creditos c ON p.credito_id = c.id 
                        INNER JOIN clientes cl ON c.cliente_id = cl.id 
                        WHERE p.estado = 'pagado' 
                        ORDER BY p.fecha_pago DESC 
                        LIMIT ?";
                        
                $stmt = $this->db->query($query, [$limite]);
                return $stmt->fetchAll();
            } catch (PDOException $e2) {
                error_log("Error en consulta simplificada: " . $e2->getMessage());
                return [];
            }
        }
    }

    /**
 * Obtener estadísticas de un cobrador específico para una fecha determinada
 * 
 * @param int $cobrador_id ID del cobrador
 * @param string $fecha Fecha para la cual obtener estadísticas (YYYY-MM-DD)
 * @return array Estadísticas del cobrador
 */
public function obtenerEstadisticasCobrador($cobrador_id, $fecha = null) {
    try {
        // Si no se proporciona fecha, usar la fecha actual
        if ($fecha === null) {
            $fecha = date('Y-m-d');
        }
        
        // Inicializar estadísticas
        $stats = [
            'total_pagos' => 0,
            'pagos_completados' => 0,
            'monto_recaudado' => 0,
            'clientes_visitados' => 0,
            'progreso' => 0
        ];
        
        // Obtener total de pagos programados para hoy para este cobrador
        $query_total = "SELECT COUNT(*) as total_pagos 
                       FROM {$this->table} p 
                       INNER JOIN creditos c ON p.credito_id = c.id 
                       INNER JOIN clientes cl ON c.cliente_id = cl.id 
                       WHERE cl.cobrador_id = ? 
                       AND DATE(p.fecha_programada) = ?";
        
        $stmt_total = $this->db->query($query_total, [$cobrador_id, $fecha]);
        $result_total = $stmt_total->fetch();
        
        if ($result_total) {
            $stats['total_pagos'] = (int)$result_total['total_pagos'];
        }
        
        // Obtener pagos completados hoy por este cobrador
        $query_completados = "SELECT COUNT(*) as pagos_completados, 
                             COALESCE(SUM(monto_pagado), 0) as monto_recaudado 
                             FROM {$this->table} 
                             WHERE cobrador_id = ? 
                             AND estado = 'pagado' 
                             AND DATE(fecha_pago) = ?";
        
        $stmt_completados = $this->db->query($query_completados, [$cobrador_id, $fecha]);
        $result_completados = $stmt_completados->fetch();
        
        if ($result_completados) {
            $stats['pagos_completados'] = (int)$result_completados['pagos_completados'];
            $stats['monto_recaudado'] = (float)$result_completados['monto_recaudado'];
        }
        
        // Obtener clientes visitados hoy (con pago o sin pago)
        $query_visitas = "SELECT COUNT(DISTINCT c.cliente_id) as clientes_visitados 
                          FROM {$this->table} p 
                          INNER JOIN creditos c ON p.credito_id = c.id 
                          WHERE p.cobrador_id = ? 
                          AND (DATE(p.fecha_pago) = ? OR DATE(p.fecha_visita) = ?)";
        
        $stmt_visitas = $this->db->query($query_visitas, [$cobrador_id, $fecha, $fecha]);
        $result_visitas = $stmt_visitas->fetch();
        
        if ($result_visitas) {
            $stats['clientes_visitados'] = (int)$result_visitas['clientes_visitados'];
        }
        
        // Calcular progreso (porcentaje de pagos completados)
        if ($stats['total_pagos'] > 0) {
            $stats['progreso'] = ($stats['pagos_completados'] / $stats['total_pagos']) * 100;
        }
        
        return $stats;
    } catch (PDOException $e) {
        error_log("Error al obtener estadísticas del cobrador: " . $e->getMessage());
        
        // Devolver estructura básica en caso de error
        return [
            'total_pagos' => 0,
            'pagos_completados' => 0,
            'monto_recaudado' => 0,
            'clientes_visitados' => 0,
            'progreso' => 0
        ];
    }
}
}