<?php

// Configurações do Banco de Dados - InfinityFree
define('DB_HOST', 'sql213.infinityfree.com');
define('DB_NAME', 'if0_41136757_gym');
define('DB_USER', 'if0_41136757');
define('DB_PASS', 'gymfit00');
define('DB_CHARSET', 'utf8mb4');

/**
 * Classe Database - Conexão PDO com MySQL
 */
class Database {
    private static $instance = null;
    private $conn;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
            $options = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];
            
            $this->conn = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode([
                'success' => false,
                'message' => 'Erro de conexão com o banco de dados',
                'error' => $e->getMessage()
            ]));
        }
    }

    /**
     * Obtém a instância única da conexão (Singleton)
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Retorna a conexão PDO
     */
    public function getConnection() {
        return $this->conn;
    }

    /**
     * Previne clonagem do objeto
     */
    private function __clone() {}

    /**
     * Previne deserialização
     */
    public function __wakeup() {
        throw new Exception("Não é possível deserializar singleton");
    }
}
