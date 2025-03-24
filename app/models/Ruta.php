<?php
/**
 * Modelo para gestión de rutas de cobro
 * Sistema de Gestión de Créditos y Cobros
 * 
 * Gestiona las rutas de cobro asignadas a cobradores, incluyendo la 
 * planificación diaria, asignación de clientes y estadísticas de cobranza
 */
class Ruta {
    private $db;
    
    /**
     * Constructor del modelo
     */
    public function __construct() {
        // Obtener la instancia de Database usando el patrón Singleton
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Obtiene todas las rutas con filtros opcionales
     * 
     * @param string $busqueda Término de búsqueda para filtrar resultados
     * @param int $cobrador_id ID del cobrador para filtrar resultados
     * @param int $pagina Número de página para paginación
     * @param int $por_pagina Cantidad de registros por página
     * @return array Lista de rutas
     */
    public function obtenerTodos($busqueda = '', $cobrador_id = 0, $pagina = 1, $por_pagina = 10) {
        try {
            $offset = ($pagina - 1) * $por_pagina;
            
            $sql = "SELECT r.*, 
                           u.nombre AS cobrador_nombre, 
                           u.apellido AS cobrador_apellido 
                    FROM rutas r 
                    LEFT JOIN usuarios u ON r.cobrador_id = u.id 
                    WHERE 1 = 1";
            
            $params = [];
            
            if (!empty($busqueda)) {
                $sql .= " AND (r.nombre LIKE ? OR r.descripcion LIKE ? OR r.zona LIKE ?)";
                $params[] = "%$busqueda%";
                $params[] = "%$busqueda%";
                $params[] = "%$busqueda%";
            }
            
            if (!empty($cobrador_id)) {
                $sql .= " AND r.cobrador_id = ?";
                $params[] = $cobrador_id;
            }
            
            $sql .= " ORDER BY r.id DESC LIMIT ?, ?";
            $params[] = (int)$offset;
            $params[] = (int)$por_pagina;
            
            $stmt = Database::getInstance()->query($sql, $params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener rutas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene el número total de rutas (para paginación)
     * 
     * @param string $busqueda Término de búsqueda para filtrar resultados
     * @param int $cobrador_id ID del cobrador para filtrar resultados
     * @return int Total de rutas
     */
    public function contarTotal($busqueda = '', $cobrador_id = 0) {
        try {
            $sql = "SELECT COUNT(*) as total FROM rutas r WHERE 1 = 1";
            
            $params = [];
            
            if (!empty($busqueda)) {
                $sql .= " AND (r.nombre LIKE ? OR r.descripcion LIKE ? OR r.zona LIKE ?)";
                $params[] = "%$busqueda%";
                $params[] = "%$busqueda%";
                $params[] = "%$busqueda%";
            }
            
            if (!empty($cobrador_id)) {
                $sql .= " AND r.cobrador_id = ?";
                $params[] = $cobrador_id;
            }
            
            $stmt = Database::getInstance()->query($sql, $params);
            $result = $stmt->fetch();
            
            return $result['total'] ?? 0;
        } catch (PDOException $e) {
            error_log("Error al contar rutas: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Obtiene una ruta por su ID
     * 
     * @param int $id ID de la ruta
     * @return array|null Datos de la ruta o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT r.*, 
                           u.nombre AS cobrador_nombre, 
                           u.apellido AS cobrador_apellido 
                    FROM rutas r 
                    LEFT JOIN usuarios u ON r.cobrador_id = u.id 
                    WHERE r.id = ?";
                    
            $stmt = Database::getInstance()->query($sql, [$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error al obtener ruta por ID: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtiene las rutas por cobrador
     * 
     * @param int $cobrador_id ID del cobrador
     * @return array Lista de rutas asignadas al cobrador
     */
    public function obtenerPorCobrador($cobrador_id) {
        try {
            $sql = "SELECT * FROM rutas WHERE cobrador_id = ? ORDER BY dia_semana, nombre";
            
            $stmt = Database::getInstance()->query($sql, [$cobrador_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener rutas por cobrador: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Crea una nueva ruta
     * 
     * @param array $datos Datos de la ruta a crear
     * @return int|bool ID de la ruta creada o false si falla
     */
    public function crear($datos) {
        try {
            $sql = "INSERT INTO rutas (nombre, descripcion, cobrador_id, dia_semana, zona, creado_en) 
                    VALUES (?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $datos['nombre'],
                $datos['descripcion'] ?? '',
                $datos['cobrador_id'],
                !empty($datos['dia_semana']) ? $datos['dia_semana'] : null,
                $datos['zona'] ?? ''
            ];
            
            Database::getInstance()->query($sql, $params);
            return Database::getInstance()->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error al crear ruta: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualiza una ruta existente
     * 
     * @param int $id ID de la ruta a actualizar
     * @param array $datos Datos actualizados de la ruta
     * @return bool True si la operación fue exitosa, false si falla
     */
    public function actualizar($id, $datos) {
        try {
            $sql = "UPDATE rutas 
                    SET nombre = ?, 
                        descripcion = ?, 
                        cobrador_id = ?, 
                        dia_semana = ?, 
                        zona = ?, 
                        actualizado_en = NOW() 
                    WHERE id = ?";
            
            $params = [
                $datos['nombre'],
                $datos['descripcion'] ?? '',
                $datos['cobrador_id'],
                !empty($datos['dia_semana']) ? $datos['dia_semana'] : null,
                $datos['zona'] ?? '',
                $id
            ];
            
            $stmt = Database::getInstance()->query($sql, $params);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al actualizar ruta: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Elimina una ruta
     * 
     * @param int $id ID de la ruta a eliminar
     * @return bool True si la operación fue exitosa, false si falla
     */
    public function eliminar($id) {
        try {
            $sql = "DELETE FROM rutas WHERE id = ?";
            
            $stmt = Database::getInstance()->query($sql, [$id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error al eliminar ruta: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene las rutas para un día específico de la semana
     * 
     * @param int $dia_semana Número del día (1 = Lunes, 7 = Domingo)
     * @return array Lista de rutas programadas para ese día
     */
    public function obtenerPorDia($dia_semana) {
        try {
            $sql = "SELECT r.*, 
                           u.nombre AS cobrador_nombre, 
                           u.apellido AS cobrador_apellido 
                    FROM rutas r 
                    LEFT JOIN usuarios u ON r.cobrador_id = u.id 
                    WHERE r.dia_semana = ? 
                    ORDER BY r.nombre";
            
            $stmt = Database::getInstance()->query($sql, [$dia_semana]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener rutas por día: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene las estadísticas básicas de una ruta (total de clientes, total de créditos, etc.)
     * 
     * @param int $ruta_id ID de la ruta
     * @return array Estadísticas de la ruta
     */
    public function obtenerEstadisticas($ruta_id) {
        try {
            $sql = "SELECT 
                       COUNT(DISTINCT c.id) AS total_clientes,
                       COUNT(cr.id) AS total_creditos,
                       SUM(cr.monto_pendiente) AS total_pendiente,
                       SUM(CASE WHEN p.fecha = CURDATE() THEN 1 ELSE 0 END) AS pagos_hoy,
                       SUM(CASE WHEN p.fecha = CURDATE() THEN p.monto ELSE 0 END) AS monto_cobrado_hoy
                    FROM rutas r
                    LEFT JOIN clientes c ON c.ruta_id = r.id
                    LEFT JOIN creditos cr ON cr.cliente_id = c.id AND cr.estado != 'cancelado'
                    LEFT JOIN pagos p ON p.credito_id = cr.id
                    WHERE r.id = ?";
                    
            $stmt = Database::getInstance()->query($sql, [$ruta_id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error al obtener estadísticas de ruta: " . $e->getMessage());
            return [
                'total_clientes' => 0,
                'total_creditos' => 0,
                'total_pendiente' => 0,
                'pagos_hoy' => 0,
                'monto_cobrado_hoy' => 0
            ];
        }
    }
    
    /**
     * Obtiene los clientes asignados a una ruta específica
     * 
     * @param int $ruta_id ID de la ruta
     * @param string $orden Campo por el cual ordenar los resultados (nombre, direccion, monto_pendiente)
     * @param string $direccion Dirección del ordenamiento (ASC o DESC)
     * @return array Lista de clientes asignados a la ruta
     */
    public function obtenerClientes($ruta_id, $orden = 'nombre', $direccion = 'ASC') {
        try {
            // Validar campos de ordenamiento para prevenir inyección SQL
            $campos_validos = ['nombre', 'apellido', 'direccion', 'monto_pendiente', 'fecha_ultimo_pago'];
            if (!in_array($orden, $campos_validos)) {
                $orden = 'nombre';
            }
            
            $direccion = ($direccion === 'DESC') ? 'DESC' : 'ASC';
            
            $sql = "SELECT 
                       c.*, 
                       COALESCE(SUM(cr.monto_pendiente), 0) AS monto_pendiente,
                       MAX(p.fecha) AS fecha_ultimo_pago,
                       (SELECT COUNT(*) FROM creditos WHERE cliente_id = c.id AND estado = 'activo') AS creditos_activos
                    FROM clientes c
                    LEFT JOIN creditos cr ON c.id = cr.cliente_id AND cr.estado = 'activo'
                    LEFT JOIN pagos p ON p.credito_id = cr.id
                    WHERE c.ruta_id = ?
                    GROUP BY c.id
                    ORDER BY ";
            
            if ($orden === 'monto_pendiente' || $orden === 'fecha_ultimo_pago') {
                $sql .= $orden . ' ' . $direccion;
            } else {
                $sql .= 'c.' . $orden . ' ' . $direccion;
            }
            
            $stmt = Database::getInstance()->query($sql, [$ruta_id]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener clientes de ruta: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene los cobros pendientes para una ruta en la fecha actual
     * Útil para mostrar en la aplicación móvil del cobrador
     * 
     * @param int $ruta_id ID de la ruta
     * @param string $estado Filtrar por estado de pago (pendiente, atrasado, critico, todos)
     * @return array Lista de cobros pendientes con datos del cliente y crédito
     */
    public function obtenerCobrosPendientes($ruta_id, $estado = 'todos') {
        try {
            $sql = "SELECT 
                       c.id AS cliente_id,
                       c.nombre,
                       c.apellido,
                       c.telefono,
                       c.direccion,
                       c.geolocalizacion,
                       cr.id AS credito_id,
                       cr.monto_total,
                       cr.monto_pendiente,
                       cr.cuota_diaria,
                       cr.dias_atraso,
                       CASE 
                           WHEN cr.dias_atraso = 0 THEN 'al_dia'
                           WHEN cr.dias_atraso BETWEEN 1 AND 3 THEN 'atrasado'
                           WHEN cr.dias_atraso > 3 THEN 'critico'
                       END AS estado_pago
                    FROM clientes c
                    JOIN creditos cr ON c.id = cr.cliente_id
                    WHERE c.ruta_id = ? 
                    AND cr.estado = 'activo'";
            
            $params = [$ruta_id];
            
            // Filtro por estado de pago
            if ($estado === 'al_dia') {
                $sql .= " AND cr.dias_atraso = 0";
            } elseif ($estado === 'atrasado') {
                $sql .= " AND cr.dias_atraso BETWEEN 1 AND 3";
            } elseif ($estado === 'critico') {
                $sql .= " AND cr.dias_atraso > 3";
            }
            
            $sql .= " ORDER BY cr.dias_atraso DESC, c.nombre ASC";
            
            $stmt = Database::getInstance()->query($sql, $params);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener cobros pendientes: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene las rutas asignadas para un día específico con estadísticas
     * Útil para planificar rutas diarias de cobradores
     * 
     * @param string $fecha Fecha para la cual obtener las rutas (formato: YYYY-MM-DD)
     * @return array Lista de rutas con sus estadísticas
     */
    public function obtenerRutasDiarias($fecha = null) {
        try {
            if ($fecha === null) {
                $fecha = date('Y-m-d');
            }
            
            // Obtener el día de la semana (1=Lunes, 7=Domingo)
            $dia_semana = date('N', strtotime($fecha));
            
            $sql = "SELECT 
                       r.*,
                       u.nombre AS cobrador_nombre, 
                       u.apellido AS cobrador_apellido,
                       u.telefono AS cobrador_telefono,
                       (SELECT COUNT(*) FROM clientes WHERE ruta_id = r.id) AS total_clientes,
                       (
                           SELECT COUNT(*) 
                           FROM clientes c 
                           JOIN creditos cr ON c.id = cr.cliente_id 
                           WHERE c.ruta_id = r.id AND cr.estado = 'activo'
                       ) AS total_cobros,
                       (
                           SELECT SUM(cr.cuota_diaria) 
                           FROM clientes c 
                           JOIN creditos cr ON c.id = cr.cliente_id 
                           WHERE c.ruta_id = r.id AND cr.estado = 'activo'
                       ) AS monto_esperado,
                       (
                           SELECT SUM(p.monto) 
                           FROM pagos p 
                           JOIN creditos cr ON p.credito_id = cr.id 
                           JOIN clientes c ON cr.cliente_id = c.id 
                           WHERE c.ruta_id = r.id AND DATE(p.fecha) = ?
                       ) AS monto_cobrado
                    FROM rutas r
                    JOIN usuarios u ON r.cobrador_id = u.id
                    WHERE r.dia_semana = ?
                    ORDER BY r.zona, r.nombre";
            
            $stmt = Database::getInstance()->query($sql, [$fecha, $dia_semana]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener rutas diarias: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Registra un historial de visita de la ruta
     * Útil para el seguimiento de cobradores y rutas completadas
     * 
     * @param int $ruta_id ID de la ruta
     * @param int $cobrador_id ID del cobrador
     * @param string $fecha_inicio Timestamp de inicio de la ruta
     * @param string $fecha_fin Timestamp de fin de la ruta
     * @param int $clientes_visitados Número de clientes visitados
     * @param float $monto_cobrado Monto total cobrado
     * @return int|bool ID del registro creado o false si falla
     */
    public function registrarVisita($ruta_id, $cobrador_id, $fecha_inicio, $fecha_fin = null, $clientes_visitados = 0, $monto_cobrado = 0) {
        try {
            // Si no se proporciona fecha de fin, usar la fecha actual
            if ($fecha_fin === null) {
                $fecha_fin = date('Y-m-d H:i:s');
            }
            
            $sql = "INSERT INTO ruta_historial (
                        ruta_id, 
                        cobrador_id, 
                        fecha_inicio, 
                        fecha_fin, 
                        clientes_visitados, 
                        monto_cobrado,
                        creado_en
                    ) VALUES (?, ?, ?, ?, ?, ?, NOW())";
            
            $params = [
                $ruta_id,
                $cobrador_id,
                $fecha_inicio,
                $fecha_fin,
                $clientes_visitados,
                $monto_cobrado
            ];
            
            Database::getInstance()->query($sql, $params);
            return Database::getInstance()->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error al registrar visita de ruta: " . $e->getMessage());
            return false;
        }
    }
}