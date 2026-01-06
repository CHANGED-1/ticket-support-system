<?php
class Category {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Get all active categories
     */
    public function getAll($activeOnly = true) {
        $sql = "SELECT * FROM categories";
        
        if ($activeOnly) {
            $sql .= " WHERE is_active = 1";
        }
        
        $sql .= " ORDER BY name ASC";
        
        $stmt = $this->db->query($sql);
        return $stmt->fetchAll();
    }
    
    /**
     * Get category by ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM categories WHERE id = ?";
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->fetch();
    }
    
    /**
     * Create new category
     */
    public function create($name, $description = null) {
        $sql = "INSERT INTO categories (name, description) VALUES (?, ?)";
        $this->db->query($sql, [$name, $description]);
        return $this->db->lastInsertId();
    }
    
    /**
     * Update category
     */
    public function update($id, $name, $description = null) {
        $sql = "UPDATE categories SET name = ?, description = ? WHERE id = ?";
        return $this->db->query($sql, [$name, $description, $id]);
    }
}