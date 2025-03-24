<?php
/**
 * Modelo Usuario - Gestiona los usuarios del sistema
 * Sistema de Gestión de Créditos y Cobros
 */

require_once __DIR__ . '/../config/database.php';

class Usuario {
    private $db;
    private $table = 'usuarios';
    
    public function __construct() {
        $this->db = Database::getInstance();
    }
    
    /**
     * Obtener un usuario por su ID
     * 
     * @param int $id ID del usuario
     * @return array|false Datos del usuario o false si no existe
     */
    public function obtenerPorId($id) {
        $query = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->query($query, [$id]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener un usuario por su email
     * 
     * @param string $email Email del usuario
     * @return array|false Datos del usuario o false si no existe
     */
    public function obtenerPorEmail($email) {
        $query = "SELECT * FROM {$this->table} WHERE email = ?";
        $stmt = $this->db->query($query, [$email]);
        return $stmt->fetch();
    }
    
    /**
     * Obtener todos los usuarios con filtros y paginación
     * 
     * @param string $busqueda Término de búsqueda (opcional)
     * @param string $rol Filtro por rol (opcional)
     * @param int $pagina Número de página
     * @param int $por_pagina Registros por página
     * @return array Lista de usuarios
     */
    public function obtenerTodos($busqueda = '', $rol = '', $pagina = 1, $por_pagina = 10) {
        $params = [];
        $condiciones = [];
        
        // Construir consulta base
        $query = "SELECT * FROM {$this->table}";
        
        // Aplicar filtros
        if (!empty($busqueda)) {
            $condiciones[] = "(nombre LIKE ? OR apellido LIKE ? OR email LIKE ?)";
            $busqueda = "%{$busqueda}%";
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        if (!empty($rol)) {
            $condiciones[] = "rol = ?";
            $params[] = $rol;
        }
        
        // Agregar condiciones a la consulta
        if (!empty($condiciones)) {
            $query .= " WHERE " . implode(" AND ", $condiciones);
        }
        
        // Ordenar por ID
        $query .= " ORDER BY id ASC";
        
        // Paginación
        $offset = ($pagina - 1) * $por_pagina;
        $query .= " LIMIT ? OFFSET ?";
        $params[] = $por_pagina;
        $params[] = $offset;
        
        // Ejecutar consulta
        $stmt = $this->db->query($query, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Contar total de usuarios
     * 
     * @param string $busqueda Término de búsqueda (opcional)
     * @param string $rol Filtro por rol (opcional)
     * @return int Total de registros
     */
    public function contarTotal($busqueda = '', $rol = '') {
        $params = [];
        $condiciones = [];
        
        // Construir consulta base
        $query = "SELECT COUNT(*) as total FROM {$this->table}";
        
        // Aplicar filtros
        if (!empty($busqueda)) {
            $condiciones[] = "(nombre LIKE ? OR apellido LIKE ? OR email LIKE ?)";
            $busqueda = "%{$busqueda}%";
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        if (!empty($rol)) {
            $condiciones[] = "rol = ?";
            $params[] = $rol;
        }
        
        // Agregar condiciones a la consulta
        if (!empty($condiciones)) {
            $query .= " WHERE " . implode(" AND ", $condiciones);
        }
        
        // Ejecutar consulta
        $stmt = $this->db->query($query, $params);
        $result = $stmt->fetch();
        
        return isset($result['total']) ? (int)$result['total'] : 0;
    }
    
    /**
     * Crear un nuevo usuario
     * 
     * @param array $datos Datos del usuario
     * @return int|false ID del usuario creado o false si falla
     */
    public function crear($datos) {
        try {
            // Verificar si el email ya existe
            if ($this->emailExiste($datos['email'])) {
                return false;
            }
            
            // Preparar consulta
            $query = "INSERT INTO {$this->table} (nombre, apellido, email, password, rol, zona, estado, fecha_registro) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, NOW())";
            
            // Encriptar contraseña
            $password_hash = password_hash($datos['password'], PASSWORD_DEFAULT);
            
            // Ejecutar consulta
            $this->db->query($query, [
                $datos['nombre'],
                $datos['apellido'],
                $datos['email'],
                $password_hash,
                $datos['rol'],
                $datos['zona'] ?? null,
                $datos['estado'] ?? 1
            ]);
            
            // Obtener ID insertado
            return $this->db->lastInsertId();
        } catch (Exception $e) {
            error_log("Error al crear usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar un usuario existente
     * 
     * @param int $id ID del usuario
     * @param array $datos Datos a actualizar
     * @return bool True si se actualiza, false si falla
     */
    public function actualizar($id, $datos) {
        try {
            // Verificar si el email ya existe (excepto para el mismo usuario)
            if (isset($datos['email']) && $this->emailExiste($datos['email'], $id)) {
                return false;
            }
            
            // Construir consulta dinámicamente
            $campos = [];
            $valores = [];
            
            foreach ($datos as $campo => $valor) {
                // Tratar la contraseña de forma especial
                if ($campo === 'password' && !empty($valor)) {
                    $campos[] = "password = ?";
                    $valores[] = password_hash($valor, PASSWORD_DEFAULT);
                }
                // Para los demás campos
                elseif ($campo !== 'password') {
                    $campos[] = "{$campo} = ?";
                    $valores[] = $valor;
                }
            }
            
            // Agregar fecha de actualización
            $campos[] = "fecha_actualizacion = NOW()";
            
            // Si no hay campos a actualizar, salir
            if (empty($campos)) {
                return true;
            }
            
            // Completar la consulta
            $query = "UPDATE {$this->table} SET " . implode(", ", $campos) . " WHERE id = ?";
            $valores[] = $id;
            
            // Ejecutar consulta
            $stmt = $this->db->query($query, $valores);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error al actualizar usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Cambiar estado de un usuario (activar/desactivar)
     * 
     * @param int $id ID del usuario
     * @param int $estado Estado (1=activo, 0=inactivo)
     * @return bool True si se actualiza, false si falla
     */
    public function cambiarEstado($id, $estado) {
        try {
            $query = "UPDATE {$this->table} SET estado = ?, fecha_actualizacion = NOW() WHERE id = ?";
            $stmt = $this->db->query($query, [$estado, $id]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error al cambiar estado de usuario: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verificar si un email ya existe
     * 
     * @param string $email Email a verificar
     * @param int $excluir_id ID de usuario a excluir (opcional, para actualizaciones)
     * @return bool True si existe, false si no
     */
    public function emailExiste($email, $excluir_id = null) {
        try {
            $query = "SELECT id FROM {$this->table} WHERE email = ?";
            $params = [$email];
            
            // Excluir el usuario actual (para actualizaciones)
            if ($excluir_id !== null) {
                $query .= " AND id != ?";
                $params[] = $excluir_id;
            }
            
            $stmt = $this->db->query($query, $params);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error al verificar email: " . $e->getMessage());
            return true; // En caso de error, asumir que existe para evitar duplicados
        }
    }
    
    /**
     * Actualizar la contraseña de un usuario
     * 
     * @param int $id ID del usuario
     * @param string $password Nueva contraseña
     * @return bool True si se actualiza, false si falla
     */
    public function actualizarPassword($id, $password) {
        try {
            $query = "UPDATE {$this->table} SET password = ?, fecha_actualizacion = NOW() WHERE id = ?";
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $this->db->query($query, [$password_hash, $id]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error al actualizar contraseña: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verificar credenciales para login
     * 
     * @param string $email Email del usuario
     * @param string $password Contraseña
     * @return array|false Datos del usuario si credenciales son válidas, false si no
     */
    public function verificarCredenciales($email, $password) {
        try {
            // Obtener usuario por email
            $usuario = $this->obtenerPorEmail($email);
            
            // Verificar que exista y esté activo
            if (!$usuario || !$usuario['estado']) {
                return false;
            }
            
            // Verificar contraseña
            if (!password_verify($password, $usuario['password'])) {
                return false;
            }
            
            // Usuario verificado, devolver datos (sin contraseña)
            unset($usuario['password']);
            return $usuario;
        } catch (Exception $e) {
            error_log("Error al verificar credenciales: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Guardar token para restablecer contraseña
     * 
     * @param int $id ID del usuario
     * @param string $token Token generado
     * @param string $expiracion Fecha y hora de expiración (Y-m-d H:i:s)
     * @return bool True si se guarda, false si falla
     */
    public function guardarTokenRestablecimiento($id, $token, $expiracion) {
        try {
            $query = "UPDATE {$this->table} SET 
                     token_reset = ?, 
                     token_expiracion = ?, 
                     fecha_actualizacion = NOW() 
                     WHERE id = ?";
            
            $stmt = $this->db->query($query, [$token, $expiracion, $id]);
            
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error al guardar token: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener usuario por token de restablecimiento
     * 
     * @param string $token Token de restablecimiento
     * @return array|false Datos del usuario o false si no existe o expiró
     */
    public function obtenerPorToken($token) {
        try {
            $query = "SELECT * FROM {$this->table} 
                     WHERE token_reset = ? AND token_expiracion > NOW()";
            
            $stmt = $this->db->query($query, [$token]);
            
            return $stmt->fetch();
        } catch (Exception $e) {
            error_log("Error al verificar token: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Invalidar token de restablecimiento
     * 
     * @param string $token Token a invalidar
     * @return bool True si se invalida, false si falla
     */
    public function invalidarToken($token) {
        try {
            $query = "UPDATE {$this->table} SET 
                     token_reset = NULL, 
                     token_expiracion = NULL, 
                     fecha_actualizacion = NOW() 
                     WHERE token_reset = ?";
            
            $stmt = $this->db->query($query, [$token]);
            
            return true;
        } catch (Exception $e) {
            error_log("Error al invalidar token: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtener cobradores activos
     * 
     * @return array Lista de cobradores
     */
    public function obtenerCobradores() {
        try {
            $query = "SELECT id, nombre, apellido, zona FROM {$this->table} 
                     WHERE rol = 'cobrador' AND estado = 1 
                     ORDER BY nombre ASC";
            
            $stmt = $this->db->query($query, []);
            
            return $stmt->fetchAll();
        } catch (Exception $e) {
            error_log("Error al obtener cobradores: " . $e->getMessage());
            return [];
        }
    }

/**
 * Obtener cobradores con filtros y paginación
 * 
 * @param string $busqueda Término de búsqueda (opcional)
 * @param string $estado Estado del cobrador (opcional, 'activo', 'inactivo')
 * @param string $zona Zona asignada (opcional)
 * @param int $pagina Número de página
 * @param int $por_pagina Registros por página
 * @return array Lista de cobradores
 */
public function obtenerCobradoresTotales($busqueda = '', $estado = '', $zona = '', $pagina = 1, $por_pagina = 10) {
    try {
        $params = [];
        $condiciones = ["rol = 'cobrador'"]; // Siempre filtramos por rol de cobrador
        
        // Aplicar filtros
        if (!empty($busqueda)) {
            $condiciones[] = "(nombre LIKE ? OR apellido LIKE ? OR email LIKE ? OR telefono LIKE ?)";
            $busqueda = "%{$busqueda}%";
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        if (!empty($estado)) {
            if ($estado === 'activo') {
                $condiciones[] = "estado = 1";
            } elseif ($estado === 'inactivo') {
                $condiciones[] = "estado = 0";
            }
        }
        
        if (!empty($zona)) {
            $condiciones[] = "zona = ?";
            $params[] = $zona;
        }
        
        // Construir consulta base con JOIN para obtener también la cantidad de clientes asignados
        $query = "SELECT u.*, 
                 (SELECT COUNT(*) FROM clientes c WHERE c.cobrador_id = u.id) as clientes_asignados
                 FROM {$this->table} u";
        
        // Agregar condiciones a la consulta
        $query .= " WHERE " . implode(" AND ", $condiciones);
        
        // Ordenar por nombre
        $query .= " ORDER BY u.nombre ASC, u.apellido ASC";
        
        // Paginación
        $offset = ($pagina - 1) * $por_pagina;
        $query .= " LIMIT ? OFFSET ?";
        $params[] = $por_pagina;
        $params[] = $offset;
        
        // Ejecutar consulta
        $stmt = $this->db->query($query, $params);
        return $stmt->fetchAll();
    } catch (Exception $e) {
        error_log("Error al obtener cobradores: " . $e->getMessage());
        return [];
    }
}

/**
 * Contar total de cobradores con filtros
 * 
 * @param string $busqueda Término de búsqueda (opcional)
 * @param string $estado Estado del cobrador (opcional, 'activo', 'inactivo')
 * @param string $zona Zona asignada (opcional)
 * @return int Total de cobradores
 */
public function contarCobradoresTotales($busqueda = '', $estado = '', $zona = '') {
    try {
        $params = [];
        $condiciones = ["rol = 'cobrador'"]; // Siempre filtramos por rol de cobrador
        
        // Aplicar filtros
        if (!empty($busqueda)) {
            $condiciones[] = "(nombre LIKE ? OR apellido LIKE ? OR email LIKE ? OR telefono LIKE ?)";
            $busqueda = "%{$busqueda}%";
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
            $params[] = $busqueda;
        }
        
        if (!empty($estado)) {
            if ($estado === 'activo') {
                $condiciones[] = "estado = 1";
            } elseif ($estado === 'inactivo') {
                $condiciones[] = "estado = 0";
            }
        }
        
        if (!empty($zona)) {
            $condiciones[] = "zona = ?";
            $params[] = $zona;
        }
        
        // Construir consulta base
        $query = "SELECT COUNT(*) as total FROM {$this->table}";
        
        // Agregar condiciones a la consulta
        $query .= " WHERE " . implode(" AND ", $condiciones);
        
        // Ejecutar consulta
        $stmt = $this->db->query($query, $params);
        $result = $stmt->fetch();
        
        return isset($result['total']) ? (int)$result['total'] : 0;
    } catch (Exception $e) {
        error_log("Error al contar cobradores: " . $e->getMessage());
        return 0;
    }
}

/**
 * Obtener zonas disponibles para cobradores
 * 
 * @return array Lista de zonas únicas
 */
public function obtenerZonasCobradores() {
    try {
        $query = "SELECT DISTINCT zona FROM {$this->table} 
                 WHERE rol = 'cobrador' AND zona IS NOT NULL AND zona != ''
                 ORDER BY zona ASC";
        
        $stmt = $this->db->query($query, []);
        
        // Obtener solo la columna zona
        $result = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
        
        return $result;
    } catch (Exception $e) {
        error_log("Error al obtener zonas de cobradores: " . $e->getMessage());
        return [];
    }
}

/**
 * Obtener estadísticas de los cobradores
 * 
 * @return array Estadísticas de cobradores
 */
public function obtenerEstadisticasCobradores() {
    try {
        $stats = [
            'total' => 0,
            'activos' => 0,
            'inactivos' => 0,
            'por_zona' => []
        ];
        
        // Contar cobradores por estado
        $query_estado = "SELECT estado, COUNT(*) as total 
                        FROM {$this->table} 
                        WHERE rol = 'cobrador' 
                        GROUP BY estado";
        
        $stmt_estado = $this->db->query($query_estado, []);
        $result_estado = $stmt_estado->fetchAll();
        
        foreach ($result_estado as $row) {
            $stats['total'] += $row['total'];
            
            if ($row['estado'] == 1) {
                $stats['activos'] = $row['total'];
            } else {
                $stats['inactivos'] = $row['total'];
            }
        }
        
        // Contar cobradores por zona
        $query_zona = "SELECT zona, COUNT(*) as total 
                      FROM {$this->table} 
                      WHERE rol = 'cobrador' AND zona IS NOT NULL AND zona != '' 
                      GROUP BY zona 
                      ORDER BY total DESC";
        
        $stmt_zona = $this->db->query($query_zona, []);
        $stats['por_zona'] = $stmt_zona->fetchAll();
        
        return $stats;
    } catch (Exception $e) {
        error_log("Error al obtener estadísticas de cobradores: " . $e->getMessage());
        return $stats;
    }
}



}