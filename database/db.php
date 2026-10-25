<?php

class Database
{
    private $host;
    private $port;
    private $db;
    private $user;
    private $pass;
    private $conn;

    public function __construct()
    {
        // Look for db_config.php inside the SchoolManagement folder
        $configFile = dirname(__DIR__) . '/db_config.php';

        if (file_exists($configFile)) {
            $config = require $configFile;
            $this->host = $config['host'];
            $this->port = $config['port'];
            $this->db   = $config['database'];
            $this->user = $config['username'];
            $this->pass = $config['password'];
        } else {
            // If the config is missing, output a clear JSON error
            die(json_encode(['success' => false, 'message' => 'Configuration file missing. Looked at: ' . $configFile]));
        }

        try {
            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db};charset=utf8mb4";
            $this->conn = new PDO($dsn, $this->user, $this->pass);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            // Output the exact database error if connection fails
            die(json_encode(['success' => false, 'message' => 'Database Connection Error: ' . $e->getMessage()]));
        }
    }
    
    public function getConnection()
    {
        return $this->conn;
    }
}