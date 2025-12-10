<?php
class DB {
    private static $instance = null;
    private $conn;
    
    private function __construct() {
        try {
            $this->conn = new PDO(
                "mysql:host=".DB_HOST.";dbname=".DB_NAME, 
                DB_USER, 
                DB_PASS
            );
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch(PDOException $e) {
            die("Erreur de connexion: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (!self::$instance) {
            self::$instance = new DB();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->conn;
    }
    
    public static function query($sql, $params = []) {
        $db = self::getInstance();
        $stmt = $db->getConnection()->prepare($sql);
        
        try {
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            die("Erreur de requête: " . $e->getMessage());
        }
    }
    
    public static function fetch($sql, $params = []) {
        $stmt = self::query($sql, $params);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    public static function fetchAll($sql, $params = []) {
        $stmt = self::query($sql, $params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
    
    public static function insert($table, $data) {
        $columns = implode(', ', array_keys($data));
        $placeholders = ':' . implode(', :', array_keys($data));
        
        $sql = "INSERT INTO $table ($columns) VALUES ($placeholders)";
        $stmt = self::query($sql, $data);
        
        return self::getInstance()->getConnection()->lastInsertId();
    }
    
    public static function update($table, $data, $where) {
        $set = [];
        foreach ($data as $key => $value) {
            $set[] = "$key = :$key";
        }
        $set = implode(', ', $set);
        
        $where_clause = [];
        $where_params = [];
        foreach ($where as $key => $value) {
            $where_clause[] = "$key = :where_$key";
            $where_params["where_$key"] = $value;
        }
        $where_clause = implode(' AND ', $where_clause);
        
        $sql = "UPDATE $table SET $set WHERE $where_clause";
        $params = array_merge($data, $where_params);
        
        return self::query($sql, $params)->rowCount();
    }
    
    public static function delete($table, $where) {
        $where_clause = [];
        $params = [];
        foreach ($where as $key => $value) {
            $where_clause[] = "$key = :$key";
            $params[$key] = $value;
        }
        $where_clause = implode(' AND ', $where_clause);
        
        $sql = "DELETE FROM $table WHERE $where_clause";
        return self::query($sql, $params)->rowCount();
    }
}
?>