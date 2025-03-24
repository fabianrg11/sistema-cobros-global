<?php
/**
 * Configuración de la conexión a la base de datos
 * Sistema de Gestión de Créditos y Cobros
 */

// Configuración para entorno de desarrollo
define('DB_HOST', 'localhost');     // Host de la base de datos
define('DB_NAME', 'sistema_creditos_cobros'); // Nombre de la base de datos
define('DB_USER', 'root');          // Usuario de la base de datos (cambiar en producción)
define('DB_PASS', '');              // Contraseña (cambiar en producción)
define('DB_CHARSET', 'utf8mb4');    // Conjunto de caracteres

/**
 * Clase para manejar la conexión a la base de datos
 */
class Database {
    private static $instance = null;
    private $connection;
    
    /**
     * Constructor - crea la conexión a la base de datos
     */
    private function __construct() {
        try {
            // Crear conexión PDO
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Registrar el error pero mostrar un mensaje genérico
            error_log("Error de conexión a la base de datos: " . $e->getMessage());
            die("No se pudo conectar a la base de datos. Por favor, contacte al administrador.");
        }
    }
    
    /**
     * Evitar que se pueda clonar el objeto (patrón Singleton)
     */
    private function __clone() {}
    
    /**
     * Obtener la instancia única de la base de datos (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Obtener la conexión a la base de datos
     */
    public function getConnection() {
        return $this->connection;
    }
    
    /**
     * Ejecutar una consulta SQL con parámetros
     * 
     * @param string $sql Consulta SQL con marcadores de posición (?)
     * @param array $params Parámetros para la consulta
     * @return PDOStatement
     */
    public function query($sql, $params = []) {
        try {
            $stmt = $this->connection->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch (PDOException $e) {
            error_log("Error en la consulta SQL: " . $e->getMessage());
            throw $e;
        }
    }
    
    /**
     * Obtener el último ID insertado
     */
    public function lastInsertId() {
        return $this->connection->lastInsertId();
    }
    
    /**
     * Iniciar una transacción
     */
    public function beginTransaction() {
        return $this->connection->beginTransaction();
    }
    
    /**
     * Confirmar una transacción
     */
    public function commit() {
        return $this->connection->commit();
    }
    
    /**
     * Revertir una transacción
     */
    public function rollback() {
        return $this->connection->rollBack();
    }
}
