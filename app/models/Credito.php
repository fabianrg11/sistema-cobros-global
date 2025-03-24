<?php
/**
 * Credito Model
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/Pago.php';

class Credito {
    private $db;
    private $pago_model;
    
    public function __construct() {
        // Obtener instancia de la base de datos
        $this->db = Database::getInstance();
        $this->pago_model = new Pago();
    }
    
    /**
     * Crear un nuevo crédito
     * 
     * @param array $data Datos del crédito
     * @return int|boolean ID del crédito creado o false en caso de error
     */
    public function crear($data) {
        try {
            $this->db->beginTransaction();
            
            // Calcular monto total (préstamo + interés)
            $monto_total = $data['monto_prestamo'] * (1 + ($data['interes_porcentaje'] / 100));
            
            // Calcular valor de cada cuota
            $valor_cuota = round($monto_total / $data['numero_cuotas'], 2);
            
            // Calcular fecha fin estimada
            $fecha_inicio = new DateTime($data['fecha_inicio']);
            $fecha_fin = clone $fecha_inicio;
            $fecha_fin->modify('+' . $data['numero_cuotas'] . ' days');
            
            // Preparar consulta SQL
            $sql = "INSERT INTO creditos (
                    cliente_id, monto_prestamo, interes_porcentaje, 
                    monto_total, numero_cuotas, valor_cuota, 
                    fecha_inicio, fecha_fin_estimada, estado, 
                    notas, usuario_id, cobrador_id
                ) VALUES (
                    ?, ?, ?, 
                    ?, ?, ?, 
                    ?, ?, ?, 
                    ?, ?, ?
                )";
            
            // Ejecutar consulta
            $this->db->query($sql, [
                $data['cliente_id'],
                $data['monto_prestamo'],
                $data['interes_porcentaje'],
                $monto_total,
                $data['numero_cuotas'],
                $valor_cuota,
                $data['fecha_inicio'],
                $fecha_fin->format('Y-m-d'),
                'activo', // Estado inicial
                $data['notas'] ?? null,
                $data['usuario_id'],
                $data['cobrador_id'] ?? null
            ]);
            
            // Obtener ID del crédito insertado
            $credito_id = $this->db->lastInsertId();
            
            // Crear pagos (cuotas) asociadas al crédito
            $this->crearPagos($credito_id, $data['cliente_id'], $data['fecha_inicio'], $data['numero_cuotas'], $valor_cuota, $data['cobrador_id'] ?? null);
            
            $this->db->commit();
            
            return $credito_id;
        } catch (Exception $e) {
            $this->db->rollback();
            error_log("Error al crear crédito: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Crear pagos (cuotas) para un crédito
     * 
     * @param int $credito_id ID del crédito
     * @param int $cliente_id ID del cliente
     * @param string $fecha_inicio Fecha de inicio (YYYY-MM-DD)
     * @param int $numero_cuotas Número de cuotas
     * @param float $valor_cuota Valor de cada cuota
     * @param int|null $cobrador_id ID del cobrador asignado
     * @return boolean
     */
    private function crearPagos($credito_id, $cliente_id, $fecha_inicio, $numero_cuotas, $valor_cuota, $cobrador_id = null) {
        // Convertir fecha de inicio a objeto DateTime
        $fecha_pago = new DateTime($fecha_inicio);
        
        // Crear cada cuota
        for ($i = 1; $i <= $numero_cuotas; $i++) {
            // Avanzar un día para cada cuota
            $fecha_pago->modify('+1 day');
            $fecha_programada = $fecha_pago->format('Y-m-d');
            
            // Calcular fecha de vencimiento (3 días después de la fecha programada)
            $fecha_vencimiento = date('Y-m-d', strtotime($fecha_programada . ' + 3 days'));
            
            // Datos del pago
            $datos_pago = [
                'credito_id' => $credito_id,
                'cliente_id' => $cliente_id,
                'cobrador_id' => $cobrador_id,
                'numero_cuota' => $i,
                'monto' => $valor_cuota,
                'fecha_programada' => $fecha_programada,
                'fecha_vencimiento' => $fecha_vencimiento,
                'estado' => 'pendiente'
            ];
            
            // CORRECCIÓN: Usar el método insertar() en lugar de crear()
            // Ambos métodos funcionan ahora gracias al alias añadido en Pago.php
            $this->pago_model->insertar($datos_pago);
        }
        
        return true;
    }
    
    /**
     * Obtener crédito por ID
     * 
     * @param int $id ID del crédito
     * @return array|null Datos del crédito o null si no existe
     */
    public function obtenerPorId($id) {
        try {
            $sql = "SELECT c.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido, 
                    u.nombre as usuario_nombre, u.apellido as usuario_apellido
                    FROM creditos c 
                    INNER JOIN clientes cl ON c.cliente_id = cl.id
                    INNER JOIN usuarios u ON c.usuario_id = u.id
                    WHERE c.id = ?";
            
            $resultado = $this->db->query($sql, [$id]);
            
            return $resultado->fetch() ?: null;
        } catch (Exception $e) {
            error_log("Error al obtener crédito: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Obtener créditos por cliente
     * 
     * @param int $cliente_id ID del cliente
     * @return array Lista de créditos
     */
    public function obtenerPorCliente($cliente_id) {
        try {
            $sql = "SELECT * FROM creditos WHERE cliente_id = ? ORDER BY fecha_creacion DESC";
            
            $resultado = $this->db->query($sql, [$cliente_id]);
            
            return $resultado->fetchAll();
        } catch (Exception $e) {
            error_log("Error al obtener créditos del cliente: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtener todos los créditos
     * 
     * @param array $filtros Filtros opcionales (estado, cliente_id, etc)
     * @param int $pagina Número de página
     * @param int $por_pagina Registros por página
     * @return array Lista de créditos
     */
    public function obtenerTodos($filtros = [], $pagina = 1, $por_pagina = 10) {
        try {
            // Construir consulta base
            $sql = "SELECT c.*, cl.nombre as cliente_nombre, cl.apellido as cliente_apellido 
                    FROM creditos c 
                    INNER JOIN clientes cl ON c.cliente_id = cl.id";
            
            // Condiciones
            $condiciones = [];
            $parametros = [];
            
            // Procesar filtros
            if (isset($filtros['estado']) && !empty($filtros['estado'])) {
                $condiciones[] = "c.estado = ?";
                $parametros[] = $filtros['estado'];
            }
            
            if (isset($filtros['cliente_id']) && !empty($filtros['cliente_id'])) {
                $condiciones[] = "c.cliente_id = ?";
                $parametros[] = $filtros['cliente_id'];
            }
            
            if (isset($filtros['fecha_inicio']) && !empty($filtros['fecha_inicio'])) {
                $condiciones[] = "c.fecha_inicio >= ?";
                $parametros[] = $filtros['fecha_inicio'];
            }
            
            if (isset($filtros['fecha_fin']) && !empty($filtros['fecha_fin'])) {
                $condiciones[] = "c.fecha_fin_estimada <= ?";
                $parametros[] = $filtros['fecha_fin'];
            }
            
            if (isset($filtros['busqueda']) && !empty($filtros['busqueda'])) {
                $condiciones[] = "(cl.nombre LIKE ? OR cl.apellido LIKE ?)";
                $busqueda = "%" . $filtros['busqueda'] . "%";
                $parametros[] = $busqueda;
                $parametros[] = $busqueda;
            }
            
            // Agregar condiciones a la consulta
            if (!empty($condiciones)) {
                $sql .= " WHERE " . implode(" AND ", $condiciones);
            }
            
            // Ordenar
            $sql .= " ORDER BY c.fecha_creacion DESC";
            
            // Paginación
            $offset = ($pagina - 1) * $por_pagina;
            $sql .= " LIMIT " . $por_pagina . " OFFSET " . $offset;
            
            // Ejecutar consulta
            $resultado = $this->db->query($sql, $parametros);
            
            return $resultado->fetchAll();
        } catch (Exception $e) {
            error_log("Error al obtener créditos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Contar total de créditos (para paginación)
     * 
     * @param array $filtros Filtros opcionales
     * @return int Número total de créditos
     */
    public function contarTotal($filtros = []) {
        try {
            // Construir consulta base
            $sql = "SELECT COUNT(*) as total FROM creditos c INNER JOIN clientes cl ON c.cliente_id = cl.id";
            
            // Condiciones
            $condiciones = [];
            $parametros = [];
            
            // Procesar filtros (igual que en obtenerTodos)
            if (isset($filtros['estado']) && !empty($filtros['estado'])) {
                $condiciones[] = "c.estado = ?";
                $parametros[] = $filtros['estado'];
            }
            
            if (isset($filtros['cliente_id']) && !empty($filtros['cliente_id'])) {
                $condiciones[] = "c.cliente_id = ?";
                $parametros[] = $filtros['cliente_id'];
            }
            
            if (isset($filtros['fecha_inicio']) && !empty($filtros['fecha_inicio'])) {
                $condiciones[] = "c.fecha_inicio >= ?";
                $parametros[] = $filtros['fecha_inicio'];
            }
            
            if (isset($filtros['fecha_fin']) && !empty($filtros['fecha_fin'])) {
                $condiciones[] = "c.fecha_fin_estimada <= ?";
                $parametros[] = $filtros['fecha_fin'];
            }
            
            if (isset($filtros['busqueda']) && !empty($filtros['busqueda'])) {
                $condiciones[] = "(cl.nombre LIKE ? OR cl.apellido LIKE ?)";
                $busqueda = "%" . $filtros['busqueda'] . "%";
                $parametros[] = $busqueda;
                $parametros[] = $busqueda;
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
            error_log("Error al contar créditos: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Actualizar estado de un crédito
     * 
     * @param int $id ID del crédito
     * @param string $estado Nuevo estado
     * @return boolean
     */
    public function actualizarEstado($id, $estado) {
        try {
            $sql = "UPDATE creditos SET estado = ? WHERE id = ?";
            $this->db->query($sql, [$estado, $id]);
            return true;
        } catch (Exception $e) {
            error_log("Error al actualizar estado del crédito: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener estadísticas de créditos
     * 
     * @return array Estadísticas
     */
    public function obtenerEstadisticas() {
        try {
            $stats = [
                'total_activos' => 0,
                'total_completados' => 0,
                'total_pendientes' => 0,
                'total_mora' => 0,
                'monto_prestado' => 0,
                'por_cobrar' => 0
            ];
            
            // Total de créditos por estado
            $sql_estados = "SELECT estado, COUNT(*) as total, SUM(monto_prestamo) as monto 
                           FROM creditos 
                           GROUP BY estado";
            
            $resultado_estados = $this->db->query($sql_estados, []);
            
            foreach ($resultado_estados->fetchAll() as $row) {
                switch ($row['estado']) {
                    case 'activo':
                        $stats['total_activos'] = $row['total'];
                        break;
                    case 'completado':
                        $stats['total_completados'] = $row['total'];
                        break;
                    case 'pendiente':
                        $stats['total_pendientes'] = $row['total'];
                        break;
                    case 'mora':
                        $stats['total_mora'] = $row['total'];
                        break;
                }
                
                $stats['monto_prestado'] += $row['monto'];
            }
            
            // Calcular monto pendiente por cobrar
            $sql_por_cobrar = "SELECT SUM(monto) as total 
                              FROM pagos 
                              WHERE estado = 'pendiente'";
            
            $resultado_por_cobrar = $this->db->query($sql_por_cobrar, []);
            $datos_por_cobrar = $resultado_por_cobrar->fetch();
            
            $stats['por_cobrar'] = $datos_por_cobrar['total'] ?? 0;
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas de créditos: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Verificar si un cliente tiene créditos activos
     * 
     * @param int $cliente_id ID del cliente
     * @return boolean
     */
    public function clienteTieneCreditosActivos($cliente_id) {
        try {
            $sql = "SELECT COUNT(*) as total FROM creditos WHERE cliente_id = ? AND estado IN ('activo', 'pendiente', 'mora')";
            $resultado = $this->db->query($sql, [$cliente_id]);
            $datos = $resultado->fetch();
            
            return $datos['total'] > 0;
        } catch (Exception $e) {
            error_log("Error al verificar créditos activos: " . $e->getMessage());
            return false;
        }
    }
}