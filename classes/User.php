<?php
class User {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Authenticate user
     */
    public function login($email, $password) {
        $sql = "SELECT * FROM users WHERE email = ? AND is_active = 1";
        $stmt = $this->db->query($sql, [$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Update last login
            $this->updateLastLogin($user['id']);
            
            // Set session variables
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['user_email'] = $user['email'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_role'] = $user['role'];
            $_SESSION['logged_in'] = true;
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Logout user
     */
    public function logout() {
        session_unset();
        session_destroy();
    }
    
    /**
     * Check if user is logged in
     */
    public function isLoggedIn() {
        return isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true;
    }
    
    /**
     * Get current user ID
     */
    public function getCurrentUserId() {
        return $_SESSION['user_id'] ?? null;
    }
    
    /**
     * Get current user role
     */
    public function getCurrentUserRole() {
        return $_SESSION['user_role'] ?? null;
    }
    
    /**
     * Check if user has role
     */
    public function hasRole($role) {
        return $this->getCurrentUserRole() === $role;
    }
    
    /**
     * Check if user is IT staff or admin
     */
    public function isITStaff() {
        $role = $this->getCurrentUserRole();
        return $role === ROLE_IT_STAFF || $role === ROLE_ADMIN;
    }
    
    /**
     * Get user by ID
     */
    public function getById($id) {
        $sql = "SELECT id, employee_id, email, full_name, department, role, created_at, last_login 
                FROM users WHERE id = ?";
        $stmt = $this->db->query($sql, [$id]);
        return $stmt->fetch();
    }
    
    /**
     * Get all users
     */
    public function getAll($role = null) {
        $sql = "SELECT id, employee_id, email, full_name, department, role, is_active 
                FROM users WHERE 1=1";
        $params = [];
        
        if ($role) {
            $sql .= " AND role = ?";
            $params[] = $role;
        }
        
        $sql .= " ORDER BY full_name ASC";
        
        $stmt = $this->db->query($sql, $params);
        return $stmt->fetchAll();
    }
    
    /**
     * Create new user
     */
    public function create($data) {
        $sql = "INSERT INTO users (employee_id, email, password, full_name, department, role) 
                VALUES (?, ?, ?, ?, ?, ?)";
        
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $this->db->query($sql, [
            $data['employee_id'],
            $data['email'],
            $hashedPassword,
            $data['full_name'],
            $data['department'] ?? null,
            $data['role'] ?? ROLE_EMPLOYEE
        ]);
        
        return $this->db->lastInsertId();
    }
    
    /**
     * Update last login time
     */
    private function updateLastLogin($userId) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = ?";
        $this->db->query($sql, [$userId]);
    }
    
    /**
     * Get IT staff members for assignment
     */
    public function getITStaff() {
        $sql = "SELECT id, full_name, email FROM users 
                WHERE (role = ? OR role = ?) AND is_active = 1 
                ORDER BY full_name ASC";
        
        $stmt = $this->db->query($sql, [ROLE_IT_STAFF, ROLE_ADMIN]);
        return $stmt->fetchAll();
    }
}