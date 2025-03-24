

<?php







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